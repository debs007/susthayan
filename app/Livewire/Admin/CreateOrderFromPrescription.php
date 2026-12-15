<?php

namespace App\Livewire\Admin;

use App\Models\Franchise;
use App\Models\Prescription;
use App\Models\Product;
use App\Services\Inventory\StockService;
use App\Services\Orders\CheckoutService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Turns an approved prescription into a confirmed order. Used from both
 * portals, and who is making it decides where it's fulfilled from:
 *
 *  - Admin:      prescriptions in the admin's own queue; fulfilled from
 *                head office stock.
 *  - Franchise:  prescriptions routed to that franchise; fulfilled from
 *                its own stock.
 *
 * Stock is shown for every matched line. A standard franchise can only
 * order what it has (shortfalls block the order); the head office and
 * super franchises see shortages but can always place the order.
 */
#[Layout('components.layouts.app')]
class CreateOrderFromPrescription extends Component
{
    #[Locked]
    public int $prescriptionId;

    /** The store fulfilling this order - head office (admin) or the user's franchise. */
    #[Locked]
    public int $fulfillerId;

    #[Locked]
    public bool $isAdmin = false;

    /**
     * One entry per line: medicine_name (the pharmacist's transcription,
     * read-only reference), product_search (what's typed into that
     * line's search box), product_id/product_name (once matched -
     * product_id null means not yet matched), available (stock at the
     * fulfilling store once matched), quantity, results (the current
     * search's matches for that line only).
     */
    public array $lines = [];

    public string $fulfillmentType = 'pickup';

    // Either an existing address's id (as a string, to match <select>
    // option values) or the literal "new" - picking "new" reveals the
    // inline address form below instead of using a saved address.
    public string $selectedAddressOption = '';
    public string $newAddressLabel = '';
    public string $newAddressLine1 = '';
    public string $newAddressLine2 = '';
    public string $newAddressCity = '';
    public string $newAddressState = '';
    public string $newAddressPincode = '';

    public ?string $errorMessage = null;

    public function mount(Prescription $prescription): void
    {
        abort_unless($prescription->verification_status === 'approved', 404, 'This prescription has not been approved.');
        abort_if($prescription->order_id !== null, 404, 'An order has already been created from this prescription.');

        $user = auth('web')->user();
        $this->isAdmin = $user->hasAnyRole(['Super Admin', 'Accountant']);

        if ($this->isAdmin) {
            // The admin works its own queue; a franchise's prescription
            // has to be moved to the admin first.
            abort_unless($prescription->franchise_id === null, 403, 'This prescription is with a franchise - move it to admin first.');
            $this->fulfillerId = Franchise::headOfficeId();
        } else {
            abort_unless((int) $prescription->franchise_id === (int) $user->franchise_id, 403, 'This prescription is not routed to your store.');
            $this->fulfillerId = (int) $user->franchise_id;
        }

        $this->prescriptionId = $prescription->id;

        // The customer chose a delivery address when requesting the
        // order - start from that.
        if ($prescription->address_id) {
            $this->fulfillmentType = 'delivery';
            $this->selectedAddressOption = (string) $prescription->address_id;
        } else {
            $defaultAddressId = $prescription->user->addresses()->where('is_default', true)->value('id')
                ?? $prescription->user->addresses()->value('id');
            $this->selectedAddressOption = $defaultAddressId ? (string) $defaultAddressId : 'new';
        }

        $medicines = $prescription->medicines;
        $this->lines = $medicines->isNotEmpty()
            ? $medicines->map(fn ($m) => $this->emptyLine($m->medicine_name))->all()
            : [$this->emptyLine('')];
    }

    private function emptyLine(string $medicineName): array
    {
        return [
            'medicine_name' => $medicineName,
            'product_search' => '',
            'product_id' => null,
            'product_name' => null,
            'available' => null,
            'quantity' => 1,
            'results' => [],
        ];
    }

    /** Whether this store's stock limits the order (standard franchises only). */
    private function isStockLimited(): bool
    {
        return app(StockService::class)->isStockLimited($this->fulfillerId);
    }

    public function addLine(): void
    {
        $this->lines[] = $this->emptyLine('');
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    /** Called directly from the view on each keystroke (debounced there) rather than relying on an implicit updated{Property} hook. */
    public function searchProduct(int $index, StockService $stock): void
    {
        $term = $this->lines[$index]['product_search'] ?? '';

        $this->lines[$index]['results'] = strlen($term) < 2
            ? []
            : Product::where('is_active', true)
                ->where('name', 'like', "%{$term}%")
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name'])
                ->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'available' => $stock->available($this->fulfillerId, $product->id),
                ])
                ->all();
    }

    public function selectProduct(int $index, int $productId, StockService $stock): void
    {
        $product = Product::find($productId);

        if (! $product) {
            return;
        }

        $available = $stock->available($this->fulfillerId, $product->id);

        if ($this->isStockLimited() && $available <= 0) {
            $this->errorMessage = "{$product->name} is out of stock at your store.";

            return;
        }

        $this->errorMessage = null;
        $this->lines[$index]['product_id'] = $product->id;
        $this->lines[$index]['product_name'] = $product->name;
        $this->lines[$index]['available'] = $available;
        $this->lines[$index]['product_search'] = '';
        $this->lines[$index]['results'] = [];

        if ($this->isStockLimited()) {
            $this->lines[$index]['quantity'] = max(1, min((int) $this->lines[$index]['quantity'], $available));
        }
    }

    public function clearProduct(int $index): void
    {
        $this->lines[$index]['product_id'] = null;
        $this->lines[$index]['product_name'] = null;
        $this->lines[$index]['available'] = null;
    }

    public function submit(CheckoutService $checkout, StockService $stock): void
    {
        $this->errorMessage = null;

        $matched = collect($this->lines)->filter(fn ($l) => $l['product_id'] !== null);

        if ($matched->isEmpty()) {
            $this->errorMessage = 'Match at least one line to a product before creating the order.';
            return;
        }

        // Same product on two lines counts once against stock.
        $items = $matched
            ->groupBy('product_id')
            ->map(fn ($group, $productId) => [
                'product_id' => (int) $productId,
                'quantity' => $group->sum(fn ($l) => max(1, (int) $l['quantity'])),
            ])
            ->values()
            ->all();

        // A standard franchise can only order what's on its shelves -
        // re-checked here against live stock, not the figure shown when
        // the line was matched.
        if ($stock->isStockLimited($this->fulfillerId)) {
            $short = collect($items)->map(function ($item) use ($stock) {
                $available = $stock->available($this->fulfillerId, $item['product_id']);

                return $available < $item['quantity']
                    ? (Product::whereKey($item['product_id'])->value('name') ?? "#{$item['product_id']}")." (have {$available}, need {$item['quantity']})"
                    : null;
            })->filter();

            if ($short->isNotEmpty()) {
                $this->errorMessage = 'Not enough stock for: '.$short->join(', ').'. Lower the quantity or raise a purchase order.';
                return;
            }
        }

        $prescription = Prescription::with('user')->findOrFail($this->prescriptionId);

        $addressId = null;
        if ($this->fulfillmentType === 'delivery') {
            if ($this->selectedAddressOption === 'new') {
                if (trim($this->newAddressLine1) === '' || trim($this->newAddressCity) === ''
                    || trim($this->newAddressState) === '' || trim($this->newAddressPincode) === '') {
                    $this->errorMessage = 'Fill in the address line, city, state, and pincode.';
                    return;
                }

                $addressId = $prescription->user->addresses()->create([
                    'label' => $this->newAddressLabel ?: null,
                    'line1' => $this->newAddressLine1,
                    'line2' => $this->newAddressLine2 ?: null,
                    'city' => $this->newAddressCity,
                    'state' => $this->newAddressState,
                    'pincode' => $this->newAddressPincode,
                    'is_default' => false,
                ])->id;
            } else {
                // Only one of this customer's own addresses.
                $addressId = $prescription->user->addresses()->whereKey((int) $this->selectedAddressOption)->value('id');

                if (! $addressId) {
                    $this->errorMessage = 'Pick one of the customer\'s addresses.';
                    return;
                }
            }
        }

        try {
            $order = $checkout->placeOrderFromPrescription(
                user: $prescription->user,
                prescription: $prescription,
                items: $items,
                fulfillmentType: $this->fulfillmentType,
                addressId: $addressId,
                franchiseId: $this->fulfillerId,
            );
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
            return;
        }

        $this->redirect(route($this->isAdmin ? 'admin.orders.show' : 'franchise.orders.show', $order), navigate: false);
    }

    public function render()
    {
        $prescription = Prescription::with(['user.addresses', 'address'])->findOrFail($this->prescriptionId);
        $fulfiller = Franchise::find($this->fulfillerId);

        return view('livewire.admin.create-order-from-prescription', [
            'prescription' => $prescription,
            'fulfiller' => $fulfiller,
            'stockLimited' => $this->isStockLimited(),
            'backRoute' => $this->isAdmin ? 'admin.prescriptions.index' : 'franchise.prescriptions.index',
        ]);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Models\Franchise;
use App\Models\Prescription;
use App\Models\Product;
use App\Services\Inventory\StockService;
use App\Services\Orders\CheckoutService;
use App\Services\Orders\LinePricing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/**
 * Turns an approved prescription into a confirmed order. Used from both
 * portals, and who is making it decides where it's fulfilled from:
 *
 *  - Admin:      any approved prescription, as many times as needed,
 *                whether or not the customer asked for an order; fulfilled
 *                from head office stock.
 *  - Franchise:  prescriptions routed to that franchise, one order per
 *                customer request; fulfilled from its own stock.
 *
 * Stock is shown for every matched line. A standard franchise can only
 * order what it has (shortfalls block the order); the head office and
 * super franchises see shortages but can always place the order. Each
 * medicine can be given its own discount.
 */
#[Layout('components.layouts.app')]
#[Title('Create order')]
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
     * fulfilling store once matched), price/tax (the catalogue price it
     * will be billed at), quantity, discount_type/discount_value (an
     * optional discount on that medicine), results (the current search's
     * matches for that line only).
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

        $user = auth('web')->user();
        $this->isAdmin = $user->hasAnyRole(['Super Admin', 'Accountant']);

        if ($this->isAdmin) {
            $this->fulfillerId = Franchise::headOfficeId();
        } else {
            abort_unless((int) $prescription->franchise_id === (int) $user->franchise_id, 403, 'This prescription is not routed to your store.');
            abort_unless($prescription->order_request_pending, 404, 'The customer isn\'t waiting for an order from this prescription.');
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
            'price' => null,
            'tax' => null,
            'quantity' => 1,
            'discount_type' => 'percent',
            'discount_value' => '',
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

    /** A quantity or discount was corrected - the last attempt's error no longer applies. */
    public function updatedLines(): void
    {
        $this->errorMessage = null;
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
        $price = $product->priceFor(null);
        $this->lines[$index]['price'] = $price ? (float) $price->selling_price : null;
        $this->lines[$index]['tax'] = $price ? (float) $price->tax_percentage : null;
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
        $this->lines[$index]['price'] = null;
        $this->lines[$index]['tax'] = null;
        // A discount is for that medicine, not for whatever replaces it.
        $this->lines[$index]['discount_value'] = '';
    }

    /**
     * What each line comes to, for display. The order itself is priced
     * again from the catalogue when it's placed.
     *
     * @return array<int, ?array{gross: float, discount: float, tax: float, total: float, error: ?string}>
     */
    private function pricedLines(): array
    {
        return array_map(function (array $line) {
            if (! $line['product_id'] || $line['price'] === null) {
                return null;
            }

            $args = [(float) $line['price'], max(1, (int) $line['quantity']), (float) $line['tax']];

            try {
                return LinePricing::price(...$args, discountType: $line['discount_type'], discountValue: $line['discount_value'], name: $line['product_name']) + ['error' => null];
            } catch (RuntimeException $e) {
                return LinePricing::price(...$args) + ['error' => $e->getMessage()];
            }
        }, $this->lines);
    }

    public function submit(CheckoutService $checkout, StockService $stock): void
    {
        $this->errorMessage = null;

        $matched = collect($this->lines)->filter(fn ($l) => $l['product_id'] !== null);

        if ($matched->isEmpty()) {
            $this->errorMessage = 'Match at least one line to a product before creating the order.';
            return;
        }

        $items = $matched->map(fn ($l) => [
            'product_id' => (int) $l['product_id'],
            'quantity' => max(1, (int) $l['quantity']),
            'discount_type' => $l['discount_type'],
            'discount_value' => $l['discount_value'],
        ])->values()->all();

        // A standard franchise can only order what's on its shelves -
        // re-checked here against live stock, not the figure shown when
        // the line was matched.
        if ($stock->isStockLimited($this->fulfillerId)) {
            // Same product on two lines counts once against stock.
            $short = collect($items)->groupBy('product_id')->map(function ($group, $productId) use ($stock) {
                $available = $stock->available($this->fulfillerId, (int) $productId);
                $needed = $group->sum('quantity');

                return $available < $needed
                    ? (Product::whereKey($productId)->value('name') ?? "#{$productId}")." (have {$available}, need {$needed})"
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
                createdBy: auth('web')->user(),
                requireOpenRequest: ! $this->isAdmin,
            );
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
            return;
        }

        $this->redirect(route($this->isAdmin ? 'admin.orders.show' : 'franchise.orders.show', $order), navigate: false);
    }

    public function render()
    {
        $prescription = Prescription::with([
            'user.addresses',
            'address',
            'franchise:id,name',
            'orders' => fn ($q) => $q->when(! $this->isAdmin, fn ($o) => $o->where('franchise_id', $this->fulfillerId))->latest('id'),
        ])->findOrFail($this->prescriptionId);
        $fulfiller = Franchise::find($this->fulfillerId);
        $priced = $this->pricedLines();

        return view('livewire.admin.create-order-from-prescription', [
            'prescription' => $prescription,
            'fulfiller' => $fulfiller,
            'stockLimited' => $this->isStockLimited(),
            'priced' => $priced,
            'totals' => collect($priced)->filter()->pipe(fn ($lines) => [
                'gross' => $lines->sum('gross'),
                'discount' => $lines->sum('discount'),
                'tax' => $lines->sum('tax'),
                'total' => $lines->sum('total'),
            ]),
            'backRoute' => $this->isAdmin ? 'admin.prescriptions.index' : 'franchise.prescriptions.index',
        ]);
    }
}

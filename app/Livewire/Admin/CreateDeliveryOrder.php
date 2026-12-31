<?php

namespace App\Livewire\Admin;

use App\Models\Address;
use App\Models\Franchise;
use App\Models\Product;
use App\Models\User;
use App\Services\Customers\CustomerService;
use App\Services\Inventory\StockService;
use App\Services\Orders\FranchiseAssignmentService;
use App\Services\Orders\LinePricing;
use App\Services\Orders\ManualOrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * A delivery order taken over the phone or WhatsApp: find the customer by
 * mobile number (or create them), pick or add their address, add products
 * from the catalogue, choose how they pay, and place it. From there it's
 * an ordinary order - routed to the store serving that pincode (or the one
 * picked here), prepared and delivered by them.
 */
#[Layout('components.layouts.app')]
#[Title('Create order')]
class CreateDeliveryOrder extends Component
{
    #[Url(as: 'customer', history: false)]
    public ?int $customerId = null;

    public string $phone = '';

    /** idle | invalid | found | new */
    public string $lookupStatus = 'idle';

    public string $newName = '';
    public string $newEmail = '';

    /** An address id (as a string, to match <option> values) or "new". */
    public string $selectedAddressOption = '';
    public string $newAddressLabel = 'Home';
    public string $newAddressLine1 = '';
    public string $newAddressLine2 = '';
    public string $newAddressCity = '';
    public string $newAddressState = 'West Bengal';
    public string $newAddressPincode = '';

    public string $search = '';
    public array $results = [];

    /** @var array<int, array{product_id: int, name: string, price: float, mrp: float, tax: float, rx: bool, quantity: int, discount_type: string, discount_value: mixed}> */
    public array $lines = [];

    /** "auto" (by delivery pincode) or a franchise id. */
    public string $fulfiller = 'auto';

    public string $paymentMode = 'cod';
    public string $paymentReference = '';
    public string $prescriptionNote = '';

    public ?string $errorMessage = null;

    public function mount(): void
    {
        if ($this->customerId && ($customer = User::find($this->customerId))) {
            $this->useCustomer($customer);
        } else {
            $this->customerId = null;
        }
    }

    public function updatedPhone(): void
    {
        $this->errorMessage = null;

        if ($this->customerId && CustomerService::normalizeMobile($this->phone) !== User::whereKey($this->customerId)->value('mobile')) {
            $this->customerId = null;
            $this->selectedAddressOption = '';
        }

        $this->lookupStatus = 'idle';

        if (strlen(preg_replace('/\D/', '', $this->phone)) >= 10) {
            $this->lookupCustomer();
        }
    }

    public function lookupCustomer(): void
    {
        $mobile = CustomerService::normalizeMobile($this->phone);

        if (! $mobile) {
            $this->lookupStatus = 'invalid';
            $this->customerId = null;

            return;
        }

        $user = User::where('mobile', $mobile)->first();

        if ($user) {
            $this->useCustomer($user);
        } else {
            $this->customerId = null;
            $this->lookupStatus = 'new';
            $this->selectedAddressOption = 'new';
        }
    }

    private function useCustomer(User $user): void
    {
        $this->customerId = $user->id;
        $this->phone = $user->mobile;
        $this->lookupStatus = 'found';

        $default = $user->addresses()->orderByDesc('is_default')->latest()->value('id');
        $this->selectedAddressOption = $default ? (string) $default : 'new';
    }

    public function changeCustomer(): void
    {
        $this->customerId = null;
        $this->phone = '';
        $this->lookupStatus = 'idle';
        $this->selectedAddressOption = '';
    }

    public function updatedSearch(): void
    {
        $term = trim($this->search);

        if (mb_strlen($term) < 2) {
            $this->results = [];

            return;
        }

        $this->results = Product::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('barcode', $term))
            ->with(['prices' => fn ($q) => $q->whereNull('franchise_id')])
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'manufacturer' => $p->manufacturer,
                'price' => $p->priceFor(null)?->selling_price,
                'rx' => $p->prescription_required,
            ])
            ->all();
    }

    public function addProduct(int $productId): void
    {
        $this->errorMessage = null;
        $product = Product::with('prices')->where('is_active', true)->find($productId);
        $price = $product?->priceFor(null);

        if (! $product || ! $price) {
            $this->errorMessage = 'That product has no price set, so it can\'t be ordered yet.';

            return;
        }

        foreach ($this->lines as $i => $line) {
            if ($line['product_id'] === $product->id) {
                $this->lines[$i]['quantity']++;
                $this->search = '';
                $this->results = [];

                return;
            }
        }

        $this->lines[] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => (float) $price->selling_price,
            'mrp' => (float) $price->mrp,
            'tax' => (float) $price->tax_percentage,
            'rx' => (bool) $product->prescription_required,
            'quantity' => 1,
            'discount_type' => 'percent',
            'discount_value' => '',
        ];

        $this->search = '';
        $this->results = [];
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

    public function submit(ManualOrderService $orders, CustomerService $customers): void
    {
        $this->errorMessage = null;

        if ($this->lines === []) {
            $this->errorMessage = 'Add at least one product.';

            return;
        }

        if (! in_array($this->paymentMode, ManualOrderService::PAYMENT_MODES, true)) {
            $this->errorMessage = 'Choose how the customer pays.';

            return;
        }

        $creatingAddress = $this->selectedAddressOption === 'new' || $this->selectedAddressOption === '';

        if ($creatingAddress) {
            if (trim($this->newAddressLine1) === '' || trim($this->newAddressCity) === '' || trim($this->newAddressState) === '') {
                $this->errorMessage = 'Fill in the delivery address - house/street, city and state.';

                return;
            }

            if (! preg_match('/^\d{6}$/', trim($this->newAddressPincode))) {
                $this->errorMessage = 'Enter the 6-digit delivery pincode.';

                return;
            }
        }

        try {
            $order = DB::transaction(function () use ($orders, $customers, $creatingAddress) {
                if ($this->customerId) {
                    $customer = User::findOrFail($this->customerId);

                    if (! $customer->is_active) {
                        throw new RuntimeException('This customer account has been disabled.');
                    }

                    $customers->ensureCustomerRole($customer);
                } else {
                    // Looks the number up again - it may have been
                    // registered since the lookup.
                    [$customer] = $customers->findOrCreate($this->phone, ['name' => $this->newName, 'email' => $this->newEmail ?: null]);
                }

                $address = $creatingAddress
                    ? $customers->addAddress($customer, [
                        'label' => $this->newAddressLabel,
                        'line1' => $this->newAddressLine1,
                        'line2' => $this->newAddressLine2,
                        'city' => $this->newAddressCity,
                        'state' => $this->newAddressState,
                        'pincode' => $this->newAddressPincode,
                    ])
                    : Address::where('user_id', $customer->id)->findOrFail((int) $this->selectedAddressOption);

                return $orders->placeDeliveryOrder(
                    customer: $customer,
                    address: $address,
                    items: collect($this->lines)->map(fn ($l) => [
                        'product_id' => $l['product_id'],
                        'quantity' => max(1, (int) $l['quantity']),
                        'discount_type' => $l['discount_type'],
                        'discount_value' => $l['discount_value'],
                    ])->all(),
                    paymentMode: $this->paymentMode,
                    createdBy: auth('web')->user(),
                    franchiseId: $this->fulfiller === 'auto' ? null : (int) $this->fulfiller,
                    paymentReference: trim($this->paymentReference) ?: null,
                    prescriptionNote: trim($this->prescriptionNote) ?: null,
                );
            });
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();

            return;
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        session()->flash('success', "Order #{$order->id} placed for {$order->user->name}".($order->franchise ? " - sent to {$order->franchise->name}." : ' - no store covers that pincode yet, so assign it below.'));

        $this->redirect(route('admin.orders.show', $order), navigate: false);
    }

    public function render(StockService $stock, FranchiseAssignmentService $assignment)
    {
        $customer = $this->customerId ? User::with('addresses')->find($this->customerId) : null;

        $pincode = null;
        if ($this->selectedAddressOption !== '' && $this->selectedAddressOption !== 'new' && $customer) {
            $pincode = $customer->addresses->firstWhere('id', (int) $this->selectedAddressOption)?->pincode;
        } elseif (preg_match('/^\d{6}$/', trim($this->newAddressPincode))) {
            $pincode = trim($this->newAddressPincode);
        }

        $store = $this->fulfiller === 'auto'
            ? $assignment->franchiseForPincode($pincode)
            : Franchise::find((int) $this->fulfiller);

        $lines = collect($this->lines)->map(function ($line) use ($stock, $store) {
            $args = [(float) $line['price'], max(1, (int) $line['quantity']), (float) $line['tax']];

            try {
                $priced = LinePricing::price(...$args, discountType: $line['discount_type'], discountValue: $line['discount_value'], name: $line['name']);
                $error = null;
            } catch (RuntimeException $e) {
                $priced = LinePricing::price(...$args);
                $error = $e->getMessage();
            }

            return $line + [
                'subtotal' => $priced['gross'],
                'discount' => $priced['discount'],
                'tax_amount' => $priced['tax'],
                'total' => $priced['total'],
                'discount_error' => $error,
                'available' => $store ? $stock->available($store->id, $line['product_id']) : null,
            ];
        });

        return view('livewire.admin.create-delivery-order', [
            'customer' => $customer,
            'pincode' => $pincode,
            'store' => $store,
            'stockLimited' => $store ? $stock->isStockLimited($store->id) : false,
            'pricedLines' => $lines,
            'subtotal' => $lines->sum('subtotal'),
            'discount' => $lines->sum('discount'),
            'tax' => $lines->sum('tax_amount'),
            'needsRx' => $lines->contains('rx', true),
            'stores' => Franchise::query()->where('status', 'active')->orderByRaw("type = 'head_office' desc")->orderBy('name')->get(['id', 'name', 'type', 'city']),
            'unlimited' => StockService::UNLIMITED,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Customers\CustomerService;
use App\Support\DateRange;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = DateRange::apply(User::query(), $request, 'users.created_at')
            ->whereHas('roles', fn ($q) => $q->where('name', 'Customer'))
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('mobile', 'like', $term));
            })
            ->withCount('orders')
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function create(Request $request): View
    {
        return view('admin.customers.create', [
            'mobile' => CustomerService::normalizeMobile($request->query('mobile')),
            'next' => $request->query('next') === 'order' ? 'order' : null,
        ]);
    }

    /**
     * An account created by the admin for someone who called or walked
     * in. Keyed by mobile number - when they later log in to the app or
     * website with it, they land in this account.
     */
    public function store(Request $request, CustomerService $customers): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'in:male,female,other'],
            'dob' => ['nullable', 'date', 'before:today'],
            'add_address' => ['nullable', 'boolean'],
            'address.label' => ['nullable', 'string', 'max:50'],
            'address.line1' => ['required_if:add_address,1', 'nullable', 'string', 'max:255'],
            'address.line2' => ['nullable', 'string', 'max:255'],
            'address.city' => ['required_if:add_address,1', 'nullable', 'string', 'max:100'],
            'address.state' => ['required_if:add_address,1', 'nullable', 'string', 'max:100'],
            'address.pincode' => ['required_if:add_address,1', 'nullable', 'digits:6'],
            'next' => ['nullable', 'in:order'],
        ], [
            'address.*.required_if' => 'Fill in the address, or untick "Add a delivery address".',
        ]);

        $customer = $customers->create(
            $data,
            $request->boolean('add_address') ? $data['address'] : null,
        );

        if (($data['next'] ?? null) === 'order') {
            return redirect()->route('admin.orders.create', ['customer' => $customer->id])
                ->with('success', "{$customer->name} added - now build their order.");
        }

        return redirect()->route('admin.customers.show', $customer)->with('success', "{$customer->name} added as a customer.");
    }

    /** Phone number lookup used by the create-customer form (warns before a duplicate). */
    public function lookup(Request $request, CustomerService $customers): JsonResponse
    {
        $user = $customers->findByMobile($request->query('mobile'));

        return response()->json([
            'valid' => CustomerService::normalizeMobile($request->query('mobile')) !== null,
            'customer' => $user ? $customers->summary($user) + ['url' => route('admin.customers.show', $user)] : null,
        ]);
    }

    /**
     * Everything on this page is queried directly by user_id rather than
     * relying purely on the relationships just added to User - this page
     * touches order history, prescriptions, vitals, health records,
     * appointment bookings, lab test bookings, cart contents, and wallet,
     * so eager-loading each explicitly keeps every query visible and
     * bounded (limit()'d) rather than one implicit N+1-prone chain.
     */
    public function show(User $customer): View
    {
        abort_unless($customer->hasRole('Customer'), 404);

        $customer->load([
            'addresses',
            'wallet',
            'orders' => fn ($q) => $q->latest()->limit(20),
            'prescriptions' => fn ($q) => $q->with('medicines')->latest()->limit(20),
            'vitals' => fn ($q) => $q->latest()->limit(20),
            'healthRecords' => fn ($q) => $q->latest()->limit(20),
            'appointmentBookings' => fn ($q) => $q->with('doctor', 'hospital')->latest('scheduled_date')->limit(20),
            'labTestBookings' => fn ($q) => $q->with('labTest', 'labCenter')->latest('scheduled_date')->limit(20),
            'cart.items.product',
            'cart.coupon',
        ]);

        return view('admin.customers.show', ['customer' => $customer]);
    }
}

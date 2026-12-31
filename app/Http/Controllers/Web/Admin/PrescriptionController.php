<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Franchise\VerifyPrescriptionRequest;
use App\Models\Franchise;
use App\Models\Prescription;
use App\Services\Prescriptions\PrescriptionRoutingService;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class PrescriptionController extends Controller
{
    public function __construct(private readonly PrescriptionRoutingService $routing) {}

    /**
     * Two tabs. "Admin prescriptions" is the admin's own queue - nothing
     * serves the customer's pincode, they never asked for an order, or the
     * admin took it over - which the admin reviews and fulfils from head
     * office stock. "Franchise prescriptions" is everything routed to a
     * franchise, for oversight; any still waiting for an order can be moved
     * back to admin.
     *
     * In both, the admin can create an order from any approved
     * prescription, as often as needed, whether or not the customer asked.
     * Open requests come first, so a repeat request on an old upload
     * isn't buried under newer ones.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'franchise' ? 'franchise' : 'admin';

        $query = $tab === 'franchise'
            ? Prescription::query()->handledByAnyFranchise()
            : Prescription::query()->handledByAdmin();

        $prescriptions = $this->filtered($query, $request)
            ->with(['user:id,name,mobile', 'verifiedBy:id,name', 'medicines', 'address', 'franchise:id,name,type', 'orders' => fn ($q) => $q->latest('id')->select('id', 'prescription_id', 'franchise_id', 'status', 'created_at')])
            ->orderByDesc('order_request_pending')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.prescriptions.index', [
            'tab' => $tab,
            'prescriptions' => $prescriptions,
            'adminActionCount' => Prescription::handledByAdmin()->needsAction()->count(),
            'franchiseActionCount' => Prescription::handledByAnyFranchise()->needsAction()->count(),
            'franchises' => Franchise::operational()->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    private function filtered(Builder $query, Request $request): Builder
    {
        $query
            ->when($request->filled('status'), fn ($q) => $q->where('verification_status', $request->string('status')))
            ->when($request->query('show') === 'action', fn ($q) => $q->needsAction())
            ->when($request->query('show') === 'requested', fn ($q) => $q->where('order_request_pending', true))
            ->when($request->filled('franchise_id'), fn ($q) => $q->where('prescriptions.franchise_id', $request->integer('franchise_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('mobile', 'like', $term));
            });

        return DateRange::apply($query, $request, 'prescriptions.created_at');
    }

    /** Approve (with an optional medicine list, one per line) or reject - for prescriptions in the admin's queue. */
    public function verify(VerifyPrescriptionRequest $request, Prescription $prescription): RedirectResponse
    {
        $this->routing->verify(
            $prescription,
            $request->user(),
            $request->validated('status'),
            $request->validated('rejection_reason'),
            $this->medicinesFrom($request),
        );

        return back()->with('success', 'Prescription '.$request->validated('status').'.');
    }

    /** Take a franchise-routed prescription that's still waiting for an order into the admin's own queue. */
    public function moveToAdmin(Prescription $prescription): RedirectResponse
    {
        try {
            $this->routing->moveToAdmin($prescription);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.prescriptions.index', ['tab' => 'admin'])
            ->with('success', 'Prescription moved to admin - it\'s now in your queue.');
    }

    /** Same private-disk pattern as franchise.prescriptions.show - never a public URL, streamed only to an authenticated admin. */
    public function show(Prescription $prescription): Response
    {
        abort_unless(Storage::disk('local')->exists($prescription->file_path), 404);

        return response()->file(Storage::disk('local')->path($prescription->file_path));
    }

    /** @return list<string> */
    private function medicinesFrom(Request $request): array
    {
        $fromText = preg_split('/\r\n|\r|\n/', (string) $request->input('medicines_text', '')) ?: [];

        return array_values(array_filter(array_map('trim', [...$fromText, ...(array) $request->validated('medicines', [])])));
    }
}

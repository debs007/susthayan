<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Http\Controllers\Controller;
use App\Http\Requests\Franchise\VerifyPrescriptionRequest;
use App\Models\Prescription;
use App\Services\Prescriptions\PrescriptionRoutingService;
use App\Support\DateRange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The franchise's own prescriptions: routed here because the customer's
 * delivery pincode is one this store serves, or attached at checkout to an
 * order this store fulfils. A pharmacist reviews them; once approved the
 * store creates the order the customer asked for (limited to what's in
 * stock) - and another each time the customer asks again.
 */
class PrescriptionController extends Controller
{
    public function __construct(private readonly PrescriptionRoutingService $routing) {}

    public function index(Request $request): View
    {
        $franchiseId = (int) $request->user()->franchise_id;
        $tab = $request->query('tab') === 'all' ? 'all' : 'action';

        $query = Prescription::query()
            ->handledByFranchise($franchiseId)
            ->when($tab === 'action', fn ($q) => $q->needsAction($franchiseId))
            ->when($request->filled('status'), fn ($q) => $q->where('verification_status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('mobile', 'like', $term));
            });

        $prescriptions = DateRange::apply($query, $request, 'prescriptions.created_at')
            ->with(['user:id,name,mobile', 'verifiedBy:id,name', 'medicines', 'address', 'orders' => fn ($q) => $q->where('franchise_id', $franchiseId)->latest('id')->select('id', 'prescription_id', 'franchise_id', 'status', 'created_at')])
            ->orderByDesc('order_request_pending')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('franchise.prescriptions.index', [
            'tab' => $tab,
            'prescriptions' => $prescriptions,
            'actionCount' => Prescription::handledByFranchise($franchiseId)->needsAction($franchiseId)->count(),
            'canVerify' => $request->user()->hasRole('Pharmacist'),
        ]);
    }

    // role:Pharmacist is applied on this route in routes/web.php.
    public function verify(VerifyPrescriptionRequest $request, Prescription $prescription): RedirectResponse
    {
        $this->authorizeHandled($request, $prescription);

        $medicines = array_values(array_filter(array_map('trim', [
            ...(preg_split('/\r\n|\r|\n/', (string) $request->input('medicines_text', '')) ?: []),
            ...(array) $request->validated('medicines', []),
        ])));

        $this->routing->verify(
            $prescription,
            $request->user(),
            $request->validated('status'),
            $request->validated('rejection_reason'),
            $medicines,
        );

        return back()->with('success', 'Prescription '.$request->validated('status').'.');
    }

    /** Prescriptions live on a private disk on purpose - never a public URL. Streamed only to this store's staff, for prescriptions this store handles. */
    public function show(Request $request, Prescription $prescription): Response
    {
        $this->authorizeHandled($request, $prescription);
        abort_unless(Storage::disk('local')->exists($prescription->file_path), 404);

        return response()->file(Storage::disk('local')->path($prescription->file_path));
    }

    private function authorizeHandled(Request $request, Prescription $prescription): void
    {
        abort_unless($prescription->isHandledByFranchise((int) $request->user()->franchise_id), 403, 'This prescription isn\'t handled by your store.');
    }
}

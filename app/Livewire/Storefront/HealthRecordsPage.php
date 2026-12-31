<?php

namespace App\Livewire\Storefront;

use App\Models\HealthRecord;
use App\Models\Prescription;
use App\Models\Vital;
use App\Services\Prescriptions\PrescriptionRoutingService;
use Livewire\Attributes\Validate;
use RuntimeException;
use Livewire\Component;
use Livewire\WithFileUploads;

class HealthRecordsPage extends Component
{
    use WithFileUploads;

    #[Validate('required|file|mimes:jpg,jpeg,png,pdf|max:10240')]
    public $prescriptionFile = null;

    public ?string $uploadMessage = null;

    /** The prescription whose "request order" address picker is open. */
    public ?int $requestingId = null;

    public string $requestAddressId = '';

    public ?string $requestMessage = null;

    public ?string $requestError = null;

    public function startRequest(int $prescriptionId): void
    {
        $this->requestingId = $prescriptionId;
        $this->requestError = null;
        $this->requestMessage = null;

        $user = auth('web')->user();
        $current = Prescription::where('user_id', $user->id)->whereKey($prescriptionId)->value('address_id');
        $this->requestAddressId = (string) ($current
            ?? $user->addresses()->where('is_default', true)->value('id')
            ?? $user->addresses()->value('id')
            ?? '');
    }

    public function cancelRequest(): void
    {
        $this->reset('requestingId', 'requestAddressId', 'requestError');
    }

    /** Sends the prescription to whoever serves the chosen address's pincode (or the admin). */
    public function confirmRequest(PrescriptionRoutingService $routing): void
    {
        $this->requestError = null;

        if (! $this->requestingId || $this->requestAddressId === '') {
            $this->requestError = 'Pick a delivery address first.';

            return;
        }

        $prescription = Prescription::where('user_id', auth('web')->id())->find($this->requestingId);

        if (! $prescription) {
            $this->requestError = 'That prescription could not be found.';

            return;
        }

        try {
            $routing->requestOrder(auth('web')->user(), $prescription, (int) $this->requestAddressId);
        } catch (RuntimeException $e) {
            $this->requestError = $e->getMessage();

            return;
        }

        $this->reset('requestingId', 'requestAddressId');
        $this->requestMessage = 'Order requested - the pharmacy will prepare it and it will appear in your orders.';
    }

    /** Same validation and private-disk storage as PrescriptionController::store() in the API - never a public URL. */
    public function uploadPrescription(): void
    {
        $this->validate();

        $path = $this->prescriptionFile->store('prescriptions/'.auth('web')->id(), 'local');

        Prescription::create([
            'user_id' => auth('web')->id(),
            'file_path' => $path,
            'verification_status' => 'pending',
        ]);

        $this->reset('prescriptionFile');
        $this->uploadMessage = 'Uploaded - a pharmacist will review it shortly.';
    }

    public function render()
    {
        $userId = auth('web')->id();

        $vitals = Vital::where('user_id', $userId)->latest('recorded_at')->limit(20)->get();
        $records = HealthRecord::where('user_id', $userId)->latest('record_date')->limit(20)->get();
        $prescriptions = Prescription::where('user_id', $userId)->with(['address', 'orders' => fn ($q) => $q->latest('id')->select('id', 'prescription_id', 'status', 'created_at')])->orderByDesc('order_request_pending')->latest()->limit(20)->get();
        $addresses = auth('web')->user()->addresses()->orderByDesc('is_default')->get();

        return view('livewire.storefront.health-records-page', compact('vitals', 'records', 'prescriptions', 'addresses'))
            ->layout('components.layouts.storefront', ['title' => 'Health Records - Susthayan']);
    }
}

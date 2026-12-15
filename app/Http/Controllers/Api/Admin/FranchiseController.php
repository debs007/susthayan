<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateFranchiseRequest;
use App\Http\Requests\Admin\UpdateFranchiseBankDetailsRequest;
use App\Http\Requests\Admin\UpdateFranchiseRequest;
use App\Models\Franchise;
use App\Traits\GeneratesUniqueSlugs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class FranchiseController extends Controller
{
    use GeneratesUniqueSlugs;

    public function index(): AnonymousResourceCollection
    {
        return JsonResource::collection(
            Franchise::operational()->orderBy('name')->get([
                'id', 'name', 'city', 'status', 'commission_percentage', 'bank_account_number',
            ])
        );
    }

    public function store(CreateFranchiseRequest $request): JsonResponse
    {
        $franchise = Franchise::create([
            ...$request->safe()->except('service_pincodes'),
            'slug' => $this->uniqueSlug(Franchise::class, $request->validated('name')),
            'status' => 'active',
        ]);

        if ($request->has('service_pincodes')) {
            $franchise->syncServicePincodes($request->validated('service_pincodes', []));
        }

        return response()->json(['franchise' => $franchise->load('servicePincodes')], 201);
    }

    public function show(Franchise $franchise): JsonResponse
    {
        return response()->json(['franchise' => $franchise->load('servicePincodes')]);
    }

    public function update(UpdateFranchiseRequest $request, Franchise $franchise): JsonResponse
    {
        $franchise->update($request->safe()->except('service_pincodes'));

        if ($request->has('service_pincodes')) {
            $franchise->syncServicePincodes($request->validated('service_pincodes', []));
        }

        return response()->json(['franchise' => $franchise->fresh('servicePincodes')]);
    }

    public function updateBankDetails(UpdateFranchiseBankDetailsRequest $request, Franchise $franchise): JsonResponse
    {
        $franchise->update($request->validated());

        return response()->json(['franchise' => $franchise->fresh()]);
    }
}

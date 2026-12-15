<?php

namespace App\Http\Controllers\Api\Franchise;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Read-only here - suppliers are onboarded centrally, see Api\Admin\SupplierController. */
class SupplierController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        // Super suppliers are the head office's own - franchises order from the regular ones.
        return SupplierResource::collection(Supplier::where('is_active', true)->where('is_super', false)->orderBy('name')->get());
    }
}

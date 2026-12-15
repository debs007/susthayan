<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Http\Controllers\Controller;
use App\Support\DateRange;
use App\Models\FranchiseSettlement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettlementController extends Controller
{
    public function index(Request $request): View
    {
        $settlements = DateRange::applyOverlap(FranchiseSettlement::query(), $request, 'period_start', 'period_end')
            ->where('franchise_id', $request->user()->franchise_id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('period_start')
            ->paginate(20)
            ->withQueryString();

        return view('franchise.settlements.index', compact('settlements'));
    }
}

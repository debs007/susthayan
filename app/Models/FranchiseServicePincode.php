<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FranchiseServicePincode extends Model
{
    protected $fillable = ['franchise_id', 'pincode'];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }
}

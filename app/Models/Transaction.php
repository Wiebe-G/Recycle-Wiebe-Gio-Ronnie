<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * De sender betaalt de Recy's (koper), de receiver krijgt ze (verkoper).
 */
#[Fillable(['sender_id', 'receiver_id', 'price', 'listing_id'])]
class Transaction extends Model
{
    protected $table = 'transaction';

    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}

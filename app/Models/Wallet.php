<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eén boeking op het saldo van een gebruiker. Het saldo is de som van alle boekingen.
 */
#[Fillable(['user_id', 'amount'])]
class Wallet extends Model
{
    protected $table = 'wallet';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

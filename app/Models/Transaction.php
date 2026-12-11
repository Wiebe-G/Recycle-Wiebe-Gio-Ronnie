<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sender_id', 'receiver_id', 'price', 'listing_id'])]
class Transaction extends Model
{
    protected $table = 'transaction';

    /**
     * Na elke transactie wordt het saldo van beide klanten automatisch bijgewerkt.
     */
    protected static function booted(): void
    {
        static::created(function (Transaction $transaction) {
            // wallet.amount is een integer, dus hele Recy's.
            $amount = (int) round($transaction->price);

            Wallet::create(['user_id' => $transaction->sender_id, 'amount' => -$amount]);
            Wallet::create(['user_id' => $transaction->receiver_id, 'amount' => $amount]);
        });
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}

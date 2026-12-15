<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBidRequest;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BidController extends Controller
{
    public function store(StoreBidRequest $request, Listing $listing): RedirectResponse
    {
        $listing->bids()->create([
            'bidder_id' => $request->user()->id,
            'price' => $request->validated('price'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je bod is geplaatst.']);

        return to_route('listings.show', $listing);
    }

    public function accept(Request $request, Listing $listing, Bid $bid): RedirectResponse
    {
        abort_unless($listing->owner_id === $request->user()->id, 403, 'Dit is niet jouw artikel.');

        DB::transaction(function () use ($listing, $bid) {
            // Eerst vastzetten, zodat twee verkopen tegelijk niet hetzelfde saldo gebruiken.
            $listing = Listing::lockForUpdate()->findOrFail($listing->id);
            $bidder = User::lockForUpdate()->findOrFail($bid->bidder_id);

            if ($listing->isSold()) {
                throw ValidationException::withMessages(['bid' => 'Dit artikel is al verkocht.']);
            }

            if ($bidder->balance() < $bid->price) {
                throw ValidationException::withMessages(['bid' => 'De bieder heeft niet genoeg saldo meer.']);
            }

            // Het Transaction model past zelf het saldo van koper en verkoper aan.
            Transaction::create([
                'sender_id' => $bidder->id,
                'receiver_id' => $listing->owner_id,
                'price' => $bid->price,
                'listing_id' => $listing->id,
            ]);
        }, attempts: 5);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je artikel is verkocht.']);

        return to_route('listings.show', $listing);
    }
}

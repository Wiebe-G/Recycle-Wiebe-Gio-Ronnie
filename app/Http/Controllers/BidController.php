<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBidRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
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
}

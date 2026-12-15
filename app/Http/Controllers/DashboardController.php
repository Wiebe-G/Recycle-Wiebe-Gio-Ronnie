<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $userId = $request->user()->id;

        $myListingIds = Listing::where('owner_id', $userId)->pluck('id');

        return Inertia::render('dashboard', [
            'stats' => [
                'balance' => $request->user()->balance(),
                'listings' => $myListingIds->count(),
                'bidsOnMyListings' => DB::table('bid')->whereIn('listing_id', $myListingIds)->count(),
                'transactions' => DB::table('transaction')
                    ->where(fn ($query) => $query->where('sender_id', $userId)->orWhere('receiver_id', $userId))
                    ->count(),
            ],
            'latestListings' => Listing::with(['owner:id,name', 'images'])
                ->withExists('transactions')
                ->where('owner_id', '!=', $userId)
                ->latest()
                ->limit(4)
                ->get()
                ->map(fn (Listing $listing) => [
                    'id' => $listing->id,
                    'name' => $listing->name,
                    'price' => $listing->price,
                    'owner' => $listing->owner->name,
                    'photo' => $listing->images->first()
                        ? Storage::url($listing->images->first()->url)
                        : null,
                    'isSold' => (bool) $listing->getAttribute('transactions_exists'),
                ]),
        ]);
    }
}

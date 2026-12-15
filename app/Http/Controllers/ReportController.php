<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        $userId = $request->user()->id;

        abort_if($listing->owner_id === $userId, 403, 'Je kunt je eigen artikel niet melden.');

        // Eén melding per klant per artikel.
        Report::firstOrCreate(['listing_id' => $listing->id, 'user_id' => $userId]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bedankt, je melding is opgeslagen.']);

        return to_route('listings.show', $listing);
    }
}

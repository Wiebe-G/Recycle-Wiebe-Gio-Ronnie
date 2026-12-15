<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        $userId = $request->user()->id;

        abort_if($listing->owner_id === $userId, 403, 'Je kunt je eigen artikel niet melden.');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Vul een reden in.',
            'reason.string' => 'Vul een geldige reden in.',
            'reason.max' => 'De reden mag maximaal 255 tekens zijn.',
        ]);

        // Eén melding per klant per artikel, ook als er twee keer tegelijk geklikt wordt.
        Cache::lock("report-{$listing->id}-{$userId}", 10)->block(10, fn () => Report::firstOrCreate(
            ['listing_id' => $listing->id, 'user_id' => $userId],
            ['reason' => $validated['reason']],
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bedankt, je melding is opgeslagen.']);

        return to_route('listings.show', $listing);
    }
}

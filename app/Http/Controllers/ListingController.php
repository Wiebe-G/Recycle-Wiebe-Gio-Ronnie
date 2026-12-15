<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('welcome', [
            'listings' => $this->listingsForPage(6),
        ]);
    }

    public function index(): Response
    {
        return Inertia::render('listings/index', ['listings' => $this->listingsForPage()]);
    }

    public function create(): Response
    {
        return Inertia::render('listings/create');
    }

    public function show(Request $request, Listing $listing): Response
    {
        $userId = $request->user()->id;
        $photo = $listing->images->first();

        return Inertia::render('listings/show', [
            'listing' => [
                'id' => $listing->id,
                'name' => $listing->name,
                'description' => $listing->description,
                'price' => $listing->price,
                'owner' => $listing->owner->name,
                'photo' => $photo ? Storage::url($photo->url) : null,
                'isOwn' => $listing->owner_id === $userId,
                'isSold' => $listing->isSold(),
                'isReported' => Report::where('listing_id', $listing->id)->where('user_id', $userId)->exists(),
            ],
            'bids' => $listing->bids()
                ->with('bidder:id,name')
                ->orderByDesc('price')
                ->get()
                ->map(fn (Bid $bid) => [
                    'id' => $bid->id,
                    'bidder' => $bid->bidder_id === $userId ? 'Jij' : $bid->bidder->name,
                    'price' => $bid->price,
                    'date' => $bid->created_at?->toISOString(),
                ]),
        ]);
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $path = $request->file('photo')->store('listings', 'public');

        DB::transaction(function () use ($request, $path) {
            $listing = $request->user()->listings()->create([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'price' => $request->validated('price'),
                'quantity' => 1,
            ]);

            $listing->images()->create(['url' => $path]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je artikel is geplaatst.']);

        return to_route('listings.index');
    }

    public function edit(Request $request, Listing $listing): Response
    {
        $this->ensureCanManage($request, $listing);
        $photo = $listing->images->first();

        return Inertia::render('listings/edit', [
            'listing' => [
                'id' => $listing->id,
                'name' => $listing->name,
                'description' => $listing->description,
                'price' => $listing->price,
                'photo' => $photo ? Storage::url($photo->url) : null,
            ],
        ]);
    }

    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        $this->ensureCanManage($request, $listing);

        $listing->update($request->safe()->only(['name', 'description', 'price']));

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('listings', 'public');
            Storage::disk('public')->delete($listing->images->pluck('url')->all());
            $listing->images()->delete();
            $listing->images()->create(['url' => $path]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je artikel is aangepast.']);

        return to_route('listings.show', $listing);
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $this->ensureCanManage($request, $listing);
        $photos = $listing->images->pluck('url')->all();

        // Eerst alles wat naar het artikel verwijst, anders klaagt de database.
        DB::transaction(function () use ($listing) {
            $listing->bids()->delete();
            $listing->images()->delete();
            DB::table('report')->where('listing_id', $listing->id)->delete();
            $listing->delete();
        });

        Storage::disk('public')->delete($photos);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je artikel is verwijderd.']);

        return to_route('listings.index');
    }

    /**
     * Alleen de eigenaar mag aanpassen of verwijderen, en alleen als het niet verkocht is.
     */
    private function ensureCanManage(Request $request, Listing $listing): void
    {
        abort_unless($listing->owner_id === $request->user()->id, 403, 'Dit is niet jouw artikel.');
        abort_if($listing->isSold(), 403, 'Een verkocht artikel kun je niet meer aanpassen.');
    }

    /**
     * Artikelen in het formaat dat de pagina's nodig hebben.
     *
     * @return Collection<int, array{id: int, name: string, description: string, price: float, owner: string, photo: string|null, isSold: bool}>
     */
    private function listingsForPage(?int $limit = null): Collection
    {
        return Listing::with(['owner:id,name', 'images'])
            ->withExists('transactions')
            ->latest()
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn (Listing $listing) => [
                'id' => $listing->id,
                'name' => $listing->name,
                'description' => $listing->description,
                'price' => $listing->price,
                'owner' => $listing->owner->name,
                'photo' => $listing->images->first()
                    ? Storage::url($listing->images->first()->url)
                    : null,
                'isSold' => (bool) $listing->getAttribute('transactions_exists'),
            ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('welcome', [
            'listings' => $this->listingsForPage(Listing::latest()->limit(6)),
        ]);
    }

    public function index(Request $request): Response
    {
        // Foute filters in de URL worden gewoon overgeslagen.
        $valid = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'min' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'sort' => ['nullable', 'string', 'in:newest,oldest,price_asc,price_desc,name_asc,name_desc'],
            'hide_own' => ['nullable', 'boolean'],
        ])->valid();

        $filters = [
            'q' => $valid['q'] ?? '',
            'min' => $valid['min'] ?? '',
            'max' => $valid['max'] ?? '',
            'sort' => $valid['sort'] ?? 'newest',
            'hide_own' => (bool) ($valid['hide_own'] ?? false),
        ];

        [$column, $direction] = match ($filters['sort']) {
            'oldest' => ['created_at', 'asc'],
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            default => ['created_at', 'desc'],
        };

        // % en _ zijn jokers in LIKE, met een ! ervoor zijn het gewone tekens.
        $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';

        $query = Listing::query()
            ->when($filters['q'] !== '', fn ($query) => $query->whereRaw("(name like ? escape '!' or description like ? escape '!')", [$search, $search]))
            ->when($filters['min'] !== '', fn ($query) => $query->where('price', '>=', (float) $filters['min']))
            ->when($filters['max'] !== '', fn ($query) => $query->where('price', '<=', (float) $filters['max']))
            ->when($filters['hide_own'], fn ($query) => $query->where('owner_id', '!=', $request->user()->id))
            ->orderBy($column, $direction)
            ->orderByDesc('id');

        return Inertia::render('listings/index', [
            'listings' => $this->listingsForPage($query),
            'filters' => $filters,
        ]);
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
     * @param  Builder<Listing>  $query
     * @return Collection<int, array{id: int, name: string, description: string, price: float, owner: string, photo: string|null, isSold: bool}>
     */
    private function listingsForPage(Builder $query): Collection
    {
        return $query->with(['owner:id,name', 'images'])
            ->withExists('transactions')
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

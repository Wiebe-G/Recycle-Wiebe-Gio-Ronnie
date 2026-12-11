<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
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

    /**
     * Artikelen in het formaat dat de pagina's nodig hebben.
     *
     * @return Collection<int, array{id: int, name: string, description: string, price: float, owner: string, photo: string|null}>
     */
    private function listingsForPage(?int $limit = null): Collection
    {
        return Listing::with(['owner:id,name', 'images'])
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
            ]);
    }
}

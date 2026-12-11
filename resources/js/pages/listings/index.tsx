import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/listings';

type Listing = {
    id: number;
    name: string;
    description: string;
    price: number;
    owner: string;
    photo: string | null;
};

export default function Listings({ listings }: { listings: Listing[] }) {
    return (
        <>
            <Head title="Ruilplaats" />

            <div className="space-y-4 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-semibold">Ruilplaats</h1>
                    <Button asChild>
                        <Link href={create()}>Artikel aanbieden</Link>
                    </Button>
                </div>

                {listings.length === 0 && (
                    <p className="text-muted-foreground">Er zijn nog geen artikelen.</p>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {listings.map((listing) => (
                        <div key={listing.id} className="overflow-hidden rounded-xl border">
                            {listing.photo && (
                                <img
                                    src={listing.photo}
                                    alt={listing.name}
                                    className="aspect-square w-full object-cover"
                                />
                            )}
                            <div className="space-y-1 p-4">
                                <h2 className="font-semibold">{listing.name}</h2>
                                <p className="text-sm text-muted-foreground">
                                    Door {listing.owner}
                                </p>
                                <p className="font-medium">
                                    {Number(listing.price).toFixed(2)} Recy's
                                </p>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

Listings.layout = {
    breadcrumbs: [{ title: 'Ruilplaats', href: index() }],
};

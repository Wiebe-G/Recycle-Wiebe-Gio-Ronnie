import { Head, Link, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from '@/components/ui/select';
import { formatPrice, greenButton } from '@/lib/utils';
import { create, index, show } from '@/routes/listings';

type Listing = {
	id: number;
	name: string;
	description: string;
	price: number;
	owner: string;
	photo: string | null;
	isSold: boolean;
};

type Filters = {
	q: string;
	min: string;
	max: string;
	sort: string;
	hide_own: boolean;
};

const noFilters: Filters = {
	q: '',
	min: '',
	max: '',
	sort: 'newest',
	hide_own: false,
};

const sortOptions: Record<string, string> = {
	newest: 'Nieuwste eerst',
	oldest: 'Oudste eerst',
	price_asc: 'Prijs laag naar hoog',
	price_desc: 'Prijs hoog naar laag',
	name_asc: 'Naam A-Z',
	name_desc: 'Naam Z-A',
};

// Alleen ingevulde filters komen in de URL.
function toQuery(filters: Filters) {
	const query: Record<string, string> = {};

	if (filters.q) query.q = filters.q;
	if (filters.min) query.min = filters.min;
	if (filters.max) query.max = filters.max;
	if (filters.sort !== 'newest') query.sort = filters.sort;
	if (filters.hide_own) query.hide_own = '1';

	return query;
}

export default function Listings({
	listings,
	filters: initial,
}: {
	listings: Listing[];
	filters: Filters;
}) {
	const [filters, setFilters] = useState(initial);
	const timer = useRef<number | undefined>(undefined);

	useEffect(() => () => window.clearTimeout(timer.current), []);

	// Bij typen wachten we even, zodat niet elke letter een request geeft.
	function change(changes: Partial<Filters>, delay = 0) {
		const next = { ...filters, ...changes };
		setFilters(next);
		window.clearTimeout(timer.current);
		timer.current = window.setTimeout(() => {
			router.get(index().url, toQuery(next), {
				preserveState: true,
				preserveScroll: true,
				replace: true,
			});
		}, delay);
	}

	const active: { label: string; clear: Partial<Filters> }[] = [];

	if (filters.q)
		active.push({ label: `Zoekt op: ${filters.q}`, clear: { q: '' } });
	if (filters.min)
		active.push({
			label: `Vanaf ${filters.min} Recy's`,
			clear: { min: '' },
		});
	if (filters.max)
		active.push({ label: `Tot ${filters.max} Recy's`, clear: { max: '' } });
	if (filters.hide_own)
		active.push({
			label: 'Zonder eigen artikelen',
			clear: { hide_own: false },
		});

	return (
		<>
			<Head title="Ruilplaats" />

			<div className="space-y-4 p-4">
				<div className="flex items-center justify-between">
					<h1 className="text-2xl font-semibold">Ruilplaats</h1>
					<Button asChild className={greenButton}>
						<Link href={create()}>Artikel aanbieden</Link>
					</Button>
				</div>

				<section className="space-y-4 rounded-xl border bg-card p-4">
					<div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
						<div className="grid gap-2 sm:col-span-2">
							<Label htmlFor="q">Zoeken</Label>
							<Input
								id="q"
								type="search"
								maxLength={100}
								placeholder="Bijvoorbeeld fiets"
								value={filters.q}
								onChange={(event) =>
									change({ q: event.target.value }, 300)
								}
							/>
						</div>
						<div className="grid gap-2">
							<Label htmlFor="min">Minimale prijs</Label>
							<Input
								id="min"
								type="number"
								min="0"
								value={filters.min}
								onChange={(event) =>
									change({ min: event.target.value }, 300)
								}
							/>
						</div>
						<div className="grid gap-2">
							<Label htmlFor="max">Maximale prijs</Label>
							<Input
								id="max"
								type="number"
								min="0"
								value={filters.max}
								onChange={(event) =>
									change({ max: event.target.value }, 300)
								}
							/>
						</div>
						<div className="grid gap-2">
							<Label htmlFor="sort">Sorteren</Label>
							<Select
								value={filters.sort}
								onValueChange={(sort) => change({ sort })}
							>
								<SelectTrigger id="sort">
									<SelectValue />
								</SelectTrigger>
								<SelectContent>
									{Object.entries(sortOptions).map(
										([value, label]) => (
											<SelectItem
												key={value}
												value={value}
											>
												{label}
											</SelectItem>
										),
									)}
								</SelectContent>
							</Select>
						</div>
					</div>

					<div className="flex flex-wrap items-center gap-3">
						<div className="flex items-center gap-2">
							<Checkbox
								id="hide_own"
								checked={filters.hide_own}
								onCheckedChange={(checked) =>
									change({ hide_own: checked === true })
								}
							/>
							<Label htmlFor="hide_own">
								Verberg mijn eigen artikelen
							</Label>
						</div>

						{active.map((filter) => (
							<Badge
								key={filter.label}
								variant="secondary"
								asChild
							>
								<button
									type="button"
									aria-label={`Filter weghalen: ${filter.label}`}
									onClick={() => change(filter.clear)}
								>
									{filter.label}
									<X />
								</button>
							</Badge>
						))}

						{active.length > 0 && (
							<Button
								variant="ghost"
								size="sm"
								onClick={() => change(noFilters)}
							>
								Wis filters
							</Button>
						)}
					</div>
				</section>

				<p className="text-sm text-muted-foreground" aria-live="polite">
					{listings.length === 1
						? '1 artikel'
						: `${listings.length} artikelen`}
				</p>

				{listings.length === 0 && (
					<p className="rounded-xl border border-dashed p-6 text-center text-muted-foreground">
						{active.length > 0
							? 'Geen artikelen gevonden met deze filters.'
							: 'Er zijn nog geen artikelen.'}
					</p>
				)}

				<div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
					{listings.map((listing) => (
						<Link
							href={show(listing.id)}
							key={listing.id}
							className="overflow-hidden rounded-xl border"
						>
							{listing.photo && (
								<img
									src={listing.photo}
									alt={listing.name}
									className="aspect-square w-full object-cover"
								/>
							)}
							<div className="space-y-1 p-4">
								<div className="flex items-center justify-between gap-2">
									<h2 className="font-semibold">
										{listing.name}
									</h2>
									{listing.isSold && (
										<Badge variant="secondary">
											Verkocht
										</Badge>
									)}
								</div>
								<p className="text-sm text-muted-foreground">
									Door {listing.owner}
								</p>
								<p className="font-medium">
									{formatPrice(listing.price)} Recy's
								</p>
							</div>
						</Link>
					))}
				</div>
			</div>
		</>
	);
}

Listings.layout = {
	breadcrumbs: [{ title: 'Ruilplaats', href: index() }],
};

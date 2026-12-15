import { Form, Head, Link, usePage } from '@inertiajs/react';
import BidController from '@/actions/App/Http/Controllers/BidController';
import ListingController from '@/actions/App/Http/Controllers/ListingController';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatPrice, greenButton } from '@/lib/utils';
import { edit, index } from '@/routes/listings';

type Listing = {
	id: number;
	name: string;
	description: string;
	price: number;
	owner: string;
	photo: string | null;
	isOwn: boolean;
	isSold: boolean;
	isReported: boolean;
};

type Bid = {
	id: number;
	bidder: string;
	price: number;
	date: string | null;
};

export default function ShowListing({
	listing,
	bids,
}: {
	listing: Listing;
	bids: Bid[];
}) {
	const { auth } = usePage().props;

	return (
		<>
			<Head title={listing.name} />

			<div className="space-y-8 p-4">
				<div className="grid gap-6 md:grid-cols-2">
					{listing.photo && (
						<img
							src={listing.photo}
							alt={listing.name}
							className="aspect-square w-full max-w-md rounded-xl border object-cover"
						/>
					)}

					<div className="space-y-4">
						<div>
							<h1 className="text-2xl font-semibold">
								{listing.name}
							</h1>
							<p className="text-sm text-muted-foreground">
								Aangeboden door {listing.owner}
							</p>
						</div>
						<p className="font-medium text-[#2E7D32] dark:text-[#66BB6A]">
							Vraagprijs: {formatPrice(listing.price)} Recy's
						</p>
						<p className="whitespace-pre-line">
							{listing.description}
						</p>

						{listing.isSold && (
							<p className="font-medium">
								Dit artikel is al verkocht.
							</p>
						)}

						{listing.isOwn && !listing.isSold && (
							<div className="flex flex-wrap items-center gap-3">
								<p className="w-full text-muted-foreground">
									Dit is je eigen artikel.
								</p>
								<Button asChild variant="outline">
									<Link href={edit(listing.id)}>
										Aanpassen
									</Link>
								</Button>
								<Form
									{...ListingController.destroy.form(
										listing.id,
									)}
									onBefore={() =>
										confirm(
											'Weet je zeker dat je dit artikel wilt verwijderen?',
										)
									}
								>
									{({ processing }) => (
										<Button
											variant="destructive"
											disabled={processing}
										>
											Verwijderen
										</Button>
									)}
								</Form>
							</div>
						)}

						{!listing.isOwn && !listing.isSold && (
							<Form
								{...BidController.store.form(listing.id)}
								options={{ preserveScroll: true }}
								resetOnSuccess
								className="space-y-3 rounded-xl border p-4"
							>
								{({ processing, errors }) => (
									<>
										<Label htmlFor="price">
											Jouw bod (hele Recy's)
										</Label>
										<Input
											id="price"
											name="price"
											type="number"
											min="1"
											step="1"
											required
										/>
										<InputError message={errors.price} />
										{auth.balance !== null && (
											<p className="text-sm text-muted-foreground">
												Je saldo is {auth.balance}{' '}
												Recy's.
											</p>
										)}
										<Button
											className={greenButton}
											disabled={processing}
										>
											Bod plaatsen
										</Button>
									</>
								)}
							</Form>
						)}
					</div>
				</div>

				<section className="space-y-3">
					<h2 className="text-xl font-semibold">Biedingen</h2>
					{bids.length === 0 ? (
						<p className="text-muted-foreground">
							Er zijn nog geen biedingen.
						</p>
					) : (
						<ul className="divide-y rounded-xl border">
							{bids.map((bid) => (
								<li
									key={bid.id}
									className="flex flex-wrap items-center gap-4 p-4"
								>
									<span className="min-w-32 flex-1 font-medium">
										{bid.bidder}
									</span>
									<span>{formatPrice(bid.price)} Recy's</span>
									<span className="text-sm text-muted-foreground">
										{bid.date && formatDate(bid.date)}
									</span>
									{listing.isOwn && !listing.isSold && (
										<Form
											{...BidController.accept.form([
												listing.id,
												bid.id,
											])}
											options={{ preserveScroll: true }}
											onBefore={() =>
												confirm(
													`Bod van ${bid.bidder} accepteren? Dit kun je niet terugdraaien.`,
												)
											}
										>
											{({ processing, errors }) => (
												<>
													<Button
														size="sm"
														className={greenButton}
														disabled={processing}
													>
														Bod accepteren
													</Button>
													<InputError
														message={errors.bid}
													/>
												</>
											)}
										</Form>
									)}
								</li>
							))}
						</ul>
					)}
				</section>

				{!listing.isOwn &&
					(listing.isReported ? (
						<p className="text-sm text-muted-foreground">
							Je hebt dit artikel gemeld.
						</p>
					) : (
						<Form
							{...ReportController.store.form(listing.id)}
							options={{ preserveScroll: true }}
							className="max-w-md space-y-3"
						>
							{({ processing, errors }) => (
								<>
									<Label htmlFor="reason">
										Artikel melden
									</Label>
									<Input
										id="reason"
										name="reason"
										maxLength={255}
										placeholder="Waarom is dit artikel ongepast?"
										required
									/>
									<InputError message={errors.reason} />
									<Button
										variant="outline"
										size="sm"
										disabled={processing}
									>
										Melding versturen
									</Button>
								</>
							)}
						</Form>
					))}
			</div>
		</>
	);
}

ShowListing.layout = {
	breadcrumbs: [{ title: 'Ruilplaats', href: index() }],
};

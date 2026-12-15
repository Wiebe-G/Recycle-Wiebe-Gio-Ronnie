import { Head, Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
	ArrowLeftRight,
	Coins,
	Gavel,
	Package,
	Plus,
	Store,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { formatPrice } from '@/lib/utils';
import { dashboard } from '@/routes';
import { create, index, show } from '@/routes/listings';
import type { Auth } from '@/types';

type Stats = {
	balance: number;
	listings: number;
	bidsOnMyListings: number;
	transactions: number;
};

type Listing = {
	id: number;
	name: string;
	price: number;
	owner: string;
	photo: string | null;
	isSold: boolean;
};

function StatCard({
	title,
	value,
	icon: Icon,
}: {
	title: string;
	value: string | number;
	icon: LucideIcon;
}) {
	return (
		<div className="flex items-center gap-4 rounded-xl border bg-card p-5">
			<div className="flex size-12 items-center justify-center rounded-lg bg-[#2E7D32]/10 text-[#2E7D32] dark:bg-[#66BB6A]/15 dark:text-[#66BB6A]">
				<Icon className="size-6" />
			</div>
			<div>
				<p className="text-sm text-muted-foreground">{title}</p>
				<p className="text-2xl font-bold">{value}</p>
			</div>
		</div>
	);
}

export default function Dashboard({
	stats,
	latestListings,
}: {
	stats: Stats;
	latestListings: Listing[];
}) {
	const { auth } = usePage<{ auth: Auth }>().props;

	return (
		<>
			<Head title="Dashboard" />

			<div className="flex flex-1 flex-col gap-6 p-4">
				<section className="rounded-xl bg-[#2E7D32] p-6 text-white">
					<h1 className="text-2xl font-bold">
						Hoi {auth.user.name}!
					</h1>
					<p className="mt-1 text-white/80">
						Wat ga je vandaag ruilen? Bied iets aan of kijk wat
						anderen hebben.
					</p>
					<div className="mt-4 flex flex-wrap gap-3">
						<Link
							href={create()}
							className="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 font-medium text-[#2E7D32] hover:bg-white/90"
						>
							<Plus className="size-4" />
							Artikel aanbieden
						</Link>
						<Link
							href={index()}
							className="inline-flex items-center gap-2 rounded-lg border border-white/40 px-4 py-2 font-medium hover:bg-white/10"
						>
							<Store className="size-4" />
							Naar de ruilplaats
						</Link>
					</div>
				</section>

				<section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
					<StatCard
						title="Mijn saldo"
						value={`${stats.balance} Recy's`}
						icon={Coins}
					/>
					<StatCard
						title="Mijn artikelen"
						value={stats.listings}
						icon={Package}
					/>
					<StatCard
						title="Biedingen op mijn artikelen"
						value={stats.bidsOnMyListings}
						icon={Gavel}
					/>
					<StatCard
						title="Transacties"
						value={stats.transactions}
						icon={ArrowLeftRight}
					/>
				</section>

				<section className="space-y-4">
					<div className="flex items-center justify-between">
						<h2 className="text-xl font-semibold">
							Nieuw in de ruilplaats
						</h2>
						<Link
							href={index()}
							className="text-sm font-medium text-[#2E7D32] hover:underline dark:text-[#66BB6A]"
						>
							Alles bekijken
						</Link>
					</div>

					{latestListings.length === 0 ? (
						<p className="rounded-xl border border-dashed p-6 text-center text-muted-foreground">
							Er zijn nog geen artikelen van anderen.
						</p>
					) : (
						<div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
							{latestListings.map((listing) => (
								<Link
									href={show(listing.id)}
									key={listing.id}
									className="overflow-hidden rounded-xl border bg-card"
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
											<h3 className="font-semibold">
												{listing.name}
											</h3>
											{listing.isSold && (
												<Badge variant="secondary">
													Verkocht
												</Badge>
											)}
										</div>
										<p className="text-sm text-muted-foreground">
											Door {listing.owner}
										</p>
										<p className="font-medium text-[#2E7D32] dark:text-[#66BB6A]">
											{formatPrice(listing.price)} Recy's
										</p>
									</div>
								</Link>
							))}
						</div>
					)}
				</section>
			</div>
		</>
	);
}

Dashboard.layout = {
	breadcrumbs: [
		{
			title: 'Dashboard',
			href: dashboard(),
		},
	],
};

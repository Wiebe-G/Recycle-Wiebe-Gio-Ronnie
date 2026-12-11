import { Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { formatDate } from '@/lib/utils';
import { index } from '@/routes/transactions';

type Transaction = {
	id: number;
	listing: string;
	price: number;
	date: string | null;
	type: 'aankoop' | 'verkoop';
};

export default function Transactions({
	transactions,
}: {
	transactions: Transaction[];
}) {
	return (
		<>
			<Head title="Transacties" />

			<div className="space-y-4 p-4">
				<h1 className="text-2xl font-semibold">Transacties</h1>

				{transactions.length === 0 ? (
					<p className="text-muted-foreground">
						Nog geen transacties.
					</p>
				) : (
					<div className="overflow-x-auto rounded-xl border">
						<table className="w-full text-left text-sm">
							<thead className="border-b bg-muted/50">
								<tr>
									<th className="p-4">Artikel</th>
									<th className="p-4">Type</th>
									<th className="p-4">Bedrag</th>
									<th className="p-4">Datum</th>
								</tr>
							</thead>
							<tbody className="divide-y">
								{transactions.map((transaction) => (
									<tr key={transaction.id}>
										<td className="p-4 font-medium">
											{transaction.listing}
										</td>
										<td className="p-4">
											<Badge
												variant={
													transaction.type ===
													'verkoop'
														? 'default'
														: 'secondary'
												}
											>
												{transaction.type === 'verkoop'
													? 'Verkoop'
													: 'Aankoop'}
											</Badge>
										</td>
										<td className="p-4">
											{transaction.type === 'verkoop'
												? '+'
												: '-'}
											{Number(transaction.price).toFixed(
												2,
											)}{' '}
											Recy's
										</td>
										<td className="p-4">
											{transaction.date &&
												formatDate(transaction.date)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				)}
			</div>
		</>
	);
}

Transactions.layout = {
	breadcrumbs: [{ title: 'Transacties', href: index() }],
};

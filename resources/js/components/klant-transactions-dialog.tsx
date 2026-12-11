import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { transactions as transactionsRoute } from '@/routes/medewerker/balances';

export type Transaction = {
    id: number;
    type: 'gekocht' | 'verkocht';
    amount: number;
    listing: string | null;
    otherParty: string | null;
    date: string | null;
    day?: string | null;
};

type Props = {
    klant: { id: number; name: string; balance: number } | null;
    onClose: () => void;
};

export function KlantTransactionsDialog({ klant, onClose }: Props) {
    const [transactions, setTransactions] = useState<Transaction[] | null>(null);
    const [error, setError] = useState(false);
    const [search, setSearch] = useState('');
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');

    // De transacties pas ophalen als de popup voor een klant opengaat.
    useEffect(() => {
        if (!klant) {
            return;
        }

        const controller = new AbortController();
        setTransactions(null);
        setError(false);
        setSearch('');
        setFrom('');
        setTo('');

        fetch(transactionsRoute.url(klant.id), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error();
                }

                return response.json();
            })
            .then((data: { transactions: Transaction[] }) => setTransactions(data.transactions))
            .catch(() => !controller.signal.aborted && setError(true));

        return () => controller.abort();
    }, [klant]);

    const term = search.trim().toLowerCase();
    // 'YYYY-MM-DD' strings kun je gewoon als tekst vergelijken.
    const filtered = (transactions ?? []).filter((t) => {
        const text = [`#${t.id}`, t.type, t.listing, t.otherParty, t.date, String(t.amount)]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

        return (
            text.includes(term) &&
            (!from || (t.day ?? '') >= from) &&
            (!to || (t.day ?? '') <= to)
        );
    });
    const total = filtered.reduce((sum, t) => sum + t.amount, 0);
    const isFiltering = term !== '' || from !== '' || to !== '';

    return (
        <Dialog open={klant !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Transacties van {klant?.name}</DialogTitle>
                    <DialogDescription>
                        Huidig saldo: {klant?.balance} Recy's. Nieuwste transactie bovenaan.
                    </DialogDescription>
                </DialogHeader>

                <div className="flex flex-wrap items-end gap-3">
                    <div className="grid min-w-48 flex-1 gap-1.5">
                        <Label htmlFor="transaction-search">Zoeken</Label>
                        <Input
                            id="transaction-search"
                            type="search"
                            placeholder="Artikel, klant, nummer..."
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="transaction-from">Van</Label>
                        <Input
                            id="transaction-from"
                            type="date"
                            value={from}
                            max={to || undefined}
                            onChange={(event) => setFrom(event.target.value)}
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="transaction-to">Tot en met</Label>
                        <Input
                            id="transaction-to"
                            type="date"
                            value={to}
                            min={from || undefined}
                            onChange={(event) => setTo(event.target.value)}
                        />
                    </div>
                    {isFiltering && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setSearch('');
                                setFrom('');
                                setTo('');
                            }}
                        >
                            Wissen
                        </Button>
                    )}
                </div>

                <div className="max-h-[50vh] overflow-y-auto rounded-lg border">
                    {error && (
                        <p className="p-4 text-center text-red-600">
                            De transacties konden niet geladen worden.
                        </p>
                    )}

                    {!error && transactions === null && (
                        <div className="flex justify-center p-6">
                            <Spinner />
                        </div>
                    )}

                    {transactions?.length === 0 && (
                        <p className="p-4 text-center text-muted-foreground">
                            Deze klant heeft nog geen transacties.
                        </p>
                    )}

                    {transactions && transactions.length > 0 && filtered.length === 0 && (
                        <p className="p-4 text-center text-muted-foreground">
                            Geen transacties gevonden met deze filters.
                        </p>
                    )}

                    {filtered.length > 0 && (
                        <table className="w-full text-sm">
                            <thead className="sticky top-0 bg-muted text-left">
                                <tr>
                                    <th className="px-3 py-2 font-medium">#</th>
                                    <th className="px-3 py-2 font-medium">Datum</th>
                                    <th className="px-3 py-2 font-medium">Omschrijving</th>
                                    <th className="px-3 py-2 text-right font-medium">Bedrag</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.map((t) => (
                                    <tr key={t.id} className="border-t">
                                        <td className="px-3 py-2 text-muted-foreground">{t.id}</td>
                                        <td className="px-3 py-2 whitespace-nowrap">{t.date}</td>
                                        <td className="px-3 py-2">
                                            {t.type === 'gekocht' ? 'Gekocht' : 'Verkocht'}
                                            {t.listing && <> "{t.listing}"</>}
                                            {t.otherParty && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    {t.type === 'gekocht' ? 'van' : 'aan'}{' '}
                                                    {t.otherParty}
                                                </span>
                                            )}
                                        </td>
                                        <td
                                            className={`px-3 py-2 text-right font-medium whitespace-nowrap tabular-nums ${
                                                t.amount < 0 ? 'text-red-600' : 'text-green-600'
                                            }`}
                                        >
                                            {t.amount > 0 ? '+' : ''}
                                            {t.amount} Recy's
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {transactions && transactions.length > 0 && (
                    <p className="text-right text-sm text-muted-foreground">
                        {filtered.length} van {transactions.length} transacties · totaal{' '}
                        <span
                            className={`font-medium tabular-nums ${
                                total < 0 ? 'text-red-600' : 'text-green-600'
                            }`}
                        >
                            {total > 0 ? '+' : ''}
                            {total} Recy's
                        </span>
                    </p>
                )}
            </DialogContent>
        </Dialog>
    );
}

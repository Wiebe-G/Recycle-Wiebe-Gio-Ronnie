import { Head, usePoll } from '@inertiajs/react';
import { useState } from 'react';
import { KlantTransactionsDialog } from '@/components/klant-transactions-dialog';
import type { Transaction } from '@/components/klant-transactions-dialog';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { balances } from '@/routes/medewerker';

type Klant = {
    id: number;
    name: string;
    email: string;
    balance: number;
    lastTransaction: Transaction | null;
};

// Alle tekst waarop je kunt zoeken: klant én zijn laatste transactie.
function searchText(klant: Klant): string {
    const t = klant.lastTransaction;

    return [
        klant.name,
        klant.email,
        t && `#${t.id}`,
        t?.type,
        t?.listing,
        t?.otherParty,
        t?.date,
    ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();
}

export default function KlantBalans({ klanten }: { klanten: Klant[] }) {
    const [search, setSearch] = useState('');
    const [onlyWithTransaction, setOnlyWithTransaction] = useState(false);
    const [selected, setSelected] = useState<Klant | null>(null);

    // Elke 10 seconden opnieuw ophalen, zodat het saldo na een transactie vanzelf klopt.
    usePoll(10000, { only: ['klanten'] });

    const term = search.trim().toLowerCase();
    const filtered = klanten.filter(
        (klant) =>
            (!onlyWithTransaction || klant.lastTransaction) &&
            searchText(klant).includes(term),
    );

    return (
        <>
            <Head title="Klantbalans" />

            <div className="space-y-4 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">Klantbalans</h1>
                        <p className="text-sm text-muted-foreground">
                            Het actuele saldo en de laatste transactie van elke klant.
                            Wordt automatisch bijgewerkt. Dubbelklik op een klant voor
                            al zijn transacties.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-4">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="only-with-transaction"
                                checked={onlyWithTransaction}
                                onCheckedChange={(checked) =>
                                    setOnlyWithTransaction(checked === true)
                                }
                            />
                            <Label htmlFor="only-with-transaction">
                                Alleen met transactie
                            </Label>
                        </div>
                        <Input
                            type="search"
                            placeholder="Zoek op klant, artikel of transactie"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            className="w-full sm:w-72"
                        />
                    </div>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Naam</th>
                                <th className="px-4 py-3 font-medium">E-mail</th>
                                <th className="px-4 py-3 font-medium">Laatste transactie</th>
                                <th className="px-4 py-3 text-right font-medium">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            {filtered.map((klant) => (
                                <tr
                                    key={klant.id}
                                    onDoubleClick={() => setSelected(klant)}
                                    title="Dubbelklik voor alle transacties"
                                    className="cursor-pointer border-t align-top select-none hover:bg-muted/50"
                                >
                                    <td className="px-4 py-3">{klant.name}</td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {klant.email}
                                    </td>
                                    <td className="px-4 py-3">
                                        <LastTransaction transaction={klant.lastTransaction} />
                                    </td>
                                    <td
                                        className={`px-4 py-3 text-right font-medium tabular-nums ${
                                            klant.balance < 0 ? 'text-red-600' : ''
                                        }`}
                                    >
                                        {klant.balance} Recy's
                                    </td>
                                </tr>
                            ))}

                            {filtered.length === 0 && (
                                <tr className="border-t">
                                    <td
                                        colSpan={4}
                                        className="px-4 py-6 text-center text-muted-foreground"
                                    >
                                        Geen klanten gevonden.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            <KlantTransactionsDialog klant={selected} onClose={() => setSelected(null)} />
        </>
    );
}

function LastTransaction({ transaction }: { transaction: Transaction | null }) {
    if (!transaction) {
        return <span className="text-muted-foreground">Nog geen transactie</span>;
    }

    return (
        <div className="space-y-0.5">
            <div>
                <span
                    className={`font-medium tabular-nums ${
                        transaction.amount < 0 ? 'text-red-600' : 'text-green-600'
                    }`}
                >
                    {transaction.amount > 0 ? '+' : ''}
                    {transaction.amount} Recy's
                </span>{' '}
                {transaction.type} {transaction.listing && <>"{transaction.listing}"</>}
            </div>
            <div className="text-xs text-muted-foreground">
                #{transaction.id}
                {transaction.otherParty &&
                    ` · ${transaction.type === 'gekocht' ? 'van' : 'aan'} ${transaction.otherParty}`}
                {transaction.date && ` · ${transaction.date}`}
            </div>
        </div>
    );
}

KlantBalans.layout = {
    breadcrumbs: [{ title: 'Klantbalans', href: balances() }],
};

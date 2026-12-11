<?php

namespace App\Http\Controllers\Medewerker;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class KlantBalansController extends Controller
{
    /**
     * US 2: de medewerker ziet per klant het actuele saldo.
     * US 10: en de laatste transactie, zodat je een klant snel kunt helpen.
     */
    public function index(): Response
    {
        $klanten = User::query()
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', [Role::MEDEWERKER, Role::ADMIN]))
            ->withSum('wallets as balance', 'amount')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $lastTransactions = $this->lastTransactionPerKlant($klanten->pluck('id'));

        return Inertia::render('medewerker/balances', [
            'klanten' => $klanten->map(fn (User $klant) => [
                'id' => $klant->id,
                'name' => $klant->name,
                'email' => $klant->email,
                'balance' => (int) $klant->balance,
                'lastTransaction' => $this->formatTransaction($lastTransactions->get($klant->id), $klant->id),
            ]),
        ]);
    }

    /**
     * Alle transacties van één klant, nieuwste eerst (popup op de klantbalans pagina).
     */
    public function transactions(User $klant): JsonResponse
    {
        abort_if($klant->hasRole(Role::MEDEWERKER, Role::ADMIN), 404);

        $transactions = Transaction::with(['sender:id,name', 'receiver:id,name', 'listing:id,name'])
            ->where(fn ($query) => $query->where('sender_id', $klant->id)->orWhere('receiver_id', $klant->id))
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (Transaction $transaction) => $this->formatTransaction($transaction, $klant->id));

        return response()->json(['transactions' => $transactions]);
    }

    /**
     * De nieuwste transactie (als koper of verkoper) per klant-id.
     *
     * @param  Collection<int, int>  $klantIds
     * @return Collection<int, Transaction>
     */
    private function lastTransactionPerKlant(Collection $klantIds): Collection
    {
        $transactions = Transaction::with(['sender:id,name', 'receiver:id,name', 'listing:id,name'])
            ->where(fn ($query) => $query->whereIn('sender_id', $klantIds)->orWhereIn('receiver_id', $klantIds))
            ->latest()
            ->latest('id')
            ->get();

        $last = collect();

        foreach ($transactions as $transaction) {
            foreach ([$transaction->sender_id, $transaction->receiver_id] as $userId) {
                if (! $last->has($userId)) {
                    $last->put($userId, $transaction);
                }
            }
        }

        return $last;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatTransaction(?Transaction $transaction, int $klantId): ?array
    {
        if (! $transaction) {
            return null;
        }

        $bought = $transaction->sender_id === $klantId;

        return [
            'id' => $transaction->id,
            'type' => $bought ? 'gekocht' : 'verkocht',
            'amount' => (int) round($transaction->price) * ($bought ? -1 : 1),
            'listing' => $transaction->listing?->name,
            'otherParty' => ($bought ? $transaction->receiver : $transaction->sender)?->name,
            'date' => $transaction->created_at?->format('d-m-Y H:i'),
            // Voor het datumfilter in de popup (vergelijkbaar met <input type="date">).
            'day' => $transaction->created_at?->format('Y-m-d'),
        ];
    }
}

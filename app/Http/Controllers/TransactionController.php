<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        return Inertia::render('transactions/index', [
            'transactions' => Transaction::with('listing:id,name')
                ->where(fn ($query) => $query->where('sender_id', $userId)->orWhere('receiver_id', $userId))
                ->latest()
                ->get()
                ->map(fn (Transaction $transaction) => [
                    'id' => $transaction->id,
                    'listing' => $transaction->listing->name,
                    'price' => $transaction->price,
                    'date' => $transaction->created_at?->toISOString(),
                    'type' => $transaction->sender_id === $userId ? 'aankoop' : 'verkoop',
                ]),
        ]);
    }
}

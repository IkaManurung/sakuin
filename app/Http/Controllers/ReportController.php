<?php

namespace App\Http\Controllers;

use App\Models\Envelope;
use App\Models\Transaction;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function organizationLpjPdf()
    {
        $user = Auth::check()
            ? Auth::user()
            : User::where('email', 'demo@sakuin.test')->firstOrFail();

        $orgEnvelopes = Envelope::where('user_id', $user->id)
            ->where('type', 'organization')
            ->get();

        $transactions = Transaction::with(['wallet', 'envelope'])
            ->where('user_id', $user->id)
            ->whereIn('envelope_id', $orgEnvelopes->pluck('id'))
            ->latest('transaction_date')
            ->get();

        $totalIncome = (int) $transactions->where('type', 'income')->sum('amount');
        $totalExpense = (int) $transactions->where('type', 'expense')->sum('amount');

        $pdf = Pdf::loadView('pdf.lpj-organisasi', compact(
            'user',
            'orgEnvelopes',
            'transactions',
            'totalIncome',
            'totalExpense'
        ));

        return $pdf->download('lpj-organisasi-sakuin.pdf');
    }
}
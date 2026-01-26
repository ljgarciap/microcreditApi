<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\Loan;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index()
    {
        return Payment::with(['loan.client', 'collector'])->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'loan_id' => 'required|exists:loans,id',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $loan = Loan::findOrFail($validated['loan_id']);
        
        // Transaction to ensure data integrity
        return DB::transaction(function () use ($request, $validated, $loan) {
            $payment = Payment::create([
                'loan_id' => $validated['loan_id'],
                'collector_id' => $request->user()->id,
                'amount' => $validated['amount'],
            ]);

            // Check if loan is fully paid
            $totalPaid = $loan->payments()->sum('amount') + $validated['amount']; // Include this payment (wait, create already saved it? Yes, we just created it)
            // Actually, $loan->payments()->sum('amount') queries DB, so it includes the new payment.
            
            // Re-query sum just to be safe or use what we have.
            // Let's use simple logic:
            if ($loan->payments()->sum('amount') >= $loan->total_to_pay) {
                $loan->update(['status' => 'paid']);
            }

            return response()->json($payment, 201);
        });
    }
}

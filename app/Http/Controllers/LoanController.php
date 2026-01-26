<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Loan;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function index()
    {
        return Loan::with('client')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'amount' => 'required|numeric|min:0',
            'interest_rate' => 'required|numeric|min:0',
            'payment_period' => ['required', Rule::in(['daily', 'weekly'])],
            'start_date' => 'required|date',
            'duration_days' => 'required|integer|min:1', // Assuming we calculate end_date or validation
        ]);

        // Calculate total_to_pay simple interest: Amount + (Amount * Interest / 100)
        // Or users provides it. Let's auto-calculate for convenience.
        $amount = $validated['amount'];
        $interest = $validated['interest_rate'];
        $total = $amount + ($amount * ($interest / 100));

        $startDate = \Carbon\Carbon::parse($validated['start_date']);
        $endDate = $startDate->copy()->addDays($validated['duration_days']);

        $loan = Loan::create([
            'client_id' => $validated['client_id'],
            'amount' => $amount,
            'interest_rate' => $interest,
            'total_to_pay' => $total,
            'payment_period' => $validated['payment_period'],
            'status' => 'active', // Default to active? Or pending. Migration default is pending. Let's make it active if created by admin.
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ]);

        return response()->json($loan, 201);
    }

    public function show(Loan $loan)
    {
        return $loan->load(['client', 'payments']);
    }

    public function update(Request $request, Loan $loan)
    {
        $validated = $request->validate([
            'status' => [Rule::in(['pending', 'active', 'paid', 'overdue'])],
        ]);

        $loan->update($validated);

        return $loan;
    }
}

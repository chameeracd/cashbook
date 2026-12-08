<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function index(): View
    {
        $existingOpen = CashRegister::where('user_id', Auth::id())
            ->where('status', 'open')
            ->first();

        return view('cash-register.index', ['activeSession' => $existingOpen]);
    }

    // 1. OPEN CASH REGISTER
    public function open(Request $request)
    {
        $request->validate([
            'opening_balance' => 'required|numeric|min:0',
        ]);

        // Prevent opening multiple registers for the same user
        $existingOpen = CashRegister::where('user_id', Auth::id())
            ->where('status', 'open')
            ->first();

        if ($existingOpen) {
            return back()->withErrors(['error' => 'You already have an open cash register.']);
        }

        $register = CashRegister::create([
            'user_id'         => Auth::id(),
            'opening_balance' => $request->opening_balance,
            'opened_at'       => now(),
            'status'          => 'open',
        ]);

        return back()->with('success', 'Cash register opened successfully.');
    }

    // 2. RECORD DAILY TRANSACTION (Sale, Expense, Safe Drop, etc.)
    public function storeTransaction(Request $request, int $id)
    {
        $request->validate([
            'type'        => 'required|in:in,out',
            'category'    => 'required|string|max:50',
            'amount'      => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        CashTransaction::create([
            'cash_register_id' => $id,
            'user_id'          => Auth::id(),
            'type'             => $request->type,
            'category'         => $request->category,
            'amount'           => $request->amount,
            'reference_id'     => $request->reference_id,
            'description'      => $request->description,
        ]);

        return back()->with('success', 'Transaction recorded.');
    }

    // 3. CLOSE CASH REGISTER (Z-Report)
    public function close(Request $request)
    {
        $request->validate([
            'actual_closing_balance' => 'required|numeric|min:0',
            'closing_notes'          => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $register = CashRegister::where('user_id', Auth::id())
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            $expected = $register->calculateExpectedBalance();
            $actual   = (float) $request->actual_closing_balance;

            // Positive = Cash Over | Negative = Cash Short
            $difference = $actual - $expected;

            $register->update([
                'expected_closing_balance' => $expected,
                'actual_closing_balance'   => $actual,
                'difference'               => $difference,
                'closed_at'                => now(),
                'status'                   => 'closed',
                'closing_notes'            => $request->closing_notes,
            ]);

            return redirect()->route('cash.report', $register->id)
                ->with('success', 'Register closed successfully.');
        });
    }

    public function report(int $id): View
    {
        $register = CashRegister::findOrFail($id);

        return view('cash-register.report', ['register' => $register]);
    }
}

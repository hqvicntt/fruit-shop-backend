<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Expense;
use Carbon\Carbon;

class ExpenseController extends Controller
{
    // Get list of expenses and total expense amount filtered by date
    public function index(Request $request)
    {
        $dateString = $request->query('date', Carbon::today()->toDateString());
        $targetDate = Carbon::parse($dateString);

        $expenses = Expense::whereDate('created_at', $targetDate)
            ->orderBy('created_at', 'desc')
            ->get();

        $totalExpense = $expenses->sum('amount');

        return response()->json([
            'success' => true,
            'total_expense' => $totalExpense,
            'data' => $expenses,
        ]);
    }

    // Store a new expense record
    public function store(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1',
            'note' => 'required|string|max:255',
        ]);

        $expense = Expense::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã ghi nhận chi phí nhập hàng!',
            'data' => $expense,
        ], 201);
    }

    // Delete an expense record if entered by mistake
    public function destroy(Expense $expense)
    {
        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa khoản chi phí!',
        ]);
    }
}

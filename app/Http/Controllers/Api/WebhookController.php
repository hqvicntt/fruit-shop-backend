<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankTransaction;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    // Endpoint for SePay to send bank balance notifications
    public function handleSepayWebhook(Request $request)
    {
        // SePay sends 'transferAmount' and 'content' in JSON payload
        $amount = $request->input('transferAmount', 0);
        $content = $request->input('content', '');
        $transferType = $request->input('transferType', '');

        // Only record incoming money transfers ('in')
        if ($transferType === 'in' && $amount > 0) {
            BankTransaction::create([
                'amount_in' => $amount,
                'transaction_content' => $content,
            ]);
        }

        // Always return 200 OK with success: true as required by SePay
        return response()->json(['success' => true], 200);
    }

    // 2. Endpoint for Flutter App to check if a specific order code has been paid
    public function checkPaymentStatus(Request $request)
    {
        $orderCode = str_replace(' ', '', $request->query('code', ''));
        $expectedAmount = (int) $request->query('amount');

        if (empty($orderCode)) {
            return response()->json(['paid' => false]);
        }

        // Find matching transaction (either unused OR used within the last 60 seconds in case of app resume retry)
        $transaction = BankTransaction::whereRaw("REPLACE(transaction_content, ' ', '') LIKE ?", ["%{$orderCode}%"])
            ->where('amount_in', '>=', $expectedAmount)
            ->where(function ($query) {
                $query->where('is_used', false)
                    ->orWhere('updated_at', '>=', now()->subSeconds(60));
            })
            ->first();

        if ($transaction) {
            if (!$transaction->is_used) {
                $transaction->update(['is_used' => true]);
            }

            return response()->json([
                'paid' => true,
                'amount_in' => $transaction->amount_in,
            ]);
        }

        return response()->json(['paid' => false]);
    }

    public function getRecentTransactions()
    {
        $transactions = BankTransaction::orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }
}

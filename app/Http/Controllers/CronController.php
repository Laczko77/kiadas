<?php

namespace App\Http\Controllers;

use App\Services\RecurringTransactionProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CronController extends Controller
{
    public function processRecurring(
        Request $request,
        RecurringTransactionProcessor $processor,
    ): JsonResponse {
        $configuredSecret = config('services.vercel.cron_secret');

        if (! is_string($configuredSecret) || $configuredSecret === '') {
            return response()->json([
                'message' => 'CRON_SECRET is not configured.',
            ], 503);
        }

        $bearerToken = (string) $request->bearerToken();

        if ($bearerToken === '' || ! hash_equals($configuredSecret, $bearerToken)) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        $processedCount = $processor->processDueTransactions();

        return response()->json([
            'status' => 'ok',
            'processed' => $processedCount,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function redirectToTransactions(Request $request, string $flashKey, string $message): RedirectResponse
    {
        return str_contains((string) $request->headers->get('referer'), '/transactions')
            ? back()->with($flashKey, $message)
            : to_route('transactions.index')->with($flashKey, $message);
    }
}

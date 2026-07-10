<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class CancelledController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return to_route('app.settings.billing.edit')->with('toast', [
            'type' => 'info',
            'message' => 'Checkout was cancelled.',
        ]);
    }
}

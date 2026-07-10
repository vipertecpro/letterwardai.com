<?php

namespace App\Http\Controllers;

use App\Services\Billing\StripeWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeWebhookService $webhooks): JsonResponse
    {
        try {
            $event = $webhooks->verifyAndStore($request->getContent(), $request->header('Stripe-Signature'));
            $webhooks->process($event);

            return response()->json(['received' => true]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Invalid Stripe webhook.'], 400);
        }
    }
}

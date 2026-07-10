<?php

namespace Database\Factories;

use App\Models\StripeWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StripeWebhookEvent>
 */
class StripeWebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $eventId = 'evt_'.fake()->unique()->uuid();

        return [
            'stripe_event_id' => $eventId,
            'event_type' => 'checkout.session.completed',
            'payload' => [
                'id' => $eventId,
                'type' => 'checkout.session.completed',
                'data' => ['object' => []],
            ],
            'status' => StripeWebhookEvent::STATUS_PENDING,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\CompanySubscription;
use App\Models\PaymentRecord;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentRecord>
 */
class PaymentRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'provider' => CompanySubscription::PROVIDER_MANUAL,
            'amount' => 2999,
            'currency' => 'INR',
            'payment_method' => 'bank_transfer',
            'payment_date' => now(),
            'status' => PaymentRecord::STATUS_CONFIRMED,
        ];
    }
}

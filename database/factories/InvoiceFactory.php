<?php

namespace Database\Factories;

use App\Models\CompanySubscription;
use App\Models\Invoice;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            'company_subscription_id' => null,
            'invoice_number' => 'LW-INV-'.now()->format('Y').'-'.fake()->unique()->numberBetween(1000, 9999),
            'provider' => CompanySubscription::PROVIDER_MANUAL,
            'status' => Invoice::STATUS_OPEN,
            'currency' => 'INR',
            'subtotal_amount' => 2999,
            'total_amount' => 2999,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ]);
    }
}

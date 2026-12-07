<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Inquiry>
 */
class InquiryFactory extends Factory
{
    protected $model = Inquiry::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'source' => fake()->randomElement(['phone', 'email', 'website', 'walk-in', 'whatsapp', 'referral', 'other']),
            'status' => 'new_request',
            'priority' => fake()->randomElement(['low', 'normal', 'high']),
            'assigned_to' => null,
            'handled_by' => null,
            'deadline' => fake()->optional()->dateTimeBetween('now', '+30 days'),
            'notes' => fake()->optional()->paragraph(),
            'reminder_enabled' => true,
        ];
    }

    public function newRequest(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'new_request',
        ]);
    }

    public function needCustomerData(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'need_customer_data',
        ]);
    }

    public function registered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'registered',
        ]);
    }

    public function assigned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'assigned',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function contacted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'contacted',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function waitingCustomer(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'waiting_customer',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function qualified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'qualified',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function itineraryInProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'itinerary_in_progress',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function quotationInProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'quotation_in_progress',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function quotationSent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'quotation_sent',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function underNegotiation(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'under_negotiation',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'accepted',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function convertedToBooking(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'converted_to_booking',
            'assigned_to' => User::factory(),
            'handled_by' => User::factory(),
        ]);
    }

    public function lost(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'lost',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'expired',
        ]);
    }

    public function unqualified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'unqualified',
        ]);
    }

    public function withHandler(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'assigned_to' => $user->id,
            'handled_by' => $user->id,
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => 'high',
        ]);
    }
}

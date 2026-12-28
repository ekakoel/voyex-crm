<?php

namespace Tests\Feature\Bookings;

use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingCreationGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_and_legacy_booking_entry_points_reject_expired_service_date(): void
    {
        $user = User::factory()->create();
        $quotation = $this->makeExpiredApprovedQuotation($user->id);

        $this->actingAs($user)
            ->withoutMiddleware()
            ->from(route('bookings.index'))
            ->post(route('bookings.generate-from-quotation', $quotation))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHasErrors('quotation_id');

        $this->assertDatabaseMissing('bookings', ['quotation_id' => $quotation->id]);

        $this->actingAs($user)
            ->withoutMiddleware()
            ->from(route('bookings.create'))
            ->post(route('bookings.store'), [
                'quotation_id' => $quotation->id,
                'travel_date' => today()->toDateString(),
                'pax_adult' => 2,
                'pax_child' => 0,
            ])
            ->assertRedirect(route('bookings.create'))
            ->assertSessionHasErrors('quotation_id');

        $this->assertDatabaseMissing('bookings', ['quotation_id' => $quotation->id]);
    }

    private function makeExpiredApprovedQuotation(int $userId): Quotation
    {
        $now = now();

        $customerId = DB::table('customers')->insertGetId([
            'name' => 'Booking Guard Customer',
            'company_name' => null,
            'code' => 'BG-'.Str::uuid()->toString(),
            'email' => null,
            'phone' => null,
            'address' => null,
            'customer_type' => 'individual',
            'created_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $inquiryId = DB::table('inquiries')->insertGetId([
            'inquiry_number' => 'INQ-BG-'.Str::uuid()->toString(),
            'customer_id' => $customerId,
            'source' => 'web',
            'status' => 'converted_to_booking',
            'priority' => 'normal',
            'assigned_to' => null,
            'handled_by' => $userId,
            'deadline' => null,
            'notes' => null,
            'reminder_enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $quotation = Quotation::withoutActivityLogging(fn (): Quotation => Quotation::query()->create([
            'quotation_number' => 'QTN-BG-'.strtoupper(Str::random(12)),
            'inquiry_id' => $inquiryId,
            'status' => Quotation::STATUS_APPROVED,
            'validation_status' => 'valid',
            'validity_date' => today()->addDays(30)->toDateString(),
            'service_date' => today()->subDay()->toDateString(),
            'pax_adult' => 2,
            'pax_child' => 0,
            'sub_total' => 1000,
            'discount_type' => null,
            'discount_value' => 0,
            'final_amount' => 1000,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]));

        $quotation->items()->create([
            'description' => 'Expired service date test item',
            'qty' => 1,
            'unit_price' => 1000,
            'total' => 1000,
            'is_validation_required' => false,
            'is_validated' => true,
        ]);

        return $quotation;
    }
}

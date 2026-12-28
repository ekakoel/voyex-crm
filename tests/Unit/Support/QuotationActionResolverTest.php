<?php

namespace Tests\Unit\Support;

use App\Models\Quotation;
use App\Services\ModuleService;
use App\Support\QuotationActionResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** @group schema-isolated */
class QuotationActionResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach (['quotation_customer_responses', 'invoices', 'bookings', 'quotation_items', 'quotations', 'modules', 'permissions', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->string('quotation_number')->nullable();
            $table->string('status', 80)->default('draft');
            $table->date('service_date')->nullable();
            $table->date('validity_date')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->string('send_status', 80)->nullable();
            $table->boolean('is_current_revision')->default(true);
            $table->unsignedBigInteger('revision_of_id')->nullable();
            $table->unsignedInteger('revision_number')->default(1);
            $table->string('validation_status', 80)->nullable();
            $table->string('approval_status', 80)->nullable();
            $table->string('booking_status', 80)->nullable();
            $table->string('invoice_status', 80)->nullable();
            $table->string('payment_status', 80)->nullable();
            $table->string('operation_status', 80)->nullable();
            $table->string('follow_up_status', 80)->nullable();
            $table->timestamp('last_followed_up_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quotation_id')->nullable();
            $table->string('booking_number')->nullable();
            $table->string('status', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quotation_id')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_validation_required')->default(false);
            $table->boolean('is_validated')->default(false);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('status', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_customer_responses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quotation_id')->nullable();
            $table->boolean('requires_revision')->default(false);
            $table->boolean('is_used_for_revision')->default(false);
            $table->timestamps();
        });

        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        DB::table('modules')->insert([
            'key' => 'bookings',
            'name' => 'Bookings',
            'description' => 'Booking module',
            'is_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ModuleService::flushCache();
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['quotation_customer_responses', 'invoices', 'bookings', 'quotation_items', 'quotations', 'modules', 'permissions', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        ModuleService::flushCache();

        parent::tearDown();
    }

    public function test_draft_shows_edit_and_submit_validation_only(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'draft', 'validation_status' => '']));

        $this->assertContains('edit_quotation', $keys);
        $this->assertContains('submit_validation', $keys);
        $this->assertNotContains('mark_as_sent', $keys);
        $this->assertNotContains('generate_booking', $keys);
    }

    public function test_pending_validation_shows_validate_quotation(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'pending_validation', 'validation_status' => 'pending']));

        $this->assertContains('validate_quotation', $keys);
        $this->assertContains('edit_quotation', $keys);
    }

    public function test_validated_shows_download_pdf_and_mark_as_sent(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'validated', 'validation_status' => 'valid']));

        $this->assertContains('preview_download_pdf', $keys);
        $this->assertContains('mark_as_sent', $keys);
        $this->assertNotContains('send_revised_quotation', $keys);
    }

    public function test_revised_ready_to_send_shows_send_revised_quotation_action(): void
    {
        $quotation = $this->quotation([
            'status' => 'ready_to_send',
            'validation_status' => 'valid',
            'revision_number' => 2,
        ]);

        $actions = app(QuotationActionResolver::class)->availableActions($quotation);
        $sendAction = collect($actions)->firstWhere('key', 'send_revised_quotation');
        $keys = collect($actions)->pluck('key')->all();

        $this->assertContains('send_revised_quotation', $keys);
        $this->assertNotContains('mark_as_sent', $keys);
        $this->assertSame('Send Revised Quotation', (string) ($sendAction['label'] ?? ''));
        $this->assertSame('POST', (string) ($sendAction['method'] ?? ''));
        $this->assertSame(route('quotations.mark-sent', $quotation), (string) ($sendAction['route'] ?? ''));
    }

    public function test_pending_revision_response_hides_mark_sent_and_shows_start_revision(): void
    {
        $quotation = $this->quotation(['status' => 'ready_to_send', 'validation_status' => 'valid']);
        DB::table('quotation_customer_responses')->insert([
            'quotation_id' => $quotation->id,
            'requires_revision' => true,
            'is_used_for_revision' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $keys = $this->keys($quotation);

        $this->assertContains('start_revision', $keys);
        $this->assertNotContains('mark_as_sent', $keys);
        $this->assertNotContains('send_revised_quotation', $keys);
    }

    public function test_sent_shows_follow_up_and_customer_response(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'sent', 'validation_status' => 'valid']));

        $this->assertContains('add_follow_up', $keys);
        $this->assertContains('add_customer_response', $keys);
        $this->assertNotContains('start_revision', $keys);
        $this->assertContains('set_pending', $keys);
        $this->assertNotContains('mark_lost', $keys);
        $this->assertNotContains('mark_cancelled', $keys);
        $this->assertNotContains('generate_booking', $keys);
    }

    public function test_sent_hides_follow_up_when_already_followed_up_today(): void
    {
        $keys = $this->keys($this->quotation([
            'status' => 'sent',
            'validation_status' => 'valid',
            'last_followed_up_at' => now(),
        ]));

        $this->assertNotContains('add_follow_up', $keys);
        $this->assertContains('add_customer_response', $keys);
    }

    public function test_revision_requested_shows_start_revision(): void
    {
        $quotation = $this->quotation(['status' => 'revision_requested', 'approval_status' => 'revision_requested']);
        $actions = app(QuotationActionResolver::class)->availableActions($quotation);
        $keys = collect($actions)->pluck('key')->all();

        $this->assertContains('start_revision', $keys);
        $this->assertSame('Start Revision', (string) collect($actions)->firstWhere('key', 'start_revision')['label']);
        $this->assertNotContains('generate_booking', $keys);
        $startAction = collect($actions)->firstWhere('key', 'start_revision');
        $this->assertSame(route('quotations.request-revision', $quotation), (string) ($startAction['route'] ?? ''));
        $this->assertSame('POST', (string) ($startAction['method'] ?? 'GET'));
    }

    public function test_under_revision_prioritizes_revision_button_over_validation_status(): void
    {
        foreach (['pending', 'valid'] as $validationStatus) {
            $actions = app(QuotationActionResolver::class)->availableActions(
                $this->quotation([
                    'status' => 'under_revision',
                    'approval_status' => 'revision_requested',
                    'validation_status' => $validationStatus,
                ])
            );
            $keys = collect($actions)->pluck('key')->all();

            $this->assertContains('revise_quotation', $keys);
            $this->assertNotContains('mark_as_sent', $keys);
            $this->assertNotContains('send_revised_quotation', $keys);
            $this->assertNotContains('validate_quotation', $keys);
        }
    }

    public function test_pending_revalidation_shows_revalidate_quotation(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'pending_revalidation', 'validation_status' => 'needs_revalidation']));

        $this->assertContains('revalidate_quotation', $keys);
        $this->assertContains('view_expired_items', $keys);
        $this->assertContains('edit_quotation', $keys);
    }

    public function test_approved_shows_generate_booking(): void
    {
        $quotation = $this->quotation(['status' => 'customer_approved', 'approval_status' => 'approved', 'validation_status' => 'valid']);
        DB::table('quotation_items')->insert([
            'quotation_id' => $quotation->id,
            'description' => 'Service item',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $keys = $this->keys($quotation);

        $this->assertContains('generate_booking', $keys);
        $generateAction = collect(app(QuotationActionResolver::class)->availableActions($quotation))->firstWhere('key', 'generate_booking');
        $this->assertSame('Generate Booking', (string) ($generateAction['label'] ?? ''));
        $this->assertSame('POST', (string) ($generateAction['method'] ?? ''));
        $this->assertSame(route('bookings.generate-from-quotation', $quotation), (string) ($generateAction['route'] ?? ''));
        $this->assertNotContains('create_revision', $keys);
        $this->assertNotContains('start_revision', $keys);
        $this->assertNotContains('validate_quotation', $keys);
        $this->assertContains('preview_download_pdf', $keys);
    }

    public function test_sent_quotation_outside_price_validity_requires_revision_instead_of_booking(): void
    {
        $quotation = $this->quotation([
            'status' => 'approved',
            'validation_status' => 'valid',
            'service_date' => today()->addDays(10)->toDateString(),
            'validity_date' => today()->addDays(5)->toDateString(),
            'last_sent_at' => now()->subDay(),
            'send_status' => 'sent',
        ]);

        $keys = $this->keys($quotation);

        $this->assertContains('create_revision', $keys);
        $this->assertContains('view_summary', $keys);
        $this->assertContains('preview_download_pdf', $keys);
        $this->assertNotContains('edit_quotation', $keys);
        $this->assertNotContains('generate_booking', $keys);
    }

    public function test_non_current_quotation_revision_is_read_only(): void
    {
        $quotation = $this->quotation([
            'status' => 'approved',
            'service_date' => today()->addDays(10)->toDateString(),
            'validity_date' => today()->addDays(5)->toDateString(),
            'last_sent_at' => now()->subDay(),
            'send_status' => 'sent',
            'is_current_revision' => false,
        ]);

        $keys = $this->keys($quotation);

        $this->assertContains('view_summary', $keys);
        $this->assertContains('preview_download_pdf', $keys);
        $this->assertNotContains('create_revision', $keys);
        $this->assertNotContains('generate_booking', $keys);
    }

    public function test_existing_booking_number_links_directly_to_booking_edit(): void
    {
        $quotation = $this->quotation([
            'status' => 'approved',
            'approval_status' => 'approved',
            'validation_status' => 'valid',
        ]);
        $bookingId = DB::table('bookings')->insertGetId([
            'quotation_id' => $quotation->id,
            'booking_number' => 'BK-20261210-1234',
            'status' => 'created',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $action = collect(app(QuotationActionResolver::class)->availableActions($quotation))
            ->firstWhere('key', 'open_booking');

        $this->assertNotNull($action);
        $this->assertSame('BK-20261210-1234', (string) $action['label']);
        $this->assertSame('GET', (string) $action['method']);
        $this->assertSame(route('bookings.edit', ['booking' => $bookingId]), (string) $action['route']);
    }

    public function test_booking_actions_are_hidden_when_bookings_module_is_disabled(): void
    {
        DB::table('modules')
            ->where('key', 'bookings')
            ->update([
                'is_enabled' => false,
                'updated_at' => now(),
            ]);
        ModuleService::flushCache();

        $approvedKeys = $this->keys($this->quotation([
            'status' => 'customer_approved',
            'approval_status' => 'approved',
            'validation_status' => 'valid',
        ]));

        $bookingKeys = $this->keys($this->quotation([
            'status' => 'converted_to_booking',
            'booking_status' => 'in_progress',
        ]));

        $bookingIssueActions = app(QuotationActionResolver::class)->availableActions(
            $this->quotation([
                'status' => 'booking_issue',
                'booking_status' => 'issue',
            ])
        );

        $this->assertNotContains('generate_booking', $approvedKeys);
        $this->assertNotContains('open_booking', $bookingKeys);
        $this->assertNotContains('vendor_confirmation', $bookingKeys);
        $this->assertSame('create_revision', (string) collect($bookingIssueActions)->first()['key']);
        $this->assertSame('Create Revision', (string) collect($bookingIssueActions)->first()['label']);
    }

    public function test_booking_issue_shows_create_revision_from_booking_issue(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'booking_issue', 'booking_status' => 'issue']));

        $this->assertContains('create_revision_from_booking_issue', $keys);
        $this->assertContains('revalidate_replacement_items', $keys);
    }

    public function test_waiting_payment_shows_invoice_payment_actions(): void
    {
        $quotation = $this->quotation([
            'status' => 'invoiced',
            'invoice_status' => 'issued',
            'payment_status' => 'waiting_payment',
        ]);
        DB::table('bookings')->insert(['id' => 10, 'quotation_id' => $quotation->id, 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('invoices')->insert(['id' => 20, 'booking_id' => 10, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);

        $keys = $this->keys($quotation);

        $this->assertContains('view_invoice', $keys);
        $this->assertContains('record_payment', $keys);
    }

    public function test_completed_shows_no_mutation_actions(): void
    {
        $keys = $this->keys($this->quotation(['status' => 'completed']));

        $this->assertSame(['view_summary'], $keys);
    }

    public function test_cancelled_and_lost_show_no_primary_mutation_actions(): void
    {
        $cancelled = $this->keys($this->quotation(['status' => 'cancelled']));
        $lost = $this->keys($this->quotation(['status' => 'lost']));

        $this->assertNotContains('mark_as_sent', $cancelled);
        $this->assertNotContains('generate_booking', $cancelled);
        $this->assertNotContains('mark_as_sent', $lost);
        $this->assertNotContains('generate_booking', $lost);
    }

    public function test_missing_route_does_not_throw_error(): void
    {
        $actions = app(QuotationActionResolver::class)->availableActions(
            $this->quotation(['status' => 'operation_adjustment', 'operation_status' => 'adjustment_required'])
        );

        $this->assertIsArray($actions);
    }

    public function test_standardized_action_metadata_is_consistent(): void
    {
        $validatedActions = app(QuotationActionResolver::class)->availableActions(
            $this->quotation(['status' => 'validated', 'validation_status' => 'valid'])
        );
        $markAsSent = collect($validatedActions)->firstWhere('key', 'mark_as_sent');
        $this->assertNotNull($markAsSent);
        $this->assertSame('Mark as Sent', (string) ($markAsSent['label'] ?? ''));
        $this->assertSame('fa-paper-plane', (string) ($markAsSent['icon'] ?? ''));
        $this->assertSame('primary', (string) ($markAsSent['style'] ?? ''));

        $draftActions = app(QuotationActionResolver::class)->availableActions(
            $this->quotation(['status' => 'draft'])
        );
        $revise = collect($draftActions)->firstWhere('key', 'edit_quotation');
        $this->assertNotNull($revise);
        $this->assertSame('Revise Quotation', (string) ($revise['label'] ?? ''));
        $this->assertSame('fa-pen-to-square', (string) ($revise['icon'] ?? ''));
        $this->assertSame('primary', (string) ($revise['style'] ?? ''));
    }

    private function keys(Quotation $quotation): array
    {
        return collect(app(QuotationActionResolver::class)->availableActions($quotation))
            ->pluck('key')
            ->all();
    }

    private function quotation(array $attributes): Quotation
    {
        DB::table('quotations')->insert(array_merge([
            'quotation_number' => 'QT-'.uniqid(),
            'status' => 'draft',
            'validation_status' => null,
            'approval_status' => null,
            'booking_status' => null,
            'invoice_status' => null,
            'payment_status' => null,
            'operation_status' => null,
            'follow_up_status' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));

        return Quotation::query()->latest('id')->firstOrFail();
    }
}

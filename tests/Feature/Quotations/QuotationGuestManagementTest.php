<?php

namespace Tests\Feature\Quotations;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureModulePermission;
use App\Http\Middleware\PermissionOrSuperAdmin;
use App\Models\QuotationGuest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Tests\Feature\Quotations\Concerns\CreatesQuotationGuestSchema;
use Tests\TestCase;

/** @group schema-isolated */
class QuotationGuestManagementTest extends TestCase
{
    use CreatesQuotationGuestSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropQuotationGuestSchema();
        $this->createQuotationGuestSchema();

        Storage::fake('local');
        Storage::fake('public');

        $this->withoutMiddleware([
            EnsureModuleEnabled::class,
            EnsureModulePermission::class,
            PermissionOrSuperAdmin::class,
        ]);
    }

    protected function tearDown(): void
    {
        $this->dropQuotationGuestSchema();

        parent::tearDown();
    }

    public function test_guest_section_renders_guests_with_names_and_identity_for_authorized_users(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $this->makeQuotationGuest($quotation);

        view()->share('errors', new ViewErrorBag);

        $html = view('modules.quotations.partials.guests', [
            'quotation' => $quotation,
            'guests' => $quotation->guests()->get(),
            'canManageGuests' => true,
        ])->render();

        $this->assertStringContainsString('John Smith', $html);
        $this->assertStringContainsString('约翰·史密斯', $html);
        $this->assertStringContainsString('A12345678', $html);
    }

    public function test_authorized_user_can_create_a_guest(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);

        $response = $this->actingAs($user)->post(route('quotations.guests.store', $quotation), [
            'guest_name' => 'John Smith',
            'mandarin_name' => '约翰·史密斯',
            'gender' => 'male',
            'guest_type' => 'adult',
            'contact' => '+62 812 3456 7890',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
            'id_document' => UploadedFile::fake()->image('passport.jpg', 600, 400),
        ]);

        $response->assertRedirect(route('quotations.show', $quotation));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('quotation_guests', [
            'quotation_id' => $quotation->id,
            'guest_name' => 'John Smith',
            'mandarin_name' => '约翰·史密斯',
            'gender' => 'male',
            'guest_type' => 'adult',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
        ]);
    }

    public function test_authorized_user_can_update_a_guest_without_replacing_the_document(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $guest = $this->makeQuotationGuest($quotation);
        Storage::disk('local')->put($guest->id_document_path, 'document-content');

        $response = $this->actingAs($user)->put(route('quotations.guests.update', [
            'quotation' => $quotation,
            'guest' => $guest,
        ]), [
            'guest_name' => 'John Updated',
            'mandarin_name' => '约翰更新',
            'gender' => 'male',
            'guest_type' => 'adult',
            'contact' => '+62 812 0000 0000',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
        ]);

        $response->assertRedirect(route('quotations.show', $quotation));
        $response->assertSessionHasNoErrors();

        $guest->refresh();
        $this->assertSame('John Updated', $guest->guest_name);
        $this->assertSame('约翰更新', $guest->mandarin_name);
        $this->assertTrue(Storage::disk('local')->exists($guest->id_document_path));
    }

    public function test_authorized_user_can_delete_a_guest(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $guest = $this->makeQuotationGuest($quotation);

        $response = $this->actingAs($user)->delete(route('quotations.guests.destroy', [
            'quotation' => $quotation,
            'guest' => $guest,
        ]));

        $response->assertRedirect(route('quotations.show', $quotation));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('quotation_guests', ['id' => $guest->id]);
    }

    public function test_guest_cannot_be_modified_through_another_quotation(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $otherUser = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $otherQuotation = $this->makeGuestQuotation($otherUser);
        $otherGuest = $this->makeQuotationGuest($otherQuotation);

        $response = $this->actingAs($user)->put(route('quotations.guests.update', [
            'quotation' => $quotation,
            'guest' => $otherGuest,
        ]), [
            'guest_name' => 'Hijacked Guest',
            'gender' => 'male',
            'guest_type' => 'adult',
            'id_type' => 'passport',
            'id_number' => 'HACKED-123',
        ]);

        $response->assertNotFound();
        $this->assertSame('John Smith', $otherGuest->fresh()->guest_name);

        $this->actingAs($user)
            ->get(route('quotations.guests.document', [
                'quotation' => $quotation,
                'guest' => $otherGuest,
            ]))
            ->assertNotFound();
    }

    public function test_user_without_handler_access_cannot_manage_another_users_guests(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $otherUser = $this->makeAuthorizedGuestUser();
        $otherQuotation = $this->makeGuestQuotation($otherUser);
        $guest = $this->makeQuotationGuest($otherQuotation);

        $this->actingAs($user)->put(route('quotations.guests.update', [
            'quotation' => $otherQuotation,
            'guest' => $guest,
        ]), [
            'guest_name' => 'Unauthorized Update',
            'gender' => 'male',
            'guest_type' => 'adult',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
        ])->assertForbidden();

        $this->actingAs($user)->delete(route('quotations.guests.destroy', [
            'quotation' => $otherQuotation,
            'guest' => $guest,
        ]))->assertForbidden();

        $this->assertSame('John Smith', $guest->fresh()->guest_name);
    }

    public function test_invalid_gender_and_guest_type_are_rejected(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);

        $response = $this->actingAs($user)->post(route('quotations.guests.store', $quotation), [
            'guest_name' => 'Invalid Guest',
            'gender' => 'unknown',
            'guest_type' => 'senior',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
            'id_document' => UploadedFile::fake()->image('passport.jpg'),
        ]);

        $response->assertSessionHasErrors(['gender', 'guest_type']);
        $this->assertDatabaseCount('quotation_guests', 0);
    }

    public function test_invalid_document_format_is_rejected(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);

        $response = $this->actingAs($user)->post(route('quotations.guests.store', $quotation), [
            'guest_name' => 'Invalid Document Guest',
            'gender' => 'male',
            'guest_type' => 'adult',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
            'id_document' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('id_document');
        $this->assertDatabaseCount('quotation_guests', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_identity_document_is_stored_privately(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);

        $this->actingAs($user)->post(route('quotations.guests.store', $quotation), [
            'guest_name' => 'Private Document Guest',
            'gender' => 'female',
            'guest_type' => 'adult',
            'id_type' => 'id_card',
            'id_number' => 'ID-998877',
            'id_document' => UploadedFile::fake()->image('identity.png', 500, 500),
        ])->assertSessionHasNoErrors();

        $guest = QuotationGuest::query()->firstOrFail();

        $this->assertStringStartsWith('quotation-guests/'.$quotation->id.'/', $guest->id_document_path);
        $this->assertTrue(Storage::disk('local')->exists($guest->id_document_path));
        $this->assertFalse(Storage::disk('public')->exists($guest->id_document_path));
    }

    public function test_unauthorized_user_cannot_view_identity_document(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $guest = $this->makeQuotationGuest($quotation);
        Storage::disk('local')->put($guest->id_document_path, 'private-document');

        $unauthorized = $this->makeGuestUser();

        $this->actingAs($unauthorized)
            ->get(route('quotations.guests.document', [
                'quotation' => $quotation,
                'guest' => $guest,
            ]))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_identity_document(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $guest = $this->makeQuotationGuest($quotation);
        Storage::disk('local')->put($guest->id_document_path, 'private-document');

        $response = $this->actingAs($user)->get(route('quotations.guests.document', [
            'quotation' => $quotation,
            'guest' => $guest,
        ]));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_replacing_document_removes_the_previous_file(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $guest = $this->makeQuotationGuest($quotation);
        $oldPath = $guest->id_document_path;
        Storage::disk('local')->put($oldPath, 'old-document');

        $this->actingAs($user)->put(route('quotations.guests.update', [
            'quotation' => $quotation,
            'guest' => $guest,
        ]), [
            'guest_name' => 'John Smith',
            'gender' => 'male',
            'guest_type' => 'adult',
            'id_type' => 'passport',
            'id_number' => 'A12345678',
            'id_document' => UploadedFile::fake()->image('new-passport.jpg', 600, 400),
        ])->assertSessionHasNoErrors();

        $guest->refresh();

        $this->assertNotSame($oldPath, $guest->id_document_path);
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
        $this->assertTrue(Storage::disk('local')->exists($guest->id_document_path));
    }

    public function test_deleting_guest_removes_its_associated_document(): void
    {
        $user = $this->makeAuthorizedGuestUser();
        $quotation = $this->makeGuestQuotation($user);
        $guest = $this->makeQuotationGuest($quotation);
        $path = $guest->id_document_path;
        Storage::disk('local')->put($path, 'document-content');

        $this->actingAs($user)->delete(route('quotations.guests.destroy', [
            'quotation' => $quotation,
            'guest' => $guest,
        ]))->assertSessionHas('success');

        $this->assertDatabaseMissing('quotation_guests', ['id' => $guest->id]);
        $this->assertFalse(Storage::disk('local')->exists($path));
    }
}

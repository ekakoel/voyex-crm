<?php

namespace Tests\Feature\Guests;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureModulePermission;
use App\Http\Middleware\PermissionOrSuperAdmin;
use App\Http\View\SidebarComposer;
use App\Models\QuotationGuest;
use App\Models\User;
use App\Services\ModuleService;
use App\Services\QuotationVoucherService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use ReflectionClass;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\Quotations\Concerns\CreatesQuotationGuestSchema;
use Tests\TestCase;

/** @group schema-isolated */
class GuestManagementTest extends TestCase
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

        ModuleService::flushCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        $this->dropQuotationGuestSchema();

        parent::tearDown();
    }

    public function test_guests_navigation_appears_directly_below_agents_and_respects_module_access(): void
    {
        $composer = new SidebarComposer;
        $reflection = new ReflectionClass($composer);

        $getMenuItems = $reflection->getMethod('getMenuItems');
        $getMenuItems->setAccessible(true);
        $filterMenuItems = $reflection->getMethod('filterMenuItems');
        $filterMenuItems->setAccessible(true);

        $items = $getMenuItems->invoke($composer);
        $customers = collect($items)->firstWhere('title', 'Customers');

        $this->assertNotNull($customers);
        $this->assertSame('Agents', $customers['children'][0]['title']);
        $this->assertSame('Guests', $customers['children'][1]['title']);
        $this->assertSame('guests.index', $customers['children'][1]['route']);

        $authorized = $this->makeGuestManager();
        $filtered = $filterMenuItems->invoke($composer, $items, $authorized, ['customer_management' => true]);
        $filteredCustomers = collect($filtered)->firstWhere('title', 'Customers');
        $authorizedChildTitles = collect($filteredCustomers['children'] ?? [])->pluck('title')->all();

        $this->assertSame(['Agents', 'Guests'], $authorizedChildTitles);

        $unauthorized = $this->makeGuestUser();
        $filteredForUnauthorized = $filterMenuItems->invoke($composer, $items, $unauthorized, ['customer_management' => true]);

        $this->assertNull(collect($filteredForUnauthorized)->firstWhere('title', 'Customers'));
    }

    public function test_guest_routes_use_the_customer_module_not_the_quotation_module(): void
    {
        $middleware = collect(Route::getRoutes()->getByName('guests.index')->gatherMiddleware());

        $this->assertTrue($middleware->contains('module:customer_management'));
        $this->assertTrue($middleware->contains('module.permission:customer_management'));
        $this->assertFalse($middleware->contains('module:quotations'));
    }

    public function test_authorized_user_can_create_a_guest_independently_from_a_quotation(): void
    {
        $manager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($manager);

        $this->actingAs($manager)
            ->get(route('guests.create'))
            ->assertOk()
            ->assertSee('Add Guest');

        $response = $this->actingAs($manager)->post(route('guests.store'), [
            'quotation_id' => $quotation->id,
            'guest_name' => 'John Smith',
            'mandarin_name' => 'Zhang Wei',
            'gender' => QuotationGuest::GENDER_MALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_ADULT,
            'contact' => '+62 812 3456 7890',
            'id_type' => QuotationGuest::ID_TYPE_PASSPORT,
            'id_number' => 'A12345678',
            'id_document' => UploadedFile::fake()->image('passport.jpg', 600, 400),
        ]);

        $guest = QuotationGuest::query()->firstOrFail();

        $response->assertRedirect(route('guests.show', $guest));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertSame($quotation->id, (int) $guest->quotation_id);
        $this->assertSame('John Smith', $guest->guest_name);
        $this->assertStringStartsWith('quotation-guests/'.$quotation->id.'/', $guest->id_document_path);
        $this->assertTrue(Storage::disk('local')->exists($guest->id_document_path));
        $this->assertFalse(Storage::disk('public')->exists($guest->id_document_path));
    }

    public function test_guest_index_searches_filters_and_paginates_accessible_records(): void
    {
        $manager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($manager);

        for ($index = 1; $index <= 12; $index++) {
            $this->makeQuotationGuest($quotation, [
                'guest_name' => sprintf('Guest %02d', $index),
                'mandarin_name' => sprintf('Ming %02d', $index),
                'id_number' => sprintf('P%08d', $index),
            ]);
        }

        $this->makeQuotationGuest($quotation, [
            'guest_name' => 'Special Guest',
            'mandarin_name' => 'Special Ming',
            'gender' => QuotationGuest::GENDER_FEMALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_CHILDREN,
            'id_type' => QuotationGuest::ID_TYPE_VISA,
            'id_number' => 'VISA-001',
        ]);

        $page = $this->actingAs($manager)->get(route('guests.index', ['per_page' => 10]));

        $page->assertOk();
        $this->assertCount(10, $page->viewData('guestRows'));
        $this->assertSame(13, $page->viewData('guests')->total());

        $search = $this->actingAs($manager)->get(route('guests.index', ['q' => 'Special']));
        $search->assertOk();
        $this->assertCount(1, $search->viewData('guestRows'));
        $this->assertSame('Special Guest', $search->viewData('guestRows')[0]['guest_name']);

        $filtered = $this->actingAs($manager)->get(route('guests.index', [
            'gender' => QuotationGuest::GENDER_FEMALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_CHILDREN,
            'id_type' => QuotationGuest::ID_TYPE_VISA,
        ]));

        $filtered->assertOk();
        $this->assertCount(1, $filtered->viewData('guestRows'));
        $this->assertSame('Special Guest', $filtered->viewData('guestRows')[0]['guest_name']);
    }

    public function test_guest_index_only_lists_records_from_accessible_quotations(): void
    {
        $owner = $this->makeGuestManager();
        $otherManager = $this->makeGuestManager();

        $ownerQuotation = $this->makeGuestQuotation($owner);
        $otherQuotation = $this->makeGuestQuotation($otherManager);

        $this->makeQuotationGuest($ownerQuotation, ['guest_name' => 'Owner Guest']);
        $this->makeQuotationGuest($otherQuotation, ['guest_name' => 'Other Guest']);

        $response = $this->actingAs($owner)->get(route('guests.index'));

        $response->assertOk();
        $rows = collect($response->viewData('guestRows'));

        $this->assertCount(1, $rows);
        $this->assertSame('Owner Guest', $rows->first()['guest_name']);
    }

    public function test_inaccessible_quotation_cannot_be_used_to_create_a_guest(): void
    {
        $owner = $this->makeGuestManager();
        $otherManager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($owner);

        $response = $this->actingAs($otherManager)->post(route('guests.store'), [
            'quotation_id' => $quotation->id,
            'guest_name' => 'Unauthorized Guest',
            'gender' => QuotationGuest::GENDER_MALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_ADULT,
            'id_type' => QuotationGuest::ID_TYPE_PASSPORT,
            'id_number' => 'NOPE-123',
            'id_document' => UploadedFile::fake()->image('passport.jpg'),
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('quotation_guests', 0);
    }

    public function test_guest_information_can_be_updated_without_requiring_a_new_document(): void
    {
        $manager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($manager);
        $guest = $this->makeQuotationGuest($quotation);
        Storage::disk('local')->put($guest->id_document_path, 'private-document');

        $response = $this->actingAs($manager)->put(route('guests.update', $guest), [
            'guest_name' => 'John Updated',
            'mandarin_name' => 'Zhang Updated',
            'gender' => QuotationGuest::GENDER_MALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_ADULT,
            'contact' => '+62 812 0000 0000',
            'id_type' => QuotationGuest::ID_TYPE_PASSPORT,
            'id_number' => 'A12345678',
        ]);

        $response->assertRedirect(route('guests.show', $guest));
        $response->assertSessionHasNoErrors();

        $guest->refresh();
        $this->assertSame('John Updated', $guest->guest_name);
        $this->assertSame('Zhang Updated', $guest->mandarin_name);
        $this->assertSame($quotation->id, (int) $guest->quotation_id);
        $this->assertTrue(Storage::disk('local')->exists($guest->id_document_path));
    }

    public function test_deleting_a_guest_removes_the_private_identity_document(): void
    {
        $manager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($manager);
        $guest = $this->makeQuotationGuest($quotation);
        $documentPath = $guest->id_document_path;
        Storage::disk('local')->put($documentPath, 'private-document');

        $response = $this->actingAs($manager)->delete(route('guests.destroy', $guest));

        $response->assertRedirect(route('guests.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('quotation_guests', ['id' => $guest->id]);
        $this->assertFalse(Storage::disk('local')->exists($documentPath));
    }

    public function test_guest_pages_and_documents_reject_users_without_quotation_access(): void
    {
        $owner = $this->makeGuestManager();
        $intruder = $this->makeGuestManager();

        $quotation = $this->makeGuestQuotation($owner);
        $guest = $this->makeQuotationGuest($quotation);
        Storage::disk('local')->put($guest->id_document_path, 'private-document');

        $this->actingAs($intruder)->get(route('guests.show', $guest))->assertForbidden();
        $this->actingAs($intruder)->get(route('guests.edit', $guest))->assertForbidden();
        $this->actingAs($intruder)->get(route('guests.document', $guest))->assertForbidden();
        $this->actingAs($intruder)->delete(route('guests.destroy', $guest))->assertForbidden();

        $this->assertDatabaseHas('quotation_guests', ['id' => $guest->id]);
    }

    public function test_guest_document_can_only_be_viewed_through_the_authorized_route(): void
    {
        $manager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($manager);
        $guest = $this->makeQuotationGuest($quotation);
        Storage::disk('local')->put($guest->id_document_path, 'private-document');

        $response = $this->actingAs($manager)->get(route('guests.document', $guest));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_standalone_guest_records_remain_compatible_with_quotation_voucher_snapshots(): void
    {
        $manager = $this->makeGuestManager();
        $quotation = $this->makeGuestQuotation($manager);

        $this->actingAs($manager)->post(route('guests.store'), [
            'quotation_id' => $quotation->id,
            'guest_name' => 'John Smith',
            'mandarin_name' => 'Zhang Wei',
            'gender' => QuotationGuest::GENDER_MALE,
            'guest_type' => QuotationGuest::GUEST_TYPE_ADULT,
            'id_type' => QuotationGuest::ID_TYPE_PASSPORT,
            'id_number' => 'A12345678',
            'id_document' => UploadedFile::fake()->image('passport.jpg'),
        ])->assertSessionHasNoErrors();

        $quotation->load(['inquiry.customer', 'guests']);

        $this->assertCount(1, $quotation->guests);
        $this->assertSame('John Smith (Zhang Wei)', $quotation->guests->first()->displayName());

        $service = app(QuotationVoucherService::class);
        $snapshotMethod = new ReflectionMethod($service, 'buildCustomerSnapshot');
        $snapshotMethod->setAccessible(true);
        $snapshot = $snapshotMethod->invoke($service, $quotation);

        $this->assertSame('John Smith', $snapshot['guests'][0]['name']);
        $this->assertSame('Zhang Wei', $snapshot['guests'][0]['mandarin_name']);
        $this->assertStringContainsString('John Smith (Zhang Wei)', $snapshot['guest_names']);
    }

    private function makeGuestManager(): User
    {
        $user = $this->makeGuestUser();
        $permissions = [
            'module.customer_management.access',
            'module.customer_management.read',
            'module.customer_management.create',
            'module.customer_management.update',
            'module.customer_management.delete',
        ];

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}

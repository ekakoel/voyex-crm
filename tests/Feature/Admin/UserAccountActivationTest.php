<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\BlockSuperAdminTarget;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureModulePermission;
use App\Http\Middleware\PermissionOrSuperAdmin;
use App\Models\User;
use App\Notifications\EmployeeAccountActivation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use RuntimeException;

class UserAccountActivationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->withoutMiddleware([
            BlockSuperAdminTarget::class,
            EnsureModuleEnabled::class,
            EnsureModulePermission::class,
            PermissionOrSuperAdmin::class,
        ]);
    }

    public function test_add_employee_hides_password_inputs_and_sends_an_activation_link(): void
    {
        Notification::fake();
        $role = Role::create(['name' => 'Employee', 'guard_name' => 'web']);
        $this->get(route('users.create'))
            ->assertOk()
            ->assertDontSee('name="password"', false)
            ->assertDontSee('name="password_confirmation"', false);

        $response = $this->post(route('users.store'), [
            'name' => 'New Employee',
            'email' => 'new.employee@example.test',
            'roles' => [$role->name],
        ]);

        $employee = User::query()->where('email', 'new.employee@example.test')->firstOrFail();
        $response->assertRedirect(route('users.index', ['newly_added' => $employee->id]))
            ->assertSessionHas('success', ui_phrase('Employee created successfully.'));
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('data-new-employee="1"', false)
            ->assertSee(ui_phrase('New'));

        $this->assertTrue(Hash::check('password', $employee->password));
        $this->assertTrue($employee->hasRole($role));
        Notification::assertSentTo($employee, EmployeeAccountActivation::class);

        $notification = Notification::sent($employee, EmployeeAccountActivation::class)->first();
        $mail = $notification->toMail($employee);
        $this->assertSame(parse_url(route('password.reset', [
            'token' => $this->tokenFromUrl($mail->actionUrl),
            'email' => $employee->email,
        ]), PHP_URL_PATH), parse_url($mail->actionUrl, PHP_URL_PATH));
        parse_str((string) parse_url($mail->actionUrl, PHP_URL_QUERY), $query);
        $this->assertSame($employee->email, $query['email'] ?? null);
        $this->assertSame(ui_phrase('Create Password'), $mail->actionText);
        $this->assertSame('Hello '.$employee->name.',', $mail->greeting);
    }

    public function test_validation_failure_shows_a_clear_add_employee_status(): void
    {
        $this->from(route('users.create'))
            ->post(route('users.store'), ['email' => 'not-an-email'])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['name', 'email', 'roles']);

        $this->get(route('users.create'))
            ->assertOk()
            ->assertSee(ui_phrase('Employee could not be added. Please check the information and try again.'));
    }

    public function test_email_failure_shows_warning_and_still_highlights_created_employee(): void
    {
        $role = Role::create(['name' => 'Employee', 'guard_name' => 'web']);
        Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP unavailable'));

        $response = $this->post(route('users.store'), [
            'name' => 'New Employee',
            'email' => 'new.employee@example.test',
            'roles' => [$role->name],
        ]);

        $employee = User::query()->where('email', 'new.employee@example.test')->firstOrFail();
        $response->assertRedirect(route('users.index', ['newly_added' => $employee->id]))
            ->assertSessionHas('warning', ui_phrase('The employee account was created, but the activation email could not be sent.'));

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee(ui_phrase('The employee account was created, but the activation email could not be sent.'))
            ->assertSee('data-new-employee="1"', false);
    }

    private function tokenFromUrl(string $url): string
    {
        preg_match('~/reset-password/([^?]+)~', $url, $matches);

        return $matches[1] ?? '';
    }
}

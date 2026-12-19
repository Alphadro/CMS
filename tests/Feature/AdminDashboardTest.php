<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_author_can_open_dashboard_and_content_modules(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $this->actingAs($author)->get('/admin')->assertOk()->assertSee('داشبورد مدیریت');
        foreach (['pages', 'applications', 'media', 'audio-video', 'categories'] as $module) {
            $this->get('/admin/'.$module)->assertOk();
        }
    }


    public function test_admin_modules_render_the_management_shell_and_javascript_asset(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        foreach (['pages', 'applications', 'media', 'audio-video', 'categories'] as $module) {
            $response = $this->actingAs($author)->get('/admin/'.$module);

            $response->assertOk()
                ->assertSee('id="item-form"', false)
                ->assertSee('id="table-body"', false)
                ->assertSee('id="notice"', false)
                ->assertSee('id="pagination"', false)
                ->assertSee('assets/admin/form-record.js')
                ->assertSee('assets/admin/admin.js');
        }
    }

    public function test_menu_and_settings_admin_screens_are_available_to_content_editors(): void
    {
        $author = $this->userWithRole(UserRole::Author);

        $this->actingAs($author)->get('/admin/menus')
            ->assertOk()
            ->assertSee('id="menu-form"', false)
            ->assertSee('assets/admin/site-management.js');

        $this->actingAs($author)->get('/admin/settings')
            ->assertOk()
            ->assertSee('id="settings-form"', false)
            ->assertSee('assets/admin/site-management.js');

        $this->actingAs($author)->get('/admin/application-reports')
            ->assertOk()
            ->assertSee('گزارش‌ها و پیشنهادهای کاربران')
            ->assertSee('assets/admin/admin.js');
    }

    public function test_user_deactivated_during_a_web_session_is_logged_out_and_redirected(): void
    {
        $inactiveAuthor = $this->userWithRole(UserRole::Author, false);

        $this->actingAs($inactiveAuthor)
            ->get('/admin')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_without_content_editor_role_is_forbidden(): void
    {
        $user = User::query()->create([
            'name' => 'No CMS Role',
            'email' => 'no-role-'.Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
            'role' => UserRole::Author,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_unknown_admin_module_returns_not_found(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Author))
            ->get('/admin/unknown')
            ->assertNotFound();
    }

    private function userWithRole(UserRole $role, bool $active = true): User
    {
        $user = User::query()->create([
            'name' => $role->value,
            'email' => Str::lower($role->value).'-'.Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
            'role' => $role,
            'is_active' => $active,
        ]);
        $assignedRole = Role::query()->where('normalized_name', mb_strtoupper($role->value))->firstOrFail();
        $user->roles()->attach($assignedRole);

        return $user;
    }
}

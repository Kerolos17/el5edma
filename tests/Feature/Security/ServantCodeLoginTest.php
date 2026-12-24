<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Enums\UserRole;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Services\CodeLoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServantCodeLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public static function privilegedRoles(): array
    {
        return [[UserRole::SuperAdmin], [UserRole::ServiceLeader], [UserRole::FamilyLeader]];
    }

    #[DataProvider('privilegedRoles')]
    public function test_admins_and_leaders_cannot_sign_in_with_a_code(UserRole $role): void
    {
        User::factory()->create(['role' => $role, 'personal_code' => 'ABCD2345', 'is_active' => true]);

        $this->post(route('login.code'), ['code' => 'ABCD2345'])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_new_code_is_accepted_in_any_case_and_with_separators(): void
    {
        $user = User::factory()->create(['personal_code' => 'ABCD2345', 'is_active' => true]);

        $this->post(route('login.code'), ['code' => 'abcd-2345']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_guessing_old_codes_never_blocks_the_long_codes(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = User::factory()->create(['personal_code' => 'ABCD2345', 'is_active' => true]);

        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.' . $i])
                ->post(route('login.code'), ['code' => '000000']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post(route('login.code'), ['code' => 'ABCD2345']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_admin_login_tab_shares_the_same_limits(): void
    {
        for ($i = 0; $i < 30; $i++) {
            RateLimiter::hit(CodeLoginService::LEGACY_LIMITER_KEY, 3600);
        }
        User::factory()->create(['personal_code' => '654321', 'is_active' => true]);

        Livewire::test(Login::class)->set('personalCode', '654321')->call('loginWithCode')
            ->assertHasErrors('personalCode');

        $this->assertGuest();
    }

    public function test_email_login_locks_one_account_after_repeated_failures(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        for ($i = 0; $i < 11; $i++) {
            $page = Livewire::test(Login::class)
                ->set('data.email', $user->email)->set('data.password', 'wrong-password')
                ->call('authenticate');
        }

        $this->assertStringNotContainsString(__('filament-panels::auth/pages/login.messages.failed'), $page->errors()->first('data.email'));
    }

    public function test_rotate_command_replaces_only_old_format_servant_codes(): void
    {
        $old    = User::factory()->create(['personal_code' => '123456']);
        $new    = User::factory()->create(['personal_code' => 'ABCD2345']);
        $leader = User::factory()->create(['role' => UserRole::FamilyLeader, 'personal_code' => '111111']);

        $this->artisan('codes:rotate', ['--force' => true])->assertSuccessful();

        $this->assertSame(8, strlen($old->fresh()->personal_code));
        $this->assertSame('ABCD2345', $new->fresh()->personal_code);
        $this->assertSame('111111', $leader->fresh()->personal_code);
    }
}

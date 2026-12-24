<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServantHomeRedirectTest extends TestCase
{
    use RefreshDatabase;

    public static function entryPoints(): array
    {
        return [['/'], ['/app/dashboard']];
    }

    #[DataProvider('entryPoints')]
    public function test_servant_who_opened_the_app_first_lands_on_the_servant_dashboard(string $start): void
    {
        User::factory()->create(['personal_code' => 'ABCD2345', 'is_active' => true]);

        // A guest opening the PWA or the domain stores an "intended" page.
        $this->followingRedirects()->get($start);

        Livewire::test(Login::class)->set('personalCode', 'ABCD2345')->call('loginWithCode')
            ->assertRedirect(route('servant.dashboard'));
    }

    public function test_a_specific_page_is_still_honoured(): void
    {
        $servant = User::factory()->create(['is_active' => true]);
        session(['url.intended' => url('/app/visits')]);

        $this->assertSame(url('/app/visits'), $servant->postLoginUrl());
    }

    public function test_root_sends_a_signed_in_servant_home_and_others_to_the_app(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('servant.dashboard'));
        $this->actingAs(User::factory()->create(['role' => UserRole::FamilyLeader]))->get('/')->assertRedirect('/app/dashboard');
    }
}

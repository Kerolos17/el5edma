<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\WebApp\Dashboard;
use App\Models\Beneficiary;
use App\Models\ServiceGroup;
use App\Models\User;
use App\Models\Visit;
use App\Support\WebAppScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisibleBeneficiaryScopeTest extends TestCase
{
    use RefreshDatabase;

    public static function scopedRoles(): array
    {
        return [[UserRole::ServiceLeader], [UserRole::FamilyLeader], [UserRole::Servant]];
    }

    #[DataProvider('scopedRoles')]
    public function test_visits_of_other_groups_stay_hidden(UserRole $role): void
    {
        $user  = User::factory()->create(['role' => $role]);
        $mine  = ServiceGroup::factory()->create($role === UserRole::ServiceLeader ? ['service_leader_id' => $user->id] : []);
        $other = ServiceGroup::factory()->create();
        $user->update(['service_group_id' => $mine->id]);

        $visible = Visit::factory()->create(['beneficiary_id' => Beneficiary::factory()->create(['service_group_id' => $mine->id])->id]);
        Visit::factory()->create(['beneficiary_id' => Beneficiary::factory()->create(['service_group_id' => $other->id])->id]);

        $this->assertSame([$visible->id], WebAppScope::visits($user->fresh())->pluck('id')->all());
    }

    public function test_dashboard_critical_count_is_open_critical_visits(): void
    {
        $admin       = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $beneficiary = Beneficiary::factory()->create(['health_status' => 'good']);
        Visit::factory()->create(['beneficiary_id' => $beneficiary->id, 'is_critical' => true]);
        Visit::factory()->create(['beneficiary_id' => $beneficiary->id, 'is_critical' => true, 'critical_resolved_at' => now()]);
        Beneficiary::factory()->create(['health_status' => 'critical']);

        Livewire::actingAs($admin)->test(Dashboard::class)
            ->assertViewHas('stats', fn (array $stats) => $stats[3]['value'] === 1)
            ->assertViewHas('criticalCases', fn ($list) => $list->pluck('id')->all() === [$beneficiary->id]);
    }
}

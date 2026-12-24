<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Models\Beneficiary;
use App\Models\MinistryNotification;
use App\Models\ServiceGroup;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendUnvisitedAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerts_only_for_beneficiaries_without_a_recent_visit(): void
    {
        Queue::fake();
        $servant = User::factory()->create(['is_active' => true]);
        $group   = ServiceGroup::factory()->create();
        $make    = fn () => Beneficiary::factory()->create([
            'service_group_id' => $group->id, 'assigned_servant_id' => $servant->id, 'status' => 'active',
        ]);

        [$never, $stale, $recent] = [$make(), $make(), $make()];
        Visit::factory()->create(['beneficiary_id' => $stale->id, 'visit_date' => now()->subDays(20), 'created_by' => $servant->id]);
        Visit::factory()->create(['beneficiary_id' => $recent->id, 'visit_date' => now()->subDays(3), 'created_by' => $servant->id]);

        $this->artisan('reminders:unvisited')->assertSuccessful();

        $alerts = MinistryNotification::where('user_id', $servant->id)->where('type', 'unvisited_alert')->get();
        $ids    = $alerts->map(fn ($n) => (int) $n->data['beneficiary_id'])->sort()->values()->all();

        $this->assertSame([$never->id, $stale->id], $ids);
        $this->assertSame('20', $alerts->first(fn ($n) => (int) $n->data['beneficiary_id'] === $stale->id)->data['days_unvisited']);
    }
}

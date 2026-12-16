<?php

declare(strict_types=1);

namespace Tests\Feature\WebApp;

use App\Enums\UserRole;
use App\Livewire\WebApp\ScheduledVisitsPage;
use App\Livewire\WebApp\UsersPage;
use App\Livewire\WebApp\VisitsPage;
use App\Models\Beneficiary;
use App\Models\ServiceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\CreatesTestUsers;

/**
 * Form dropdown options (every beneficiary, every servant, ...) are only
 * rendered inside modals, so they must not be queried while the modal is
 * closed, and must be fully available once it opens.
 */
class LazyFormOptionsTest extends TestCase
{
    use CreatesTestUsers;
    use RefreshDatabase;

    #[Test]
    public function beneficiary_options_load_only_when_the_visit_form_is_open(): void
    {
        $admin = $this->createSuperAdmin();
        Beneficiary::factory()->count(3)->create(['service_group_id' => ServiceGroup::factory()->create()->id]);

        Livewire::actingAs($admin)->test(VisitsPage::class)
            ->assertViewHas('beneficiaryOptions', fn ($options) => $options->isEmpty())
            ->call('openVisitForm')
            ->assertViewHas('beneficiaryOptions', fn ($options) => $options->count() === 3);
    }

    #[Test]
    public function servant_options_load_only_when_the_scheduled_visit_form_is_open(): void
    {
        $admin = $this->createSuperAdmin();
        $group = ServiceGroup::factory()->create();
        $this->createServant($group);
        Beneficiary::factory()->create(['service_group_id' => $group->id]);

        // The beneficiary factory may create servants too, so compare against the DB.
        $servants = User::where('role', UserRole::Servant)->count();
        $this->assertGreaterThan(0, $servants);

        Livewire::actingAs($admin)->test(ScheduledVisitsPage::class)
            ->assertViewHas('servantOptions', fn ($options) => $options->isEmpty())
            ->assertViewHas('beneficiaryOptions', fn ($options) => $options->isEmpty())
            ->call('openScheduledVisitForm')
            ->assertViewHas('servantOptions', fn ($options) => $options->count() === $servants)
            ->assertViewHas('beneficiaryOptions', fn ($options) => $options->count() === 1);
    }

    #[Test]
    public function user_form_options_load_only_when_the_user_form_is_open(): void
    {
        $admin = $this->createSuperAdmin();
        ServiceGroup::factory()->count(2)->create();

        Livewire::actingAs($admin)->test(UsersPage::class)
            ->assertViewHas('userServiceGroupOptions', fn ($options) => $options->isEmpty())
            ->call('openUserForm')
            ->assertViewHas('userServiceGroupOptions', fn ($options) => $options->count() === 2);
    }
}

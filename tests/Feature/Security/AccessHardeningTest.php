<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Enums\UserRole;
use App\Exports\BeneficiariesExport;
use App\Livewire\WebApp\ProfilePage;
use App\Livewire\WebApp\ServiceGroupsPage;
use App\Models\Beneficiary;
use App\Models\JoinRequest;
use App\Models\ServiceGroup;
use App\Models\User;
use App\Services\JoinRequestReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AccessHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_family_leader_cannot_move_or_disable_their_group(): void
    {
        $serviceLeader = User::factory()->create(['role' => UserRole::ServiceLeader]);
        $other         = User::factory()->create(['role' => UserRole::ServiceLeader]);
        $group         = ServiceGroup::factory()->create(['service_leader_id' => $serviceLeader->id, 'is_active' => true]);
        $leader        = User::factory()->create(['role' => UserRole::FamilyLeader, 'service_group_id' => $group->id]);
        $group->update(['leader_id' => $leader->id]);

        Livewire::actingAs($leader)
            ->test(ServiceGroupsPage::class)
            ->call('openServiceGroupForm', $group->id)
            ->set('serviceGroupName', 'اسم جديد')
            ->set('serviceGroupServiceLeaderId', $other->id)
            ->set('serviceGroupIsActive', false)
            ->call('saveServiceGroup')
            ->assertHasNoErrors();

        $group->refresh();
        $this->assertSame('اسم جديد', $group->name);
        $this->assertSame($serviceLeader->id, $group->service_leader_id);
        $this->assertSame($leader->id, $group->leader_id);
        $this->assertTrue((bool) $group->is_active);
    }

    public function test_family_leader_cannot_suspend_a_higher_role(): void
    {
        $group  = ServiceGroup::factory()->create();
        $leader = User::factory()->create(['role' => UserRole::FamilyLeader, 'service_group_id' => $group->id]);
        $senior = User::factory()->create(['role' => UserRole::ServiceLeader, 'service_group_id' => $group->id]);

        JoinRequest::query()->forceCreate([
            'user_id'          => $senior->id,
            'service_group_id' => $group->id,
            'desired_role'     => 'service_leader',
            'status'           => JoinRequest::STATUS_APPROVED,
        ]);

        $this->expectException(ValidationException::class);

        app(JoinRequestReviewService::class)->suspend($senior, $leader);
    }

    public function test_password_change_ends_other_sessions(): void
    {
        $user = User::factory()->create(['role' => UserRole::FamilyLeader, 'password' => 'old-password-1']);
        DB::table('sessions')->insert(['id' => 'stolen', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        Livewire::actingAs($user)
            ->test(ProfilePage::class)
            ->set('currentPassword', 'old-password-1')
            ->set('newPassword', 'new-password-2')
            ->set('newPasswordConfirmation', 'new-password-2')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'stolen']);
    }

    public function test_beneficiary_export_keeps_formulas_as_text(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        Beneficiary::factory()->create(['full_name' => '=1+1', 'status' => 'active']);

        $file = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, Excel::raw(new BeneficiariesExport($admin), \Maatwebsite\Excel\Excel::XLSX));

        $cell = IOFactory::createReader('Xlsx')->load($file)->getActiveSheet()->getCell('A2');
        unlink($file);

        $this->assertSame('=1+1', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
    }

    public function test_cross_origin_headers_are_sent(): void
    {
        $this->get('/register')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }
}

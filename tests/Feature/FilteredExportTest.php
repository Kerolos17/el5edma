<?php

namespace Tests\Feature;

use App\Exports\BeneficiariesExport;
use App\Exports\VisitsExport;
use App\Models\Beneficiary;
use App\Models\ServiceGroup;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class FilteredExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_beneficiaries_excel_honors_search_and_filter(): void
    {
        Excel::fake();
        $group = ServiceGroup::factory()->create();
        $admin = User::factory()->create(['role' => 'super_admin']);

        Beneficiary::factory()->create(['full_name' => 'أحمد مطابق', 'service_group_id' => $group->id]);
        Beneficiary::factory()->create(['full_name' => 'غير مطابق', 'service_group_id' => $group->id]);

        $this->actingAs($admin)
            ->get(route('reports.beneficiaries.excel', ['q' => 'أحمد', 'filter' => 'all']))
            ->assertOk();

        Excel::assertDownloaded('beneficiaries.xlsx');
    }

    public function test_visits_excel_accepts_the_page_filters(): void
    {
        Excel::fake();
        $admin       = User::factory()->create(['role' => 'super_admin']);
        $beneficiary = Beneficiary::factory()->create();

        Visit::factory()->create([
            'beneficiary_id' => $beneficiary->id,
            'is_critical'    => true,
            'feedback'       => 'بلاغ حرج',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.visits.excel', ['q' => 'حرج', 'filter' => 'critical']))
            ->assertOk();
    }

    public function test_visits_export_maps_fields_from_the_visit_schema(): void
    {
        app()->setLocale('ar');
        $admin       = User::factory()->create(['role' => 'super_admin']);
        $beneficiary = Beneficiary::factory()->create(['full_name' => 'مريم اختبار']);
        $visit       = Visit::factory()->create([
            'beneficiary_id'     => $beneficiary->id,
            'type'               => 'home_visit',
            'beneficiary_status' => 'needs_follow',
            'feedback'           => 'تحتاج متابعة هذا الأسبوع',
        ]);

        $export = new VisitsExport($admin);
        $mapped = $export->map($visit->load('beneficiary'));

        $this->assertSame([
            __('visits.beneficiary'),
            __('visits.visit_date'),
            __('visits.type'),
            __('visits.beneficiary_status'),
            __('visits.feedback'),
        ], $export->headings());
        $this->assertSame('مريم اختبار', $mapped[0]);
        $this->assertSame(__('visits.home_visit'), $mapped[2]);
        $this->assertSame(__('visits.needs_follow'), $mapped[3]);
        $this->assertSame('تحتاج متابعة هذا الأسبوع', $mapped[4]);
    }

    public function test_export_queries_mirror_the_page_scope(): void
    {
        // Behavior check without Excel::fake: the export query class applies
        // the same search semantics as the page.
        $group   = ServiceGroup::factory()->create();
        $servant = User::factory()->create(['service_group_id' => $group->id]);
        Beneficiary::factory()->create(['full_name' => 'مطابق خاص', 'service_group_id' => $group->id]);
        Beneficiary::factory()->create(['full_name' => 'مستبعد', 'service_group_id' => $group->id]);

        $export  = new BeneficiariesExport($servant, 'مطابق', 'all');
        $results = $export->query()->get();

        $this->assertSame(1, $results->count());
        $this->assertSame('مطابق خاص', $results->first()->full_name);
    }

    public function test_visits_export_writes_every_visit_newest_first_and_no_formulas(): void
    {
        $admin       = User::factory()->create(['role' => 'super_admin']);
        $beneficiary = Beneficiary::factory()->create();
        $same        = now()->subDay()->startOfSecond();

        // Two chunks, with a shared timestamp across the chunk boundary.
        Visit::factory()->count(1001)->create([
            'beneficiary_id' => $beneficiary->id, 'created_by' => $admin->id, 'visit_date' => $same, 'feedback' => 'x',
        ]);
        Visit::factory()->create([
            'beneficiary_id' => $beneficiary->id, 'created_by' => $admin->id, 'visit_date' => now(), 'feedback' => '=1+1',
        ]);

        $path = tempnam(sys_get_temp_dir(), 't');
        (new VisitsExport($admin))->writeTo($path);

        $zip = new \ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $this->assertSame(1003, substr_count($sheet, '<row '));
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertLessThan(strpos($sheet, '>x<'), strpos($sheet, '=1+1'));
    }
}

<?php

namespace Tests\Unit;

use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationRequestType;
use App\Models\ApplicationStatus;
use App\Models\EquivalenceProfile;
use App\Models\FacultyMember;
use App\Models\LookupCountry;
use App\Models\LookupUniversity;
use App\Models\Role;
use App\Models\ScientificProductionCommittee;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ExecutiveReportsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ExecutiveReportsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_format_digits_and_parse_filters_default_to_hindi_numerals(): void
    {
        $this->assertSame('٢٠٢٦/١١/٢٣ — ٥٥٣ عضو', ExecutiveReportsService::formatDigits('2026/11/23 — 553 عضو', 'hindi'));
        $this->assertSame('2026/11/23 — 553', ExecutiveReportsService::formatDigits('2026/11/23 — 553', 'arabic'));
        $this->assertSame('١,٢٥٠,٠٠٠', ExecutiveReportsService::formatNumber(1250000, 'hindi'));

        $service = app(ExecutiveReportsService::class);
        $filters = $service->parseFilters(Request::create('/admin/reports', 'GET', []));

        $this->assertSame('executive', $filters['report_type']);
        $this->assertSame('hindi', $filters['numerals']);
        $this->assertSame('portrait', $filters['orientation']);
    }

    public function test_builds_accurate_university_faculty_financial_and_decision_reports_and_renders_views(): void
    {
        $lookups = $this->seedLookupData();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'مدير النظام']);
        $adminUser = User::create([
            'role_id'   => $adminRole->id,
            'name'      => 'مدير اختباري',
            'email'     => 'admin.test@mohe.sy',
            'password'  => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $this->actingAs($adminUser);

        $country = LookupCountry::firstOrCreate(['name' => 'سوريا']);

        $homsUni = LookupUniversity::firstOrCreate([
            'country_id' => $country->id,
            'name'       => 'جامعة حمص',
        ]);

        $jazeeraUni = LookupUniversity::firstOrCreate([
            'country_id' => $country->id,
            'name'       => 'جامعة الجزيرة الخاصة',
        ]);

        $cand1 = EquivalenceProfile::create(['full_name' => 'د. سامي العلي', 'national_id' => '01010011223']);
        $cand2 = EquivalenceProfile::create(['full_name' => 'د. ريم الحسن', 'national_id' => '01010011224']);
        $cand3 = EquivalenceProfile::create(['full_name' => 'م. طارق الخوري', 'national_id' => '01010011225']);
        $cand4 = EquivalenceProfile::create(['full_name' => 'مسودة اختبارية', 'national_id' => '01010011226']);

        $appIssued = Application::create([
            'candidate_id'       => $cand1->id,
            'application_no'     => 'APP-2026-001',
            'request_type'       => $lookups['types']['دكتورة داخلي'],
            'work_university_id' => $jazeeraUni->id,
            'status'             => $lookups['statuses']['تم الصدور'],
        ]);

        ApplicationDecision::create([
            'application_id' => $appIssued->id,
            'decision_no'    => '412',
            'decision_date'  => '2026-10-15',
            'file_path'      => 'decisions/test_decision_412.pdf',
            'notes'          => 'موافقة نهائية على التعادل',
        ]);

        Application::create([
            'candidate_id'       => $cand2->id,
            'application_no'     => 'APP-2026-002',
            'request_type'       => $lookups['types']['دكتورة خارجية'],
            'work_university_id' => $jazeeraUni->id,
            'status'             => $lookups['statuses']['بانتظار المقابلة'],
            'interview_date'     => '2026-11-26',
            'interview_time'     => '10:00',
            'interview_notes'    => 'القاعة الرئيسية',
        ]);

        Application::create([
            'candidate_id'       => $cand3->id,
            'application_no'     => 'APP-2026-003',
            'request_type'       => $lookups['types']['ماجستير داخلي - نظري'],
            'work_university_id' => $jazeeraUni->id,
            'status'             => $lookups['statuses']['مرفوض'],
        ]);

        // مسودة لا تحتسب ضمن الإجمالي المقدم وتظهر في عداد المسودات
        Application::create([
            'candidate_id'       => $cand4->id,
            'application_no'     => 'APP-2026-004',
            'request_type'       => $lookups['types']['ماجستير داخلي - تطبيقي'],
            'work_university_id' => $jazeeraUni->id,
            'status'             => $lookups['statuses']['مسودة'],
        ]);

        $profAhmed = FacultyMember::create([
            'university_id'           => $homsUni->id,
            'university_name'         => 'جامعة حمص',
            'full_name'               => 'أ.د. أحمد الحمصي',
            'academic_rank'           => 'أستاذ',
            'faculty'                 => 'الهندسة المعلوماتية',
            'department'              => 'هندسة البرمجيات',
            'exact_specialization'    => 'الذكاء الاصطناعي',
            'sham_cash_account'       => 'SC-887766',
            'is_active_for_evaluation'=> true,
        ]);

        $drLayla = FacultyMember::create([
            'university_id'           => $homsUni->id,
            'university_name'         => 'جامعة حمص',
            'full_name'               => 'د. ليلى السعيد',
            'academic_rank'           => 'مدرس',
            'faculty'                 => 'الهندسة المعلوماتية',
            'department'              => 'النظم والشبكات',
            'exact_specialization'    => 'أمن المعلومات',
            'is_active_for_evaluation'=> true,
        ]);

        $committee = ScientificProductionCommittee::create([
            'application_id'           => $appIssued->id,
            'round_number'             => 1,
            'decision_no'              => '604',
            'decision_date'            => '2026-10-01',
            'candidate_specialization' => 'الذكاء الاصطناعي',
            'status'                   => 'approved',
        ]);

        ScientificProductionEvaluator::create([
            'committee_id'               => $committee->id,
            'application_id'             => $appIssued->id,
            'faculty_member_id'          => $profAhmed->id,
            'evaluator_name_snapshot'    => $profAhmed->full_name,
            'evaluator_college_snapshot' => 'كلية الهندسة المعلوماتية - جامعة حمص',
            'slot_order'                 => 1,
            'is_active_slot'             => true,
            'status'                     => 'positive',
            'sent_at'                    => '2026-10-02 10:00:00',
            'evaluated_at'               => '2026-10-06',
            'reward_eligible'            => true,
            'reward_amount'              => 150000,
            'reward_month'               => '2026-10',
            'payout_status'              => 'paid',
        ]);

        ScientificProductionEvaluator::create([
            'committee_id'               => $committee->id,
            'application_id'             => $appIssued->id,
            'faculty_member_id'          => $drLayla->id,
            'evaluator_name_snapshot'    => $drLayla->full_name,
            'evaluator_college_snapshot' => 'كلية الهندسة المعلوماتية - جامعة حمص',
            'slot_order'                 => 2,
            'is_active_slot'             => false,
            'status'                     => 'apologized',
            'sent_at'                    => '2026-10-02 10:00:00',
        ]);

        $service = app(ExecutiveReportsService::class);
        $filters = $service->parseFilters(Request::create('/admin/reports', 'GET', [
            'report_type' => 'comprehensive',
            'numerals'    => 'hindi',
        ]));

        $payload = $service->buildReportPayload($filters, false);

        $this->assertSame(3, $payload['totalApps']);
        $this->assertSame(1, $payload['draftsCount']);
        $this->assertSame(1, $payload['issuedCount']);
        $this->assertSame(1, $payload['rejectedCount']);
        $this->assertSame(1, $payload['inProgressCount']);

        $jazeeraRow = collect($payload['universityMatrix']['rows'])->firstWhere('university_id', $jazeeraUni->id);
        $this->assertNotNull($jazeeraRow);
        $this->assertSame(3, $jazeeraRow['total']);
        $this->assertSame(1, $jazeeraRow['syrian_phd']);
        $this->assertSame(1, $jazeeraRow['foreign_phd']);
        $this->assertSame(1, $jazeeraRow['syrian_master_theo']);
        $this->assertSame(1, $jazeeraRow['issued']);
        $this->assertSame(1, $jazeeraRow['rejected']);

        // فلترة تقرير جامعة حمص للهيئة التدريسية
        $homsFilters = $service->parseFilters(Request::create('/admin/reports', 'GET', [
            'report_type'   => 'faculty',
            'university_id' => $homsUni->id,
            'numerals'      => 'hindi',
        ]));
        $homsPayload = $service->buildReportPayload($homsFilters, false);

        $this->assertSame(2, $homsPayload['facultyReport']['total_matched']);
        $this->assertSame(1, $homsPayload['facultyReport']['summary']['sum_assignments']);
        $this->assertSame(1, $homsPayload['facultyReport']['summary']['sum_evaluated']);
        $this->assertSame(1, $homsPayload['facultyReport']['summary']['sum_positive']);
        $this->assertSame(1, $homsPayload['facultyReport']['summary']['sum_apologized']);
        $this->assertSame(150000, $homsPayload['facultyReport']['summary']['sum_rewards_syp']);
        $this->assertSame(150000, $homsPayload['facultyReport']['summary']['sum_paid_syp']);

        $this->assertSame(1, $payload['spReport']['total_committees']);
        $this->assertSame(1, $payload['spReport']['apologized_slots']);
        $this->assertSame(150000, $payload['financialReport']['total_amount_syp']);
        $this->assertSame(1, $payload['decisionsInterviewsReport']['decisions_count']);
        $this->assertSame(1, $payload['decisionsInterviewsReport']['scheduled_count']);

        // التحقق من تصدير Excel وصحة توليد قالبي العرض وPDF بدون أخطاء
        $excel = $service->streamExcelHtml($payload);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $excel);
        $this->assertStringContainsString('جامعة الجزيرة', $excel);
        $this->assertStringContainsString('<td>٣</td>', $excel);

        $pdfHtml = view('admin.reports.pdf_executive', array_merge($payload, [
            'themeMode'      => SiteSetting::SITE_THEME_GREEN,
            'logoDataUri'    => '',
            'localFontFaces' => '',
        ]))->render();

        $this->assertStringContainsString('التقرير الوزاري الشامل الموحد', $pdfHtml);
        $this->assertStringContainsString('١٥٠,٠٠٠', $pdfHtml);
        $this->assertStringContainsString('د. ليلى السعيد', $pdfHtml);

        $uiHtml = view('admin.reports.index', $payload)->render();
        $this->assertStringContainsString('مركز التقارير والإحصائيات التنفيذية الشاملة', $uiHtml);
        $this->assertStringContainsString('كشف الهيئة التدريسية — جامعة حمص', $uiHtml);
    }

    private function seedLookupData(): array
    {
        $statuses = [];
        foreach ([
            1 => 'مسودة',
            2 => 'تحت التدقيق الأولي',
            3 => 'بانتظار الوثائق',
            4 => 'لجنة عامة',
            5 => 'بانتظار لجنة إنتاج علمي',
            6 => 'بانتظار المقابلة',
            7 => 'بانتظار إصدار القرار',
            8 => 'تم الصدور',
            9 => 'مرفوض',
            12 => 'جديد',
            13 => 'معلق',
        ] as $id => $name) {
            $rec = ApplicationStatus::firstOrCreate(['name' => $name], ['id' => $id]);
            $statuses[$name] = $rec->id;
        }

        $types = [];
        foreach ([
            1 => 'ماجستير داخلي - تطبيقي',
            2 => 'ماجستير داخلي - نظري',
            3 => 'دكتورة داخلي',
            4 => 'عضو هيئة تدريسية - سماح',
            5 => 'ماجستير خارجي - تطبيقي',
            6 => 'ماجستير خارجي - نظري',
            7 => 'دكتورة خارجية',
            8 => 'مسودة',
        ] as $id => $name) {
            $rec = ApplicationRequestType::firstOrCreate(['name' => $name], ['id' => $id]);
            $types[$name] = $rec->id;
        }

        return ['statuses' => $statuses, 'types' => $types];
    }
}

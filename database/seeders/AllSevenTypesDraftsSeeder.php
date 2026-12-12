<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationExperience;
use App\Models\Education;
use App\Models\EducationAttachment;
use App\Models\EducationResidence;
use App\Models\EquivalenceProfile;
use App\Models\LookupAttachmentType;
use App\Models\LookupCountry;
use App\Models\LookupEducationLevel;
use App\Models\LookupUniversity;
use App\Models\User;
use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AllSevenTypesDraftsSeeder extends Seeder
{
    private ?Arabic $arabic = null;

    /**
     * حذف كافة المعاملات والبيانات التشغيلية السابقة مع الحفاظ على الكادر التدريسي والمستخدمين والثوابت،
     * ثم إنشاء 7 مسودات مكتملة بنسبة 90% تغطي جميع أنواع المعاملات السبعة في النظام للاختبار المباشر.
     */
    public function run(): void
    {
        // 1. تفريغ جميع المعاملات والمرشحين واللجان والقرارات السابقة فقط (مع بقاء 1,199 عضو هيئة تدريسية كما هم)
        $this->call(WipeSystemDataSeeder::class);

        // 2. تجهيز الدول والجامعات المرجعية وحساب الجامعة
        $syria   = LookupCountry::firstOrCreate(['name' => 'سوريا']);
        $egypt   = LookupCountry::where('name', 'مصر')->first() ?? LookupCountry::firstOrCreate(['name' => 'مصر']);
        $lebanon = LookupCountry::where('name', 'لبنان')->first() ?? LookupCountry::firstOrCreate(['name' => 'لبنان']);
        $france  = LookupCountry::where('name', 'فرنسا')->first() ?? LookupCountry::firstOrCreate(['name' => 'فرنسا']);
        $jordan  = LookupCountry::where('name', 'الأردن')->first() ?? LookupCountry::firstOrCreate(['name' => 'الأردن']);

        $alJazeeraUni = LookupUniversity::where('name', 'like', '%الجزيرة%')->first()
            ?? LookupUniversity::find(8)
            ?? LookupUniversity::create(['name' => 'جامعة الجزيرة الخاصة', 'country_id' => $syria->id]);

        $alJazeeraUser = User::where('university_id', $alJazeeraUni->id)->first()
            ?? User::where('email', 'uni_aljazeera@uni.edu.sy')->first()
            ?? User::whereNotNull('university_id')->first();

        $uniId = (int) $alJazeeraUni->id;
        $userId = (int) ($alJazeeraUser?->id ?? 3);

        $damascusUni = LookupUniversity::where('country_id', $syria->id)->where('name', 'like', '%دمشق%')->first()
            ?? LookupUniversity::firstOrCreate(['name' => 'جامعة دمشق'], ['country_id' => $syria->id]);
        $aleppoUni = LookupUniversity::where('country_id', $syria->id)->where('name', 'like', '%حلب%')->first()
            ?? LookupUniversity::firstOrCreate(['name' => 'جامعة حلب'], ['country_id' => $syria->id]);
        $cairoUni = LookupUniversity::where('country_id', $egypt->id)->where('name', 'like', '%القاهرة%')->first()
            ?? LookupUniversity::firstOrCreate(['name' => 'جامعة القاهرة'], ['country_id' => $egypt->id]);
        $lebaneseUni = LookupUniversity::where('country_id', $lebanon->id)->where('name', 'like', '%اللبنانية%')->first()
            ?? LookupUniversity::firstOrCreate(['name' => 'الجامعة اللبنانية'], ['country_id' => $lebanon->id]);
        $sorbonneUni = LookupUniversity::where('country_id', $france->id)->where('name', 'like', '%السوربون%')->first()
            ?? LookupUniversity::firstOrCreate(['name' => 'جامعة السوربون (Paris-Sorbonne)'], ['country_id' => $france->id]);

        $hsLevelId  = (int) (LookupEducationLevel::where('name', 'like', '%ثانوية%')->value('id') ?? 4);
        $baLevelId  = (int) (LookupEducationLevel::where('name', 'like', '%إجازة%')->value('id') ?? 1);
        $maLevelId  = (int) (LookupEducationLevel::where('name', 'like', '%ماجستير%')->value('id') ?? 2);
        $phdLevelId = (int) (LookupEducationLevel::where('name', 'like', '%دكتوراه%')->value('id') ?? 3);

        // ضمان وجود جميع أنواع المرفقات الموحدة (1..28) في الجدول المرجعي
        foreach (LookupAttachmentType::CANONICAL_TYPES as $typeId => $typeName) {
            LookupAttachmentType::updateOrCreate(['id' => $typeId], ['name' => $typeName]);
        }

        // =========================================================================
        // 1) ماجستير داخلي - تطبيقي (request_type = 1)
        // =========================================================================
        $p1 = EquivalenceProfile::create([
            'full_name'      => 'طارق محمود العلي',
            'father_name'    => 'محمود',
            'mother_name'    => 'سلوى الحسن',
            'national_id'    => '01020099881',
            'nationality_id' => $syria->id,
            'dob'            => '1995-04-10',
            'job_title'      => 'مهندس برمجيات',
            'gender'         => 'ذكر',
            'email'          => 'tarek.ali@aljazeera.edu.sy',
            'mobile'         => '0933112233',
            'phone'          => '0112233445',
            'address'        => 'دمشق - المزة - شارع الجلاء - بناء 14',
            'is_syrian'      => true,
        ]);
        $a1 = Application::create([
            'candidate_id'         => $p1->id,
            'application_no'       => 'MA-APP-2026-0001',
            'request_type'         => 1, // ماجستير داخلي - تطبيقي
            'work_university_id'   => $uniId,
            'work_faculty'         => 'كلية الهندسة المعلوماتية',
            'work_department'      => 'قسم الذكاء الصنعي',
            'new_uni_request_no'   => '101',
            'new_uni_request_date' => '2026-11-20',
            'is_first_time'        => true,
            'study_system'         => 'انتظام',
            'has_previous_degree'  => false,
            'status'               => 'مسودة',
            'user_id'              => $userId,
        ]);
        $a1Hs = Education::create([
            'application_id'     => $a1->id,
            'education_level_id' => $hsLevelId,
            'country_id'         => $syria->id,
            'section_name'       => 'علمي',
            'grant_date'         => '2013-01-01',
        ]);
        $a1Ba = Education::create([
            'application_id'         => $a1->id,
            'education_level_id'     => $baLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات ونظم المعلومات',
            'section_name'           => 'هندسة البرمجيات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'هندسة البرمجيات',
            'rank'                   => 'جيد جداً',
            'grant_date'             => '2018-08-20',
        ]);
        $a1Ma = Education::create([
            'application_id'         => $a1->id,
            'education_level_id'     => $maLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم الذكاء الصنعي',
            'section_name'           => 'الذكاء الصنعي وعلم البيانات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'الذكاء الصنعي وعلم البيانات',
            'registration_date'      => '2021-10-01',
            'defense_date'           => '2024-05-15',
            'grant_date'             => '2024-06-25',
            'rank'                   => 'ممتاز',
            'supervisor_name'        => 'أ.د. حسان مصطفى الأحمد',
            'thesis_title'           => 'تطوير خوارزميات التعلم العميق لتحليل الصور الطبية وتشخيص الأورام',
        ]);
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::ID_OR_PASSPORT, LookupAttachmentType::canonicalName(LookupAttachmentType::ID_OR_PASSPORT), $p1->full_name, $a1->application_no, 'nid');
        $this->attachPdf($a1->id, $a1Hs->id, LookupAttachmentType::HIGH_SCHOOL_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::HIGH_SCHOOL_CERT), $p1->full_name, $a1->application_no, 'hs');
        $this->attachPdf($a1->id, $a1Ba->id, LookupAttachmentType::BACHELOR_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::BACHELOR_CERT), $p1->full_name, $a1->application_no, 'ba');
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::MASTER_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_CERT), $p1->full_name, $a1->application_no, 'ma');
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::MASTER_COUNCIL_DECISIONS, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_COUNCIL_DECISIONS), $p1->full_name, $a1->application_no, 'ma_decisions');
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::MASTER_THESIS_SUMMARY, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_THESIS_SUMMARY), $p1->full_name, $a1->application_no, 'ma_summary', $a1Ma->thesis_title, $a1Ma->exact_specialization);
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::UNIVERSITY_REQUEST, LookupAttachmentType::canonicalName(LookupAttachmentType::UNIVERSITY_REQUEST), $p1->full_name, $a1->application_no, 'uni_req');
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::CANDIDATE_CV, LookupAttachmentType::canonicalName(LookupAttachmentType::CANDIDATE_CV), $p1->full_name, $a1->application_no, 'cv');
        $this->attachPdf($a1->id, $a1Ma->id, LookupAttachmentType::MASTER_FEE_RECEIPT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_FEE_RECEIPT), $p1->full_name, $a1->application_no, 'fee');

        // =========================================================================
        // 2) ماجستير داخلي - نظري (request_type = 2)
        // =========================================================================
        $p2 = EquivalenceProfile::create([
            'full_name'      => 'رامي سمير النجار',
            'father_name'    => 'سمير',
            'mother_name'    => 'هناء الكيلاني',
            'national_id'    => '01030055441',
            'nationality_id' => $syria->id,
            'dob'            => '1992-05-12',
            'job_title'      => 'محاضر جامعي',
            'gender'         => 'ذكر',
            'email'          => 'rami.najjar@aljazeera.edu.sy',
            'mobile'         => '0933445566',
            'phone'          => '0113344556',
            'address'        => 'دمشق - أبو رمانة - جادة الجلاء - بناء 9',
            'is_syrian'      => true,
        ]);
        $a2 = Application::create([
            'candidate_id'         => $p2->id,
            'application_no'       => 'MA-SY-2026-0002',
            'request_type'         => 2, // ماجستير داخلي - نظري
            'work_university_id'   => $uniId,
            'work_faculty'         => 'كلية الهندسة المعلوماتية',
            'work_department'      => 'قسم نظم المعلومات والشبكات',
            'new_uni_request_no'   => '102',
            'new_uni_request_date' => '2026-11-21',
            'is_first_time'        => true,
            'study_system'         => 'انتظام',
            'has_previous_degree'  => false,
            'status'               => 'مسودة',
            'user_id'              => $userId,
        ]);
        $a2Hs = Education::create([
            'application_id'     => $a2->id,
            'education_level_id' => $hsLevelId,
            'country_id'         => $syria->id,
            'section_name'       => 'علمي',
            'grant_date'         => '2010-01-01',
        ]);
        $a2Ba = Education::create([
            'application_id'         => $a2->id,
            'education_level_id'     => $baLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم النظم والشبكات الحاسوبية',
            'section_name'           => 'الشبكات الحاسوبية',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'الشبكات الحاسوبية',
            'rank'                   => 'جيد جداً',
            'grant_date'             => '2015-08-18',
        ]);
        $a2Ma = Education::create([
            'application_id'         => $a2->id,
            'education_level_id'     => $maLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم نظم المعلومات والشبكات',
            'section_name'           => 'أمن المعلومات والشبكات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'أمن المعلومات والشبكات',
            'registration_date'      => '2018-10-01',
            'defense_date'           => '2021-06-15',
            'grant_date'             => '2021-07-28',
            'rank'                   => 'ممتاز',
            'supervisor_name'        => 'أ.د. باسم محمد العبد الله',
            'thesis_title'           => 'تصميم بروتوكولات كشف التسلل الذكية في شبكات الاستشعار اللاسلكية',
            'experience_from_year'   => '2023-10-01',
            'experience_to_year'     => '2026-04-01',
            'notes'                  => 'فترات خبرة تدريسية: جامعة الجزيرة الخاصة',
        ]);
        ApplicationExperience::create([
            'application_id'         => $a2->id,
            'education_id'           => $a2Ma->id,
            'university_id'          => $alJazeeraUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم نظم المعلومات والشبكات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'institution_name'       => $alJazeeraUni->name . ' - كلية الهندسة المعلوماتية',
            'role_or_subject'        => 'قسم نظم المعلومات والشبكات — الهندسة المعلوماتية',
            'start_date'             => '2023-10-01',
            'end_date'               => '2026-04-01',
            'duration_days'          => (int) Carbon::parse('2023-10-01')->diffInDays(Carbon::parse('2026-04-01')),
            'notes'                  => null,
        ]);
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::ID_OR_PASSPORT, LookupAttachmentType::canonicalName(LookupAttachmentType::ID_OR_PASSPORT), $p2->full_name, $a2->application_no, 'nid');
        $this->attachPdf($a2->id, $a2Hs->id, LookupAttachmentType::HIGH_SCHOOL_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::HIGH_SCHOOL_CERT), $p2->full_name, $a2->application_no, 'hs');
        $this->attachPdf($a2->id, $a2Ba->id, LookupAttachmentType::BACHELOR_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::BACHELOR_CERT), $p2->full_name, $a2->application_no, 'ba');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::MASTER_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_CERT), $p2->full_name, $a2->application_no, 'ma');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::MASTER_COUNCIL_DECISIONS, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_COUNCIL_DECISIONS), $p2->full_name, $a2->application_no, 'ma_decisions');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::MASTER_THESIS_SUMMARY, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_THESIS_SUMMARY), $p2->full_name, $a2->application_no, 'ma_summary', $a2Ma->thesis_title, $a2Ma->exact_specialization);
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::UNIVERSITY_REQUEST, LookupAttachmentType::canonicalName(LookupAttachmentType::UNIVERSITY_REQUEST), $p2->full_name, $a2->application_no, 'uni_req');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::CANDIDATE_CV, LookupAttachmentType::canonicalName(LookupAttachmentType::CANDIDATE_CV), $p2->full_name, $a2->application_no, 'cv');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::MASTER_FEE_RECEIPT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_FEE_RECEIPT), $p2->full_name, $a2->application_no, 'fee');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::TEACHING_CONTRACTS, LookupAttachmentType::canonicalName(LookupAttachmentType::TEACHING_CONTRACTS), $p2->full_name, $a2->application_no, 'contracts');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::SALARY_SLIPS, LookupAttachmentType::canonicalName(LookupAttachmentType::SALARY_SLIPS), $p2->full_name, $a2->application_no, 'salary');
        $this->attachPdf($a2->id, $a2Ma->id, LookupAttachmentType::TEACHING_EXPERIENCE_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::TEACHING_EXPERIENCE_CERT), $p2->full_name, $a2->application_no, 'exp_cert');

        // =========================================================================
        // 3) دكتورة داخلي (request_type = 3) — تتطلب إنتاج علمي + مرفقَي الملخص والأطروحة (5MB)
        // =========================================================================
        $p3 = EquivalenceProfile::create([
            'full_name'      => 'كنان باسل الأطرش',
            'father_name'    => 'باسل',
            'mother_name'    => 'ندى الحموي',
            'national_id'    => '01050033221',
            'nationality_id' => $syria->id,
            'dob'            => '1991-03-14',
            'job_title'      => 'مدرس جامعي',
            'gender'         => 'ذكر',
            'email'          => 'kinan.atrash@aljazeera.edu.sy',
            'mobile'         => '0933112244',
            'phone'          => '0114455667',
            'address'        => 'دمشق - المالكي - شارع عبد المنعم رياض - بناء 14',
            'is_syrian'      => true,
        ]);
        $a3 = Application::create([
            'candidate_id'         => $p3->id,
            'application_no'       => 'PHD-SY-2026-0003',
            'request_type'         => 3, // دكتورة داخلي
            'work_university_id'   => $uniId,
            'work_faculty'         => 'كلية الهندسة المعلوماتية',
            'work_department'      => 'قسم هندسة البرمجيات ونظم المعلومات',
            'new_uni_request_no'   => '103',
            'new_uni_request_date' => '2026-11-22',
            'is_first_time'        => true,
            'study_system'         => 'أطروحة بحثية',
            'has_previous_degree'  => false,
            'status'               => 'مسودة',
            'user_id'              => $userId,
        ]);
        $a3Hs = Education::create([
            'application_id'     => $a3->id,
            'education_level_id' => $hsLevelId,
            'country_id'         => $syria->id,
            'section_name'       => 'علمي',
            'grant_date'         => '2009',
        ]);
        $a3Ba = Education::create([
            'application_id'         => $a3->id,
            'education_level_id'     => $baLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات ونظم المعلومات',
            'section_name'           => 'الهندسة المعلوماتية',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'هندسة البرمجيات',
            'rank'                   => 'ممتاز',
            'grant_date'             => '2014-08-20',
        ]);
        $a3Ma = Education::create([
            'application_id'         => $a3->id,
            'education_level_id'     => $maLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات ونظم المعلومات',
            'section_name'           => 'هندسة البرمجيات والنظم الذكية',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'هندسة البرمجيات والنظم الذكية',
            'grant_date'             => '2018-09-10',
        ]);
        $a3Phd = Education::create([
            'application_id'         => $a3->id,
            'education_level_id'     => $phdLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات ونظم المعلومات',
            'section_name'           => 'أمن المعلومات ونظم البرمجيات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'أمن المعلومات ونظم البرمجيات',
            'registration_date'      => '2019-10-01',
            'defense_date'           => '2023-07-18',
            'grant_date'             => '2023-09-12',
            'rank'                   => 'امتياز',
            'supervisor_name'        => 'أ.د. طلال منصور الحلبي',
            'thesis_title'           => 'تصميم إطار ذكي لأمن المعلومات واختبار برمجيات الحوسبة السحابية الموزعة',
        ]);
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::ID_OR_PASSPORT, LookupAttachmentType::canonicalName(LookupAttachmentType::ID_OR_PASSPORT), $p3->full_name, $a3->application_no, 'nid');
        $this->attachPdf($a3->id, $a3Hs->id, LookupAttachmentType::HIGH_SCHOOL_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::HIGH_SCHOOL_CERT), $p3->full_name, $a3->application_no, 'hs');
        $this->attachPdf($a3->id, $a3Ba->id, LookupAttachmentType::BACHELOR_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::BACHELOR_CERT), $p3->full_name, $a3->application_no, 'ba');
        $this->attachPdf($a3->id, $a3Ma->id, LookupAttachmentType::MASTER_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_CERT), $p3->full_name, $a3->application_no, 'ma');
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::PHD_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_CERT), $p3->full_name, $a3->application_no, 'phd_cert');
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::PHD_COUNCIL_DECISIONS, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_COUNCIL_DECISIONS), $p3->full_name, $a3->application_no, 'phd_decisions');
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::PHD_THESIS_SUMMARY, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_THESIS_SUMMARY), $p3->full_name, $a3->application_no, 'phd_abstract', $a3Phd->thesis_title, $a3Phd->exact_specialization);
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::PHD_FULL_THESIS, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_FULL_THESIS), $p3->full_name, $a3->application_no, 'phd_full', $a3Phd->thesis_title, $a3Phd->exact_specialization);
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::UNIVERSITY_REQUEST, LookupAttachmentType::canonicalName(LookupAttachmentType::UNIVERSITY_REQUEST), $p3->full_name, $a3->application_no, 'uni_req');
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::CANDIDATE_CV, LookupAttachmentType::canonicalName(LookupAttachmentType::CANDIDATE_CV), $p3->full_name, $a3->application_no, 'cv');
        $this->attachPdf($a3->id, $a3Phd->id, LookupAttachmentType::PHD_FEE_RECEIPT, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_FEE_RECEIPT), $p3->full_name, $a3->application_no, 'fee');

        // =========================================================================
        // 4) عضو هيئة تدريسية - سماح (request_type = 4)
        // =========================================================================
        $p4 = EquivalenceProfile::create([
            'full_name'      => 'مهند خالد الحسن',
            'father_name'    => 'خالد',
            'mother_name'    => 'نوال الديري',
            'national_id'    => '01040088112',
            'nationality_id' => $syria->id,
            'dob'            => '1984-04-15',
            'job_title'      => 'أستاذ مساعد',
            'gender'         => 'ذكر',
            'email'          => 'muhanad.hassan@aljazeera.edu.sy',
            'mobile'         => '0933556677',
            'phone'          => '0112233446',
            'address'        => 'دمشق - المزة - شارع الجلاء - بناء 12',
            'is_syrian'      => true,
        ]);
        $a4 = Application::create([
            'candidate_id'         => $p4->id,
            'application_no'       => 'FAC-2026-0004',
            'request_type'         => 4, // عضو هيئة تدريسية - سماح
            'work_university_id'   => $uniId,
            'work_faculty'         => 'كلية الهندسة المعلوماتية',
            'work_department'      => 'هندسة البرمجيات والنظم الذكية',
            'new_uni_request_no'   => '104',
            'new_uni_request_date' => '2026-11-23',
            'is_first_time'        => true,
            'study_system'         => 'انتظام',
            'has_previous_degree'  => false,
            'status'               => 'مسودة',
            'user_id'              => $userId,
        ]);
        Education::create([
            'application_id'         => $a4->id,
            'education_level_id'     => $phdLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات ونظم المعلومات',
            'section_name'           => 'قسم هندسة البرمجيات ونظم المعلومات',
            'rank'                   => 'أستاذ مساعد',
            'thesis_title'           => 'عضو هيئة تدريسية في جامعة حكومية',
        ]);
        $a4Phd = Education::create([
            'application_id'         => $a4->id,
            'education_level_id'     => $phdLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات ونظم المعلومات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'هندسة البرمجيات والنظم الذكية',
            'section_name'           => 'هندسة البرمجيات والنظم الذكية',
            'grant_date'             => '2018-09-12',
            'thesis_title'           => 'شهادة الدكتوراه',
        ]);
        Education::create([
            'application_id'         => $a4->id,
            'education_level_id'     => $maLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المعلوماتية',
            'department'             => 'قسم هندسة البرمجيات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'هندسة البرمجيات',
            'section_name'           => 'هندسة البرمجيات',
            'grant_date'             => '2014-07-20',
            'thesis_title'           => 'شهادة الماجستير',
        ]);
        $this->attachPdf($a4->id, $a4Phd->id, LookupAttachmentType::ID_OR_PASSPORT, LookupAttachmentType::canonicalName(LookupAttachmentType::ID_OR_PASSPORT), $p4->full_name, $a4->application_no, 'nid');
        $this->attachPdf($a4->id, $a4Phd->id, LookupAttachmentType::PHD_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_CERT), $p4->full_name, $a4->application_no, 'phd_cert');
        $this->attachPdf($a4->id, $a4Phd->id, LookupAttachmentType::MASTER_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_CERT), $p4->full_name, $a4->application_no, 'ma_cert');
        $this->attachPdf($a4->id, $a4Phd->id, LookupAttachmentType::GOV_UNIVERSITY_SERVICE_STATEMENT, LookupAttachmentType::canonicalName(LookupAttachmentType::GOV_UNIVERSITY_SERVICE_STATEMENT), $p4->full_name, $a4->application_no, 'service');
        $this->attachPdf($a4->id, $a4Phd->id, LookupAttachmentType::FACULTY_PERMISSION_FEE_RECEIPT, LookupAttachmentType::canonicalName(LookupAttachmentType::FACULTY_PERMISSION_FEE_RECEIPT), $p4->full_name, $a4->application_no, 'fee');
        $this->attachPdf($a4->id, $a4Phd->id, LookupAttachmentType::UNIVERSITY_REQUEST, LookupAttachmentType::canonicalName(LookupAttachmentType::UNIVERSITY_REQUEST), $p4->full_name, $a4->application_no, 'uni_req');

        // =========================================================================
        // 5) ماجستير خارجي - تطبيقي (request_type = 5)
        // =========================================================================
        $p5 = EquivalenceProfile::create([
            'full_name'      => 'نوار غسان الحموي',
            'father_name'    => 'غسان',
            'mother_name'    => 'رشا المنير',
            'national_id'    => '01081122331',
            'nationality_id' => $syria->id,
            'dob'            => '1996-04-12',
            'job_title'      => 'مهندس برمجيات ومطور أنظمة',
            'gender'         => 'ذكر',
            'email'          => 'nawar.hamwi@aljazeera.edu.sy',
            'mobile'         => '0938112231',
            'phone'          => '0115544210',
            'address'        => 'دمشق - المزة - فيلات غربية - بناء 12',
            'is_syrian'      => true,
        ]);
        $a5 = Application::create([
            'candidate_id'         => $p5->id,
            'application_no'       => 'MA-FOR-AP-2026-0005',
            'request_type'         => 5, // ماجستير خارجي - تطبيقي
            'work_university_id'   => $uniId,
            'work_faculty'         => null,
            'work_department'      => null,
            'new_uni_request_no'   => '105',
            'new_uni_request_date' => '2026-11-24',
            'is_first_time'        => true,
            'study_system'         => 'سنوي',
            'has_previous_degree'  => false,
            'is_residence_exempt'  => false,
            'status'               => 'مسودة',
            'user_id'              => $userId,
        ]);
        $a5Hs = Education::create([
            'application_id'     => $a5->id,
            'education_level_id' => $hsLevelId,
            'country_id'         => $lebanon->id,
            'section_name'       => 'علمي',
            'grant_date'         => '2014',
            'notes'              => 'رقم قرار معادلة الثانوية: 1420/ث | تاريخ القرار: 2015-02-18',
        ]);
        $a5Ba = Education::create([
            'application_id'         => $a5->id,
            'education_level_id'     => $baLevelId,
            'country_id'             => $lebanon->id,
            'university_id'          => $lebaneseUni->id,
            'university_other'       => 'الجامعة اللبنانية',
            'faculty'                => 'كلية الهندسة',
            'department'             => 'قسم الهندسة المعلوماتية',
            'section_name'           => 'هندسة المعلوماتية والاتصالات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'هندسة المعلوماتية والاتصالات',
            'rank'                   => 'جيد جداً',
            'grant_date'             => '2019-07-20',
        ]);
        $a5Ma = Education::create([
            'application_id'         => $a5->id,
            'education_level_id'     => $maLevelId,
            'country_id'             => $lebanon->id,
            'university_id'          => $lebaneseUni->id,
            'university_other'       => 'الجامعة اللبنانية',
            'faculty'                => 'كلية الهندسة',
            'department'             => 'قسم هندسة البرمجيات',
            'section_name'           => 'ذكاء الأعمال وهندسة البيانات',
            'general_specialization' => 'الهندسة المعلوماتية',
            'exact_specialization'   => 'ذكاء الأعمال وهندسة البيانات',
            'registration_date'      => '2020-10-01',
            'defense_date'           => '2022-09-12',
            'grant_date'             => '2022-11-15',
            'rank'                   => 'ممتاز',
            'supervisor_name'        => 'أ.د. شربل أنطوان حداد',
            'thesis_title'           => 'تحسين كفاءة نماذج التعلم العميق في معالجة البيانات الضخمة للمؤسسات التعليمية',
        ]);
        foreach ([
            ['entry_date' => '2020-10-05', 'entry_airport' => 'مطار رفيق الحريري الدولي', 'exit_date' => '2021-07-05', 'exit_airport' => 'معبر جديدة يابوس الحدودي', 'page_number' => '14'],
            ['entry_date' => '2021-09-15', 'entry_airport' => 'معبر جديدة يابوس الحدودي', 'exit_date' => '2022-09-20', 'exit_airport' => 'مطار رفيق الحريري الدولي', 'page_number' => '19'],
        ] as $res) {
            $diff = Carbon::parse($res['entry_date'])->diff(Carbon::parse($res['exit_date']));
            EducationResidence::create([
                'education_id'  => $a5Ma->id,
                'page_number'   => $res['page_number'],
                'entry_date'    => $res['entry_date'],
                'entry_airport' => $res['entry_airport'],
                'exit_date'     => $res['exit_date'],
                'exit_airport'  => $res['exit_airport'],
                'stamp_details' => "{$diff->y} سنة و {$diff->m} شهر و {$diff->d} يوم",
            ]);
        }
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::ID_OR_PASSPORT, LookupAttachmentType::canonicalName(LookupAttachmentType::ID_OR_PASSPORT), $p5->full_name, $a5->application_no, 'nid');
        $this->attachPdf($a5->id, $a5Hs->id, LookupAttachmentType::HIGH_SCHOOL_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::HIGH_SCHOOL_CERT), $p5->full_name, $a5->application_no, 'hs');
        $this->attachPdf($a5->id, $a5Hs->id, LookupAttachmentType::HIGH_SCHOOL_EQUIVALENCE, LookupAttachmentType::canonicalName(LookupAttachmentType::HIGH_SCHOOL_EQUIVALENCE), $p5->full_name, $a5->application_no, 'hs_dec');
        $this->attachPdf($a5->id, $a5Ba->id, LookupAttachmentType::BACHELOR_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::BACHELOR_CERT), $p5->full_name, $a5->application_no, 'ba');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::MASTER_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_CERT), $p5->full_name, $a5->application_no, 'ma');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::MASTER_COUNCIL_DECISIONS, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_COUNCIL_DECISIONS), $p5->full_name, $a5->application_no, 'reg_def');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::MASTER_THESIS_SUMMARY, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_THESIS_SUMMARY), $p5->full_name, $a5->application_no, 'ma_summary', $a5Ma->thesis_title, $a5Ma->exact_specialization);
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::UNIVERSITY_REQUEST, LookupAttachmentType::canonicalName(LookupAttachmentType::UNIVERSITY_REQUEST), $p5->full_name, $a5->application_no, 'uni_req');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::CANDIDATE_CV, LookupAttachmentType::canonicalName(LookupAttachmentType::CANDIDATE_CV), $p5->full_name, $a5->application_no, 'cv');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::MASTER_FEE_RECEIPT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_FEE_RECEIPT), $p5->full_name, $a5->application_no, 'fee');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::PASSPORT_WITH_STAMPS, LookupAttachmentType::canonicalName(LookupAttachmentType::PASSPORT_WITH_STAMPS), $p5->full_name, $a5->application_no, 'passport');
        $this->attachPdf($a5->id, $a5Ma->id, LookupAttachmentType::IMMIGRATION_MOVEMENT, LookupAttachmentType::canonicalName(LookupAttachmentType::IMMIGRATION_MOVEMENT), $p5->full_name, $a5->application_no, 'imm');

        // =========================================================================
        // 6) دكتورة خارجية (request_type = 7) — برقم جواز سفر + مرفقَي الملخص (5MB) والأطروحة (10MB)
        // =========================================================================
        $p7 = EquivalenceProfile::create([
            'full_name'      => 'طارق خالد المنصور',
            'father_name'    => 'خالد',
            'mother_name'    => 'سلمى الأحمد',
            'national_id'    => 'N014582910', // رقم جواز سفر للاختبار!
            'nationality_id' => $syria->id,
            'dob'            => '1989-04-15',
            'job_title'      => 'مرشح تعادل دكتوراه خارجية',
            'gender'         => 'ذكر',
            'email'          => 'tarek.mansour@aljazeera.edu.sy',
            'mobile'         => '0933112299',
            'phone'          => '0115544332',
            'address'        => 'دمشق - المزة فيلات شرقية - شارع الجلاء - بناء 14',
            'is_syrian'      => true,
        ]);
        $a7 = Application::create([
            'candidate_id'         => $p7->id,
            'application_no'       => 'PHD-EXT-2026-0007',
            'request_type'         => 7, // دكتورة خارجية
            'work_university_id'   => $uniId,
            'work_faculty'         => 'كلية الهندسة المدنية والمعمارية',
            'work_department'      => 'قسم الهندسة الإنشائية',
            'new_uni_request_no'   => '707', // رقمي صرف مطابق لقاعدة الدكتوراه الخارجية
            'new_uni_request_date' => '2026-11-26',
            'is_first_time'        => true,
            'study_system'         => 'أطروحة بحثية',
            'has_previous_degree'  => false,
            'is_residence_exempt'  => false,
            'status'               => 'مسودة',
            'user_id'              => $userId,
        ]);
        $a7Hs = Education::create([
            'application_id'     => $a7->id,
            'education_level_id' => $hsLevelId,
            'country_id'         => $syria->id,
            'section_name'       => 'علمي',
            'grant_date'         => '2007',
        ]);
        $a7Ba = Education::create([
            'application_id'         => $a7->id,
            'education_level_id'     => $baLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $damascusUni->id,
            'faculty'                => 'كلية الهندسة المدنية',
            'department'             => 'قسم الهندسة الإنشائية',
            'section_name'           => 'الهندسة المدنية',
            'general_specialization' => 'الهندسة المدنية',
            'exact_specialization'   => 'الهندسة الإنشائية',
            'rank'                   => 'ممتاز',
            'grant_date'             => '2012-08-20',
        ]);
        $a7Ma = Education::create([
            'application_id'         => $a7->id,
            'education_level_id'     => $maLevelId,
            'country_id'             => $syria->id,
            'university_id'          => $aleppoUni->id,
            'faculty'                => 'كلية الهندسة المدنية',
            'department'             => 'قسم الهندسة الإنشائية',
            'section_name'           => 'الهندسة الإنشائية',
            'general_specialization' => 'الهندسة المدنية',
            'exact_specialization'   => 'الهندسة الإنشائية',
            'rank'                   => 'جيد جداً',
            'grant_date'             => '2016-09-12',
        ]);
        $a7Phd = Education::create([
            'application_id'         => $a7->id,
            'education_level_id'     => $phdLevelId,
            'country_id'             => $egypt->id,
            'university_id'          => $cairoUni->id,
            'university_other'       => 'جامعة القاهرة',
            'faculty'                => 'كلية الهندسة',
            'department'             => 'قسم الهندسة الإنشائية',
            'section_name'           => 'الهندسة الإنشائية',
            'general_specialization' => 'الهندسة المدنية',
            'exact_specialization'   => 'الهندسة الإنشائية',
            'registration_date'      => '2018-10-01',
            'defense_date'           => '2023-06-15',
            'grant_date'             => '2023-07-20',
            'rank'                   => 'شرف / امتياز',
            'supervisor_name'        => 'أ.د. هشام عبد الفتاح الشاذلي',
            'thesis_title'           => 'تحليل وتطوير سلوك الجوائز البيتونية المسلحة بألياف الكربون تحت تأثير الأحمال الزلزالية المتكررة',
            'study_language'         => 'الإنكليزية',
        ]);
        foreach ([
            ['entry_date' => '2018-09-25', 'entry_airport' => 'مطار القاهرة الدولي', 'exit_date' => '2019-12-20', 'exit_airport' => 'مطار القاهرة الدولي', 'page_number' => '12'],
            ['entry_date' => '2020-01-15', 'entry_airport' => 'مطار القاهرة الدولي', 'exit_date' => '2021-10-10', 'exit_airport' => 'مطار القاهرة الدولي', 'page_number' => '16'],
            ['entry_date' => '2022-02-01', 'entry_airport' => 'مطار القاهرة الدولي', 'exit_date' => '2023-07-25', 'exit_airport' => 'مطار القاهرة الدولي', 'page_number' => '21'],
        ] as $res) {
            $diff = Carbon::parse($res['entry_date'])->diff(Carbon::parse($res['exit_date']));
            EducationResidence::create([
                'education_id'  => $a7Phd->id,
                'page_number'   => $res['page_number'],
                'entry_date'    => $res['entry_date'],
                'entry_airport' => $res['entry_airport'],
                'exit_date'     => $res['exit_date'],
                'exit_airport'  => $res['exit_airport'],
                'stamp_details' => "{$diff->y} سنة و {$diff->m} شهر و {$diff->d} يوم",
            ]);
        }
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::ID_OR_PASSPORT, LookupAttachmentType::canonicalName(LookupAttachmentType::ID_OR_PASSPORT), $p7->full_name, $a7->application_no, 'nid');
        $this->attachPdf($a7->id, $a7Hs->id, LookupAttachmentType::HIGH_SCHOOL_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::HIGH_SCHOOL_CERT), $p7->full_name, $a7->application_no, 'hs');
        $this->attachPdf($a7->id, $a7Ba->id, LookupAttachmentType::BACHELOR_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::BACHELOR_CERT), $p7->full_name, $a7->application_no, 'ba');
        $this->attachPdf($a7->id, $a7Ma->id, LookupAttachmentType::MASTER_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::MASTER_CERT), $p7->full_name, $a7->application_no, 'ma');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::PHD_CERT, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_CERT), $p7->full_name, $a7->application_no, 'phd_cert');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::PHD_COUNCIL_DECISIONS, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_COUNCIL_DECISIONS), $p7->full_name, $a7->application_no, 'council');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::PHD_THESIS_SUMMARY, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_THESIS_SUMMARY), $p7->full_name, $a7->application_no, 'phd_abstract', $a7Phd->thesis_title, $a7Phd->exact_specialization);
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::PHD_FULL_THESIS, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_FULL_THESIS), $p7->full_name, $a7->application_no, 'phd_full', $a7Phd->thesis_title, $a7Phd->exact_specialization);
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::UNIVERSITY_REQUEST, LookupAttachmentType::canonicalName(LookupAttachmentType::UNIVERSITY_REQUEST), $p7->full_name, $a7->application_no, 'uni_req');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::CANDIDATE_CV, LookupAttachmentType::canonicalName(LookupAttachmentType::CANDIDATE_CV), $p7->full_name, $a7->application_no, 'cv');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::PHD_FEE_RECEIPT, LookupAttachmentType::canonicalName(LookupAttachmentType::PHD_FEE_RECEIPT), $p7->full_name, $a7->application_no, 'fee');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::PASSPORT_WITH_STAMPS, LookupAttachmentType::canonicalName(LookupAttachmentType::PASSPORT_WITH_STAMPS), $p7->full_name, $a7->application_no, 'passport');
        $this->attachPdf($a7->id, $a7Phd->id, LookupAttachmentType::IMMIGRATION_MOVEMENT, LookupAttachmentType::canonicalName(LookupAttachmentType::IMMIGRATION_MOVEMENT), $p7->full_name, $a7->application_no, 'imm');

        $this->command?->info('✅ تم تصفير المعاملات السابقة وإدراج المسودات المكتملة بنسبة 90% وفق أنواع المرفقات الموحدة (1..28)!');
    }

    private function attachPdf(
        int $appId,
        int $educationId,
        int $attachmentTypeId,
        string $docTitle,
        string $candidateName,
        string $appNo,
        string $keyTag,
        string $thesisTitle = '',
        string $specLabel = ''
    ): EducationAttachment {
        $dir = storage_path('app/public/attachments/' . $appId);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $fileName = 'att_' . $appNo . '_' . $keyTag . '_' . substr(md5(uniqid('', true)), 0, 6) . '.pdf';
        $relativePath = 'attachments/' . $appId . '/' . $fileName;
        $fullPath = $dir . '/' . $fileName;

        $fontRegular = str_replace('\\', '/', public_path('fonts/segoeui.ttf'));
        $fontBold    = str_replace('\\', '/', public_path('fonts/segoeuib.ttf'));

        $extraLines = '';
        if (in_array($keyTag, ['phd_abstract', 'phd_full', 'ma_summary'], true) && $thesisTitle !== '') {
            $extraLines = '<div class="meta" style="margin-top:16px;font-weight:bold;">عنوان الرسالة / الأطروحة: ' . htmlspecialchars($thesisTitle, ENT_QUOTES, 'UTF-8') . '</div>'
                . '<div class="meta">الاختصاص العلمي الدقيق: ' . htmlspecialchars($specLabel, ENT_QUOTES, 'UTF-8') . '</div>'
                . '<div class="meta" style="margin-top:10px;color:#4b5563;">تتناول هذه الدراسة البحثية المنهجية موضوع ' . htmlspecialchars($thesisTitle, ENT_QUOTES, 'UTF-8') . ' في اختصاص ' . htmlspecialchars($specLabel, ENT_QUOTES, 'UTF-8') . ' وفق المعايير الأكاديمية المعتمدة في مجلس التعليم العالي.</div>';
        }

        $html = '<!DOCTYPE html>
<html lang="ar">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
    @page { size: A4 portrait; margin: 25mm 20mm; }
    @font-face { font-family: "Segoe UI"; font-weight: normal; src: url("' . $fontRegular . '") format("truetype"); }
    @font-face { font-family: "Segoe UI"; font-weight: bold; src: url("' . $fontBold . '") format("truetype"); }
    * { font-family: "Segoe UI", "DejaVu Sans", sans-serif; box-sizing: border-box; }
    body { background-color: #ffffff; color: #111827; margin: 0; padding: 40px 25px; text-align: center; }
    .page-frame { border: 1px solid #d1d5db; padding: 50px 24px; margin: 30px auto; background-color: #ffffff; }
    .doc-label { font-size: 13px; color: #6b7280; margin-bottom: 18px; }
    .doc-title { font-size: 17px; font-weight: bold; color: #1a2a44; margin: 18px 0 30px 0; line-height: 1.6; }
    .divider { width: 180px; height: 2px; background-color: #c5a059; margin: 0 auto 28px auto; }
    .meta { font-size: 14.5px; color: #374151; margin: 10px 0; line-height: 1.65; }
    .footer-note { margin-top: 44px; font-size: 12px; color: #9ca3af; }
</style>
</head>
<body>
    <div class="page-frame">
        <div class="doc-label">وثيقة مرفقة للاختبار — بوابة التعادل الأكاديمي</div>
        <div class="doc-title">' . htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') . '</div>
        <div class="divider"></div>
        <div class="meta">اسم المرشح: ' . htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8') . '</div>
        <div class="meta">الجامعة الطالبة: جامعة الجزيرة الخاصة</div>
        <div class="meta">رقم المعاملة: ' . htmlspecialchars($appNo, ENT_QUOTES, 'UTF-8') . '</div>'
        . $extraLines . '
        <div class="footer-note">ملف PDF رسمي مخصص للاختبار والدمج والترشيح الإلكتروني</div>
    </div>
</body>
</html>';

        try {
            if ($this->arabic === null) {
                $this->arabic = new Arabic();
            }
            $styleBlocks = [];
            $html = preg_replace_callback('/<style[^>]*>.*?<\/style>/si', function ($m) use (&$styleBlocks) {
                $placeholder = '___STYLE_BLOCK_' . count($styleBlocks) . '___';
                $styleBlocks[$placeholder] = $m[0];
                return $placeholder;
            }, $html);

            $p = $this->arabic->arIdentify($html);
            if ($p && count($p) > 0) {
                for ($i = count($p) - 1; $i >= 0; $i -= 2) {
                    $utf8ar = $this->arabic->utf8Glyphs(substr($html, $p[$i - 1], $p[$i] - $p[$i - 1]), 1000000);
                    $html   = substr_replace($html, $utf8ar, $p[$i - 1], $p[$i] - $p[$i - 1]);
                }
            }

            foreach ($styleBlocks as $placeholder => $block) {
                $html = str_replace($placeholder, $block, $html);
            }
        } catch (\Throwable $e) {
            // Ignore shaping issues
        }

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('isFontSubsettingEnabled', true)
            ->setWarnings(false);
        $bytes = $pdf->output();
        file_put_contents($fullPath, $bytes);

        return EducationAttachment::create([
            'education_id'       => $educationId,
            'attachment_type_id' => $attachmentTypeId,
            'file_path'          => $relativePath,
            'notes'              => $docTitle,
        ]);
    }
}

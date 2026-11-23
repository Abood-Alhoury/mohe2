<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Education;
use App\Models\EducationAttachment;
use App\Models\EducationResidence;
use App\Models\EquivalenceProfile;
use App\Models\FacultyMember;
use App\Models\LookupCountry;
use App\Models\LookupUniversity;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ScientificProductionTestSeeder extends Seeder
{
    public function run(): void
    {
        // 1. تصفير كافة المعاملات والمرشحين واللجان والقرارات السابقة مع الإبقاء على المستخدمين وأعضاء الهيئة التدريسية
        $this->call(WipeSystemDataSeeder::class);

        // تنظيف مجلدات المرفقات وحزم الإنتاج العلمي القديمة على القرص
        foreach ([
            storage_path('app/public/attachments'),
            storage_path('app/public/decisions'),
            storage_path('app/public/scientific_production'),
        ] as $dir) {
            if (is_dir($dir)) {
                File::cleanDirectory($dir);
            } else {
                mkdir($dir, 0777, true);
            }
        }

        if (FacultyMember::count() === 0) {
            $this->call(HamaFacultySeeder::class);
        }

        // التأكد من الدول والجامعات المرجعية
        $syria   = LookupCountry::firstOrCreate(['name' => 'سوريا']);
        $egypt   = LookupCountry::firstOrCreate(['name' => 'مصر']);
        $jordan  = LookupCountry::firstOrCreate(['name' => 'الأردن']);
        $lebanon = LookupCountry::firstOrCreate(['name' => 'لبنان']);
        $france  = LookupCountry::firstOrCreate(['name' => 'فرنسا']);
        $turkey  = LookupCountry::firstOrCreate(['name' => 'تركيا']);
        $uk      = LookupCountry::firstOrCreate(['name' => 'المملكة المتحدة']);
        $germany = LookupCountry::firstOrCreate(['name' => 'ألمانيا']);

        $damascusUni = LookupUniversity::firstOrCreate(['name' => 'جامعة دمشق'], ['country_id' => $syria->id]);
        $aleppoUni   = LookupUniversity::firstOrCreate(['name' => 'جامعة حلب'], ['country_id' => $syria->id]);
        $hamaUni     = LookupUniversity::firstOrCreate(['name' => 'جامعة حماة'], ['country_id' => $syria->id]);
        $jazeeraUni  = LookupUniversity::firstOrCreate(['name' => 'جامعة الجزيرة الخاصة'], ['country_id' => $syria->id]);
        $spuUni      = LookupUniversity::firstOrCreate(['name' => 'الجامعة السورية الخاصة'], ['country_id' => $syria->id]);
        $kalamoonUni = LookupUniversity::firstOrCreate(['name' => 'جامعة القلمون الخاصة'], ['country_id' => $syria->id]);

        $cairoUni    = LookupUniversity::firstOrCreate(['name' => 'جامعة القاهرة'], ['country_id' => $egypt->id]);
        $ainShamsUni = LookupUniversity::firstOrCreate(['name' => 'جامعة عين شمس'], ['country_id' => $egypt->id]);
        $jordanUni   = LookupUniversity::firstOrCreate(['name' => 'الجامعة الأردنية'], ['country_id' => $jordan->id]);
        $yarmoukUni  = LookupUniversity::firstOrCreate(['name' => 'جامعة اليرموك'], ['country_id' => $jordan->id]);
        $beirutUni   = LookupUniversity::firstOrCreate(['name' => 'جامعة بيروت العربية'], ['country_id' => $lebanon->id]);
        $sorbonneUni = LookupUniversity::firstOrCreate(['name' => 'جامعة السوربون (Paris-Sorbonne)'], ['country_id' => $france->id]);
        $istUni      = LookupUniversity::firstOrCreate(['name' => 'جامعة إسطنبول التقنية'], ['country_id' => $turkey->id]);
        $manchUni    = LookupUniversity::firstOrCreate(['name' => 'جامعة مانشستر'], ['country_id' => $uk->id]);
        $munichUni   = LookupUniversity::firstOrCreate(['name' => 'جامعة ميونخ التقنية'], ['country_id' => $germany->id]);

        $adminUser = User::where('email', 'admin@mohe.gov.sy')->first() ?? User::first();

        $cases = [
            [
                'app_no' => 'PHD-EXT-2026-0101',
                'uni_req_no' => '101/د.خ',
                'work_uni' => $spuUni,
                'work_faculty' => 'كلية الطب البشري',
                'work_dept' => 'قسم أمراض العين وجراحتها',
                'name' => 'رامي محمد نزار العلي',
                'father' => 'محمد نزار',
                'mother' => 'هدى الخطيب',
                'nid' => '01040011221',
                'gender' => 'ذكر',
                'dob' => '1986-03-11',
                'mobile' => '0933101101',
                'exempt' => false,
                'phd_country' => $egypt,
                'phd_uni' => $cairoUni,
                'phd_fac' => 'كلية الطب البشري',
                'phd_dept' => 'جراحة العين والقرنية',
                'gen_spec' => 'عينية /قرنية/',
                'exact_spec' => '(العينية –القرنية)',
                'thesis' => 'النتائج السريرية لزراعة القرنية الطبقية الأمامية العميقة في تدبير القرنية المخروطية المتقدمة',
                'supervisor' => 'أ.د. هشام عبد الفتاح حسني',
                'study_lang' => 'الإنجليزية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0102',
                'uni_req_no' => '102/د.خ',
                'work_uni' => $kalamoonUni,
                'work_faculty' => 'كلية طب الأسنان',
                'work_dept' => 'قسم التعويضات السنية الثابتة',
                'name' => 'سارة عبد الرزاق الشعار',
                'father' => 'عبد الرزاق',
                'mother' => 'نوال البني',
                'nid' => '02050022332',
                'gender' => 'أنثى',
                'dob' => '1988-07-19',
                'mobile' => '0944102102',
                'exempt' => false,
                'phd_country' => $jordan,
                'phd_uni' => $jordanUni,
                'phd_fac' => 'كلية طب الأسنان',
                'phd_dept' => 'الاستعاضة السنية',
                'gen_spec' => 'تيجان وجسور',
                'exact_spec' => 'التعويضات السنية الثابتة',
                'thesis' => 'تقييم التكيف الحفافي ومقاومة الكسر لتيجان الزيركونيا المصممة رقمياً بتقنية CAD/CAM',
                'supervisor' => 'أ.د. عمار محمد الزعبي',
                'study_lang' => 'الإنجليزية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0103',
                'uni_req_no' => '103/د.خ',
                'work_uni' => $jazeeraUni,
                'work_faculty' => 'كلية الصيدلة',
                'work_dept' => 'قسم الكيمياء التحليلية والرقابة الدوائية',
                'name' => 'لينا حسان الدالاتي',
                'father' => 'حسان',
                'mother' => 'ريم قباقيبي',
                'nid' => '01060033443',
                'gender' => 'أنثى',
                'dob' => '1989-11-02',
                'mobile' => '0955103103',
                'exempt' => false,
                'phd_country' => $uk,
                'phd_uni' => $manchUni,
                'phd_fac' => 'كلية الصيدلة والعلوم الكيميائية',
                'phd_dept' => 'الكيمياء التحليلية الصيدلانية',
                'gen_spec' => 'الكيمياء التحليلية',
                'exact_spec' => 'الكيمياء التحليلية',
                'thesis' => 'تطوير طرق كروماتوغرافية متقدمة بالاستشراب السائل عالي الأداء للكشف عن الشوائب الصيدلانية',
                'supervisor' => 'Prof. Arthur Pendleton',
                'study_lang' => 'الإنجليزية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0104',
                'uni_req_no' => '104/د.خ',
                'work_uni' => $jazeeraUni,
                'work_faculty' => 'كلية الهندسة المعمارية والمدنية',
                'work_dept' => 'قسم الهندسة الإنشائية',
                'name' => 'باسل خليل الحمصي',
                'father' => 'خليل',
                'mother' => 'سهام العبدو',
                'nid' => '03070044554',
                'gender' => 'ذكر',
                'dob' => '1985-09-24',
                'mobile' => '0966104104',
                'exempt' => false,
                'phd_country' => $germany,
                'phd_uni' => $munichUni,
                'phd_fac' => 'كلية الهندسة المدنية والجيوديسية',
                'phd_dept' => 'الهندسة الإنشائية والبيتون المسلح',
                'gen_spec' => 'خرسانة مسلحة',
                'exact_spec' => 'الهندسة الإنشائية',
                'thesis' => 'السلوك الزلزالي للإطارات البيتونية المسلحة المقواة بألياف الكربون البوليمرية تحت الأحمال الدورية',
                'supervisor' => 'Prof. Dr. Lukas Schneider',
                'study_lang' => 'الألمانية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0105',
                'uni_req_no' => '105/د.خ',
                'work_uni' => $spuUni,
                'work_faculty' => 'كلية إدارة الأعمال والاقتصاد',
                'work_dept' => 'قسم العلوم المالية والمصرفية',
                'name' => 'عمار وليد كنعان',
                'father' => 'وليد',
                'mother' => 'وفاء الصباغ',
                'nid' => '01080055665',
                'gender' => 'ذكر',
                'dob' => '1987-01-17',
                'mobile' => '0932105105',
                'exempt' => false,
                'phd_country' => $egypt,
                'phd_uni' => $ainShamsUni,
                'phd_fac' => 'كلية التجارة والعلوم الإدارية',
                'phd_dept' => 'المصارف والأسواق المالية',
                'gen_spec' => 'إدارة المصارف',
                'exact_spec' => 'العلوم المالية والمصرفية',
                'thesis' => 'أثر التحول الرقمي والتكنولوجيا المالية على كفاءة الأداء وإدارة المخاطر في المصارف التجارية',
                'supervisor' => 'أ.د. شريف محمود السعيد',
                'study_lang' => 'العربية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0106',
                'uni_req_no' => '106/د.خ',
                'work_uni' => $hamaUni,
                'work_faculty' => 'كلية الآداب والعلوم الإنسانية',
                'work_dept' => 'قسم اللغة العربية وآدابها',
                'name' => 'نسرين محمود الطويل',
                'father' => 'محمود',
                'mother' => 'آمنة العلي',
                'nid' => '04090066776',
                'gender' => 'أنثى',
                'dob' => '1988-05-08',
                'mobile' => '0988106106',
                'exempt' => true,
                'phd_country' => $lebanon,
                'phd_uni' => $beirutUni,
                'phd_fac' => 'كلية الآداب والعلوم الإنسانية',
                'phd_dept' => 'اللسانيات والدراسات اللغوية',
                'gen_spec' => 'اللسانيات',
                'exact_spec' => 'الدراسات اللغوية',
                'thesis' => 'البنية الدلالية والتداولية في الخطاب النقدي العربي الحديث — مقاربة لسانية معاصرة',
                'supervisor' => 'أ.د. ربيع نديم الحاج',
                'study_lang' => 'العربية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0107',
                'uni_req_no' => '107/د.خ',
                'work_uni' => $kalamoonUni,
                'work_faculty' => 'كلية العلوم التطبيقية والمعلوماتية',
                'work_dept' => 'قسم الفيزياء التطبيقية والإشعاعية',
                'name' => 'مازن فؤاد الصالح',
                'father' => 'فؤاد',
                'mother' => 'ميادة درويش',
                'nid' => '05010077887',
                'gender' => 'ذكر',
                'dob' => '1986-12-30',
                'mobile' => '0991107107',
                'exempt' => false,
                'phd_country' => $turkey,
                'phd_uni' => $istUni,
                'phd_fac' => 'كلية العلوم والآداب',
                'phd_dept' => 'الفيزياء النووية والإشعاعية',
                'gen_spec' => 'الفيزياء الإشعاعية',
                'exact_spec' => 'الفيزياء الإشعاعية',
                'thesis' => 'النمذجة الطيفية لامتصاص الإشعاعات المؤينة في السبائك الزجاجية البوروسيليلية المعالجة',
                'supervisor' => 'Prof. Dr. Ahmet Demir',
                'study_lang' => 'الإنجليزية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0108',
                'uni_req_no' => '108/د.خ',
                'work_uni' => $hamaUni,
                'work_faculty' => 'كلية الطب البيطري',
                'work_dept' => 'قسم أمراض الأسماك والأحياء المائية',
                'name' => 'يوسف غسان الحسن',
                'father' => 'غسان',
                'mother' => 'ليلى الفهد',
                'nid' => '04020088998',
                'gender' => 'ذكر',
                'dob' => '1984-06-14',
                'mobile' => '0939108108',
                'exempt' => false,
                'phd_country' => $egypt,
                'phd_uni' => $cairoUni,
                'phd_fac' => 'كلية الطب البيطري',
                'phd_dept' => 'طب ورعاية الأسماك',
                'gen_spec' => 'الاسماك وامراضها',
                'exact_spec' => 'الأسماك و أمراضها',
                'thesis' => 'التشخيص الجزيئي للمسببات البكتيرية لدى أسماك الكارب المستزرعة واستخدام المعينات الحيوية في الوقاية',
                'supervisor' => 'أ.د. مدحت شوقي إبراهيم',
                'study_lang' => 'الإنجليزية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0109',
                'uni_req_no' => '109/د.خ',
                'work_uni' => $aleppoUni,
                'work_faculty' => 'كلية الهندسة الزراعية',
                'work_dept' => 'قسم الاقتصاد الزراعي',
                'name' => 'هبة صلاح الدين المراد',
                'father' => 'صلاح الدين',
                'mother' => 'سعاد البيطار',
                'nid' => '02030099009',
                'gender' => 'أنثى',
                'dob' => '1990-02-09',
                'mobile' => '0945109109',
                'exempt' => true,
                'phd_country' => $jordan,
                'phd_uni' => $yarmoukUni,
                'phd_fac' => 'كلية الزراعة والاقتصاد',
                'phd_dept' => 'اقتصاديات الإنتاج الزراعي',
                'gen_spec' => 'اقتصاديات الإنتاج الزراعي',
                'exact_spec' => 'الاقتصاد الزراعي',
                'thesis' => 'الكفاءة الاقتصادية وسلاسل القيمة المضافة لإنتاج المحاصيل الاستراتيجية في ظل التغيرات المناخية',
                'supervisor' => 'أ.د. فراس خالد التل',
                'study_lang' => 'العربية',
            ],
            [
                'app_no' => 'PHD-EXT-2026-0110',
                'uni_req_no' => '110/د.خ',
                'work_uni' => $jazeeraUni,
                'work_faculty' => 'كلية التربية واللغات',
                'work_dept' => 'قسم تقنيات التعليم والمناهج',
                'name' => 'فادي سامي المقداد',
                'father' => 'سامي',
                'mother' => 'زهرة الحريري',
                'nid' => '06040010110',
                'gender' => 'ذكر',
                'dob' => '1987-08-21',
                'mobile' => '0936110110',
                'exempt' => true,
                'phd_country' => $france,
                'phd_uni' => $sorbonneUni,
                'phd_fac' => 'كلية العلوم التربوية',
                'phd_dept' => 'تكنولوجيا وتقنيات التعليم',
                'gen_spec' => 'تقنيات التعليم',
                'exact_spec' => 'تقنيات التعليم',
                'thesis' => 'فاعلية بيئات التعلم التكيفية المدعومة بالذكاء الاصطناعي التوليدي في تنمية مهارات التفكير الناقد',
                'supervisor' => 'Prof. Claire Laurent',
                'study_lang' => 'الفرنسية',
            ],
        ];

        // توليد نموذج PDF نظيف لمرة واحدة ثم نسخه للمرفقات لتسريع إنشاء 10 طلبات كاملة
        $sampleCache = [];

        foreach ($cases as $idx => $c) {
            $profile = EquivalenceProfile::create([
                'full_name'      => $c['name'],
                'father_name'    => $c['father'],
                'mother_name'    => $c['mother'],
                'national_id'    => $c['nid'],
                'nationality_id' => $syria->id,
                'dob'            => $c['dob'],
                'job_title'      => 'مرشح معادلة دكتوراه خارجية',
                'gender'         => $c['gender'],
                'email'          => 'candidate' . ($idx + 1) . '@mohe-test.sy',
                'mobile'         => $c['mobile'],
                'phone'          => '01155001' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'address'        => 'سوريا - مقر الإقامة المثبت بالهوية',
                'is_syrian'      => true,
            ]);

            $app = Application::create([
                'candidate_id'                      => $profile->id,
                'application_no'                    => $c['app_no'],
                'request_type'                      => 'دكتورة خارجية',
                'work_university_id'                => $c['work_uni']->id,
                'work_faculty'                      => $c['work_faculty'],
                'work_department'                   => $c['work_dept'],
                'new_uni_request_no'                => $c['uni_req_no'],
                'new_uni_request_date'              => Carbon::now()->subDays(12 - $idx)->format('Y-m-d'),
                'study_system'                      => 'أطروحة بحثية',
                'is_residence_exempt'               => $c['exempt'],
                'status'                            => 'بانتظار لجنة إنتاج علمي',
                'scientific_production_substatus'   => 'awaiting_committee',
                'user_id'                           => $adminUser?->id,
            ]);

            // 1. الثانوية (Level 4)
            $hsEd = Education::create([
                'application_id'         => $app->id,
                'education_level_id'     => 4,
                'country_id'             => $syria->id,
                'section_name'           => 'علمي',
                'general_specialization' => 'علمي',
                'grant_date'             => '2006-07-01',
            ]);

            // 2. الإجازة الجامعية (Level 1)
            $baEd = Education::create([
                'application_id'         => $app->id,
                'education_level_id'     => 1,
                'country_id'             => $syria->id,
                'university_id'          => $damascusUni->id,
                'faculty'                => $c['phd_fac'],
                'department'             => $c['phd_dept'],
                'general_specialization' => $c['gen_spec'],
                'grant_date'             => '2011-08-25',
                'rank'                   => 'جيد جداً',
            ]);

            // 3. الماجستير (Level 2)
            $maEd = Education::create([
                'application_id'         => $app->id,
                'education_level_id'     => 2,
                'country_id'             => $syria->id,
                'university_id'          => $aleppoUni->id,
                'faculty'                => $c['phd_fac'],
                'department'             => $c['phd_dept'],
                'general_specialization' => $c['gen_spec'],
                'exact_specialization'   => $c['exact_spec'],
                'grant_date'             => '2015-09-10',
                'rank'                   => 'ممتاز',
            ]);

            // 4. الدكتوراه الخارجية (Level 3)
            $phdEd = Education::create([
                'application_id'         => $app->id,
                'education_level_id'     => 3,
                'country_id'             => $c['phd_country']->id,
                'university_id'          => $c['phd_uni']->id,
                'faculty'                => $c['phd_fac'],
                'department'             => $c['phd_dept'],
                'general_specialization' => $c['gen_spec'],
                'exact_specialization'   => $c['exact_spec'],
                'registration_date'      => '2021-10-01',
                'defense_date'           => '2025-11-15',
                'grant_date'             => '2026-01-20',
                'rank'                   => 'ممتاز مع مرتبة الشرف',
                'supervisor'             => $c['supervisor'],
                'supervisor_name'        => $c['supervisor'],
                'thesis_title'           => $c['thesis'],
                'study_language'         => $c['study_lang'],
            ]);

            // حركات الإقامة للسفر (غير المعفى)
            if (!$c['exempt']) {
                $d1In = Carbon::parse('2021-10-05');
                $d1Out = Carbon::parse('2023-07-20');
                $diff1 = $d1In->diff($d1Out);
                EducationResidence::create([
                    'education_id'  => $phdEd->id,
                    'page_number'   => '12',
                    'entry_airport' => 'مطار الوصول الدولي',
                    'entry_date'    => $d1In->format('Y-m-d'),
                    'exit_airport'  => 'مطار المغادرة الدولي',
                    'exit_date'     => $d1Out->format('Y-m-d'),
                    'stamp_details' => "{$diff1->y} سنة و {$diff1->m} شهر و {$diff1->d} يوم",
                ]);

                $d2In = Carbon::parse('2023-10-01');
                $d2Out = Carbon::parse('2025-12-01');
                $diff2 = $d2In->diff($d2Out);
                EducationResidence::create([
                    'education_id'  => $phdEd->id,
                    'page_number'   => '18',
                    'entry_airport' => 'مطار الوصول الدولي',
                    'entry_date'    => $d2In->format('Y-m-d'),
                    'exit_airport'  => 'مطار المغادرة الدولي',
                    'exit_date'     => $d2Out->format('Y-m-d'),
                    'stamp_details' => "{$diff2->y} سنة و {$diff2->m} شهر و {$diff2->d} يوم",
                ]);
            }

            // المرفقات الكاملة للطلب (قابلة للمعاينة الفورية من لوحة الإنتاج العلمي والمذكرة)
            $this->attachPdf($app->id, $phdEd->id, 13, 'صورة عن الهوية الشخصية / إثبات الشخصية', $c, 'nid', $sampleCache);
            $this->attachPdf($app->id, $hsEd->id, 1, 'شهادة البكالوريا مصدقة أصولاً', $c, 'hs', $sampleCache);
            $this->attachPdf($app->id, $baEd->id, 3, 'مصدقة التخرج للإجازة الجامعية', $c, 'ba', $sampleCache);
            $this->attachPdf($app->id, $maEd->id, 6, 'شهادة الماجستير مصدقة أصولاً', $c, 'ma', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 10, 'شهادة الدكتوراه المصدقة والمترجمة', $c, 'phd_cert', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 11, 'قرارات التسجيل والمناقشة والمنح للدكتوراه', $c, 'phd_council', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 12, 'ملخص أطروحة الدكتوراه باللغة العربية', $c, 'thesis_summary', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 14, 'السيرة الذاتية للمرشح', $c, 'cv', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 15, 'كتاب طلب التقويم الصادر عن الجامعة', $c, 'uni_letter', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 17, 'إيصال تسديد رسم تعادل الدكتوراه (125,000 ل.س)', $c, 'receipt', $sampleCache);
            $this->attachPdf($app->id, $phdEd->id, 23, 'مرفقات أخرى / أبحاث منشورة', $c, 'other', $sampleCache);

            if (!$c['exempt']) {
                $this->attachPdf($app->id, $phdEd->id, 13, 'صورة جواز السفر والأختام', $c, 'passport', $sampleCache);
                $this->attachPdf($app->id, $phdEd->id, 24, 'وثيقة حركة الهجرة والجوازات', $c, 'immigration', $sampleCache);
            }
        }

        $this->command?->info('تم تصفير النظام وإضافة 10 طلبات دكتوراه خارجية كاملة المرفقات في مرحلة الإنتاج العلمي.');
    }

    private function attachPdf(
        int $appId,
        int $educationId,
        int $attachmentTypeId,
        string $title,
        array $caseData,
        string $tag,
        array &$sampleCache
    ): void {
        $dir = storage_path('app/public/attachments/' . $appId);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $fileName = "att_{$caseData['app_no']}_{$tag}.pdf";
        $relativePath = "attachments/{$appId}/{$fileName}";
        $fullPath = $dir . '/' . $fileName;

        $html = '<!DOCTYPE html>
<html lang="ar">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
    @page { size: A4 portrait; margin: 25mm 20mm; }
    body { font-family: "DejaVu Sans", sans-serif; color: #111827; padding: 30px; text-align: center; }
    .frame { border: 2px solid #1A2A44; padding: 45px 25px; border-radius: 6px; }
    .title { font-size: 18px; font-weight: bold; color: #1A2A44; margin-bottom: 18px; }
    .gold-line { width: 160px; height: 3px; background: #C5A059; margin: 0 auto 22px auto; }
    .meta { font-size: 14px; color: #374151; margin: 8px 0; }
</style>
</head>
<body>
    <div class="frame">
        <div class="title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>
        <div class="gold-line"></div>
        <div class="meta">المرشح: ' . htmlspecialchars($caseData['name'], ENT_QUOTES, 'UTF-8') . '</div>
        <div class="meta">رقم الطلب: ' . htmlspecialchars($caseData['app_no'], ENT_QUOTES, 'UTF-8') . '</div>
        <div class="meta">الاختصاص الدقيق: ' . htmlspecialchars($caseData['exact_spec'], ENT_QUOTES, 'UTF-8') . '</div>
        <div class="meta">الجامعة المانحة: ' . htmlspecialchars($caseData['phd_uni']->name, ENT_QUOTES, 'UTF-8') . '</div>
    </div>
</body>
</html>';

        try {
            if (!isset($sampleCache[$appId . '_' . $tag])) {
                $arabic = new \ArPHP\I18N\Arabic();
                $p = $arabic->arIdentify($html);
                if ($p && count($p) > 0) {
                    for ($i = count($p) - 1; $i >= 0; $i -= 2) {
                        $utf8ar = $arabic->utf8Glyphs(substr($html, $p[$i - 1], $p[$i] - $p[$i - 1]), 1000000);
                        $html = substr_replace($html, $utf8ar, $p[$i - 1], $p[$i] - $p[$i - 1]);
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $pdfOutput = Pdf::loadHTML($html)->setPaper('a4', 'portrait')->setWarnings(false)->output();
        file_put_contents($fullPath, $pdfOutput);

        EducationAttachment::create([
            'education_id'       => $educationId,
            'attachment_type_id' => $attachmentTypeId,
            'file_path'          => $relativePath,
            'notes'              => $title,
        ]);
    }
}

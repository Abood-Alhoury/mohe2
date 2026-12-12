<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationExperience;
use App\Models\ApplicationMessage;
use App\Models\Education;
use App\Models\EducationAttachment;
use App\Models\EducationResidence;
use App\Models\EquivalenceProfile;
use App\Models\LookupAttachmentType;
use App\Models\LookupCountry;
use App\Models\LookupUniversity;
use App\Models\ServiceType;
use App\Models\SiteSetting;
use App\Services\CandidateEligibilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpgradeApplicationController extends Controller
{
    public function __construct(private readonly CandidateEligibilityService $eligibility)
    {
    }

    private function checkSiteLock()
    {
        if (SiteSetting::get('site_locked', '0') === '1') {
            $notice = SiteSetting::get('site_notice', 'تقديم الطلبات الجديدة مغلق حالياً لجميع الجامعات بقرار من مجلس التعليم العالي.');
            return redirect()->route('university.dashboard')
                ->with('error', '🔒 عذراً! ' . $notice);
        }
        return null;
    }

    private function getUnreadNotifications()
    {
        $uniId = Auth::user()->university_id;
        return ApplicationMessage::with('application.candidate')
            ->whereHas('application', fn ($q) => $q->where('work_university_id', $uniId))
            ->where('sender_id', '!=', Auth::id())
            ->where('is_read', false)
            ->latest()
            ->take(8)
            ->get();
    }

    private function extractArchivedEducations(Application $archivedApp): array
    {
        $archivedApp->loadMissing(['educations.level', 'educations.country', 'educations.university', 'latestDecision', 'decisions', 'workUniversity']);

        $hsEd = $archivedApp->educations->first(fn ($e) => (int) $e->education_level_id === 4 || str_contains((string) optional($e->level)->name, 'ثانوية'));
        $baEd = $archivedApp->educations->first(fn ($e) => (int) $e->education_level_id === 1 || str_contains((string) optional($e->level)->name, 'إجازة') || str_contains((string) optional($e->level)->name, 'بكالوريوس'));
        $masterEd = $archivedApp->educations->first(fn ($e) => (int) $e->education_level_id === 2 || str_contains((string) optional($e->level)->name, 'ماجستير'));

        return compact('hsEd', 'baEd', 'masterEd');
    }

    /**
     * استمارة معاملة الترقية المبسّطة مع السحب التلقائي لبيانات المرشح من الأرشيف.
     */
    public function create(Request $request, EquivalenceProfile $candidate, string $targetServiceCode)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $uniId = (int) Auth::user()->university_id;
        $guard = $this->eligibility->verifyUpgradeAccess($request, $candidate, $targetServiceCode, $uniId);
        if (!$guard['ok']) {
            return redirect()->route('university.apply.portal')->with('error', $guard['error']);
        }

        /** @var Application $archivedApp */
        $archivedApp = $guard['archived_app'];
        $isUpgradeWithTransfer = !empty($guard['is_cross_university']);
        $previousUniversityName = $archivedApp->workUniversity?->name;
        $previousCode = $archivedApp->serviceCode();
        $previousInfo = CandidateEligibilityService::serviceInfo($previousCode);
        $targetInfo = CandidateEligibilityService::serviceInfo($targetServiceCode);
        $prevDecision = $archivedApp->latestDecision ?? $archivedApp->decisions->first();

        $isMasterTheoreticalUpgrade = in_array($targetServiceCode, ['master_internal_theoretical', 'master_external_theoretical'], true);
        $isPhdUpgrade = in_array($targetServiceCode, ['phd_internal_theoretical', 'phd_external_theoretical'], true);
        $isExternalPhd = ($targetServiceCode === 'phd_external_theoretical');

        $archivedEds = $this->extractArchivedEducations($archivedApp);
        $syrianAllUnis = LookupUniversity::syrianAll();
        $syrianPublicUnis = LookupUniversity::syrianPublic();
        $foreignCountries = LookupCountry::where('id', '!=', CandidateEligibilityService::SYRIA_COUNTRY_ID)
            ->orderBy('name')
            ->get();
        $notifications = $this->getUnreadNotifications();

        return view('university.upgrades.create', array_merge($archivedEds, compact(
            'candidate',
            'archivedApp',
            'isUpgradeWithTransfer',
            'previousUniversityName',
            'previousCode',
            'previousInfo',
            'targetServiceCode',
            'targetInfo',
            'prevDecision',
            'isMasterTheoreticalUpgrade',
            'isPhdUpgrade',
            'isExternalPhd',
            'syrianAllUnis',
            'syrianPublicUnis',
            'foreignCountries',
            'notifications'
        )));
    }

    /**
     * حفظ وإرسال معاملة الترقية مع إعادة التحقق الخادمي الكامل.
     */
    public function store(Request $request, EquivalenceProfile $candidate, string $targetServiceCode)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $uniId = (int) Auth::user()->university_id;
        $guard = $this->eligibility->verifyUpgradeAccess($request, $candidate, $targetServiceCode, $uniId);
        if (!$guard['ok']) {
            return redirect()->route('university.apply.portal')->with('error', $guard['error']);
        }

        /** @var Application $archivedApp */
        $archivedApp = $guard['archived_app'];
        $previousCode = $archivedApp->serviceCode();
        $targetInfo = CandidateEligibilityService::serviceInfo($targetServiceCode);

        $isMasterTheoreticalUpgrade = in_array($targetServiceCode, ['master_internal_theoretical', 'master_external_theoretical'], true);
        $isExternalPhd = ($targetServiceCode === 'phd_external_theoretical');

        $rules = [
            'mobile'          => ['required', 'string', 'regex:/^09[0-9]{8}$/'],
            'address'         => 'required|string|max:500',
            'job_title'       => 'nullable|string|max:255',
            'req_no'          => 'required|string|max:120',
            'req_date'        => 'required|date|before_or_equal:today',
            'work_faculty'    => 'required|string|max:255',
            'work_department' => 'nullable|string|max:255',
            'file_uni_request'=> 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_other_attachments' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];

        $messages = [
            'mobile.regex'               => 'رقم الهاتف المحمول يجب أن يكون سورياً من 10 خانات يبدأ بـ 09.',
            'req_no.required'            => 'يرجى إدخال رقم كتاب طلب الترقية الصادر عن الجامعة.',
            'req_date.required'          => 'يرجى إدخال تاريخ كتاب طلب الترقية.',
            'work_faculty.required'      => 'يرجى إدخال الكلية المطلوب التدريس فيها.',
            'file_uni_request.required'  => 'يرجى إرفاق كتاب طلب الترقية الصادر عن الجامعة.',
        ];

        if ($isMasterTheoreticalUpgrade) {
            $rules = array_merge($rules, [
                'experiences'                          => 'required|array|min:1',
                'experiences.*.university_id'          => [
                    'required',
                    'integer',
                    Rule::exists('lookup_universities', 'id')->where(fn ($q) => $q->where('country_id', CandidateEligibilityService::SYRIA_COUNTRY_ID)),
                ],
                'experiences.*.faculty'                => 'required|string|max:255',
                'experiences.*.department'             => 'required|string|max:255',
                'experiences.*.general_specialization' => 'nullable|string|max:255',
                'experiences.*.start_date'             => 'required|date|before:experiences.*.end_date|before_or_equal:today',
                'experiences.*.end_date'               => 'required|date|after:experiences.*.start_date|before_or_equal:today',
                'file_contracts'                       => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'file_salary_slips'                    => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'file_exp_cert'                        => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'file_payment'                         => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            ]);
            $messages = array_merge($messages, [
                'experiences.required'      => 'يجب إدخال فترة خبرة تدريسية واحدة على الأقل داخل سوريا بمجموع سنتين فأكثر.',
                'file_contracts.required'   => 'يرجى إرفاق صور العقود التدريسية المصدقة لمدة لا تقل عن سنتين.',
                'file_salary_slips.required'=> 'يرجى إرفاق كشوفات الرواتب أو التحويلات البنكية المصدقة.',
                'file_exp_cert.required'    => 'يرجى إرفاق وثائق وشهادات الخبرة التدريسية.',
                'file_payment.required'     => 'يرجى إرفاق إيصال تسديد رسم الترقية (10,000 ل.س جديدة).',
            ]);
        } else {
            // ترقية إلى دكتوراه (داخلية أو خارجية)
            $rules = array_merge($rules, [
                'phd_faculty'                => 'required|string|max:255',
                'phd_department'             => 'required|string|max:255',
                'phd_general_specialization' => 'required|string|max:255',
                'phd_specialization'         => 'nullable|string|max:255',
                'phd_rank'                   => 'required|string|max:100',
                'phd_registration_date'      => 'required|date|before:phd_defense_date|before_or_equal:today',
                'phd_defense_date'           => 'required|date|after:phd_registration_date|before:phd_grant_date|before_or_equal:today',
                'phd_grant_date'             => 'required|date|after:phd_defense_date|before_or_equal:today',
                'phd_supervisor'             => 'required|string|max:255',
                'phd_thesis_title'           => 'required|string|max:1000',
                'file_phd_cert'              => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'file_phd_council_decisions' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'file_thesis_summary'        => 'required|file|mimes:pdf|max:5120',
                'file_phd_full_thesis'       => 'required|file|mimes:pdf|max:10240',
                'file_fees_receipt'          => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'file_phd_transcript'        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            ]);

            if ($isExternalPhd) {
                $isExempt = $request->boolean('is_residence_exempt');
                $rules['phd_country_id'] = 'required|integer|exists:lookup_countries,id|not_in:' . CandidateEligibilityService::SYRIA_COUNTRY_ID;
                $rules['phd_university_other'] = 'required|string|max:255';
                $rules['phd_study_system'] = 'nullable|string|max:100';
                $rules['phd_study_language'] = 'nullable|string|max:100';
                if (!$isExempt) {
                    $rules['file_passport'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:2048';
                    $rules['file_immigration_movement'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:2048';
                    $rules['residences'] = 'required|array|min:1';
                    $rules['residences.*.entry_date'] = 'required|date|before_or_equal:today';
                    $rules['residences.*.exit_date'] = 'required|date|after_or_equal:residences.*.entry_date|before_or_equal:today';
                }
            } else {
                $rules['phd_university_id'] = [
                    'required',
                    'integer',
                    Rule::exists('lookup_universities', 'id')->where(fn ($q) => $q->where('country_id', CandidateEligibilityService::SYRIA_COUNTRY_ID)->where('type', 'حكومية')),
                ];
            }

            $messages = array_merge($messages, [
                'phd_university_id.exists'          => 'للدكتوراه السورية الداخلية، يجب اختيار إحدى الجامعات الحكومية السورية المعتمدة.',
                'phd_country_id.not_in'             => 'للدكتوراه الخارجية يجب اختيار بلد غير سورية.',
                'file_phd_cert.required'            => 'يرجى إرفاق صورة شهادة الدكتوراه.',
                'file_phd_council_decisions.required' => 'يرجى إرفاق قرارات مجلس الجامعة للدكتوراه.',
                'file_thesis_summary.required'      => 'يرجى إرفاق ملخص أطروحة الدكتوراه (PDF).',
                'file_phd_full_thesis.required'     => 'يرجى إرفاق أطروحة الدكتوراه كاملة (PDF).',
                'file_fees_receipt.required'        => 'يرجى إرفاق إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة).',
                'file_passport.required'            => 'يرجى إرفاق جواز السفر مع صفحات الأختام للدكتوراه الخارجية.',
                'file_immigration_movement.required'=> 'يرجى إرفاق بيان حركة من الهجرة والجوازات.',
                'residences.required'               => 'يرجى إدخال فترة إقامة واحدة على الأقل أو تفعيل الإعفاء للتخصص النظري.',
            ]);
        }

        // تطبيع رقم الموبايل قبل التحقق
        if ($request->filled('mobile')) {
            $mob = strtr(trim((string) $request->input('mobile')), [
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ]);
            $request->merge(['mobile' => preg_replace('/[\s\-]+/', '', $mob)]);
        }

        $validated = $request->validate($rules, $messages);

        // فحص شرط سنتين خبرة تدريسية (730 يوماً) عند الترقية إلى ماجستير نظري
        $parsedExperiences = [];
        if ($isMasterTheoreticalUpgrade) {
            $syrianUnisMap = LookupUniversity::where('country_id', CandidateEligibilityService::SYRIA_COUNTRY_ID)->pluck('name', 'id');
            $totalDays = 0;
            foreach ($validated['experiences'] as $exp) {
                $s = Carbon::parse($exp['start_date']);
                $e = Carbon::parse($exp['end_date']);
                $days = max(0, (int) $s->diffInDays($e));
                $totalDays += $days;
                $uId = (int) $exp['university_id'];
                $uName = $syrianUnisMap[$uId] ?? 'جامعة سورية';
                $parsedExperiences[] = [
                    'university_id'          => $uId,
                    'faculty'                => trim($exp['faculty']),
                    'department'             => trim($exp['department']),
                    'general_specialization' => trim((string) ($exp['general_specialization'] ?? '')) ?: null,
                    'institution_name'       => $uName . ' - ' . trim($exp['faculty']),
                    'role_or_subject'        => trim($exp['department']),
                    'start_date'             => $s->format('Y-m-d'),
                    'end_date'               => $e->format('Y-m-d'),
                    'duration_days'          => $days,
                ];
            }

            if ($totalDays < 730) {
                return back()->withInput()->withErrors([
                    'experiences' => "في ترقية الماجستير إلى المسار النظري، يجب أن يبلغ مجموع الخبرة التدريسية داخل سوريا سنتين على الأقل (730 يوماً). المجموع الحالي: {$totalDays} يوماً.",
                ]);
            }
        }

        $application = DB::transaction(function () use (
            $request,
            $validated,
            $candidate,
            $archivedApp,
            $previousCode,
            $targetServiceCode,
            $targetInfo,
            $uniId,
            $isMasterTheoreticalUpgrade,
            $isExternalPhd,
            $parsedExperiences
        ) {
            // 1. تحديث الحقول المسموح بتحديثها فقط في ملف المرشح
            $candidate->update([
                'mobile'    => $validated['mobile'],
                'address'   => trim($validated['address']),
                'job_title' => trim((string) ($validated['job_title'] ?? '')) ?: $candidate->job_title,
            ]);

            $serviceType = ServiceType::where('code', $targetServiceCode)->first();
            $nextSeq = (int) Application::max('id') + 1;
            $appNo = 'UPG-' . date('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            // 2. إنشاء سجل معاملة الترقية الجديد مربوطاً بالمعاملة المؤرشفة السابقة
            $application = Application::create([
                'candidate_id'          => $candidate->id,
                'parent_application_id' => $archivedApp->id,
                'previous_service_code' => $previousCode,
                'service_type_id'       => $serviceType?->id,
                'application_no'        => $appNo,
                'request_type'          => $targetInfo['request_type'],
                'application_purpose'   => 'upgrade',
                'work_university_id'    => $uniId,
                'work_faculty'          => trim($validated['work_faculty']),
                'work_department'       => trim((string) ($validated['work_department'] ?? '')) ?: null,
                'new_uni_request_no'    => trim($validated['req_no']),
                'new_uni_request_date'  => $validated['req_date'],
                'is_first_time'         => false,
                'has_previous_degree'   => true,
                'is_residence_exempt'   => $isExternalPhd ? $request->boolean('is_residence_exempt') : false,
                'status'                => 'تحت التدقيق الأولي',
                'user_id'               => Auth::id(),
            ]);

            // 3. نسخ السجل الأكاديمي المؤرشف السابق (ثانوية / إجازة / ماجستير) لضمان اكتمال مذكرة العرض
            $archivedApp->loadMissing('educations.attachments');
            $clonedMasterEd = null;
            foreach ($archivedApp->educations as $oldEd) {
                $newEd = $oldEd->replicate(['application_id']);
                $newEd->application_id = $application->id;
                $newEd->save();

                foreach ($oldEd->attachments as $oldAtt) {
                    $newAtt = $oldAtt->replicate(['education_id']);
                    $newAtt->education_id = $newEd->id;
                    $newAtt->save();
                }

                if ((int) $oldEd->education_level_id === 2) {
                    $clonedMasterEd = $newEd;
                }
            }

            $storeFile = function (string $inputName, int $educationId, int $typeId, ?string $note = null) use ($request, $application) {
                if (!$request->hasFile($inputName)) {
                    return;
                }
                $file = $request->file($inputName);
                if (!$file || !$file->isValid()) {
                    return;
                }
                $path = $file->store('attachments/' . $application->id, 'public');
                EducationAttachment::create([
                    'education_id'       => $educationId,
                    'attachment_type_id' => $typeId,
                    'file_path'          => $path,
                    'notes'              => $note,
                ]);
            };

            if ($isMasterTheoreticalUpgrade) {
                $targetEdId = $clonedMasterEd?->id;
                if (!$targetEdId) {
                    $fallbackEd = Education::create([
                        'application_id'     => $application->id,
                        'education_level_id' => 2,
                        'faculty'            => trim($validated['work_faculty']),
                    ]);
                    $targetEdId = $fallbackEd->id;
                }

                foreach ($parsedExperiences as $expRow) {
                    ApplicationExperience::create(array_merge($expRow, [
                        'application_id' => $application->id,
                    ]));
                }

                $storeFile('file_contracts', $targetEdId, LookupAttachmentType::TEACHING_CONTRACTS, 'عقود الترقية التدريسية');
                $storeFile('file_salary_slips', $targetEdId, LookupAttachmentType::SALARY_SLIPS, 'كشوفات رواتب الترقية');
                $storeFile('file_exp_cert', $targetEdId, LookupAttachmentType::TEACHING_EXPERIENCE_CERT, 'شهادات الخبرة التدريسية للترقية');
                $storeFile('file_payment', $targetEdId, LookupAttachmentType::MASTER_FEE_RECEIPT, 'إيصال رسم الترقية');
                $storeFile('file_uni_request', $targetEdId, LookupAttachmentType::UNIVERSITY_REQUEST, 'كتاب طلب الترقية');
                $storeFile('file_other_attachments', $targetEdId, LookupAttachmentType::OTHER_ATTACHMENTS, 'مرفقات أخرى للترقية');
            } else {
                // إنشاء سجل شهادة الدكتوراه الجديد
                $phdEd = Education::create([
                    'application_id'         => $application->id,
                    'education_level_id'     => 3,
                    'country_id'             => $isExternalPhd ? (int) $validated['phd_country_id'] : CandidateEligibilityService::SYRIA_COUNTRY_ID,
                    'university_id'          => $isExternalPhd ? null : (int) $validated['phd_university_id'],
                    'university_other'       => $isExternalPhd ? trim($validated['phd_university_other']) : null,
                    'faculty'                => trim($validated['phd_faculty']),
                    'department'             => trim($validated['phd_department']),
                    'general_specialization' => trim($validated['phd_general_specialization']),
                    'exact_specialization'   => trim((string) ($validated['phd_specialization'] ?? '')) ?: null,
                    'rank'                   => $validated['phd_rank'],
                    'registration_date'      => $validated['phd_registration_date'],
                    'defense_date'           => $validated['phd_defense_date'],
                    'grant_date'             => $validated['phd_grant_date'],
                    'supervisor'             => trim($validated['phd_supervisor']),
                    'thesis_title'           => trim($validated['phd_thesis_title']),
                    'study_system'           => $isExternalPhd ? ($validated['phd_study_system'] ?? null) : null,
                    'study_language'         => $isExternalPhd ? ($validated['phd_study_language'] ?? null) : null,
                ]);

                if ($isExternalPhd && !$request->boolean('is_residence_exempt') && is_array($request->input('residences'))) {
                    foreach ($request->input('residences') as $resRow) {
                        if (empty($resRow['entry_date']) || empty($resRow['exit_date'])) {
                            continue;
                        }
                        $entry = Carbon::parse($resRow['entry_date']);
                        $exit = Carbon::parse($resRow['exit_date']);
                        EducationResidence::create([
                            'education_id'  => $phdEd->id,
                            'entry_date'    => $entry->format('Y-m-d'),
                            'exit_date'     => $exit->format('Y-m-d'),
                            'entry_airport' => trim((string) ($resRow['entry_airport'] ?? '')) ?: null,
                            'exit_airport'  => trim((string) ($resRow['exit_airport'] ?? '')) ?: null,
                            'page_number'   => trim((string) ($resRow['page_number'] ?? '')) ?: null,
                            'duration_days' => max(0, (int) $entry->diffInDays($exit)),
                        ]);
                    }
                }

                $storeFile('file_phd_cert', $phdEd->id, LookupAttachmentType::PHD_CERT);
                $storeFile('file_phd_council_decisions', $phdEd->id, LookupAttachmentType::PHD_COUNCIL_DECISIONS);
                $storeFile('file_thesis_summary', $phdEd->id, LookupAttachmentType::PHD_THESIS_SUMMARY);
                $storeFile('file_phd_full_thesis', $phdEd->id, LookupAttachmentType::PHD_FULL_THESIS);
                $storeFile('file_fees_receipt', $phdEd->id, LookupAttachmentType::PHD_FEE_RECEIPT);
                $storeFile('file_uni_request', $phdEd->id, LookupAttachmentType::UNIVERSITY_REQUEST, 'كتاب طلب الترقية');
                $storeFile('file_phd_transcript', $phdEd->id, LookupAttachmentType::PHD_TRANSCRIPT);
                $storeFile('file_other_attachments', $phdEd->id, LookupAttachmentType::OTHER_ATTACHMENTS);
                if ($isExternalPhd && !$request->boolean('is_residence_exempt')) {
                    $storeFile('file_passport', $phdEd->id, LookupAttachmentType::PASSPORT_WITH_STAMPS);
                    $storeFile('file_immigration_movement', $phdEd->id, LookupAttachmentType::IMMIGRATION_MOVEMENT);
                }
            }

            return $application;
        });

        $request->session()->forget(CandidateEligibilityService::SESSION_KEY);

        $isCrossUni = !empty($guard['is_cross_university']);
        $successMsg = $isCrossUni
            ? "تم تقديم معاملة الترقية مع النقل التلقائي ({$targetInfo['label']}) بنجاح برقم: {$application->application_no} وإحالتها إلى التدقيق الأولي (عند الموافقة وصدور القرار يُنقل سجل المرشح تلقائياً إلى جامعتكم)."
            : "تم تقديم معاملة الترقية ({$targetInfo['label']}) بنجاح برقم: {$application->application_no} وإحالتها إلى التدقيق الأولي.";

        return redirect()->route('university.dashboard')
            ->with('success', $successMsg)
            ->with('submitted_app_id', $application->id)
            ->with('submitted_app_no', $application->application_no);
    }

    /**
     * استمارة معاملة نقل مرشح مؤرشف من جامعة أخرى بنفس درجته وحالته.
     */
    public function createTransfer(Request $request, EquivalenceProfile $candidate)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $uniId = (int) Auth::user()->university_id;
        $guard = $this->eligibility->verifyTransferAccess($request, $candidate, $uniId);
        if (!$guard['ok']) {
            return redirect()->route('university.apply.portal')->with('error', $guard['error']);
        }

        /** @var Application $archivedApp */
        $archivedApp = $guard['archived_app'];
        $archivedCode = $archivedApp->serviceCode();
        $archivedInfo = CandidateEligibilityService::serviceInfo($archivedCode);
        $prevDecision = $archivedApp->latestDecision ?? $archivedApp->decisions->first();
        $notifications = $this->getUnreadNotifications();

        return view('university.upgrades.transfer', compact(
            'candidate',
            'archivedApp',
            'archivedCode',
            'archivedInfo',
            'prevDecision',
            'notifications'
        ));
    }

    /**
     * حفظ وإرسال معاملة نقل مرشح من جامعة أخرى.
     */
    public function storeTransfer(Request $request, EquivalenceProfile $candidate)
    {
        if ($locked = $this->checkSiteLock()) {
            return $locked;
        }

        $uniId = (int) Auth::user()->university_id;
        $guard = $this->eligibility->verifyTransferAccess($request, $candidate, $uniId);
        if (!$guard['ok']) {
            return redirect()->route('university.apply.portal')->with('error', $guard['error']);
        }

        /** @var Application $archivedApp */
        $archivedApp = $guard['archived_app'];
        $archivedCode = $archivedApp->serviceCode();

        $validated = $request->validate([
            'req_no'                 => 'required|string|max:120',
            'req_date'               => 'required|date|before_or_equal:today',
            'work_faculty'           => 'required|string|max:255',
            'work_department'        => 'nullable|string|max:255',
            'mobile'                 => ['required', 'string', 'regex:/^09[0-9]{8}$/'],
            'address'                => 'required|string|max:500',
            'file_uni_request'       => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_other_attachments' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ], [
            'req_no.required'           => 'يرجى إدخال رقم كتاب طلب النقل الصادر عن الجامعة.',
            'req_date.required'         => 'يرجى إدخال تاريخ كتاب طلب النقل.',
            'work_faculty.required'     => 'يرجى إدخال الكلية المطلوب التدريس فيها.',
            'mobile.regex'              => 'رقم الجوال يجب أن يكون سورياً من 10 خانات يبدأ بـ 09.',
            'file_uni_request.required' => 'يرجى إرفاق كتاب طلب النقل الصادر عن الجامعة.',
        ]);

        $application = DB::transaction(function () use ($request, $validated, $candidate, $archivedApp, $archivedCode, $uniId) {
            $candidate->update([
                'mobile'  => $validated['mobile'],
                'address' => trim($validated['address']),
            ]);

            $serviceType = ServiceType::where('code', $archivedCode)->first();
            $nextSeq = (int) Application::max('id') + 1;
            $appNo = 'TRN-' . date('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $application = Application::create([
                'candidate_id'          => $candidate->id,
                'parent_application_id' => $archivedApp->id,
                'previous_service_code' => $archivedCode,
                'service_type_id'       => $serviceType?->id,
                'application_no'        => $appNo,
                'request_type'          => $archivedApp->request_type,
                'application_purpose'   => 'transfer',
                'work_university_id'    => $uniId,
                'work_faculty'          => trim($validated['work_faculty']),
                'work_department'       => trim((string) ($validated['work_department'] ?? '')) ?: null,
                'new_uni_request_no'    => trim($validated['req_no']),
                'new_uni_request_date'  => $validated['req_date'],
                'is_first_time'         => false,
                'has_previous_degree'   => true,
                'status'                => 'تحت التدقيق الأولي',
                'user_id'               => Auth::id(),
            ]);

            $archivedApp->loadMissing('educations.attachments');
            $lastEd = null;
            foreach ($archivedApp->educations as $oldEd) {
                $newEd = $oldEd->replicate(['application_id']);
                $newEd->application_id = $application->id;
                $newEd->save();
                $lastEd = $newEd;
                foreach ($oldEd->attachments as $oldAtt) {
                    $newAtt = $oldAtt->replicate(['education_id']);
                    $newAtt->education_id = $newEd->id;
                    $newAtt->save();
                }
            }

            if (!$lastEd) {
                $lastEd = Education::create([
                    'application_id'     => $application->id,
                    'education_level_id' => 2,
                    'faculty'            => trim($validated['work_faculty']),
                ]);
            }

            if ($request->hasFile('file_uni_request')) {
                $path = $request->file('file_uni_request')->store('attachments/' . $application->id, 'public');
                EducationAttachment::create([
                    'education_id'       => $lastEd->id,
                    'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,
                    'file_path'          => $path,
                    'notes'              => 'كتاب طلب نقل مرشح',
                ]);
            }
            if ($request->hasFile('file_other_attachments')) {
                $path = $request->file('file_other_attachments')->store('attachments/' . $application->id, 'public');
                EducationAttachment::create([
                    'education_id'       => $lastEd->id,
                    'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS,
                    'file_path'          => $path,
                    'notes'              => 'مرفقات نقل مرشح',
                ]);
            }

            return $application;
        });

        $request->session()->forget(CandidateEligibilityService::SESSION_KEY);

        return redirect()->route('university.dashboard')
            ->with('success', "تم تقديم معاملة نقل المرشح بنجاح برقم: {$application->application_no} وإحالتها للتدقيق الأولي.")
            ->with('submitted_app_id', $application->id)
            ->with('submitted_app_no', $application->application_no);
    }
}

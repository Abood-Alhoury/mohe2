<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationCommitteeMember;
use App\Models\FacultyMember;
use App\Models\LookupUniversity;
use App\Models\ScientificProductionCommittee;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use App\Services\AuditLogger;
use App\Services\GeminiEvaluatorRecommenderService;
use App\Services\LocalCommitteeMatcherService;
use App\Services\ScientificProductionPdfService;
use App\Services\ScientificProductionWordService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ScientificProductionController extends Controller
{
    public function __construct(
        private ScientificProductionWordService $wordService,
        private ScientificProductionPdfService $pdfService,
        private LocalCommitteeMatcherService $localMatcher,
        private GeminiEvaluatorRecommenderService $geminiRecommender
    ) {}

    /**
     * واجهة إدارة الإنتاج العلمي الرئيسية:
     * - tab = pending (الطلبات قيد فحص الإنتاج العلمي / تشكيل اللجان / بانتظار التظلم)
     * - tab = archive (الأرشيف والطلبات المنتهية + متابعة المقيمين المتأخرين لطلبات انتقلت للمقابلة)
     */
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'pending');
        $search = trim((string) $request->query('search', ''));
        $subFilter = trim((string) $request->query('substatus', ''));

        $baseQuery = fn() => Application::with([
            'candidate.nationality',
            'workUniversity',
            'educations.level',
            'educations.country',
            'educations.attachments.attachmentType',
            'scientificProductionCommittees.evaluators.facultyMember',
        ])->withCount(['apologizedCommitteeMembers'])->doctorateScientificProduction();

        $applySearch = function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('application_no', 'like', "%{$search}%")
                       ->orWhere('new_uni_request_no', 'like', "%{$search}%")
                       ->orWhereHas('candidate', function ($cq) use ($search) {
                           $cq->where('full_name', 'like', "%{$search}%")
                              ->orWhere('national_id', 'like', "%{$search}%");
                       });
                });
            }
        };

        $pendingQuery = $baseQuery()->where('status', 'بانتظار لجنة إنتاج علمي');
        $applySearch($pendingQuery);
        if ($subFilter !== '') {
            if ($subFilter === 'awaiting_committee') {
                $pendingQuery->where(function ($q) {
                    $q->whereNull('scientific_production_substatus')
                      ->orWhere('scientific_production_substatus', 'awaiting_committee');
                });
            } else {
                $pendingQuery->where('scientific_production_substatus', $subFilter);
            }
        }

        $archiveQuery = $baseQuery()->where('status', '!=', 'بانتظار لجنة إنتاج علمي')
            ->where(function ($q) {
                $q->whereHas('scientificProductionCommittees')
                  ->orWhereNotNull('scientific_production_approved');
            });
        $applySearch($archiveQuery);

        $applications = ($tab === 'archive' ? $archiveQuery : $pendingQuery)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // إحصائيات سريعة لشريط الرأس
        $pendingCount = $baseQuery()->where('status', 'بانتظار لجنة إنتاج علمي')->count();
        $awaitingAppealCount = $baseQuery()->where('status', 'بانتظار لجنة إنتاج علمي')
            ->where('scientific_production_substatus', 'awaiting_appeal')->count();
        $pendingReportsCount = ScientificProductionEvaluator::where('is_active_slot', true)
            ->where('status', 'pending')
            ->count();
        $unpaidRewardsCount = ScientificProductionEvaluator::where('reward_eligible', true)
            ->where('payout_status', 'unpaid')->count();
        $facultyCount = FacultyMember::count();

        return view('admin.scientific_production.index', compact(
            'applications',
            'tab',
            'search',
            'subFilter',
            'pendingCount',
            'awaitingAppealCount',
            'pendingReportsCount',
            'unpaidRewardsCount',
            'facultyCount'
        ));
    }

    /**
     * صفحة إدارة اللجنة العلمية وتقييمات المقيمين لمرشح محدد
     */
    public function show(Request $request, $id)
    {
        $application = Application::with([
            'candidate.nationality',
            'workUniversity',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType',
            'scientificProductionCommittees.evaluators.facultyMember',
        ])->findOrFail($id);

        $phdEd = $application->educations->first(function ($e) {
            return (int) $e->education_level_id === 3 || str_contains(optional($e->level)->name ?? '', 'دكتوراه');
        });

        // استبعاد الأعضاء المشاركين في اللجان الفعلية السابقة للمرشح نفسه عند تشكيل لجنة التظلم
        $excludedIds = ScientificProductionEvaluator::where('application_id', $application->id)
            ->where('status', '!=', 'apologized')
            ->pluck('faculty_member_id')
            ->unique()
            ->all();

        $allEligibleMembers = FacultyMember::query()
            ->when(!empty($excludedIds), fn($q) => $q->whereNotIn('id', $excludedIds))
            ->orderByDesc('is_active_for_evaluation')
            ->orderBy('university_name')
            ->orderBy('faculty')
            ->orderBy('full_name')
            ->get();

        $universitiesGrouped = LookupUniversity::officialSyrianGrouped();
        $memberUniversities = $allEligibleMembers->pluck('university_name')->filter()->unique()->sort()->values();
        $memberFaculties    = $allEligibleMembers->pluck('faculty')->filter()->unique()->sort()->values();
        $memberGeneralSpecs = $allEligibleMembers->pluck('specialization')->filter()->unique()->sort()->values();
        $memberExactSpecs   = $allEligibleMembers->pluck('exact_specialization')->filter()->unique()->sort()->values();
        $memberRanks        = $allEligibleMembers->pluck('academic_rank')->filter()->unique()->sort()->values();

        // الطبقة الأولى: المحرك المحلي التلقائي (قراءة PDF ملخص الأطروحة + تطبيع المصطلحات + عدد التكليفات الحالية)
        $localAnalysis = $this->localMatcher->analyzeForApplication($application, $allEligibleMembers);

        // قائمة الأعضاء الاحتياطيين وقائمة الدكاترة المعتذرين للمرشح (سجل التأخير) وأسباب ترشيح الذكاء الاصطناعي
        $reserveMembers = ApplicationCommitteeMember::with('facultyMember')
            ->where('application_id', $application->id)
            ->where('role_type', 'reserve')
            ->orderBy('id')
            ->get();

        $apologizedEvaluators = ApplicationCommitteeMember::with(['facultyMember', 'committee', 'replacedByMember', 'recordedByUser'])
            ->where('application_id', $application->id)
            ->where('role_type', 'apologized')
            ->orderByDesc('apologized_at')
            ->orderByDesc('id')
            ->get();

        $primaryAiReasons = ApplicationCommitteeMember::where('application_id', $application->id)
            ->where('role_type', 'primary')
            ->whereNotNull('ai_reason')
            ->pluck('ai_reason', 'faculty_member_id')
            ->all();

        $hasGeminiKey = trim((string) config('services.gemini.api_key', '')) !== '';

        $nextRound = ($application->scientificProductionCommittees->max('round_number') ?? 0) + 1;
        $latestCommittee = $application->scientificProductionCommittees->sortByDesc('round_number')->first();
        $rewardAmount = (int) SiteSetting::get('scientific_production_reward_amount', 300000);
        $secretaryName = SiteSetting::get('higher_ed_secretary_name', 'الدكتور علي الجاسم');

        return view('admin.scientific_production.show', compact(
            'application',
            'phdEd',
            'excludedIds',
            'allEligibleMembers',
            'universitiesGrouped',
            'memberUniversities',
            'memberFaculties',
            'memberGeneralSpecs',
            'memberExactSpecs',
            'memberRanks',
            'localAnalysis',
            'reserveMembers',
            'apologizedEvaluators',
            'primaryAiReasons',
            'hasGeminiKey',
            'nextRound',
            'latestCommittee',
            'rewardAmount',
            'secretaryName'
        ));
    }

    /**
     * الطبقة الثانية: زر الذكاء الاصطناعي الاختياري (Gemini API) — لا يعمل إلا عند ضغط الموظف عليه
     */
    public function aiRecommend(Request $request, $id)
    {
        $application = Application::with([
            'candidate',
            'educations.level',
            'educations.attachments.attachmentType',
        ])->findOrFail($id);

        $excludedIds = ScientificProductionEvaluator::where('application_id', $application->id)
            ->where('status', '!=', 'apologized')
            ->pluck('faculty_member_id')
            ->unique()
            ->all();

        $eligibleMembers = FacultyMember::query()
            ->when(!empty($excludedIds), fn($q) => $q->whereNotIn('id', $excludedIds))
            ->get();

        try {
            $result = $this->geminiRecommender->recommend($application, $eligibleMembers);
            return response()->json([
                'ok' => true,
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * إضافة عضو إلى قائمة الاحتياط للمرشح
     */
    public function addReserveMember(Request $request, $id)
    {
        $request->validate([
            'faculty_member_id' => 'required|exists:faculty_members,id',
            'ai_reason' => 'nullable|string|max:1000',
        ]);

        $application = Application::findOrFail($id);
        $memberId = (int) $request->faculty_member_id;

        $existsActive = ScientificProductionEvaluator::where('application_id', $application->id)
            ->where('status', '!=', 'apologized')
            ->where('faculty_member_id', $memberId)
            ->exists();

        if ($existsActive) {
            return back()->with('error', 'هذا الأستاذ عضو أساسي بالفعل في لجنة هذا المرشح.');
        }

        ApplicationCommitteeMember::updateOrCreate(
            [
                'application_id' => $application->id,
                'faculty_member_id' => $memberId,
                'role_type' => 'reserve',
            ],
            [
                'committee_id' => $application->latestScientificProductionCommittee?->id,
                'ai_reason' => $request->input('ai_reason'),
            ]
        );

        return back()->with('success', 'تمت إضافة الأستاذ إلى قائمة الاحتياط للمرشح بنجاح.');
    }

    /**
     * إزالة عضو من قائمة الاحتياط
     */
    public function removeReserveMember($memberRowId)
    {
        $row = ApplicationCommitteeMember::where('role_type', 'reserve')->findOrFail($memberRowId);
        $row->delete();

        return back()->with('success', 'تمت إزالة الأستاذ من قائمة الاحتياط.');
    }

    /**
     * ترقية عضو احتياطي مباشرة بضغطة زر ليحل محل مقيم معتذر
     */
    public function promoteReserve(Request $request, $evaluatorId, $reserveRowId)
    {
        $eval = ScientificProductionEvaluator::with(['committee.application'])->findOrFail($evaluatorId);
        if ($eval->payout_status === 'paid') {
            return back()->with('error', 'لا يمكن استبدال مقيم بعد صرف مكافأته.');
        }

        $committee = $eval->committee;
        $application = $committee->application;
        $reserveRow = ApplicationCommitteeMember::with('facultyMember')
            ->where('application_id', $application->id)
            ->where('role_type', 'reserve')
            ->findOrFail($reserveRowId);

        $newMember = $reserveRow->facultyMember;
        if (!$newMember) {
            return back()->with('error', 'سجل الأستاذ الاحتياطي غير موجود.');
        }

        $oldMemberId = $eval->faculty_member_id;
        $oldName = $eval->evaluator_name_snapshot;
        $oldCollege = $eval->evaluator_college_snapshot;
        $slotOrder = (int) $eval->slot_order;
        $sentAt = $request->filled('replacement_sent_at') ? $request->replacement_sent_at : now()->format('Y-m-d');
        $apologyReason = trim((string) $request->input('apology_reason', '')) ?: 'اعتذار عن التقييم';

        DB::transaction(function () use ($eval, $committee, $application, $reserveRow, $newMember, $oldMemberId, $oldName, $oldCollege, $slotOrder, $sentAt, $apologyReason) {
            // إزالة صف الأساسي القديم (إن وجد) وإنشاء سجل اعتذار دائم وموثّق في قائمة المعتذرين للمرشح دون أي استحقاق مالي
            ApplicationCommitteeMember::where('application_id', $application->id)
                ->where('committee_id', $committee->id)
                ->where('faculty_member_id', $oldMemberId)
                ->where('role_type', 'primary')
                ->delete();

            ApplicationCommitteeMember::create([
                'application_id'             => $application->id,
                'committee_id'               => $committee->id,
                'faculty_member_id'          => $oldMemberId,
                'evaluator_name_snapshot'    => $oldName,
                'evaluator_college_snapshot' => $oldCollege,
                'slot_order'                 => $slotOrder,
                'role_type'                  => 'apologized',
                'apology_reason'             => $apologyReason,
                'replaced_by_member_id'      => $newMember->id,
                'replaced_by_name'           => $newMember->name_with_title,
                'apologized_at'              => now(),
                'recorded_by'                => Auth::id(),
            ]);

            $reserveRow->update([
                'role_type'                  => 'primary',
                'committee_id'               => $committee->id,
                'evaluator_name_snapshot'    => $newMember->name_with_title,
                'evaluator_college_snapshot' => $newMember->formatted_college,
                'slot_order'                 => $slotOrder,
            ]);

            $rewardDefault = (int) SiteSetting::get('scientific_production_reward_amount', 300000);

            // استبدال خانة المقيم مباشرة بحيث لا يدخل المعتذر في مستحقات شام كاش إطلاقاً (لا يهم عدد الاعتذارات)
            AuditLogger::withoutModelAudit(fn () => $eval->update([
                'faculty_member_id'          => $newMember->id,
                'is_active_slot'             => true,
                'replaced_evaluator_id'      => null,
                'evaluator_name_snapshot'    => $newMember->name_with_title,
                'evaluator_college_snapshot' => $newMember->formatted_college,
                'sent_at'                    => $sentAt,
                'status'                     => 'pending',
                'evaluated_at'               => null,
                'deadline_exceeded'          => false,
                'evaluation_notes'           => null,
                'report_file_path'           => null,
                'reward_eligible'            => false,
                'reward_amount'              => $rewardDefault,
                'reward_month'               => null,
            ]));
        });

        AuditLogger::record(
            'sp_evaluator_apologized',
            'scientific_production',
            "توثيق اعتذار المقيم ({$oldName}) في اللجنة رقم ({$committee->round_number}) للطلب (#{$application->application_no}) وترقية الاحتياطي ({$newMember->name_with_title}) بديلاً عنه.",
            $eval,
            ['evaluator_name_snapshot' => $oldName, 'apology_reason' => $apologyReason],
            ['evaluator_name_snapshot' => $newMember->name_with_title, 'replaced_by_name' => $newMember->name_with_title],
            $application->id,
            $application->application_no
        );

        return redirect()
            ->route('admin.scientific_production.show', $application->id)
            ->with('success', "تم توثيق اعتذار ({$oldName}) في قائمة الدكاترة المعتذرين وترقية الاحتياطي ({$newMember->name_with_title}) فوراً بديلاً عنه. يمكنك فتح محرر القرارات لتوليد الكتاب المحدث.");
    }

    /**
     * تشكيل لجنة علمية جديدة (دفعة 1 أساسية أو دفعة 2 تظلم فقط) والانتقال لصفحة توليد القرارات
     */
    public function storeCommittee(Request $request, $id)
    {
        $application = Application::with(['candidate', 'educations.level'])->findOrFail($id);

        $existingCount = $application->scientificProductionCommittees()->count();
        if ($existingCount >= 2) {
            return back()->with('error', 'تم استنفاد الحد الأقصى للجان التقييم (لجنة أساسية واحدة ولجنة تظلم واحدة فقط).');
        }

        $nextRound = $existingCount + 1;
        $latestCommittee = $application->scientificProductionCommittees()->orderByDesc('round_number')->first();
        if ($latestCommittee && $latestCommittee->status === 'pending') {
            return back()->with('error', 'توجد لجنة قيد التقييم حالياً. يرجى استكمال نتائجها قبل تشكيل لجنة التظلم.');
        }

        $rules = [
            'decision_no' => 'nullable|string|max:50',
            'decision_date' => 'required|date',
            'sent_at' => 'nullable|date',
            'numeral_style' => 'required|in:english,indian',
            'candidate_specialization' => 'required|string|max:255',
            'candidate_gender' => 'nullable|in:ذكر,أنثى',
            'evaluator_ids' => 'required|array|size:3',
            'evaluator_ids.*' => 'required|distinct|exists:faculty_members,id',
            'evaluator_genders' => 'nullable|array',
            'evaluator_genders.*' => 'nullable|in:ذكر,أنثى',
            'reserve_ids' => 'nullable|array',
            'reserve_ids.*' => 'nullable|exists:faculty_members,id',
            'ai_reasons' => 'nullable|array',
            'notes' => 'nullable|string',
        ];

        if ($nextRound > 1) {
            $rules['appeal_request_no'] = 'required|string|max:100';
            $rules['appeal_request_date'] = 'required|date';
            $rules['appeal_file'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
        }

        $validated = $request->validate($rules, [
            'evaluator_ids.size' => 'يجب اختيار 3 دكاترة أعضاء هيئة تدريسية بالضبط لتأليف اللجنة.',
            'evaluator_ids.*.distinct' => 'لا يمكن تكرار نفس الدكتور في أكثر من خانة باللجنة.',
            'appeal_request_no.required' => 'يرجى إدخال رقم طلب التظلم الورقي لتشكيل الدفعة الجديدة.',
            'appeal_request_date.required' => 'يرجى تحديد تاريخ طلب التظلم الورقي.',
        ]);

        // منع إعادة ترشيح أي مقيم شارك في اللجنة الأساسية عند تشكيل لجنة التظلم
        $priorMemberIds = ScientificProductionEvaluator::where('application_id', $application->id)
            ->where('status', '!=', 'apologized')
            ->pluck('faculty_member_id')
            ->unique()
            ->all();

        $overlap = array_intersect($validated['evaluator_ids'], $priorMemberIds);
        if (!empty($overlap)) {
            $dupNames = FacultyMember::whereIn('id', $overlap)->pluck('full_name')->implode('، ');
            return back()->withInput()->with('error', 'لا يمكن اختيار مقيم شارك مسبقاً في اللجنة السابقة لنفس المرشح: ' . $dupNames);
        }

        $appealPath = null;
        if ($nextRound > 1 && $request->hasFile('appeal_file')) {
            $appealPath = $request->file('appeal_file')->store(
                'scientific_production/appeals/' . $application->id,
                'public'
            );
        }

        $sentAt = !empty($validated['sent_at']) ? $validated['sent_at'] : $validated['decision_date'];

        $committee = DB::transaction(function () use ($application, $validated, $nextRound, $latestCommittee, $appealPath, $sentAt) {
            // تحديث جنس المرشح إن عُدّل لضبط صياغة القرار (للسيد الدكتور / للسيدة الدكتورة)
            if (!empty($validated['candidate_gender']) && $application->candidate) {
                $application->candidate->update(['gender' => $validated['candidate_gender']]);
            }

            if ($latestCommittee && $latestCommittee->status === 'rejected') {
                $latestCommittee->update(['status' => 'superseded']);
            }

            $committee = ScientificProductionCommittee::create([
                'application_id' => $application->id,
                'round_number' => $nextRound,
                'decision_no' => trim((string) ($validated['decision_no'] ?? '')),
                'decision_date' => $validated['decision_date'],
                'numeral_style' => $validated['numeral_style'],
                'candidate_specialization' => trim($validated['candidate_specialization']),
                'status' => 'pending',
                'appeal_request_no' => $nextRound > 1 ? $validated['appeal_request_no'] : null,
                'appeal_request_date' => $nextRound > 1 ? $validated['appeal_request_date'] : null,
                'appeal_file_path' => $appealPath,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $rewardDefault = (int) SiteSetting::get('scientific_production_reward_amount', 300000);
            $genders = $validated['evaluator_genders'] ?? [];
            $aiReasons = $validated['ai_reasons'] ?? [];

            foreach (array_values($validated['evaluator_ids']) as $idx => $memberId) {
                $member = FacultyMember::findOrFail($memberId);
                if (!empty($genders[$idx]) && in_array($genders[$idx], ['ذكر', 'أنثى'], true) && $member->gender !== $genders[$idx]) {
                    $member->update(['gender' => $genders[$idx]]);
                }

                ScientificProductionEvaluator::create([
                    'committee_id' => $committee->id,
                    'application_id' => $application->id,
                    'faculty_member_id' => $member->id,
                    'slot_order' => $idx + 1,
                    'is_active_slot' => true,
                    'evaluator_name_snapshot' => $member->name_with_title,
                    'evaluator_college_snapshot' => $member->formatted_college,
                    'sent_at' => $sentAt,
                    'status' => 'pending',
                    'reward_eligible' => false,
                    'reward_amount' => $rewardDefault,
                    'payout_status' => 'unpaid',
                ]);

                ApplicationCommitteeMember::updateOrCreate(
                    [
                        'application_id' => $application->id,
                        'faculty_member_id' => $member->id,
                        'committee_id' => $committee->id,
                    ],
                    [
                        'role_type' => 'primary',
                        'ai_reason' => isset($aiReasons[$member->id]) ? trim((string) $aiReasons[$member->id]) : null,
                    ]
                );
            }

            // حفظ قائمة الأعضاء الاحتياطيين المختارين (إن وُجدوا)
            $reserveIds = array_values(array_unique(array_filter($validated['reserve_ids'] ?? [])));
            $primaryIdSet = array_map('intval', $validated['evaluator_ids']);
            foreach ($reserveIds as $resId) {
                $resIdInt = (int) $resId;
                if (in_array($resIdInt, $primaryIdSet, true)) {
                    continue;
                }
                ApplicationCommitteeMember::updateOrCreate(
                    [
                        'application_id' => $application->id,
                        'faculty_member_id' => $resIdInt,
                        'role_type' => 'reserve',
                    ],
                    [
                        'committee_id' => $committee->id,
                        'ai_reason' => isset($aiReasons[$resIdInt]) ? trim((string) $aiReasons[$resIdInt]) : null,
                    ]
                );
            }

            $application->update([
                'scientific_production_substatus' => 'in_evaluation',
                'scientific_production_decision_no' => trim((string) ($validated['decision_no'] ?? '')),
                'scientific_production_date' => $validated['decision_date'],
            ]);

            return $committee;
        });

        $roundTitle = ($nextRound === 1) ? 'اللجنة الأساسية' : 'لجنة التظلم';
        return redirect()
            ->route('admin.scientific_production.committees.decision_studio', $committee->id)
            ->with('success', "تم تأليف ({$roundTitle}) وتعبئة جدول الدكاترة الثلاثة في صفحة القرار لتعديل وتوليد الوثائق مباشرة.");
    }

    /**
     * استوديو توليد القرارات الحية (مثل قرار التعادل: صفحة القرار الرئيسي والكتب الـ 3 قابلة للتعديل + Word / PDF / طباعة دون حفظ ملفات)
     */
    public function decisionStudio($committeeId)
    {
        $committee = ScientificProductionCommittee::with([
            'application.candidate',
            'activeEvaluators.facultyMember',
        ])->findOrFail($committeeId);

        $application = $committee->application;
        $candidate = $application->candidate;
        $evaluators = $committee->activeEvaluators->values();

        $studioData = $this->buildCommitteeDocumentPayload($committee);
        $studioData['decision_date_iso'] = $committee->decision_date ? Carbon::parse($committee->decision_date)->format('Y-m-d') : date('Y-m-d');
        $studioData['candidate_gender'] = $candidate->gender ?? 'ذكر';
        $studioData['doctors'] = $evaluators->map(function ($ev) {
            $member = $ev->facultyMember;
            $evalGender = \App\Models\FacultyMember::resolveGender($member?->gender, $ev->evaluator_name_snapshot);
            return [
                'id' => $ev->id,
                'slot_order' => $ev->slot_order,
                'name' => trim((string) $ev->evaluator_name_snapshot),
                'college' => trim((string) $ev->evaluator_college_snapshot),
                'triple_name' => \App\Models\FacultyMember::stripHonorificPrefix($member?->full_name ?: $ev->evaluator_name_snapshot),
                'eval_gender' => $evalGender,
                'national_id' => trim((string) ($member?->national_id ?? '')) ?: 'غير مسجل',
                'sham_cash_account' => trim((string) ($member?->sham_cash_account ?? '')) ?: 'غير مسجل',
                'whatsapp_phone' => $member?->whatsapp_phone,
                'phone_raw' => $member?->phone_raw,
            ];
        })->values()->all();

        return view('admin.scientific_production.decision_studio', compact(
            'committee',
            'application',
            'candidate',
            'evaluators',
            'studioData'
        ));
    }

    /**
     * تحديث بيانات القرار اليدوية (رقم القرار / التاريخ / التخصص / نمط الأرقام) من محرر القرارات
     */
    public function updateDecisionMeta(Request $request, $committeeId)
    {
        $request->validate([
            'decision_no' => 'nullable|string|max:50',
            'decision_date' => 'nullable|date',
            'numeral_style' => 'nullable|in:english,indian',
            'candidate_specialization' => 'nullable|string|max:255',
        ]);

        $committee = ScientificProductionCommittee::with('application')->findOrFail($committeeId);
        $decNo = $request->has('decision_no') ? trim((string) $request->decision_no) : $committee->decision_no;
        $decDate = $request->filled('decision_date') ? $request->decision_date : $committee->decision_date;

        $committee->update([
            'decision_no' => $decNo,
            'decision_date' => $decDate,
            'numeral_style' => $request->filled('numeral_style') ? $request->numeral_style : $committee->numeral_style,
            'candidate_specialization' => $request->filled('candidate_specialization') ? trim($request->candidate_specialization) : $committee->candidate_specialization,
        ]);

        $committee->application?->update([
            'scientific_production_decision_no' => $decNo,
            'scientific_production_date' => $decDate,
        ]);

        return back()->with('success', 'تم تحديث رقم وتاريخ القرار في السجل بنجاح.');
    }

    /**
     * توليد وتنزيل الوثيقة الحية مباشرة (.docx أو .zip مؤقت يُحذف فور الإرسال دون حفظ على السيرفر)
     */
    public function streamLiveDoc(Request $request, $committeeId)
    {
        $committee = ScientificProductionCommittee::with(['application.candidate', 'activeEvaluators'])->findOrFail($committeeId);
        $payload = json_decode((string) $request->input('live_payload', '{}'), true) ?: [];
        $scope = (string) $request->input('doc_scope', 'main');

        // مزامنة رقم القرار إن أدخله المستخدم يدوياً في الورقة قبل التنزيل
        if (array_key_exists('decision_no', $payload) && trim((string) $payload['decision_no']) !== (string) $committee->decision_no) {
            $newNo = trim((string) $payload['decision_no']);
            $committee->update(['decision_no' => $newNo]);
            $committee->application?->update(['scientific_production_decision_no' => $newNo]);
        }

        $safeDec = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) ($payload['decision_no'] ?? $committee->decision_no)) ?: 'مسودة');

        if ($scope === 'zip_all') {
            $tmpZip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_live_all_' . $committee->id . '_' . uniqid('', true) . '.zip';
            $this->wordService->buildTempZipFromData($payload, $tmpZip);
            $candName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) ($payload['candidate_name'] ?? 'مرشح')));
            $zipName = $candName . ' - قرار ' . $safeDec . '.zip';
            return response()->download($tmpZip, $zipName)->deleteFileAfterSend(true);
        }

        if (str_starts_with($scope, 'branch_')) {
            $idx = max(0, ((int) str_replace('branch_', '', $scope)) - 1);
            $doctor = $payload['doctors'][$idx] ?? ['name' => 'مقيم', 'college' => '---'];
            $tmpDoc = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_live_branch_' . $committee->id . '_' . uniqid('', true) . '.docx';
            $this->wordService->buildBranchDocxFromData($payload, $doctor, $tmpDoc);
            $fileName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) ($doctor['name'] ?? 'كتاب_مقيم'))) . '.docx';
            return response()->download($tmpDoc, $fileName)->deleteFileAfterSend(true);
        }

        $tmpDoc = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_live_main_' . $committee->id . '_' . uniqid('', true) . '.docx';
        $this->wordService->buildMainDocxFromData($payload, $tmpDoc);
        $fileName = 'قرار رقم ' . $safeDec . ' - الرئيسي.docx';
        return response()->download($tmpDoc, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * توليد وتنزيل ملفات PDF الحية مباشرة (الورقة الحالية PDF أو الـ 4 قرارات PDF مدمج أو 4 ملفات PDF مضغوطة ZIP دون أي حفظ على السيرفر)
     */
    public function streamLivePdf(Request $request, $committeeId)
    {
        $committee = ScientificProductionCommittee::with(['application.candidate', 'activeEvaluators'])->findOrFail($committeeId);
        $payload = json_decode((string) $request->input('live_payload', '{}'), true) ?: [];
        $livePanes = $request->filled('live_panes')
            ? (json_decode((string) $request->input('live_panes', '{}'), true) ?: null)
            : null;
        $scope = (string) $request->input('pdf_scope', 'merged_all');

        // مزامنة رقم القرار إن أدخله المستخدم يدوياً قبل التنزيل
        if (array_key_exists('decision_no', $payload) && trim((string) $payload['decision_no']) !== (string) $committee->decision_no) {
            $newNo = trim((string) $payload['decision_no']);
            $committee->update(['decision_no' => $newNo]);
            $committee->application?->update(['scientific_production_decision_no' => $newNo]);
        }

        $safeDec = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) ($payload['decision_no'] ?? $committee->decision_no)) ?: 'مسودة');
        $candName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) ($payload['candidate_name'] ?? 'مرشح')));

        if ($scope === 'zip_all') {
            $tmpZip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_pdf_zip_' . $committee->id . '_' . uniqid('', true) . '.zip';
            $this->pdfService->buildPdfZipFromData($payload, $livePanes, $tmpZip);
            $zipName = $candName . ' - قرارات PDF رقم ' . $safeDec . '.zip';
            return response()->download($tmpZip, $zipName)->deleteFileAfterSend(true);
        }

        if ($scope === 'merged_all') {
            $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_pdf_all_' . $committee->id . '_' . uniqid('', true) . '.pdf';
            $this->pdfService->buildPdfFromData($payload, ['main', 'branch_1', 'branch_2', 'branch_3'], $livePanes, $tmpPdf);
            $fileName = $candName . ' - القرارات الأربعة رقم ' . $safeDec . '.pdf';
            return response()->download($tmpPdf, $fileName, ['Content-Type' => 'application/pdf'])->deleteFileAfterSend(true);
        }

        if (str_starts_with($scope, 'branch_')) {
            $idx = max(0, ((int) str_replace('branch_', '', $scope)) - 1);
            $doctor = $payload['doctors'][$idx] ?? ['name' => 'مقيم_' . ($idx + 1)];
            $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_pdf_branch_' . $committee->id . '_' . uniqid('', true) . '.pdf';
            $this->pdfService->buildPdfFromData($payload, [$scope], $livePanes, $tmpPdf);
            $fileName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) ($doctor['name'] ?? 'كتاب_مقيم'))) . '.pdf';
            return response()->download($tmpPdf, $fileName, ['Content-Type' => 'application/pdf'])->deleteFileAfterSend(true);
        }

        $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_pdf_main_' . $committee->id . '_' . uniqid('', true) . '.pdf';
        $this->pdfService->buildPdfFromData($payload, ['main'], $livePanes, $tmpPdf);
        $fileName = 'قرار رقم ' . $safeDec . ' - الرئيسي.pdf';
        return response()->download($tmpPdf, $fileName, ['Content-Type' => 'application/pdf'])->deleteFileAfterSend(true);
    }

    /**
     * تنزيل الأرشيف المضغوط ZIP مؤقتاً (دون حفظ على السيرفر)
     */
    public function downloadZip($committeeId)
    {
        $committee = ScientificProductionCommittee::with(['application.candidate', 'activeEvaluators.facultyMember'])
            ->findOrFail($committeeId);

        $data = $this->buildCommitteeDocumentPayload($committee);
        $candidate = $committee->application->candidate;

        $tmpZip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_zip_' . $committee->id . '_' . uniqid('', true) . '.zip';
        $this->wordService->buildTempZipFromData($data, $tmpZip);
        $safeName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', ($candidate->full_name ?? 'مرشح') . ' - ' . ($committee->application->application_no ?? $committee->application_id));
        return response()->download($tmpZip, $safeName . '.zip')->deleteFileAfterSend(true);
    }

    /**
     * تنزيل الورقة الرئيسية .docx فقط
     */
    public function downloadMainDoc($committeeId)
    {
        $committee = ScientificProductionCommittee::findOrFail($committeeId);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_tmp_main_' . $committee->id . '_' . uniqid() . '.docx';
        $this->wordService->buildSingleMainDocx($committee, $tmp);

        $decLabel = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', trim((string) $committee->decision_no) ?: 'مسودة');
        $fileName = 'قرار رقم ' . $decLabel . ' - الرئيسي.docx';
        return response()->download($tmp, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * تنزيل الورقة الفرعية .docx لمقيم واحد
     */
    public function downloadEvaluatorDoc($evaluatorId)
    {
        $eval = ScientificProductionEvaluator::with(['committee.application.candidate', 'facultyMember'])->findOrFail($evaluatorId);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_tmp_eval_' . $eval->id . '_' . uniqid() . '.docx';
        $this->wordService->buildSingleBranchDocx($eval->committee, $eval, $tmp);

        $fileName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', $eval->evaluator_name_snapshot) . '.docx';
        return response()->download($tmp, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * تنزيل الورقة الفرعية .pdf لمقيم واحد (باللون الأسود الرسمي)
     */
    public function downloadEvaluatorPdf($evaluatorId)
    {
        $eval = ScientificProductionEvaluator::with(['committee.application.candidate', 'committee.activeEvaluators', 'facultyMember'])
            ->findOrFail($evaluatorId);
        $committee = $eval->committee;
        $data = $this->buildCommitteeDocumentPayload($committee);

        $branchIdx = $committee->activeEvaluators->values()->search(fn($e) => (int) $e->id === (int) $eval->id);
        $scope = 'branch_' . (($branchIdx !== false ? $branchIdx : 0) + 1);

        $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_tmp_eval_' . $eval->id . '_' . uniqid('', true) . '.pdf';
        $this->pdfService->buildPdfFromData($data, [$scope], null, $tmpPdf);

        $fileName = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', $eval->evaluator_name_snapshot) . '.pdf';
        return response()->download($tmpPdf, $fileName, ['Content-Type' => 'application/pdf'])->deleteFileAfterSend(true);
    }

    private function buildCommitteeDocumentPayload(ScientificProductionCommittee $committee): array
    {
        $candidate = $committee->application->candidate;
        $isFemale = (($candidate->gender ?? 'ذكر') === 'أنثى');
        $officials = SiteSetting::officials();

        return [
            'decision_no' => (string) ($committee->decision_no ?? ''),
            'decision_date' => $committee->decision_date ? Carbon::parse($committee->decision_date)->format('j/n/Y') : date('j/n/Y'),
            'numeral_style' => $committee->numeral_style ?: 'indian',
            'candidate_for_prefix' => $isFemale ? 'للسيدة الدكتورة' : 'للسيد الدكتور',
            'candidate_name' => trim((string) ($candidate->full_name ?? '---')),
            'candidate_holder_word' => $isFemale ? 'الحائزة' : 'الحائز',
            'candidate_spec' => trim((string) $committee->candidate_specialization),
            'candidate_nominee_word' => $isFemale ? 'المرشحة' : 'المرشح',
            'secretary_title' => $officials['secretary_title'],
            'secretary_name' => $officials['secretary_name'],
            'country_header_ar' => $officials['country_header_ar'],
            'council_header_ar' => $officials['council_header_ar'],
            'country_header_en' => $officials['country_header_en'],
            'council_header_en' => $officials['council_header_en'],
            'decision_font' => SiteSetting::decisionFontConfig(),
            'doctors' => $committee->activeEvaluators->map(fn($e) => [
                'name' => trim((string) $e->evaluator_name_snapshot),
                'college' => trim((string) $e->evaluator_college_snapshot),
            ])->values()->all(),
        ];
    }

    /**
     * رفع نسخة قرار تأليف اللجنة المختومة والموقعة (دليل أرشيفي)
     */
    public function uploadSignedDecision(Request $request, $committeeId)
    {
        $request->validate([
            'signed_decision_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $committee = ScientificProductionCommittee::findOrFail($committeeId);
        $path = $request->file('signed_decision_file')->store(
            'scientific_production/signed_decisions/' . $committee->application_id,
            'public'
        );

        $committee->update(['signed_decision_file_path' => $path]);

        return redirect()
            ->route('admin.scientific_production.show', $committee->application_id)
            ->with('success', 'تم رفع أصل قرار اللجنة الموقع والمختوم بنجاح.');
    }

    /**
     * استعراض ملفات الأدلة المرفوعة (تقرير المقيم / طلب التظلم / القرار المختوم)
     */
    public function viewStoredFile($type, $id)
    {
        $path = match ($type) {
            'evaluator-report' => ScientificProductionEvaluator::findOrFail($id)->report_file_path,
            'committee-decision' => ScientificProductionCommittee::findOrFail($id)->signed_decision_file_path,
            'committee-appeal' => ScientificProductionCommittee::findOrFail($id)->appeal_file_path,
            default => null,
        };

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'الملف غير موجود.');
        }

        $publicRoot = realpath(storage_path('app/public'));
        $fullPath = realpath(storage_path('app/public/' . $path));
        if (!$publicRoot || !$fullPath || !str_starts_with($fullPath, $publicRoot . DIRECTORY_SEPARATOR)) {
            abort(403, 'الوصول إلى مسار الملف مرفوض.');
        }

        return response()->file($fullPath);
    }

    /**
     * تسجيل نتيجة مقيم (يرقى = positive | لا يرقى = negative) مع توثيق تاريخ الإرسال والتقييم واحتساب مكافأة الشهر تلقائياً دون مهلة
     */
    public function recordEvaluation(Request $request, $evaluatorId)
    {
        $request->validate([
            'result' => 'required|in:positive,negative',
            'sent_at' => 'nullable|date',
            'evaluated_at' => 'nullable|date',
            'evaluation_notes' => 'nullable|string|max:1000',
            'report_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:6144',
        ]);

        $eval = ScientificProductionEvaluator::with(['committee.application'])->findOrFail($evaluatorId);
        if (!$eval->is_active_slot) {
            return back()->with('error', 'هذا المقيم غير نشط في الخانة.');
        }

        $committee = $eval->committee;
        $application = $committee->application;
        $evaluatedAt = $request->filled('evaluated_at')
            ? Carbon::parse($request->evaluated_at)
            : now();

        // لا توجد مهلة زمنية للدكتور: متى ما قيّم ينزل استحقاقه في شهر تاريخ التقييم ضمن كشف شام كاش
        $rewardAmount = (int) SiteSetting::get('scientific_production_reward_amount', 300000);
        $rewardEligible = ($eval->payout_status === 'paid') ? $eval->reward_eligible : true;
        $finalAmount = ($eval->payout_status === 'paid') ? $eval->reward_amount : $rewardAmount;

        $reportPath = $eval->report_file_path;
        if ($request->hasFile('report_file')) {
            $reportPath = $request->file('report_file')->store(
                'scientific_production/reports/' . $application->id,
                'public'
            );
        }

        $outcome = 'pending';
        DB::transaction(function () use ($eval, $request, $evaluatedAt, $rewardEligible, $finalAmount, $reportPath, $committee, $application, &$outcome) {
            $updateData = [
                'status' => $request->result,
                'evaluated_at' => $evaluatedAt->format('Y-m-d'),
                'deadline_exceeded' => false,
                'evaluation_notes' => $request->evaluation_notes,
                'report_file_path' => $reportPath,
                'reward_eligible' => $rewardEligible,
                'reward_amount' => $rewardEligible ? $finalAmount : 0,
                'reward_month' => $evaluatedAt->format('Y-m'),
            ];

            if ($request->filled('sent_at')) {
                $updateData['sent_at'] = $request->sent_at;
            }

            $eval->update($updateData);
            $outcome = $this->recomputeCommitteeOutcome($committee->fresh('activeEvaluators'), $application->fresh(), $evaluatedAt);
        });

        $label = $request->result === 'positive' ? 'إيجابي (يرقى)' : 'سلبي (لا يرقى)';
        $successMsg = "تم تسجيل تقييم ({$eval->evaluator_name_snapshot}): {$label} بتاريخ {$evaluatedAt->format('Y-m-d')}، وأُدرجت مكافأة " . number_format($finalAmount) . " ل.س لشهر ({$evaluatedAt->format('Y-m')}) في شام كاش.";
        if ($outcome === 'awaiting_appeal') {
            $successMsg .= ' — ورد تقييمان سلبيان في اللجنة الأساسية؛ انتقل المرشح فوراً إلى حالة (بانتظار التظلم) ويحق له طلب تظلم واحد فقط لتشكيل لجنة جديدة.';
        } elseif ($outcome === 'approved') {
            $successMsg .= ' — اجتاز المرشح فحص الإنتاج العلمي بأغلبية إيجابية وتم تحويله تلقائياً إلى (بانتظار المقابلة).';
        }

        $redirect = redirect()
            ->route('admin.scientific_production.show', $application->id)
            ->with('success', $successMsg);

        if ($outcome === 'final_rejected') {
            $redirect->with('action_banner', [
                'variant' => 'danger',
                'title' => 'رفضت لجنة التظلم الإنتاج العلمي للطلب (#' . ($application->application_no ?? $application->id) . ') — مرفوض نهائياً (استنفاد الفرصتين)',
                'message' => 'ورد تقييمان سلبيان أو أكثر في لجنة التظلم؛ فقد المرشح حقه في التقديم وتحوّل إلى (مرفوض نهائياً) في إصدار القرارات ← قرارات عدم الموافقة.',
                'generate_url' => route('admin.reports.generate_decision', $application->id),
                'generate_label' => 'توليد / Word كتاب عدم الموافقة',
                'issue_url' => Auth::user()?->isAdmin() ? route('admin.rejected_decisions.index', ['app_id' => $application->id]) : null,
                'issue_label' => 'الانتقال لقرارات عدم الموافقة',
            ]);
        }

        return $redirect;
    }

    /**
     * تحديث تاريخ إرسال طلب التقييم لمقيم محدد
     */
    public function updateSentDate(Request $request, $evaluatorId)
    {
        $request->validate([
            'sent_at' => 'required|date',
        ]);

        $eval = ScientificProductionEvaluator::findOrFail($evaluatorId);
        $eval->update(['sent_at' => $request->sent_at]);

        return back()->with('success', "تم تحديث تاريخ إرسال طلب التقييم إلى ({$request->sent_at}).");
    }

    /**
     * تبديل حالة استحقاق المكافأة يدوياً لمقيم (عند الضرورة الإدارية)
     */
    public function toggleRewardEligibility($evaluatorId)
    {
        $eval = ScientificProductionEvaluator::findOrFail($evaluatorId);
        if (!in_array($eval->status, ['positive', 'negative'], true)) {
            return back()->with('error', 'لا تستحق المكافأة إلا عند تسجيل تقييم إيجابي أو سلبي فعلي.');
        }
        if ($eval->payout_status === 'paid') {
            return back()->with('error', 'تم تحويل مكافأة هذا التقييم مسبقاً عبر شام كاش ولا يمكن تعديلها.');
        }

        $newEligible = !$eval->reward_eligible;
        $rewardAmount = (int) SiteSetting::get('scientific_production_reward_amount', 300000);
        $eval->update([
            'reward_eligible' => $newEligible,
            'reward_amount' => $newEligible ? ($eval->reward_amount ?: $rewardAmount) : 0,
        ]);

        return back()->with('success', $newEligible ? 'تم تفعيل استحقاق المكافأة لهذا التقييم.' : 'تم إيقاف استحقاق المكافأة لهذا التقييم.');
    }

    /**
     * اعتذار مقيم واستبداله فوراً بالبديل على نفس الخانة دون بقاء أي أثر للمعتذر عند المرشح
     */
    public function replaceEvaluator(Request $request, $evaluatorId)
    {
        $eval = ScientificProductionEvaluator::with(['committee.application'])->findOrFail($evaluatorId);
        if ($eval->payout_status === 'paid') {
            return back()->with('error', 'لا يمكن استبدال مقيم بعد صرف مكافأته.');
        }

        $committee = $eval->committee;
        $application = $committee->application;

        $request->validate([
            'replacement_member_id' => 'required|exists:faculty_members,id',
            'replacement_gender' => 'nullable|in:ذكر,أنثى',
            'replacement_sent_at' => 'nullable|date',
            'new_decision_no' => 'nullable|string|max:50',
            'new_decision_date' => 'nullable|date',
        ]);

        $alreadyUsed = ScientificProductionEvaluator::where('application_id', $application->id)
            ->where('status', '!=', 'apologized')
            ->pluck('faculty_member_id')
            ->all();

        if (in_array((int) $request->replacement_member_id, $alreadyUsed, true)) {
            return back()->with('error', 'المقيم البديل المختار موجود مسبقاً ضمن لجان هذا المرشح.');
        }

        $newMember = FacultyMember::findOrFail($request->replacement_member_id);
        if ($request->filled('replacement_gender') && in_array($request->replacement_gender, ['ذكر', 'أنثى'], true)) {
            $newMember->update(['gender' => $request->replacement_gender]);
        }

        $oldMemberId = $eval->faculty_member_id;
        $oldName = $eval->evaluator_name_snapshot;
        $oldCollege = $eval->evaluator_college_snapshot;
        $slotOrder = (int) $eval->slot_order;
        $sentAt = $request->filled('replacement_sent_at') ? $request->replacement_sent_at : now()->format('Y-m-d');
        $apologyReason = trim((string) $request->input('apology_reason', '')) ?: 'اعتذار عن التقييم';

        DB::transaction(function () use ($eval, $committee, $application, $newMember, $request, $sentAt, $oldMemberId, $oldName, $oldCollege, $slotOrder, $apologyReason) {
            if ($request->filled('new_decision_no') || $request->filled('new_decision_date')) {
                $committee->update([
                    'decision_no' => $request->filled('new_decision_no') ? trim($request->new_decision_no) : $committee->decision_no,
                    'decision_date' => $request->filled('new_decision_date') ? $request->new_decision_date : $committee->decision_date,
                ]);
            }

            // إزالة صف الأساسي القديم (إن وجد) وإنشاء سجل اعتذار دائم في قائمة الدكاترة المعتذرين للمرشح دون أي مكافأة
            ApplicationCommitteeMember::where('application_id', $application->id)
                ->where('committee_id', $committee->id)
                ->where('faculty_member_id', $oldMemberId)
                ->where('role_type', 'primary')
                ->delete();

            ApplicationCommitteeMember::create([
                'application_id'             => $application->id,
                'committee_id'               => $committee->id,
                'faculty_member_id'          => $oldMemberId,
                'evaluator_name_snapshot'    => $oldName,
                'evaluator_college_snapshot' => $oldCollege,
                'slot_order'                 => $slotOrder,
                'role_type'                  => 'apologized',
                'apology_reason'             => $apologyReason,
                'replaced_by_member_id'      => $newMember->id,
                'replaced_by_name'           => $newMember->name_with_title,
                'apologized_at'              => now(),
                'recorded_by'                => Auth::id(),
            ]);

            ApplicationCommitteeMember::updateOrCreate(
                [
                    'application_id' => $application->id,
                    'faculty_member_id' => $newMember->id,
                    'committee_id' => $committee->id,
                    'role_type' => 'primary',
                ],
                [
                    'evaluator_name_snapshot'    => $newMember->name_with_title,
                    'evaluator_college_snapshot' => $newMember->formatted_college,
                    'slot_order'                 => $slotOrder,
                ]
            );

            $rewardDefault = (int) SiteSetting::get('scientific_production_reward_amount', 300000);

            // استبدال المقيم مباشرة في نفس الخانة (لا يهم أي عدد من الاعتذارات ولا يُصرف للمعتذر أي مكافأة)
            AuditLogger::withoutModelAudit(fn () => $eval->update([
                'faculty_member_id'          => $newMember->id,
                'is_active_slot'             => true,
                'replaced_evaluator_id'      => null,
                'evaluator_name_snapshot'    => $newMember->name_with_title,
                'evaluator_college_snapshot' => $newMember->formatted_college,
                'sent_at'                    => $sentAt,
                'status'                     => 'pending',
                'evaluated_at'               => null,
                'deadline_exceeded'          => false,
                'evaluation_notes'           => null,
                'report_file_path'           => null,
                'reward_eligible'            => false,
                'reward_amount'              => $rewardDefault,
                'reward_month'               => null,
            ]));
        });

        AuditLogger::record(
            'sp_evaluator_apologized',
            'scientific_production',
            "توثيق اعتذار المقيم ({$oldName}) في اللجنة رقم ({$committee->round_number}) للطلب (#{$application->application_no}) واستبداله بـ ({$newMember->name_with_title}).",
            $eval,
            ['evaluator_name_snapshot' => $oldName, 'apology_reason' => $apologyReason],
            ['evaluator_name_snapshot' => $newMember->name_with_title, 'replaced_by_name' => $newMember->name_with_title],
            $application->id,
            $application->application_no
        );

        return redirect()
            ->route('admin.scientific_production.show', $application->id)
            ->with('success', "تم توثيق اعتذار ({$oldName}) في قائمة الدكاترة المعتذرين واستبداله بالمقيم البديل ({$newMember->name_with_title}) بنجاح. يمكنك الآن فتح محرر القرارات لتوليد الكتاب المحدث.");
    }

    /**
     * إعادة احتساب نتيجة اللجنة وتحديث وضع المعاملة وفق قاعدة (2 أو 3 من 3) وحد أقصى فرصتين (أساسية + تظلم واحدة فقط).
     * ملاحظة: اعتذارات الدكاترة غير محدودة ولا تؤثر أبداً على فرص المرشح.
     */
    private function recomputeCommitteeOutcome(ScientificProductionCommittee $committee, Application $application, Carbon $lastDate): string
    {
        // حماية ضد التقييمات المتأخرة على لجنة قديمة مستبدلة بلجنة تظلم أحدث: نُبقي النتيجة والمكافأة دون تغيير حالة الطلب أو اللجنة الأحدث
        $latestRound = (int) ($application->scientificProductionCommittees()->max('round_number') ?? $committee->round_number);
        if ($committee->status === 'superseded' || (int) $committee->round_number < $latestRound) {
            return 'superseded';
        }

        $active = $committee->activeEvaluators;
        $posCount = $active->where('status', 'positive')->count();
        $negCount = $active->where('status', 'negative')->count();

        if ($posCount >= 2) {
            $committee->update(['status' => 'approved']);

            $isStillInSpStage = ($application->status === 'بانتظار لجنة إنتاج علمي');
            if ($isStillInSpStage) {
                $application->update([
                    'status'                            => 'بانتظار المقابلة',
                    'scientific_production_approved'    => true,
                    'scientific_production_substatus'   => 'completed',
                    'scientific_production_decision_no' => $committee->decision_no,
                    'scientific_production_date'        => $lastDate->format('Y-m-d'),
                    'rejection_reason'                  => null,
                ]);

                $application->notifyUniversityOfStatusChange(
                    'بانتظار المقابلة',
                    'تمت الموافقة على الإنتاج العلمي (نجاح اللجنة رقم ' . $committee->round_number . ') وإحالة المرشح إلى مقابلة الأهلية.'
                );
            }
            return 'approved';
        } elseif ($negCount >= 2) {
            $committee->update(['status' => 'rejected']);

            // الفرصة الأولى (اللجنة الأساسية): عند ورود تقييمين سلبيين ينتقل فوراً لحالة التظلم (يحق له تظلم واحد فقط)
            if ((int) $committee->round_number < 2) {
                $wasAlreadyAppeal = ($application->scientific_production_substatus === 'awaiting_appeal');
                $application->update([
                    'scientific_production_substatus'   => 'awaiting_appeal',
                    'scientific_production_decision_no' => $committee->decision_no,
                    'scientific_production_date'        => $lastDate->format('Y-m-d'),
                ]);

                if (!$wasAlreadyAppeal) {
                    $application->notifyUniversityOfStatusChange(
                        'بانتظار لجنة إنتاج علمي',
                        'ورد تقييمان سلبيان في اللجنة الأساسية للإنتاج العلمي؛ انتقل الطلب إلى حالة (بانتظار التظلم) ويحق للمرشح تقديم طلب تظلم واحد فقط لتشكيل لجنة جديدة.'
                    );
                }
                return 'awaiting_appeal';
            }

            // الفرصة الثانية والأخيرة (لجنة التظلم): عند ورود تقييمين سلبيين أو أكثر يفقد المرشح حقه في التقديم ويتحول لمرفوض نهائياً
            $wasAlreadyRejected = ($application->status === 'مرفوض');
            $reason = $application->rejection_reason
                ?: 'عدم استيفاء معايير الإنتاج العلمي والأبحاث المحكمة بعد التقييم وتقديم التظلم (استنفاد الفرصتين المعتمدتين).';

            $application->update([
                'status'                            => 'مرفوض',
                'scientific_production_approved'    => false,
                'scientific_production_substatus'   => 'final_rejected',
                'scientific_production_decision_no' => $committee->decision_no,
                'scientific_production_date'        => $lastDate->format('Y-m-d'),
                'scientific_production_notes'       => $reason,
                'rejection_reason'                  => $reason,
            ]);

            if (!$wasAlreadyRejected) {
                $application->notifyUniversityOfStatusChange('مرفوض', $reason);
            }
            return 'final_rejected';
        } else {
            $committee->update(['status' => 'pending']);
            if ($application->status === 'بانتظار لجنة إنتاج علمي') {
                $application->update(['scientific_production_substatus' => 'in_evaluation']);
            }
            return 'pending';
        }
    }

    /**
     * اعتماد الرفض النهائي للإنتاج العلمي وتحويله إلى قرارات عدم الموافقة
     */
    public function finalReject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'nullable|string|max:2000',
        ]);

        $application = Application::with(['candidate', 'workUniversity'])->findOrFail($id);
        $latestCommittee = $application->latestScientificProductionCommittee;

        $reason = trim((string) $request->rejection_reason)
            ?: 'عدم استيفاء معايير الإنتاج العلمي والأبحاث المحكمة بعد استنفاد التقييم والتظلم.';

        $application->update([
            'status' => 'مرفوض',
            'scientific_production_approved' => false,
            'scientific_production_substatus' => 'final_rejected',
            'scientific_production_decision_no' => $latestCommittee?->decision_no ?? $application->scientific_production_decision_no,
            'scientific_production_date' => now()->format('Y-m-d'),
            'scientific_production_notes' => $reason,
            'rejection_reason' => $reason,
        ]);

        $application->notifyUniversityOfStatusChange('مرفوض', $reason);

        return redirect()->route('admin.scientific_production.index')
            ->with('action_banner', [
                'variant' => 'danger',
                'title' => 'تم تسجيل عدم موافقة الإنتاج العلمي للطلب (#' . ($application->application_no ?? $application->id) . ') ونقله إلى إصدار القرارات',
                'message' => 'أصبح الطلب جاهزاً في (إصدار القرارات ← قرارات عدم الموافقة) لتوليد الكتاب وتوقيعه وختمه ثم أرشفته.',
                'generate_url' => route('admin.reports.generate_decision', $application->id),
                'generate_label' => 'توليد / Word كتاب عدم الموافقة',
                'issue_url' => route('admin.rejected_decisions.index', ['app_id' => $application->id]),
                'issue_label' => 'الانتقال لإصدار القرارات (رفع المختوم)',
            ]);
    }

    /**
     * دعم المسار التوافقي المباشر للقرار (إن استُخدم من نماذج سابقة)
     */
    public function decide(Request $request, $id)
    {
        $request->validate([
            'decision' => 'required|in:approved,rejected',
            'decision_no' => 'nullable|string|max:100',
            'decision_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'rejection_reason' => 'required_if:decision,rejected|nullable|string',
        ]);

        $application = Application::with(['candidate', 'workUniversity'])->findOrFail($id);

        if ($request->decision === 'approved') {
            $application->update([
                'status' => 'بانتظار المقابلة',
                'scientific_production_approved' => true,
                'scientific_production_substatus' => 'completed',
                'scientific_production_decision_no' => $request->decision_no,
                'scientific_production_date' => $request->decision_date ?: now(),
                'scientific_production_notes' => $request->notes,
                'rejection_reason' => null,
            ]);

            $application->notifyUniversityOfStatusChange('بانتظار المقابلة', 'تمت الموافقة على تقييم الإنتاج العلمي وإحالة المرشح إلى المقابلة الشخصية والأهلية.');

            return redirect()->route('admin.scientific_production.index')
                ->with('success', 'تم اعتماد الموافقة على الإنتاج العلمي للطلب رقم ' . $application->application_no . ' ونقله بنجاح إلى (بانتظار المقابلة).');
        }

        return $this->finalReject($request, $id);
    }
}

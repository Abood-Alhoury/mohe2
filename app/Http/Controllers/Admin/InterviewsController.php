<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationMessage;
use App\Models\ApplicationStatus;
use App\Models\LookupUniversity;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InterviewsController extends Controller
{
    public const DEFAULT_MINISTRY_PLACE = 'وزارة التعليم العالي والبحث العلمي';
    public const FLOOR_OPTIONS = ['ط -1', 'ط 6'];

    /**
     * شروط الاستعلام الأساسي للطلبات المؤهلة لمرحلة المقابلات (نظري ودكتوراه) بدون تحميل علاقات أو تحديد أعمدة.
     */
    private function awaitingInterviewsBaseQuery()
    {
        return Application::query()
            ->where('status', 'بانتظار المقابلة')
            ->where('request_type', 'not like', '%سماح%')
            ->where('request_type', 'not like', '%تدريسية%')
            ->where('request_type', 'not like', '%بحوث%')
            ->where(function ($q) {
                $q->where('request_type', 'not like', '%تطبيقي%')
                  ->orWhere('request_type', 'like', '%نظري%');
            });
    }

    /**
     * الاستعلام الأساسي للطلبات المؤهلة لمرحلة المقابلات مع الأعمدة والعلاقات المستخدمة فعلياً فقط.
     */
    private function awaitingInterviewsQuery()
    {
        return $this->awaitingInterviewsBaseQuery()
            ->select([
                'id',
                'candidate_id',
                'application_no',
                'request_type',
                'service_type_id',
                'work_university_id',
                'work_faculty',
                'new_uni_request_no',
                'status',
                'interview_date',
                'interview_time',
                'interview_notes',
                'interview_absences_count',
                'interview_absence_history',
                'interview_last_result',
                'eligibility_decision_no',
                'eligibility_decision_date',
                'created_at',
                'updated_at',
            ])
            ->with([
                'candidate:id,full_name,national_id',
                'workUniversity:id,name',
                'educations:id,application_id,education_level_id,faculty,department,section_name,general_specialization,exact_specialization,thesis_title',
            ]);
    }

    /**
     * تحويل الأرقام العربية المشرقية إلى أرقام لاتينية قياسية لمعالجة النصوص بأمان.
     */
    private function normalizeDigits(string $value): string
    {
        return str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $value
        );
    }

    /**
     * استخراج الطابق (ط -1 أو ط 6 أو قيمة مخصصة) من نص المكان المخزّن.
     */
    private function extractFloorFromPlace(?string $place): string
    {
        $normalized = $this->normalizeDigits(trim((string) $place));
        if ($normalized === '') {
            return 'ط -1';
        }

        if (
            str_contains($normalized, '-1') ||
            str_contains($normalized, 'سالب') ||
            str_contains($normalized, 'تحت الأرض')
        ) {
            return 'ط -1';
        }

        if (
            preg_match('/ط\s*6\b/u', $normalized) ||
            str_contains($normalized, 'الطابق السادس') ||
            str_contains($normalized, 'السادس')
        ) {
            return 'ط 6';
        }

        if (preg_match('/(ط\s*[-]?\s*[0-9]+)/u', $normalized, $matches)) {
            return trim(preg_replace('/\s+/u', ' ', $matches[1]));
        }

        return 'ط -1';
    }

    /**
     * استخراج الساعة والفترة (صباحاً / ظهراً / مساءً) من النص المخزن للوقت.
     */
    private function parseTimeParts(?string $rawTime): array
    {
        $raw = trim((string) $rawTime);
        $period = 'صباحاً';
        if (str_contains($raw, 'مساء')) {
            $period = 'مساءً';
        } elseif (str_contains($raw, 'ظهر')) {
            $period = 'ظهراً';
        }

        $cleanHour = preg_replace('/(الساعة|صباحاً|صباحا|مساءً|مساء|ظهراً|ظهرا)/u', '', $raw);
        $cleanHour = trim(preg_replace('/\s+/u', ' ', (string) $cleanHour));
        $cleanHour = $this->normalizeDigits($cleanHour);

        return [
            'hour'   => $cleanHour !== '' ? $cleanHour : '10:00',
            'period' => $period,
        ];
    }

    /**
     * تنسيق نص توقيت المقابلة الموحد (مثلاً: الساعة 10:00 صباحاً).
     */
    private function formatTimeString(?string $directTime, ?string $hour = null, ?string $period = null): string
    {
        $hourVal = trim((string) $hour);
        $periodVal = trim((string) $period);

        if ($hourVal !== '') {
            $base = 'الساعة ' . $hourVal;
            return $periodVal !== '' ? ($base . ' ' . $periodVal) : $base;
        }

        $trimmed = trim((string) $directTime);
        return $trimmed !== '' ? $trimmed : 'الساعة 10:00 صباحاً';
    }

    /**
     * بناء نص مكان المقابلة متضمناً الطابق المختار (ط -1 أو ط 6).
     */
    private function buildLocationNotes(?string $floor, ?string $customNotes = null): string
    {
        $floorVal = trim((string) $floor);
        $notesVal = trim((string) $customNotes);

        if ($notesVal !== '') {
            $normalizedNotes = $this->normalizeDigits($notesVal);
            if (
                $floorVal !== '' &&
                !preg_match('/ط\s*[-]?\s*[0-9]+/u', $normalizedNotes) &&
                !str_contains($normalizedNotes, 'الطابق')
            ) {
                return $notesVal . ' ' . $floorVal;
            }
            return $notesVal;
        }

        return self::DEFAULT_MINISTRY_PLACE . ' ' . ($floorVal !== '' ? $floorVal : 'ط -1');
    }

    /**
     * Display listing of candidate applications awaiting interviews ('بانتظار المقابلة').
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('search');
        $universityFilter = $request->query('university_id');

        $query = $this->awaitingInterviewsQuery();

        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('application_no', 'like', "%{$searchQuery}%")
                  ->orWhere('new_uni_request_no', 'like', "%{$searchQuery}%")
                  ->orWhereHas('candidate', function ($cq) use ($searchQuery) {
                      $cq->where('full_name', 'like', "%{$searchQuery}%")
                         ->orWhere('national_id', 'like', "%{$searchQuery}%");
                  });
            });
        }

        if ($universityFilter) {
            $query->where('work_university_id', $universityFilter);
        }

        $applications = $query
            ->orderByRaw('CASE WHEN interview_absences_count > 0 AND interview_date IS NULL THEN 0 WHEN interview_date IS NOT NULL THEN 1 ELSE 2 END')
            ->orderBy('interview_date', 'asc')
            ->latest('id')
            ->paginate(25);

        $universities = LookupUniversity::syrianAll();

        // استعلام تجميعي واحد بدل 3 استعلامات COUNT منفصلة
        $awaitingStats = $this->awaitingInterviewsBaseQuery()
            ->selectRaw('COUNT(*) as total_awaiting')
            ->selectRaw('SUM(CASE WHEN interview_date IS NOT NULL THEN 1 ELSE 0 END) as scheduled_cnt')
            ->selectRaw('SUM(CASE WHEN interview_absences_count > 0 THEN 1 ELSE 0 END) as absent_cnt')
            ->first();

        $totalAwaitingCount = (int) ($awaitingStats->total_awaiting ?? 0);
        $scheduledCount     = (int) ($awaitingStats->scheduled_cnt ?? 0);
        $absentCount        = (int) ($awaitingStats->absent_cnt ?? 0);

        $waitingDecisionId = ApplicationStatus::idByName('بانتظار إصدار القرار');
        $rejectedStatusId  = ApplicationStatus::idByName('مرفوض');
        $outcomeCounts = DB::table('applications')
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->whereIn('status', array_values(array_filter([$waitingDecisionId, $rejectedStatusId])))
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $passedCount = (int) ($waitingDecisionId ? ($outcomeCounts[$waitingDecisionId] ?? 0) : 0);
        $failedCount = (int) ($rejectedStatusId ? ($outcomeCounts[$rejectedStatusId] ?? 0) : 0);

        return view('admin.interviews.index', compact(
            'applications',
            'universities',
            'searchQuery',
            'universityFilter',
            'totalAwaitingCount',
            'scheduledCount',
            'absentCount',
            'passedCount',
            'failedCount'
        ));
    }

    /**
     * صفحة تقرير وجدول المقابلات القابل للطباعة مباشرة بصيغة A4 (بدون إضافة يدوية، مقسّم دكتوراه / الماجستير).
     */
    public function report(Request $request)
    {
        $apps = $this->awaitingInterviewsQuery()
            ->orderByRaw('CASE WHEN interview_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('interview_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $candidatesData = $apps->map(function (Application $app) {
            $reqType = (string) ($app->request_type ?? '');
            $isMasterTrack = str_contains($reqType, 'ماجستير') || str_contains($reqType, 'ماستر');

            $phdEd = $app->educations->first(function ($e) {
                return (int) $e->education_level_id === 3
                    && !str_contains((string) ($e->thesis_title ?? ''), 'هيئة تدريسية')
                    && !str_contains((string) ($e->thesis_title ?? ''), 'مركز بحوث');
            });
            $maEd = $app->educations->where('education_level_id', 2)->first();

            if ($isMasterTrack) {
                $targetEd = $maEd ?: $app->educations->last();
                $degreeLabel = 'ماجستير';
                $groupKey = 'masters';
            } elseif (str_contains($reqType, 'دكتور') || $phdEd) {
                $targetEd = $phdEd ?: $app->educations->last();
                $degreeLabel = 'دكتوراه';
                $groupKey = 'doctorate';
            } else {
                $targetEd = $maEd ?: $app->educations->last();
                $degreeLabel = 'ماجستير';
                $groupKey = 'masters';
            }

            $spec = GeneratedDecisionController::getTeachingSpecialization(
                $targetEd,
                optional($targetEd)->exact_specialization ?: (optional($targetEd)->general_specialization ?: (optional($targetEd)->faculty ?: '---'))
            );

            return [
                'id'              => $app->id,
                'app_no'          => $app->application_no ?? ('App-' . $app->id),
                'name'            => $app->candidate->full_name ?? '---',
                'specialization'  => $spec ?: '---',
                'degree'          => $degreeLabel,
                'group'           => $groupKey,
                'university'      => $app->workUniversity->name ?? '---',
                'interview_date'  => $app->interview_date ? Carbon::parse($app->interview_date)->format('Y-m-d') : '',
                'interview_time'  => (string) ($app->interview_time ?? ''),
                'interview_notes' => (string) ($app->interview_notes ?? ''),
                'absences_count'  => (int) ($app->interview_absences_count ?? 0),
            ];
        })->values();

        $rawIds = $request->query('ids');
        $requestedIds = [];
        if (is_string($rawIds) && trim($rawIds) !== '') {
            $requestedIds = array_values(array_filter(array_map('intval', explode(',', $rawIds))));
        } elseif (is_array($rawIds)) {
            $requestedIds = array_values(array_filter(array_map('intval', $rawIds)));
        }

        $availableIds = $candidatesData->pluck('id')->all();
        if (!empty($requestedIds)) {
            $selectedIds = array_values(array_intersect($requestedIds, $availableIds));
        } else {
            $selectedIds = $availableIds;
        }

        $selectedCandidates = $candidatesData->whereIn('id', $selectedIds)->values();
        $firstScheduled = $selectedCandidates->first(fn ($c) => $c['interview_date'] !== '') ?? $selectedCandidates->first();

        $initialDate = trim((string) $request->query('date', '')) ?: ($firstScheduled['interview_date'] ?? date('Y-m-d'));
        $rawTime = trim((string) $request->query('time', '')) ?: ($firstScheduled['interview_time'] ?? '');
        $rawPlace = trim((string) $request->query('place', '')) ?: ($firstScheduled['interview_notes'] ?? '');
        $requestedFloor = trim((string) $request->query('floor', ''));

        $timeParts = $this->parseTimeParts($rawTime);
        $initialHour = $timeParts['hour'];
        $initialPeriod = $timeParts['period'];
        $initialFloor = $requestedFloor !== '' ? $requestedFloor : $this->extractFloorFromPlace($rawPlace);
        $initialPlaceBase = self::DEFAULT_MINISTRY_PLACE;

        $universities = $candidatesData->pluck('university')->filter()->unique()->values();
        $scheduledDates = $candidatesData->pluck('interview_date')->filter()->unique()->sort()->values();
        $officials = SiteSetting::officials();

        return view('admin.interviews.report', compact(
            'candidatesData',
            'selectedIds',
            'universities',
            'scheduledDates',
            'initialDate',
            'initialHour',
            'initialPeriod',
            'initialFloor',
            'initialPlaceBase',
            'officials'
        ));
    }

    /**
     * Batch Schedule / Update Interview Date, Time, and Floor for Selected Candidates.
     * Preserves prior absence count and history when rescheduling previously absent candidates.
     */
    public function batchSchedule(Request $request)
    {
        $request->validate([
            'application_ids'   => 'required|array|min:1',
            'application_ids.*' => 'exists:applications,id',
            'interview_date'    => 'required|date',
            'interview_time'    => 'nullable|string|max:120',
            'interview_hour'    => 'nullable|string|max:40',
            'interview_period'  => 'nullable|string|max:40',
            'interview_floor'   => 'nullable|string|max:60',
            'interview_notes'   => 'nullable|string|max:500',
        ]);

        $ids = $request->input('application_ids');
        $date = $request->input('interview_date');
        $time = $this->formatTimeString(
            $request->input('interview_time'),
            $request->input('interview_hour'),
            $request->input('interview_period')
        );
        $location = $this->buildLocationNotes(
            $request->input('interview_floor'),
            $request->input('interview_notes')
        );

        $apps = Application::with('candidate')->whereIn('id', $ids)->get();
        $maxAttempts = Application::MAX_INTERVIEW_ATTEMPTS;

        foreach ($apps as $app) {
            $app->update([
                'interview_date'        => $date,
                'interview_time'        => $time,
                'interview_notes'       => $location,
                'interview_last_result' => 'scheduled',
            ]);

            $formattedDate = format_sys_date($date);
            $candidateName = $app->candidate->full_name ?? 'المرشح';
            $absencesCount = (int) ($app->interview_absences_count ?? 0);
            $attemptNo = min($absencesCount + 1, $maxAttempts);
            $attemptSuffix = $absencesCount > 0
                ? " (الفرصة رقم {$attemptNo} من {$maxAttempts} بعد تسجيل {$absencesCount} غياب سابق)"
                : '';

            ApplicationMessage::create([
                'application_id' => $app->id,
                'sender_id'      => Auth::id() ?? 1,
                'message'        => "تنبيه رسمي: تم تحديد موعد مقابلة الأهلية للمرشح ({$candidateName}){$attemptSuffix} بتاريخ {$formattedDate} - {$time} - المكان: {$location}.",
                'is_read'        => false,
            ]);
        }

        $count = count($ids);
        $label = $count === 1 ? 'مرشح واحد' : "{$count} مرشحين";

        return redirect()->back()->with('success', "تم تحديد وتثبيت موعد المقابلة بنجاح لـ {$label} ({$time} — {$location}) وإرسال إشعارات رسمية إلى جامعاتهم عبر نظام المحادثات.");
    }

    /**
     * Update candidate interview outcome:
     * - pass   -> 'بانتظار إصدار القرار'
     * - fail   -> 'مرفوض'
     * - absent -> Increments absence counter up to 3 attempts:
     *             * Attempts 1 & 2: stays in 'بانتظار المقابلة' with optional immediate rescheduling.
     *             * Attempt 3 (3/3): automatically changes status to 'مرفوض' to issue non-approval decision.
     */
    public function decideOutcome(Request $request, $id)
    {
        $request->validate([
            'outcome'                   => 'required|in:pass,fail,absent',
            'eligibility_decision_no'   => 'nullable|string|max:100',
            'eligibility_decision_date' => 'nullable|date',
            'notes'                     => 'nullable|string|max:1000',
            'next_interview_date'       => 'nullable|date',
            'next_interview_time'       => 'nullable|string|max:120',
            'next_interview_hour'       => 'nullable|string|max:40',
            'next_interview_period'     => 'nullable|string|max:40',
            'next_interview_floor'      => 'nullable|string|max:60',
            'next_interview_notes'      => 'nullable|string|max:500',
        ]);

        $app = Application::with('candidate')->findOrFail($id);
        $candidateName = $app->candidate->full_name ?? '';
        $notes = trim((string) $request->input('notes', ''));

        if ($request->outcome === 'pass') {
            $app->status = 'بانتظار إصدار القرار';
            $app->interview_last_result = 'passed';
            $eligDate = $request->input('eligibility_decision_date') ?: ($app->interview_date ?: date('Y-m-d'));
            if (empty($app->interview_date) && $eligDate) {
                $app->interview_date = $eligDate;
            }
            if ($request->filled('eligibility_decision_no')) {
                $app->eligibility_decision_no = trim((string) $request->input('eligibility_decision_no'));
            }
            $app->eligibility_decision_date = $eligDate;
            if ($notes !== '') {
                $app->interview_notes = $notes;
            }
            $app->save();

            $app->notifyUniversityOfStatusChange($app->status, $notes ?: null);

            $eligNoNote = $app->eligibility_decision_no ? (' برقم قرار أهلية (' . $app->eligibility_decision_no . ')') : '';
            $message = 'تم اعتماد اجتياز المرشح (' . $candidateName . ') للمقابلة' . $eligNoNote . '، وتحويل حالة الطلب إلى (بانتظار إصدار القرار).';

            return redirect()->back()->with('success', $message);
        }

        if ($request->outcome === 'fail') {
            $app->status = 'مرفوض';
            $app->interview_last_result = 'failed';
            if ($notes !== '') {
                $app->interview_notes = $notes;
                $app->rejection_reason = $notes;
            } else {
                $app->rejection_reason = 'عدم اجتياز مقابلة الأهلية التدريسية.';
            }
            $app->save();

            $app->notifyUniversityOfStatusChange($app->status, $app->rejection_reason);

            return redirect()->back()->with('action_banner', [
                'variant'        => 'danger',
                'title'          => 'تم تسجيل عدم اجتياز المقابلة / عدم الموافقة للطلب (#' . ($app->application_no ?? $app->id) . ') ونقله إلى إصدار القرارات',
                'message'        => 'اختفى الطلب من جدول المقابلات وأصبح جاهزاً في (إصدار القرارات ← قرارات عدم الموافقة) لتوليد الكتاب / Word وتوقيعه وختمه ثم رفعه وأرشفته.',
                'generate_url'   => route('admin.reports.generate_decision', $app->id),
                'generate_label' => 'توليد / Word كتاب عدم الموافقة',
                'issue_url'      => route('admin.rejected_decisions.index', ['app_id' => $app->id]),
                'issue_label'    => 'الانتقال لإصدار القرارات (رفع المختوم)',
            ]);
        }

        // =========================================================================
        // حالة الغياب (absent): 3 فرص بحد أقصى، وعند الغياب الثالث يُلغى الطلب تلقائياً (ملغى) دون قرار رفض
        // =========================================================================
        $maxAttempts = Application::MAX_INTERVIEW_ATTEMPTS;
        $history = is_array($app->interview_absence_history) ? $app->interview_absence_history : [];
        $newCount = ((int) ($app->interview_absences_count ?? 0)) + 1;

        $history[] = [
            'attempt'     => $newCount,
            'date'        => $app->interview_date ? Carbon::parse($app->interview_date)->format('Y-m-d') : null,
            'time'        => $app->interview_time ?: null,
            'location'    => $app->interview_notes ?: null,
            'notes'       => $notes !== '' ? $notes : null,
            'recorded_at' => now()->toDateTimeString(),
            'recorded_by' => Auth::id() ?? 1,
        ];

        $app->interview_absences_count = $newCount;
        $app->interview_absence_history = $history;

        if ($newCount >= $maxAttempts) {
            $reason = "إلغاء تلقائي للطلب بسبب تغيّب المرشح عن ثلاث فرص محددة لمقابلة الأهلية ({$newCount}/{$maxAttempts}) دون حضور.";
            if ($notes !== '') {
                $reason .= ' — ' . $notes;
            }

            $app->status = 'ملغى';
            $app->interview_last_result = 'cancelled_absent_3';
            $app->cancelled_at = now();
            $app->cancellation_reason = $reason;
            $app->rejection_reason = null;
            $app->interview_date = null;
            $app->interview_time = null;
            $app->interview_notes = $reason;
            $app->save();

            $isUpgradeApp = method_exists($app, 'isUpgrade') && $app->isUpgrade();
            $reapplyHint = $isUpgradeApp
                ? 'يبقى السجل المؤرشف السابق للمرشح سليماً ويمكن إعادة تقديم طلب الترقية لدى نفس الجامعة أو نقله لجامعة أخرى.'
                : 'يمكن للمرشح إعادة تقديم طلب جديد من أي جامعة.';

            ApplicationMessage::create([
                'application_id' => $app->id,
                'sender_id'      => Auth::id() ?? 1,
                'message'        => "[إلغاء تلقائي للطلب]: تم إلغاء المعاملة رقم (#" . ($app->application_no ?? $app->id) . ") للمرشح ({$candidateName}) تلقائياً بسبب استنفاد فرص الغياب الثلاث عن مقابلة الأهلية ({$newCount}/{$maxAttempts}) دون إصدار قرار رفض. {$reapplyHint}",
                'is_read'        => false,
            ]);

            return redirect()->back()->with(
                'success',
                "تم تسجيل الغياب الثالث ({$newCount}/{$maxAttempts}) وإلغاء الطلب (#" . ($app->application_no ?? $app->id) . ") تلقائياً بحالة (ملغى) دون إصدار قرار رفض. {$reapplyHint}"
            );
        }

        // الغياب الأول أو الثاني: يبقى المرشح في صفحة مقابلات الأهلية مع إمكانية الجدولة المباشرة للموعد القادم
        $remaining = $maxAttempts - $newCount;
        $nextAttemptNo = $newCount + 1;
        $app->status = 'بانتظار المقابلة';

        if ($request->filled('next_interview_date')) {
            $nextDate = $request->input('next_interview_date');
            $nextTime = $this->formatTimeString(
                $request->input('next_interview_time'),
                $request->input('next_interview_hour'),
                $request->input('next_interview_period')
            );
            $nextLocation = $this->buildLocationNotes(
                $request->input('next_interview_floor'),
                $request->input('next_interview_notes')
            );

            $app->interview_date = $nextDate;
            $app->interview_time = $nextTime;
            $app->interview_notes = $nextLocation;
            $app->interview_last_result = 'scheduled';
            $app->save();

            $formattedNextDate = format_sys_date($nextDate);
            $notesPart = $notes !== '' ? " (ملاحظات: {$notes})" : '';

            ApplicationMessage::create([
                'application_id' => $app->id,
                'sender_id'      => Auth::id() ?? 1,
                'message'        => "تنبيه رسمي: تم تسجيل غياب المرشح ({$candidateName}) عن مقابلة الأهلية (الغياب رقم {$newCount} من {$maxAttempts}){$notesPart}، وتمت جدولة موعد المقابلة القادم مباشرة (الفرصة {$nextAttemptNo} من {$maxAttempts}) بتاريخ {$formattedNextDate} - {$nextTime} - المكان: {$nextLocation}.",
                'is_read'        => false,
            ]);

            return redirect()->back()->with('success', "تم تسجيل غياب المرشح ({$candidateName}) (الغياب {$newCount} من {$maxAttempts}) وجدولة موعد المقابلة القادم مباشرة (الفرصة {$nextAttemptNo} من {$maxAttempts}) بتاريخ {$formattedNextDate} — {$nextTime}.");
        }

        // تسجيل الغياب فقط مع إبقاء السجل جاهزاً لإعادة الجدولة لاحقاً
        $app->interview_date = null;
        $app->interview_time = null;
        $app->interview_last_result = 'absent';
        if ($notes !== '') {
            $app->interview_notes = $notes;
        }
        $app->save();

        $remainingLabel = $remaining === 1 ? 'فرصة أخيرة (1)' : "فرصتان ({$remaining})";
        $notesPart = $notes !== '' ? " — ملاحظات: {$notes}" : '';

        ApplicationMessage::create([
            'application_id' => $app->id,
            'sender_id'      => Auth::id() ?? 1,
            'message'        => "تنبيه رسمي: تم تسجيل غياب المرشح ({$candidateName}) عن مقابلة الأهلية (الغياب رقم {$newCount} من {$maxAttempts} — متبقي {$remainingLabel})، ويبقى الطلب في سجل المقابلات لحين تحديد موعد المقابلة القادم{$notesPart}.",
            'is_read'        => false,
        ]);

        return redirect()->back()->with('success', "تم تسجيل غياب المرشح ({$candidateName}) (الغياب {$newCount} من {$maxAttempts} — متبقي {$remainingLabel})، وأُبقي ضمن سجل مقابلات الأهلية لتحديد موعده القادم.");
    }
}

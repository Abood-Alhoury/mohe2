@extends('layouts.admin')

@section('title', 'إدارة لجنة الإنتاج العلمي - ' . (optional($application->candidate)->full_name ?? $application->application_no))

@section('content')
@php
    $candidate = $application->candidate;
    $committees = $application->scientificProductionCommittees->sortBy('round_number');
    $canFormNewRound = $application->status === 'بانتظار لجنة إنتاج علمي'
        && (!$latestCommittee || ($latestCommittee->status === 'rejected' && $nextRound <= 2))
        && $nextRound <= 2;

    $hsEd = $application->educations->first(fn($e) => (int) $e->education_level_id === 4 || str_contains(optional($e->level)->name ?? '', 'ثانوي'));
    $baEd = $application->educations->first(fn($e) => (int) $e->education_level_id === 1 || str_contains(optional($e->level)->name ?? '', 'إجازة'));
    $maEd = $application->educations->first(fn($e) => (int) $e->education_level_id === 2 || str_contains(optional($e->level)->name ?? '', 'ماجستير'));

    $allAttachments = $application->educations->flatMap(function ($ed) {
        return $ed->attachments->map(function ($att) use ($ed) {
            return [
                'att' => $att,
                'level' => $ed->level?->name ?? 'مؤهل',
                'is_phd' => ((int) $ed->education_level_id === 3 || str_contains(optional($ed->level)->name ?? '', 'دكتوراه')),
            ];
        });
    })->sortBy(fn($item) => sprintf('%04d-%010d', (int) ($item['att']->attachment_type_id ?? 999), (int) $item['att']->id))->values();

    $defaultSpec = old(
        'candidate_specialization',
        $phdEd?->exact_specialization ?: ($phdEd?->general_specialization ?: ($application->work_department ?? ''))
    );

    $localScores = $localAnalysis['scores'] ?? [];

    $membersPayload = $allEligibleMembers->map(function ($m) use ($localScores) {
        $sc = $localScores[$m->id] ?? [
            'raw_score' => 0,
            'sort_score' => 0,
            'match_percent' => 0,
            'matched_terms' => [],
            'active_assignments' => 0,
            'total_evaluated' => 0,
        ];
        return [
            'id' => (string) $m->id,
            'full_name' => $m->full_name,
            'name_with_title' => $m->name_with_title,
            'gender' => $m->gender ?: 'ذكر',
            'university' => $m->university_name ?? '',
            'faculty' => $m->faculty ?? '',
            'department' => $m->department ?? '',
            'specialization' => $m->specialization ?? '',
            'exact_specialization' => $m->exact_specialization ?? '',
            'academic_rank' => $m->academic_rank ?? '',
            'current_status' => $m->current_status ?? 'قائم على رأس عمله',
            'is_active' => (bool) $m->is_active_for_evaluation,
            'formatted_college' => $m->formatted_college,
            'whatsapp' => $m->whatsapp_phone,
            'phone_raw' => $m->phone_raw ?? '',
            'normalized_search' => $m->normalized_search_text ?: \App\Models\FacultyMember::normalizeArabicText(
                "{$m->university_name} {$m->full_name} {$m->faculty} {$m->department} {$m->specialization} {$m->exact_specialization} {$m->academic_rank} {$m->current_status} {$m->phone_raw} {$m->national_id}"
            ),
            'match_percent' => $sc['match_percent'],
            'sort_score' => $sc['sort_score'],
            'matched_terms' => $sc['matched_terms'],
            'active_assignments' => $sc['active_assignments'],
            'total_evaluated' => $sc['total_evaluated'],
        ];
    })->sortByDesc('sort_score')->values();

    $allActualEvaluators = $committees->flatMap(function ($c) {
        return $c->evaluators
            ->where('is_active_slot', true)
            ->where('status', '!=', 'apologized')
            ->sortBy('slot_order')
            ->map(fn($ev) => ['committee' => $c, 'eval' => $ev]);
    });

    $reservePayload = $reserveMembers->map(function ($r) {
        $m = $r->facultyMember;
        return [
            'row_id' => $r->id,
            'member_id' => (string) $r->faculty_member_id,
            'name' => $m?->name_with_title ?? '---',
            'college' => $m?->formatted_college ?? '---',
            'rank' => $m?->academic_rank ?? '',
            'exact_spec' => $m?->exact_specialization ?: ($m?->specialization ?? '---'),
            'ai_reason' => $r->ai_reason,
        ];
    })->values();
@endphp

<style>
    /* =========================================================================
       تصميم وزاري رسمي موحد لصفحة ملف المرشح وتشكيل لجنة الإنتاج العلمي
       كحلي ملكي (#18263d) + ذهبي هادئ (#b8964c) + رمادي صخري
       ========================================================================= */
    .sp-show-page {
        --sp-navy: var(--mohe-primary);
        --sp-navy-deep: var(--mohe-primary-dark);
        --sp-ink: #1e293b;
        --sp-slate: #475569;
        --sp-muted: #64748b;
        --sp-border: #e2e8f0;
        --sp-border-strong: #cbd5e1;
        --sp-soft: #f8fafc;
        --sp-mist: #f1f5f9;
        --sp-gold: #b8964c;
        --sp-gold-soft: #f7f3ea;
        --sp-gold-border: #dfd1b1;
        --sp-gold-ink: #6e531b;
    }

    /* أزرار أيقونات موحدة 30×30 / 28×28 */
    .sp-act-strip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        white-space: nowrap;
    }
    .sp-act-icon {
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 7px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.78rem !important;
        line-height: 1 !important;
        text-decoration: none !important;
        box-sizing: border-box !important;
        transition: all 0.15s ease !important;
        flex-shrink: 0;
        cursor: pointer;
    }
    .sp-act-icon i {
        line-height: 1;
        font-size: 0.8rem;
    }
    .sp-act-navy {
        background: var(--sp-navy) !important;
        border: 1px solid var(--sp-navy) !important;
        color: #ffffff !important;
    }
    .sp-act-navy:hover {
        background: var(--sp-navy-deep) !important;
        border-color: var(--sp-navy-deep) !important;
        color: #ffffff !important;
    }
    .sp-act-gold {
        background: var(--sp-gold-soft) !important;
        border: 1px solid var(--sp-gold-border) !important;
        color: var(--sp-gold-ink) !important;
    }
    .sp-act-gold:hover,
    .sp-act-gold.active {
        background: var(--sp-gold) !important;
        border-color: var(--sp-gold) !important;
        color: #ffffff !important;
    }
    .sp-act-neutral {
        background: #ffffff !important;
        border: 1px solid #d5dee8 !important;
        color: var(--sp-slate) !important;
    }
    .sp-act-neutral:hover {
        background: var(--sp-navy) !important;
        border-color: var(--sp-navy) !important;
        color: #ffffff !important;
    }
    .sp-act-header {
        background: rgba(255, 255, 255, 0.1) !important;
        border: 1px solid rgba(255, 255, 255, 0.22) !important;
        color: #f8fafc !important;
    }
    .sp-act-header:hover {
        background: var(--sp-gold) !important;
        border-color: var(--sp-gold) !important;
        color: #ffffff !important;
    }
    .sp-act-icon:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    /* شريط بيانات المرشح المختصر */
    .sp-meta-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.6rem;
        padding: 0.65rem 0.9rem;
        background: var(--sp-soft);
        border: 1px solid var(--sp-border);
        border-radius: 10px;
        margin-bottom: 0.9rem;
        font-size: 0.8rem;
    }
    @media (max-width: 991.98px) {
        .sp-meta-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .sp-meta-strip { grid-template-columns: 1fr; }
    }
    .sp-meta-item-label {
        font-size: 0.71rem;
        color: var(--sp-muted);
        font-weight: 600;
        display: block;
        margin-bottom: 1px;
    }
    .sp-meta-item-val {
        font-weight: 700;
        color: var(--sp-navy-deep);
    }

    /* جدول المسار الأكاديمي الرسمي (بديل عن البطاقات الملونة) */
    .sp-qual-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
        border: 1px solid var(--sp-border);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 0.9rem;
    }
    .sp-qual-table thead th {
        background: #f5f7fa;
        color: var(--sp-slate);
        font-size: 0.74rem;
        font-weight: 700;
        padding: 0.52rem 0.75rem;
        border-bottom: 1px solid #dce4ee;
        white-space: nowrap;
    }
    .sp-qual-table tbody td {
        padding: 0.54rem 0.75rem;
        border-bottom: 1px solid #eef2f6;
        vertical-align: middle;
        color: var(--sp-ink);
    }
    .sp-qual-table tbody tr:last-child td {
        border-bottom: none;
    }
    .sp-qual-table tbody tr.sp-qual-phd {
        background: #fbf9f4;
    }
    .sp-qual-table tbody tr.sp-qual-phd td:first-child {
        border-right: 3px solid var(--sp-gold);
    }
    .sp-qual-deg {
        font-weight: 700;
        color: var(--sp-navy);
        white-space: nowrap;
    }

    /* صناديق الأطروحة والمرفقات */
    .sp-subpanel {
        background: var(--sp-soft);
        border: 1px solid var(--sp-border);
        border-radius: 10px;
        padding: 0.75rem 0.9rem;
        height: 100%;
    }
    .sp-subpanel-title {
        font-size: 0.77rem;
        font-weight: 700;
        color: var(--sp-navy);
        margin-bottom: 0.45rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .sp-thesis-box {
        background: #ffffff;
        border: 1px solid var(--sp-border);
        border-right: 3px solid var(--sp-gold);
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--sp-navy-deep);
        line-height: 1.55;
    }
    .sp-att-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        padding: 0.28rem 0.62rem;
        border-radius: 7px;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sp-att-pill-key {
        background: var(--sp-navy);
        color: #ffffff;
        border: 1px solid var(--sp-navy);
    }
    .sp-att-pill-key:hover {
        background: var(--sp-navy-deep);
        color: #ffffff;
    }
    .sp-att-pill-std {
        background: #ffffff;
        color: var(--sp-slate);
        border: 1px solid var(--sp-border-strong);
    }
    .sp-att-pill-std:hover {
        border-color: var(--sp-navy);
        color: var(--sp-navy);
    }

    /* شريط المحرك المحلي + لوحة الترشيح بالذكاء الاصطناعي */
    .sp-local-strip {
        background: var(--sp-soft);
        border: 1px solid var(--sp-border);
        border-radius: 9px;
        padding: 0.52rem 0.8rem;
        margin-bottom: 0.85rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        font-size: 0.77rem;
        color: var(--sp-slate);
    }
    .sp-kw-chip {
        background: #ffffff;
        border: 1px solid var(--sp-border);
        color: var(--sp-slate);
        padding: 0.12rem 0.48rem;
        border-radius: 6px;
        font-size: 0.71rem;
        font-weight: 600;
    }
    .sp-ai-box {
        background: #fcfaf5;
        border: 1px solid var(--sp-gold-border);
        border-top: 3px solid var(--sp-gold);
        border-radius: 10px;
        padding: 0.85rem 1rem;
        margin-bottom: 0.9rem;
    }

    /* مدخلات نموذج القرار والفلاتر */
    .sp-form-panel {
        background: var(--sp-soft);
        border: 1px solid var(--sp-border);
        border-radius: 10px;
        padding: 0.75rem 0.9rem;
        margin-bottom: 0.85rem;
    }
    .sp-field-lbl {
        font-size: 0.73rem;
        font-weight: 700;
        color: var(--sp-slate);
        margin-bottom: 0.22rem;
        display: block;
    }

    /* صناديق اللجنة المختارة والاحتياط */
    .sp-slot-box {
        background: var(--sp-soft);
        border: 1px solid var(--sp-border);
        border-radius: 10px;
        padding: 0.75rem 0.9rem;
        height: 100%;
    }
    .sp-slot-box-reserve {
        background: #fbf9f4;
        border-color: var(--sp-gold-border);
    }
    .sp-picked-card {
        background: #ffffff;
        border: 1px solid var(--sp-border);
        border-radius: 8px;
        padding: 0.55rem 0.7rem;
        height: 100%;
    }

    /* تمييز الصفوف المختارة في جدول المحكمين بلطف بدون ألوان صارخة */
    tr.sp-row-primary > td {
        background-color: #eef2f7 !important;
    }
    tr.sp-row-reserve > td {
        background-color: #faf7ef !important;
    }
    .sp-ai-note {
        background: var(--sp-gold-soft);
        color: var(--sp-gold-ink);
        border: 1px solid var(--sp-gold-border);
        border-radius: 6px;
        padding: 0.25rem 0.5rem;
        font-size: 0.73rem;
        margin-top: 0.35rem;
    }
    .sp-official-alert {
        background: #ffffff;
        border: 1px solid var(--sp-border-strong);
        border-right: 4px solid var(--sp-navy);
        border-radius: 10px;
        padding: 0.75rem 1rem;
        color: var(--sp-ink);
    }
    .sp-official-alert-gold {
        background: var(--sp-gold-soft);
        border-color: var(--sp-gold-border);
        border-right: 4px solid var(--sp-gold);
        color: var(--sp-gold-ink);
    }
</style>

<div class="container-fluid px-2 px-md-3 sp-show-page">

    @include('admin.scientific_production.partials._nav_tabs')

    {{-- تنبيه حالة الرفض النهائي --}}
    @if($application->status === 'مرفوض')
        <div class="sp-official-alert mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small">
                <strong style="color: var(--mohe-primary);"><i class="fa-solid fa-ban me-1"></i> تم اعتماد رفض الإنتاج العلمي نهائياً</strong>
                <span class="text-muted ms-2">انتقل الطلب إلى قرارات عدم الموافقة.</span>
            </div>
            <div class="sp-act-strip">
                <a href="{{ route('admin.reports.generate_decision', $application->id) }}" target="_blank"
                   class="sp-act-icon sp-act-neutral" title="توليد كتاب عدم الموافقة (Word)">
                    <i class="fa-solid fa-file-word"></i>
                </a>
                @if(Auth::user()?->isAdmin())
                    <a href="{{ route('admin.rejected_decisions.index', ['app_id' => $application->id]) }}"
                       class="sp-act-icon sp-act-navy" title="قرارات عدم الموافقة">
                        <i class="fa-solid fa-stamp"></i>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- ================= بطاقة ملف المرشح والمسار الأكاديمي الرسمي ================= --}}
    <div class="sp-card mb-3">
        <div class="sp-card-header sp-card-header-navy">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="fa-solid fa-user-graduate" style="color: #d4b475;"></i>
                <span class="fw-bold" style="font-size: 0.92rem;">ملف المرشح: {{ $candidate->full_name ?? '---' }}</span>
                @if($application->status === 'بانتظار المقابلة')
                    <span class="sp-pill sp-pill-gold">ناجح — بانتظار المقابلة</span>
                @elseif($application->status === 'مرفوض')
                    <span class="sp-pill sp-pill-muted">مرفوض نهائياً</span>
                @elseif(($application->scientific_production_substatus ?? '') === 'awaiting_appeal')
                    <span class="sp-pill sp-pill-gold">بانتظار طلب تظلم</span>
                @else
                    <span class="sp-pill" style="background: rgba(255,255,255,0.14); color: #f8fafc; border: 1px solid rgba(255,255,255,0.22);">قيد الإجراء</span>
                @endif
            </div>
            <div class="sp-act-strip">
                @if(Auth::user()?->isAdmin())
                    <a href="{{ route('admin.applications.edit', $application->id) }}" target="_blank"
                       class="sp-act-icon sp-act-header" title="مراجعة كامل الطلب" aria-label="مراجعة كامل الطلب">
                        <i class="fa-solid fa-folder-open"></i>
                    </a>
                @endif
                <a href="{{ route('admin.reports.show', $application->id) }}" target="_blank"
                   class="sp-act-icon sp-act-header" title="عرض المذكرة الكاملة" aria-label="عرض المذكرة الكاملة">
                    <i class="fa-solid fa-file-lines"></i>
                </a>
            </div>
        </div>

        <div class="p-3">
            {{-- شريط البيانات الأساسية المختصر --}}
            <div class="sp-meta-strip">
                <div>
                    <span class="sp-meta-item-label">الاسم والجنس</span>
                    <span class="sp-meta-item-val">{{ $candidate->full_name ?? '---' }}</span>
                    <span class="text-muted ms-1">({{ ($candidate->gender ?? 'ذكر') === 'أنثى' ? 'أنثى' : 'ذكر' }})</span>
                </div>
                <div>
                    <span class="sp-meta-item-label">الوطني / الجواز والجنسية</span>
                    <span class="sp-meta-item-val" dir="ltr">{{ $candidate->national_id ?? '---' }}</span>
                    <span class="text-muted">({{ $candidate->nationality?->name ?? '---' }})</span>
                </div>
                <div>
                    <span class="sp-meta-item-label">الجامعة الطالبة</span>
                    <span class="sp-meta-item-val">{{ $application->workUniversity?->name ?? ($application->university_name ?? '---') }}</span>
                    @if($application->work_faculty) <span class="text-muted">— {{ $application->work_faculty }}</span> @endif
                </div>
                <div>
                    <span class="sp-meta-item-label">رقم الطلب / الكتاب</span>
                    <span class="sp-meta-item-val" dir="ltr">{{ $application->application_no ?? '#' . $application->id }}</span>
                    @if($application->new_uni_request_no) <span class="text-muted">({{ $application->new_uni_request_no }})</span> @endif
                </div>
            </div>

            {{-- جدول المؤهلات العلمية الأربع بطابع رسمي موحد --}}
            @php
                $formatFacDept = fn($ed) => collect([$ed?->faculty, $ed?->department])
                    ->map(fn($v) => trim((string) $v))
                    ->filter()
                    ->unique()
                    ->implode(' / ') ?: '---';

                $formatSpecs = fn($ed) => collect([$ed?->general_specialization, $ed?->exact_specialization])
                    ->map(fn($v) => trim((string) $v))
                    ->filter()
                    ->unique()
                    ->implode(' / ') ?: '---';
            @endphp
            <div class="table-responsive">
                <table class="sp-qual-table">
                    <thead>
                        <tr>
                            <th style="width: 15%;">الدرجة العلمية</th>
                            <th style="width: 24%;">البلد والجهة المانحة</th>
                            <th style="width: 23%;">الكلية والقسم</th>
                            <th style="width: 23%;">الاختصاص العام / الاختصاص الدقيق</th>
                            <th style="width: 15%;">التاريخ / التقدير</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="sp-qual-deg">الشهادة الثانوية</td>
                            @if($hsEd)
                                <td>{{ $hsEd->country?->name ?? '---' }}</td>
                                <td class="text-muted">{{ $formatFacDept($hsEd) }}</td>
                                <td>{{ $hsEd->section_name ?: $formatSpecs($hsEd) }}</td>
                                <td>{{ $hsEd->grant_date ?: '---' }}</td>
                            @else
                                <td colspan="4" class="text-muted">غير مسجلة</td>
                            @endif
                        </tr>
                        <tr>
                            <td class="sp-qual-deg">الإجازة الجامعية</td>
                            @if($baEd)
                                <td>{{ $baEd->country?->name ?? '---' }} — {{ $baEd->university?->name ?? ($baEd->university_other ?: '---') }}</td>
                                <td>{{ $formatFacDept($baEd) }}</td>
                                <td>{{ $formatSpecs($baEd) }}</td>
                                <td>{{ $baEd->grant_date ?: '---' }}@if($baEd->rank) · {{ $baEd->rank }}@endif</td>
                            @else
                                <td colspan="4" class="text-muted">غير مسجلة</td>
                            @endif
                        </tr>
                        <tr>
                            <td class="sp-qual-deg">درجة الماجستير</td>
                            @if($maEd)
                                <td>{{ $maEd->country?->name ?? '---' }} — {{ $maEd->university?->name ?? ($maEd->university_other ?: '---') }}</td>
                                <td>{{ $formatFacDept($maEd) }}</td>
                                <td>{{ $formatSpecs($maEd) }}</td>
                                <td>{{ $maEd->grant_date ?: '---' }}@if($maEd->rank) · {{ $maEd->rank }}@endif</td>
                            @else
                                <td colspan="4" class="text-muted">غير مسجلة</td>
                            @endif
                        </tr>
                        <tr class="sp-qual-phd">
                            <td class="sp-qual-deg">{{ $application->isInternalDoctorate() ? 'الدكتوراه الداخلية' : 'الدكتوراه الخارجية' }}</td>
                            @if($phdEd)
                                <td class="fw-semibold">{{ $phdEd->country?->name ?? '---' }} — {{ $phdEd->university?->name ?? ($phdEd->university_other ?: '---') }}</td>
                                <td>{{ $formatFacDept($phdEd) }}</td>
                                <td class="fw-bold" style="color: var(--mohe-primary);">{{ $formatSpecs($phdEd) }}</td>
                                <td>{{ $phdEd->grant_date ?: ($phdEd->defense_date ?: '---') }}</td>
                            @else
                                <td colspan="4" class="text-muted">غير مسجلة</td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- عنوان الأطروحة + المرفقات --}}
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="sp-subpanel">
                        <div class="sp-subpanel-title">
                            <span><i class="fa-solid fa-book-open me-1" style="color: #b8964c;"></i> عنوان أطروحة الدكتوراه</span>
                            @if($application->isInternalDoctorate())
                                <span class="sp-pill sp-pill-muted">دكتوراه سورية (داخلية)</span>
                            @elseif($application->is_residence_exempt)
                                <span class="sp-pill sp-pill-muted">معفى من الإقامة</span>
                            @else
                                <span class="sp-pill sp-pill-muted">{{ $phdEd?->residences?->count() ?? 0 }} حركات سفر</span>
                            @endif
                        </div>
                        <div class="sp-thesis-box">
                            {{ $phdEd?->thesis_title ?: 'لم يُدخل عنوان الأطروحة.' }}
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="sp-subpanel">
                        <div class="sp-subpanel-title">
                            <span><i class="fa-solid fa-paperclip me-1" style="color: var(--mohe-primary);"></i> مرفقات الطلب ووثائق المؤهلات</span>
                            <span class="sp-pill sp-pill-navy">{{ $allAttachments->count() }} مرفق</span>
                        </div>
                        @if($allAttachments->isNotEmpty())
                            <div class="d-flex flex-wrap gap-1" style="max-height: 112px; overflow-y: auto;">
                                @foreach($allAttachments as $item)
                                    @php
                                        $att = $item['att'];
                                        $attName = $att->attachmentType?->name ?? ($att->notes ?: 'مرفق');
                                        $highlight = $item['is_phd'] && (
                                            str_contains($attName, 'أطروحة') ||
                                            str_contains($attName, 'ملخص') ||
                                            str_contains($attName, 'دكتوراه') ||
                                            in_array((int) $att->attachment_type_id, [
                                                \App\Models\LookupAttachmentType::PHD_CERT,
                                                \App\Models\LookupAttachmentType::PHD_COUNCIL_DECISIONS,
                                                \App\Models\LookupAttachmentType::PHD_THESIS_SUMMARY,
                                                \App\Models\LookupAttachmentType::PHD_FULL_THESIS,
                                                \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS,
                                            ], true)
                                        );
                                    @endphp
                                    <a href="{{ route('admin.attachments.view', $att->id) }}" target="_blank"
                                       class="sp-att-pill {{ $highlight ? 'sp-att-pill-key' : 'sp-att-pill-std' }}">
                                        <i class="fa-solid fa-paperclip"></i>
                                        <span>{{ $attName }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="text-muted small">لا توجد مرفقات إلكترونية محفوظة.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ملخص المقيمين الفعليين --}}
    @if($allActualEvaluators->isNotEmpty())
        <div class="sp-card mb-3">
            <div class="sp-card-header">
                <div class="fw-bold" style="color: var(--mohe-primary); font-size: 0.86rem;">
                    <i class="fa-solid fa-clipboard-list me-1" style="color: #b8964c;"></i>
                    ملخص المقيمين الفعليين
                </div>
                <span class="sp-pill sp-pill-navy">{{ $allActualEvaluators->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table sp-table mb-0">
                    <thead>
                        <tr>
                            <th>اللجنة والقرار</th>
                            <th>المقيم والجهة</th>
                            <th>تاريخ الإرسال</th>
                            <th>تاريخ التقييم</th>
                            <th>النتيجة</th>
                            <th>ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allActualEvaluators as $row)
                            @php
                                $rc = $row['committee'];
                                $re = $row['eval'];
                            @endphp
                            <tr>
                                <td>
                                    <span class="sp-pill sp-pill-navy">{{ $rc->round_number === 1 ? 'الأساسية' : 'التظلم' }}</span>
                                    <span class="small text-muted ms-1">{{ $rc->decision_no !== '' ? 'قرار ' . $rc->decision_no : 'دون رقم' }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $re->evaluator_name_snapshot }}</div>
                                    <div class="small text-muted">{{ $re->evaluator_college_snapshot }}</div>
                                </td>
                                <td class="fw-semibold" dir="ltr">{{ $re->sent_at?->format('Y-m-d') ?? $rc->decision_date?->format('Y-m-d') ?? '---' }}</td>
                                <td>
                                    @if($re->evaluated_at)
                                        <span class="fw-semibold" style="color: var(--mohe-primary);" dir="ltr">{{ $re->evaluated_at->format('Y-m-d') }}</span>
                                    @else
                                        <span class="text-muted small">قيد الانتظار</span>
                                    @endif
                                </td>
                                <td>
                                    @if($re->status === 'positive')
                                        <span class="sp-pill sp-pill-navy-solid"><i class="fa-solid fa-check"></i> يرقى</span>
                                    @elseif($re->status === 'negative')
                                        <span class="sp-pill sp-pill-danger"><i class="fa-solid fa-xmark"></i> لا يرقى</span>
                                    @else
                                        <span class="sp-pill sp-pill-muted"><i class="fa-solid fa-clock"></i> معلق</span>
                                    @endif
                                </td>
                                <td class="small text-secondary">{{ $re->evaluation_notes ?: '---' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- اللجان المشكّلة --}}
    @foreach($committees as $committee)
        @php
            $activeEvaluators = $committee->evaluators
                ->where('is_active_slot', true)
                ->where('status', '!=', 'apologized')
                ->sortBy('slot_order');
            $posCount = $activeEvaluators->where('status', 'positive')->count();
            $negCount = $activeEvaluators->where('status', 'negative')->count();
            $pendCount = $activeEvaluators->where('status', 'pending')->count();
            $roundTitle = $committee->round_number === 1 ? 'اللجنة الأساسية (1/2)' : 'لجنة التظلم (2/2)';
            $roundBadge = match($committee->status) {
                'approved' => ['sp-pill-navy-solid', 'يرقى (' . $posCount . '/3)'],
                'rejected' => ['sp-pill-muted', 'لا يرقى (' . $negCount . '/3)'],
                'superseded' => ['sp-pill-muted', 'مرفوضة ← تظلم'],
                default => ['sp-pill-navy', $posCount . ' يرقى · ' . $negCount . ' لا يرقى · ' . $pendCount . ' معلق'],
            };
        @endphp

        <div class="sp-card mb-3">
            <div class="sp-card-header">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="sp-pill sp-pill-navy fw-bold">{{ $roundTitle }}</span>
                    <span class="sp-pill sp-pill-gold">
                        {{ $committee->decision_no !== '' ? 'قرار ' . $committee->decision_no : 'دون رقم' }} | {{ $committee->decision_date?->format('Y-m-d') }}
                    </span>
                    <span class="sp-pill {{ $roundBadge[0] }}">{{ $roundBadge[1] }}</span>
                    @if($committee->appeal_request_no)
                        <span class="sp-pill sp-pill-gold">
                            تظلم {{ $committee->appeal_request_no }} ({{ $committee->appeal_request_date?->format('Y-m-d') }})
                        </span>
                    @endif
                </div>

                <div class="sp-act-strip">
                    <a href="{{ route('admin.scientific_production.committees.decision_studio', $committee->id) }}"
                       class="sp-act-icon sp-act-gold" title="محرر وتوليد القرارات (Word / PDF / طباعة)" aria-label="محرر وتوليد القرارات">
                        <i class="fa-solid fa-file-signature"></i>
                    </a>
                    <a href="{{ route('admin.scientific_production.committees.download_zip', $committee->id) }}"
                       class="sp-act-icon sp-act-neutral" title="تنزيل الكتب الأربعة (ZIP)" aria-label="تنزيل الكتب الأربعة">
                        <i class="fa-solid fa-file-zipper"></i>
                    </a>
                </div>
            </div>

            <div class="p-3">
                <div class="small text-muted mb-2 pb-2 border-bottom d-flex flex-wrap justify-content-between gap-2">
                    <div><strong class="text-dark">التخصص:</strong> {{ $committee->candidate_specialization }}</div>
                    @if($committee->notes)
                        <div class="text-dark"><strong>ملاحظات:</strong> {{ $committee->notes }}</div>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table sp-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 42px;" class="text-center">#</th>
                                <th>المقيم والرتبة والاختصاص</th>
                                <th>الإرسال</th>
                                <th class="text-center">الكتاب والتواصل</th>
                                <th>التقييم</th>
                                <th>المكافأة</th>
                                <th class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeEvaluators as $eval)
                                @php
                                    $member = $eval->facultyMember;
                                    $aiReason = $primaryAiReasons[$eval->faculty_member_id] ?? null;
                                    $waUrl = $eval->getAssignmentWhatsappUrl(
                                        $committee->candidate_specialization,
                                        $committee->decision_no,
                                        $committee->decision_date?->format('Y-m-d'),
                                        $candidate->full_name ?? '',
                                        $candidate->gender ?? 'ذكر'
                                    );
                                    $sentDateStr = $eval->sent_at?->format('Y-m-d') ?? $committee->decision_date?->format('Y-m-d') ?? date('Y-m-d');
                                @endphp
                                <tr>
                                    <td class="text-center fw-bold" style="color: var(--mohe-primary);">{{ $eval->slot_order }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $eval->evaluator_name_snapshot }}</div>
                                        <div class="small text-muted">{{ $eval->evaluator_college_snapshot }}</div>
                                        @if($member)
                                            <div class="small text-secondary">
                                                {{ $member->academic_rank }}
                                                @if($member->specialization) · {{ $member->specialization }} @endif
                                                @if($member->exact_specialization) · {{ $member->exact_specialization }} @endif
                                            </div>
                                        @endif
                                        @if($aiReason)
                                            <div class="sp-ai-note">
                                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i>{{ $aiReason }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <span class="fw-semibold text-dark" dir="ltr">{{ $sentDateStr }}</span>
                                            <button type="button"
                                                    class="btn btn-link btn-sm p-0 btn-open-sent-modal"
                                                    style="color: #475569;"
                                                    title="تعديل تاريخ الإرسال"
                                                    data-action="{{ route('admin.scientific_production.evaluators.update_sent_date', $eval->id) }}"
                                                    data-evaluator-name="{{ $eval->evaluator_name_snapshot }}"
                                                    data-sent-at="{{ $sentDateStr }}">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="sp-act-strip">
                                            <a href="{{ route('admin.scientific_production.evaluators.download_doc', $eval->id) }}"
                                               class="sp-act-icon sp-act-neutral"
                                               title="تحميل كتاب المقيم (.docx)"
                                               aria-label="تحميل كتاب المقيم">
                                                <i class="fa-solid fa-file-word"></i>
                                            </a>
                                            <a href="{{ route('admin.scientific_production.evaluators.download_pdf', $eval->id) }}"
                                               class="sp-act-icon sp-act-neutral"
                                               title="تحميل كتاب المقيم (.pdf)"
                                               aria-label="تحميل كتاب المقيم PDF">
                                                <i class="fa-regular fa-file-pdf"></i>
                                            </a>
                                            @if($waUrl)
                                                <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                                   class="sp-act-icon sp-act-neutral"
                                                   title="إرسال رسالة التكليف وتأكيد البيانات عبر واتساب ({{ $member->phone_raw }})"
                                                   aria-label="واتساب">
                                                    <i class="fa-brands fa-whatsapp"></i>
                                                </a>
                                            @elseif($member?->phone_raw)
                                                <span class="small text-muted" dir="ltr">{{ $member->phone_raw }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if($eval->status === 'positive')
                                            <span class="sp-pill sp-pill-navy-solid"><i class="fa-solid fa-check"></i> يرقى</span>
                                        @elseif($eval->status === 'negative')
                                            <span class="sp-pill sp-pill-danger"><i class="fa-solid fa-xmark"></i> لا يرقى</span>
                                        @else
                                            <span class="sp-pill sp-pill-muted"><i class="fa-solid fa-clock"></i> معلق</span>
                                        @endif

                                        @if($eval->evaluated_at)
                                            <div class="small text-muted mt-1" dir="ltr">{{ $eval->evaluated_at->format('Y-m-d') }}</div>
                                        @endif
                                        @if($eval->evaluation_notes)
                                            <div class="small text-secondary mt-1">{{ $eval->evaluation_notes }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if(in_array($eval->status, ['positive', 'negative'], true))
                                            @if($eval->payout_status === 'paid')
                                                <span class="sp-pill sp-pill-navy">تم الصرف ({{ number_format($eval->reward_amount) }})</span>
                                            @elseif($eval->reward_eligible)
                                                <span class="sp-pill sp-pill-gold">{{ number_format($eval->reward_amount) }} ل.س</span>
                                                <div class="small text-muted mt-1">{{ $eval->reward_month }}</div>
                                            @else
                                                <span class="sp-pill sp-pill-muted">غير مدرج</span>
                                            @endif
                                        @else
                                            <span class="small text-muted">---</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="sp-act-strip">
                                            <button type="button"
                                                    class="sp-act-icon sp-act-navy btn-open-eval-modal"
                                                    title="{{ $eval->status === 'pending' ? 'تسجيل النتيجة' : 'تعديل النتيجة' }}"
                                                    aria-label="{{ $eval->status === 'pending' ? 'تسجيل النتيجة' : 'تعديل النتيجة' }}"
                                                    data-action="{{ route('admin.scientific_production.evaluators.evaluate', $eval->id) }}"
                                                    data-evaluator-name="{{ $eval->evaluator_name_snapshot }}"
                                                    data-current-status="{{ $eval->status }}"
                                                    data-current-sent="{{ $sentDateStr }}"
                                                    data-current-date="{{ $eval->evaluated_at?->format('Y-m-d') ?? date('Y-m-d') }}"
                                                    data-current-notes="{{ $eval->evaluation_notes }}">
                                                <i class="fa-solid fa-clipboard-check"></i>
                                            </button>

                                            @if($eval->payout_status !== 'paid')
                                                <button type="button"
                                                        class="sp-act-icon sp-act-gold btn-open-replace-modal"
                                                        title="{{ $reserveMembers->isNotEmpty() ? 'اعتذار / ترقية من الاحتياط' : 'اعتذار واستبدال' }}"
                                                        aria-label="اعتذار واستبدال"
                                                        data-eval-id="{{ $eval->id }}"
                                                        data-action="{{ route('admin.scientific_production.evaluators.replace', $eval->id) }}"
                                                        data-promote-base="{{ url('/admin/scientific-production/evaluators/' . $eval->id . '/promote-reserve') }}"
                                                        data-evaluator-name="{{ $eval->evaluator_name_snapshot }}"
                                                        data-slot="{{ $eval->slot_order }}"
                                                        data-decision-no="{{ $committee->decision_no }}"
                                                        data-decision-date="{{ $committee->decision_date?->format('Y-m-d') ?? date('Y-m-d') }}">
                                                    <i class="fa-solid fa-arrows-rotate"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach

    {{-- قائمة الدكاترة المعتذرين عن التقييم للمرشح (سجل توضيح أسباب التأخير — بدون أي أثر مالي أو تقليل لفرص المرشح) --}}
    @if($committees->isNotEmpty() || $apologizedEvaluators->isNotEmpty())
        <div class="sp-card mb-3" id="apologizedEvaluatorsCard">
            <div class="sp-card-header">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-bold" style="color: var(--mohe-primary); font-size: 0.86rem;">
                        <i class="fa-solid fa-user-clock me-1" style="color: #64748b;"></i>
                        قائمة الدكاترة المعتذرين عن التقييم (سجل أسباب التأخير للمرشح)
                    </span>
                    <span class="sp-pill sp-pill-muted">{{ $apologizedEvaluators->count() }} معتذر</span>
                </div>
                @if($apologizedEvaluators->isNotEmpty())
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary py-1 px-2"
                            style="font-size: 0.75rem;"
                            id="btnCopyApologizedList"
                            title="نسخ قائمة المعتذرين لإبلاغ المرشح بأسباب التأخير">
                        <i class="fa-regular fa-copy me-1"></i> نسخ القائمة
                    </button>
                @endif
            </div>
            @if($apologizedEvaluators->isNotEmpty())
                <div class="table-responsive">
                    <table class="table sp-table mb-0" id="apologizedEvaluatorsTable">
                        <thead>
                            <tr>
                                <th style="width: 44px;" class="text-center">#</th>
                                <th>اسم الدكتور المعتذر والجهة</th>
                                <th>اللجنة والخانة</th>
                                <th>تاريخ الاعتذار</th>
                                <th>سبب الاعتذار</th>
                                <th>البديل المكلّف مكانه</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($apologizedEvaluators as $idx => $ap)
                                @php
                                    $apName = $ap->evaluator_name_snapshot ?: ($ap->facultyMember?->name_with_title ?? '---');
                                    $apCollege = $ap->evaluator_college_snapshot ?: ($ap->facultyMember?->formatted_college ?? '---');
                                    $apDate = $ap->apologized_at
                                        ? $ap->apologized_at->format('Y-m-d')
                                        : ($ap->updated_at ? $ap->updated_at->format('Y-m-d') : '---');
                                    $apRound = $ap->committee?->round_number === 2 ? 'لجنة التظلم (2/2)' : 'اللجنة الأساسية (1/2)';
                                    $repName = $ap->replaced_by_name ?: ($ap->replacedByMember?->name_with_title ?? '---');
                                @endphp
                                <tr data-apology-line="{{ ($idx + 1) . '. ' . $apName . ' (' . $apCollege . ') — ' . $apRound . ' — تاريخ: ' . $apDate . ($ap->apology_reason ? ' — السبب: ' . $ap->apology_reason : '') }}">
                                    <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $apName }}</div>
                                        <div class="small text-muted">{{ $apCollege }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="sp-pill sp-pill-muted">{{ $apRound }}</span>
                                        @if($ap->slot_order)
                                            <span class="small text-muted ms-1">خانة #{{ $ap->slot_order }}</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap small text-dark" dir="ltr">{{ $apDate }}</td>
                                    <td class="small text-secondary">{{ $ap->apology_reason ?: 'اعتذار عن التقييم' }}</td>
                                    <td class="small fw-semibold" style="color: var(--mohe-primary);">{{ $repName }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-3 text-muted small text-center">
                    لا توجد اعتذارات مسجلة لدكاترة مقيمين على هذا الطلب حتى الآن. (في حال اعتذار أي مقيم واستبداله، يُوثّق اسمه وتاريخ وسبب اعتذاره هنا تلقائياً دون أي تأثير على فرص المرشح أو مستحقات المكافآت).
                </div>
            @endif
        </div>
    @endif

    {{-- قائمة الأعضاء الاحتياطيين للجان القائمة --}}
    @if($committees->isNotEmpty() && $application->status === 'بانتظار لجنة إنتاج علمي')
        <div class="sp-card mb-3">
            <div class="sp-card-header">
                <div class="fw-bold" style="color: var(--mohe-primary); font-size: 0.85rem;">
                    <i class="fa-solid fa-user-shield me-1" style="color: #b8964c;"></i>
                    قائمة الاحتياط ({{ $reserveMembers->count() }})
                </div>
                <button type="button" class="sp-act-icon sp-act-navy" data-bs-toggle="modal" data-bs-target="#addReserveModal"
                        title="إضافة أستاذ للاحتياط" aria-label="إضافة أستاذ للاحتياط">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
            <div class="p-3">
                @if($reserveMembers->isNotEmpty())
                    <div class="row g-2">
                        @foreach($reserveMembers as $res)
                            @php $rm = $res->facultyMember; @endphp
                            <div class="col-md-6 col-xl-4">
                                <div class="p-2 px-3 rounded border bg-light d-flex justify-content-between align-items-start gap-2 h-100">
                                    <div>
                                        <div class="fw-bold text-dark small">{{ $rm?->name_with_title ?? '---' }}</div>
                                        <div class="small text-muted">{{ $rm?->formatted_college ?? '---' }}</div>
                                        <div class="small text-secondary">{{ $rm?->academic_rank }} · {{ $rm?->exact_specialization ?: ($rm?->specialization ?? '---') }}</div>
                                        @if($res->ai_reason)
                                            <div class="sp-ai-note"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>{{ $res->ai_reason }}</div>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('admin.scientific_production.reserve.destroy', $res->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sp-act-icon sp-act-neutral" title="إزالة" aria-label="إزالة">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="small text-muted text-center py-1">لا يوجد أساتذة احتياطيون مضافون حالياً.</div>
                @endif
            </div>
        </div>
    @endif

    {{-- خيار اعتماد الرفض النهائي عند رفض اللجنة الأولى --}}
    @if($application->status === 'بانتظار لجنة إنتاج علمي' && $latestCommittee && $latestCommittee->status === 'rejected' && $nextRound === 2)
        <div class="sp-card mb-3">
            <div class="sp-card-header">
                <div class="fw-bold small" style="color: var(--mohe-primary);">
                    <i class="fa-solid fa-gavel me-1" style="color: #b8964c;"></i>
                    اعتماد الرفض النهائي (في حال عدم تقديم تظلم)
                </div>
            </div>
            <div class="p-3">
                <form method="POST" action="{{ route('admin.scientific_production.final_reject', $application->id) }}"
                      onsubmit="return confirm('هل أنت متأكد من اعتماد الرفض النهائي للإنتاج العلمي؟');">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-9">
                            <label class="sp-field-lbl">مبررات عدم الموافقة</label>
                            <input type="text" name="rejection_reason" class="form-control form-control-sm"
                                   value="عدم استيفاء معايير الإنتاج العلمي والأبحاث المحكمة بعد رفض اللجنة المختصة.">
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-sm btn-navy-official fw-bold">
                                <i class="fa-solid fa-ban me-1"></i> اعتماد الرفض النهائي
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ================= لوحة تشكيل اللجنة (المحرك المحلي + الترشيح الذكي AI + قائمة الاختيار) ================= --}}
    @if($canFormNewRound)
        <div class="sp-card mb-4" id="formCommitteeSection">
            <div class="sp-card-header sp-card-header-navy">
                <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.9rem;">
                    <i class="fa-solid fa-users-gear" style="color: #d4b475;"></i>
                    <span>{{ $nextRound === 1 ? 'تشكيل اللجنة الأساسية' : 'تشكيل لجنة التظلم' }}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            id="btnGeminiAiRecommend"
                            data-url="{{ route('admin.scientific_production.ai_recommend', $application->id) }}"
                            class="btn btn-sm btn-gold-official px-3"
                            title="{{ $hasGeminiKey ? 'قراءة ملخص الأطروحة وترشيح 3 أساسيين و3 احتياط عبر Gemini AI' : 'أضف GEMINI_API_KEY في ملف .env لتفعيل الترشيح الذكي' }}">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i>
                        <span>ترشيح ذكي (AI)</span>
                    </button>
                </div>
            </div>

            <div class="p-3">
                {{-- شريط موجز للمطابقة المحلية --}}
                <div class="sp-local-strip">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-semibold" style="color: var(--mohe-primary);">
                            <i class="fa-solid fa-file-pdf me-1" style="color: #b8964c;"></i>
                            @if(($localAnalysis['pdf_extracted_chars'] ?? 0) > 0)
                                {{ $localAnalysis['pdf_source_name'] }}
                            @else
                                مطابقة محلية حسب العنوان والاختصاص
                            @endif
                        </span>
                        @if(!empty($localAnalysis['keywords']))
                            @foreach(array_slice($localAnalysis['keywords'], 0, 8) as $kw)
                                <span class="sp-kw-chip">{{ $kw }}</span>
                            @endforeach
                        @endif
                    </div>
                </div>

                {{-- لوحة نتائج الذكاء الاصطناعي --}}
                <div id="aiRecommendationBox" class="sp-ai-box d-none">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom" style="border-color: #dfd1b1 !important;">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold small" style="color: var(--mohe-primary);">
                                <i class="fa-solid fa-wand-magic-sparkles me-1" style="color: #b8964c;"></i>
                                اقتراح Gemini AI
                            </span>
                            <span id="aiDetectedSpecBadge" class="sp-pill sp-pill-gold d-none"></span>
                            <span id="aiModelMetaBadge" class="sp-pill sp-pill-muted d-none"></span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-navy-official" id="btnApplyAllAiPicks">
                                <i class="fa-solid fa-check-double me-1"></i> اعتماد الترشيح (3 + 3)
                            </button>
                            <button type="button" class="sp-act-icon sp-act-neutral" id="btnCloseAiBox" title="إغلاق" aria-label="إغلاق">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                    <div id="aiRecommendationContent"></div>
                </div>

                <div id="aiErrorAlert" class="sp-official-alert sp-official-alert-gold d-none small mb-3"></div>

                @if(!empty($excludedIds))
                    <div class="sp-official-alert small mb-3">
                        <i class="fa-solid fa-shield-halved me-1"></i>
                        تم استبعاد مقيمي اللجنة الأولى ({{ count($excludedIds) }}) من القائمة.
                    </div>
                @endif

                <form method="POST"
                      action="{{ route('admin.scientific_production.committees.store', $application->id) }}"
                      id="committeeFormationForm">
                    @csrf

                    <div id="aiReasonsHiddenInputs"></div>

                    {{-- بيانات القرار --}}
                    <div class="sp-form-panel">
                        <div class="row g-2">
                            <div class="col-md-2">
                                <label class="sp-field-lbl">رقم القرار</label>
                                <input type="text" name="decision_no" value="{{ old('decision_no', '') }}"
                                       class="form-control form-control-sm fw-bold" placeholder="رقم القرار يدوياً">
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">تاريخ القرار *</label>
                                <input type="date" name="decision_date" value="{{ old('decision_date', date('Y-m-d')) }}"
                                       class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">تاريخ الإرسال *</label>
                                <input type="date" name="sent_at" value="{{ old('sent_at', date('Y-m-d')) }}"
                                       class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">الأرقام</label>
                                <select name="numeral_style" class="form-select form-select-sm" required>
                                    <option value="indian" {{ old('numeral_style', 'indian') === 'indian' ? 'selected' : '' }}>عربية/هندية (١٢٣)</option>
                                    <option value="english" {{ old('numeral_style') === 'english' ? 'selected' : '' }}>إنجليزية (123)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">جنس المرشح</label>
                                <select name="candidate_gender" class="form-select form-select-sm">
                                    <option value="ذكر" {{ old('candidate_gender', $candidate->gender ?? 'ذكر') === 'ذكر' ? 'selected' : '' }}>ذكر (للسيد الدكتور)</option>
                                    <option value="أنثى" {{ old('candidate_gender', $candidate->gender ?? 'ذكر') === 'أنثى' ? 'selected' : '' }}>أنثى (للسيدة الدكتورة)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">الاختصاص بالقرار *</label>
                                <input type="text" name="candidate_specialization" value="{{ $defaultSpec }}"
                                       class="form-control form-control-sm" required>
                            </div>

                            @if($nextRound > 1)
                                <div class="col-12 mt-2 pt-2 border-top">
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="sp-field-lbl">رقم طلب التظلم / إيصال الرسوم *</label>
                                            <input type="text" name="appeal_request_no" value="{{ old('appeal_request_no') }}"
                                                   class="form-control form-control-sm" required placeholder="رقم ديوان التظلم">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="sp-field-lbl">تاريخ طلب التظلم *</label>
                                            <input type="date" name="appeal_request_date" value="{{ old('appeal_request_date', date('Y-m-d')) }}"
                                                   class="form-control form-control-sm" required>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- شريط اللجنة الأساسية (3) + الاحتياط (2) --}}
                    <div class="row g-2 mb-3">
                        <div class="col-lg-8">
                            <div class="sp-slot-box">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold small" style="color: var(--mohe-primary);">
                                        <i class="fa-solid fa-user-check me-1"></i>
                                        اللجنة الأساسية (<span id="selectedCountBadge">0</span> / 3)
                                    </div>
                                    <button type="button" class="sp-act-icon sp-act-neutral" id="btnClearPickedDoctors"
                                            title="مسح الاختيارات" aria-label="مسح الاختيارات">
                                        <i class="fa-solid fa-eraser"></i>
                                    </button>
                                </div>
                                <div class="row g-2" id="selectedSlotsContainer"></div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="sp-slot-box sp-slot-box-reserve">
                                <div class="fw-bold small mb-2" style="color: #6e531b;">
                                    <i class="fa-solid fa-user-shield me-1"></i>
                                    الاحتياط (<span id="reserveCountBadge">0</span>)
                                </div>
                                <div id="selectedReservesContainer" class="d-flex flex-column gap-1"></div>
                            </div>
                        </div>
                    </div>

                    {{-- فلاتر المحرك المحلي --}}
                    <div class="sp-form-panel">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="sp-field-lbl">بحث عام</label>
                                <input type="text" id="filterTextSearch" class="form-control form-control-sm"
                                       placeholder="الاسم، التخصص، القسم، الهاتف...">
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">الجامعة</label>
                                <select id="filterUniversity" class="form-select form-select-sm">
                                    <option value="">كل الجامعات</option>
                                    @include('admin.scientific_production.partials._university_options', [
                                        'universitiesGrouped' => $universitiesGrouped,
                                        'selectedValue' => '',
                                        'valueField' => 'name',
                                    ])
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">الاختصاص العام</label>
                                <select id="filterGeneralSpec" class="form-select form-select-sm">
                                    <option value="">كل الاختصاصات</option>
                                    @foreach($memberGeneralSpecs as $gs)
                                        <option value="{{ $gs }}">{{ $gs }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">الاختصاص الدقيق</label>
                                <select id="filterExactSpec" class="form-select form-select-sm">
                                    <option value="">كل الاختصاصات الدقيقة</option>
                                    @foreach($memberExactSpecs as $es)
                                        <option value="{{ $es }}">{{ $es }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="sp-field-lbl">المرتبة العلمية</label>
                                <select id="filterAcademicRank" class="form-select form-select-sm">
                                    <option value="">كل المراتب</option>
                                    @foreach($memberRanks as $rk)
                                        <option value="{{ $rk }}">{{ $rk }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1">
                                <label class="sp-field-lbl">الكلية</label>
                                <select id="filterFaculty" class="form-select form-select-sm">
                                    <option value="">الكل</option>
                                    @foreach($memberFaculties as $facName)
                                        <option value="{{ $facName }}">{{ $facName }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top mt-2">
                                <div class="d-flex flex-wrap align-items-center gap-3">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="filterActiveOnly" checked>
                                        <label class="form-check-label small fw-semibold" style="color: var(--mohe-primary);" for="filterActiveOnly">
                                            القائمون على رأس عملهم فقط
                                        </label>
                                    </div>
                                    <select id="pickerSortMode" class="form-select form-select-sm" style="width: auto;">
                                        <option value="local_match">الترتيب: الأقرب تطابقاً</option>
                                        <option value="alpha">الترتيب: أبجدي</option>
                                        <option value="least_load">الترتيب: الأقل تكليفات</option>
                                    </select>
                                </div>
                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="text-muted">النتائج: <strong class="text-dark" id="filteredDoctorsCount">0</strong></span>
                                    <button type="button" class="sp-act-icon sp-act-neutral" id="btnResetFilters"
                                            title="إعادة ضبط الفلاتر" aria-label="إعادة ضبط الفلاتر">
                                        <i class="fa-solid fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- جدول المحكمين: أيقونة أساسي + أيقونة احتياط فقط بدون تكرار نص --}}
                    <div class="table-responsive border rounded mb-3" style="max-height: 440px; overflow-y: auto;">
                        <table class="table sp-table table-hover mb-0">
                            <thead style="position: sticky; top: 0; z-index: 2;">
                                <tr>
                                    <th style="width: 48px;" class="text-center" title="محكم أساسي">أساسي</th>
                                    <th style="width: 48px;" class="text-center" title="احتياط">
                                        <i class="fa-solid fa-user-shield" style="color: #6e531b;"></i>
                                    </th>
                                    <th>المحكم والمرتبة</th>
                                    <th>الجامعة والكلية والقسم</th>
                                    <th>الاختصاص العام</th>
                                    <th>الاختصاص الدقيق</th>
                                    <th>التطابق</th>
                                    <th>الوضع</th>
                                </tr>
                            </thead>
                            <tbody id="doctorsPickerTbody"></tbody>
                        </table>
                    </div>

                    <div class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <input type="text" name="notes" value="{{ old('notes') }}" class="form-control form-control-sm"
                                   placeholder="ملاحظات إدارية حول اللجنة (اختياري)...">
                        </div>
                        <div class="col-md-4 d-grid">
                            <button type="submit" class="btn btn-sm btn-navy-official py-2 fw-bold" id="btnSubmitCommittee" disabled>
                                <i class="fa-solid fa-file-signature me-1"></i>
                                اعتماد اللجنة وإصدار القرار
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>

{{-- نافذة تسجيل / تعديل نتيجة تقييم مقيم --}}
<div class="modal fade" id="recordEvaluationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header sp-card-header-navy text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-clipboard-check me-1" style="color: #d4b475;"></i>
                    نتيجة تقييم: <span id="evalModalDoctorName"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="recordEvaluationForm">
                @csrf
                <div class="modal-body p-4">
                    <div class="sp-official-alert small mb-3">
                        <i class="fa-solid fa-coins me-1" style="color: #b8964c;"></i>
                        تُدرج مكافأة التقييم ({{ number_format($rewardAmount) }} ل.س) في كشف شام كاش للشهر الموافق لتاريخ التقييم.
                    </div>

                    <div class="mb-3">
                        <label class="sp-field-lbl">نتيجة التقييم *</label>
                        <div class="d-flex gap-4 p-2 px-3 border rounded bg-light">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="result" id="modalResultPos" value="positive" required>
                                <label class="form-check-label fw-bold" style="color: var(--mohe-primary);" for="modalResultPos">
                                    إيجابي (يرقى)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="result" id="modalResultNeg" value="negative" required>
                                <label class="form-check-label fw-bold text-secondary" for="modalResultNeg">
                                    سلبي (لا يرقى)
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="sp-field-lbl">تاريخ الإرسال</label>
                            <input type="date" name="sent_at" id="modalEvalSentAt" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="sp-field-lbl">تاريخ التقييم *</label>
                            <input type="date" name="evaluated_at" id="modalEvaluatedAt" class="form-control form-control-sm" required>
                            <div class="small text-muted mt-1" id="modalRewardMonthHint"></div>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="sp-field-lbl">ملاحظات (اختياري)</label>
                        <textarea name="evaluation_notes" id="modalEvaluationNotes" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-navy-official px-4">حفظ النتيجة</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- نافذة تعديل تاريخ إرسال الطلب لمقيم --}}
<div class="modal fade" id="editSentDateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header sp-card-header-navy text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-calendar-day me-1" style="color: #d4b475;"></i>
                    تاريخ الإرسال: <span id="sentModalDoctorName"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editSentDateForm">
                @csrf
                @method('PATCH')
                <div class="modal-body p-4">
                    <label class="sp-field-lbl">تاريخ الإرسال *</label>
                    <input type="date" name="sent_at" id="sentModalDateInput" class="form-control form-control-sm" required>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-navy-official px-4">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- نافذة إضافة عضو احتياطي للجنة قائمة --}}
<div class="modal fade" id="addReserveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header sp-card-header-navy text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-user-shield me-1" style="color: #d4b475;"></i> إضافة أستاذ للاحتياط
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.scientific_production.reserve.store', $application->id) }}">
                @csrf
                <div class="modal-body p-4">
                    <input type="text" id="addResSearch" class="form-control form-control-sm mb-2" placeholder="بحث بالاسم أو التخصص...">
                    <select name="faculty_member_id" id="addResSelect" class="form-select form-select-sm" required></select>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-navy-official px-4">إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- نافذة اعتذار مقيم: الترقية الفورية من الاحتياط أو الاستبدال اليدوي --}}
<div class="modal fade" id="replaceEvaluatorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header sp-card-header-navy text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-arrows-rotate me-1" style="color: #d4b475;"></i>
                    استبدال المقيم (#<span id="replaceModalSlot"></span>): <span id="replaceModalDoctorName"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="promoteReserveSection" class="mb-3 p-3 rounded border d-none" style="background: #fbf9f4; border-color: #dfd1b1 !important;">
                    <div class="fw-bold small mb-2" style="color: #6e531b;">
                        <i class="fa-solid fa-bolt me-1"></i>
                        ترقية فورية من قائمة الاحتياط (مع توثيق الاعتذار):
                    </div>
                    <div class="mb-2">
                        <input type="text" id="promoteApologyReasonInput" class="form-control form-control-sm" placeholder="سبب اعتذار الدكتور الحالي (اختياري — يُحفظ في قائمة المعتذرين)...">
                    </div>
                    <div id="promoteReserveButtons" class="d-flex flex-column gap-2"></div>
                </div>

                <form method="POST" id="replaceEvaluatorForm">
                    @csrf
                    <div class="fw-bold small mb-2" style="color: var(--mohe-primary);">
                        اختيار بديل من أعضاء الهيئة التدريسية:
                    </div>

                    <div class="p-3 rounded border bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="sp-field-lbl mb-0">المقيم البديل *</label>
                            <select name="replacement_gender" id="replaceModalGender" class="form-select form-select-sm" style="width: auto;">
                                <option value="ذكر">السيد الدكتور</option>
                                <option value="أنثى">السيدة الدكتورة</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <select id="repFilterUni" class="form-select form-select-sm">
                                    <option value="">كل الجامعات</option>
                                    @include('admin.scientific_production.partials._university_options', [
                                        'universitiesGrouped' => $universitiesGrouped,
                                        'selectedValue' => '',
                                        'valueField' => 'name',
                                    ])
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select id="repFilterGenSpec" class="form-select form-select-sm">
                                    <option value="">كل الاختصاصات</option>
                                    @foreach($memberGeneralSpecs as $gs)
                                        <option value="{{ $gs }}">{{ $gs }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select id="repFilterExactSpec" class="form-select form-select-sm">
                                    <option value="">كل الاختصاصات الدقيقة</option>
                                    @foreach($memberExactSpecs as $es)
                                        <option value="{{ $es }}">{{ $es }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <input type="text" id="replaceSearchInput" class="form-control form-control-sm mb-2"
                               placeholder="بحث بالاسم أو الكلية أو الاختصاص...">
                        <select name="replacement_member_id" id="replaceMemberSelect" class="form-select form-select-sm" required></select>
                        <div class="small text-muted mt-2" id="replaceMemberMeta"></div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="sp-field-lbl">تاريخ الإرسال للبديل</label>
                            <input type="date" name="replacement_sent_at" value="{{ date('Y-m-d') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="sp-field-lbl">سبب الاعتذار</label>
                            <input type="text" name="apology_reason" class="form-control form-control-sm" placeholder="اختياري">
                        </div>
                        <div class="col-md-4">
                            <label class="sp-field-lbl">رقم قرار محدث (اختياري)</label>
                            <input type="text" name="new_decision_no" id="replaceNewDecisionNo" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-sm btn-navy-official px-4">تأكيد الاستبدال</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const members = @json($membersPayload);
    const reserveListExisting = @json($reservePayload);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const memberById = new Map(members.map(m => [m.id, m]));
    const oldPickedIds = @json(old('evaluator_ids', [])).map(String);

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function normalizeArJs(str) {
        return String(str ?? '')
            .toLowerCase()
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/ؤ/g, 'و')
            .replace(/ئ/g, 'ي')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function uniqueSorted(arr) {
        return Array.from(new Set(arr.filter(Boolean))).sort((a, b) => a.localeCompare(b, 'ar'));
    }

    function fillSelect(sel, values, defaultLabel, keepValue) {
        if (!sel) return;
        const cur = keepValue !== undefined ? keepValue : sel.value;
        sel.innerHTML = `<option value="">${defaultLabel}</option>`;
        values.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            if (v === cur) opt.selected = true;
            sel.appendChild(opt);
        });
    }

    // ===== 1. المحرك المحلي + الفلاتر المترابطة + اختيار (3 أساسيين + احتياط) =====
    const tbody = document.getElementById('doctorsPickerTbody');
    const selectedContainer = document.getElementById('selectedSlotsContainer');
    const reservesContainer = document.getElementById('selectedReservesContainer');
    const selectedCountBadge = document.getElementById('selectedCountBadge');
    const reserveCountBadge = document.getElementById('reserveCountBadge');
    const aiReasonsHiddenBox = document.getElementById('aiReasonsHiddenInputs');
    const btnSubmitCommittee = document.getElementById('btnSubmitCommittee');
    const filteredCountEl = document.getElementById('filteredDoctorsCount');

    const filterUni = document.getElementById('filterUniversity');
    const filterFac = document.getElementById('filterFaculty');
    const filterGen = document.getElementById('filterGeneralSpec');
    const filterExact = document.getElementById('filterExactSpec');
    const filterRank = document.getElementById('filterAcademicRank');
    const filterText = document.getElementById('filterTextSearch');
    const filterActiveOnly = document.getElementById('filterActiveOnly');
    const sortModeEl = document.getElementById('pickerSortMode');

    let selectedOrder = oldPickedIds.filter(id => memberById.has(id)).slice(0, 3);
    let reserveOrder = [];
    const selectedGenderOverrides = {};
    const aiReasonsMap = {};

    function syncAiHiddenInputs() {
        if (!aiReasonsHiddenBox) return;
        aiReasonsHiddenBox.innerHTML = Object.entries(aiReasonsMap)
            .filter(([id, reason]) => reason && (selectedOrder.includes(id) || reserveOrder.includes(id)))
            .map(([id, reason]) => `<input type="hidden" name="ai_reasons[${escHtml(id)}]" value="${escHtml(reason)}">`)
            .join('');
    }

    function syncMainCascades(changedLevel) {
        const uVal = filterUni ? filterUni.value : '';
        const byUni = members.filter(m => !uVal || m.university === uVal);

        if (changedLevel === 'uni') {
            fillSelect(filterFac, uniqueSorted(byUni.map(m => m.faculty)), 'الكل', '');
        }
        const fVal = filterFac ? filterFac.value : '';
        const byFac = byUni.filter(m => !fVal || m.faculty === fVal);

        if (changedLevel === 'uni' || changedLevel === 'fac') {
            fillSelect(filterGen, uniqueSorted(byFac.map(m => m.specialization)), 'كل الاختصاصات', '');
        }
        const gVal = filterGen ? filterGen.value : '';
        const byGen = byFac.filter(m => !gVal || m.specialization === gVal);

        const exactList = uniqueSorted(byGen.map(m => m.exact_specialization));
        const keepExact = (changedLevel === 'uni' || changedLevel === 'fac' || changedLevel === 'gen')
            ? (exactList.includes(filterExact?.value) ? filterExact.value : '')
            : filterExact?.value;
        fillSelect(filterExact, exactList, gVal ? 'كل الاختصاصات الدقيقة المرتبطة' : 'كل الاختصاصات الدقيقة', keepExact);
    }

    function renderSelectedSlots() {
        if (!selectedContainer) return;
        selectedCountBadge.textContent = String(selectedOrder.length);
        if (reserveCountBadge) reserveCountBadge.textContent = String(reserveOrder.length);
        if (btnSubmitCommittee) btnSubmitCommittee.disabled = (selectedOrder.length !== 3);
        syncAiHiddenInputs();

        if (selectedOrder.length === 0) {
            selectedContainer.innerHTML = `
                <div class="col-12 text-muted small py-2 text-center">
                    اختر 3 أساتذة من الجدول أو اضغط على زر الترشيح الذكي (AI).
                </div>`;
        } else {
            selectedContainer.innerHTML = selectedOrder.map((id, idx) => {
                const m = memberById.get(id);
                if (!m) return '';
                const curGender = selectedGenderOverrides[id] || m.gender || 'ذكر';
                const reasonHtml = aiReasonsMap[id]
                    ? `<div class="sp-ai-note">${escHtml(aiReasonsMap[id])}</div>`
                    : '';
                return `
                    <div class="col-md-4">
                        <div class="sp-picked-card">
                            <input type="hidden" name="evaluator_ids[${idx}]" value="${escHtml(m.id)}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="sp-pill sp-pill-navy-solid">#${idx + 1}</span>
                                <div class="d-flex align-items-center gap-1">
                                    <select name="evaluator_genders[${idx}]" class="form-select form-select-sm py-0 selected-gender-change" data-id="${escHtml(m.id)}" style="font-size: 0.72rem; width: auto;">
                                        <option value="ذكر" ${curGender === 'ذكر' ? 'selected' : ''}>السيد الدكتور</option>
                                        <option value="أنثى" ${curGender === 'أنثى' ? 'selected' : ''}>السيدة الدكتورة</option>
                                    </select>
                                    <button type="button" class="sp-act-icon sp-act-neutral btn-remove-picked" data-id="${escHtml(m.id)}" title="إزالة">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="fw-bold text-dark small">${escHtml(m.full_name)}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">${escHtml(m.faculty)} — ${escHtml(m.university)}</div>
                            <div class="text-secondary" style="font-size: 0.73rem;">${escHtml(m.exact_specialization || m.specialization || '---')}</div>
                            ${reasonHtml}
                        </div>
                    </div>
                `;
            }).join('');

            selectedContainer.querySelectorAll('.btn-remove-picked').forEach(btn => {
                btn.addEventListener('click', () => {
                    selectedOrder = selectedOrder.filter(x => x !== btn.dataset.id);
                    renderSelectedSlots();
                    renderPickerTable();
                });
            });
            selectedContainer.querySelectorAll('.selected-gender-change').forEach(sel => {
                sel.addEventListener('change', () => {
                    selectedGenderOverrides[sel.dataset.id] = sel.value;
                });
            });
        }

        if (reservesContainer) {
            if (reserveOrder.length === 0) {
                reservesContainer.innerHTML = `<div class="small text-muted text-center py-2">اختياري (1–3 احتياط للاستبدال الفوري).</div>`;
            } else {
                reservesContainer.innerHTML = reserveOrder.map((id, idx) => {
                    const m = memberById.get(id);
                    if (!m) return '';
                    return `
                        <div class="p-2 rounded bg-white border d-flex justify-content-between align-items-center gap-2 small">
                            <input type="hidden" name="reserve_ids[]" value="${escHtml(m.id)}">
                            <div>
                                <span class="sp-pill sp-pill-gold me-1">${idx + 1}</span>
                                <strong>${escHtml(m.full_name)}</strong>
                                <div class="text-muted" style="font-size:0.72rem;">${escHtml(m.exact_specialization || m.specialization || '')} (${escHtml(m.university)})</div>
                            </div>
                            <button type="button" class="sp-act-icon sp-act-neutral btn-remove-reserve" data-id="${escHtml(m.id)}" title="إزالة">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    `;
                }).join('');

                reservesContainer.querySelectorAll('.btn-remove-reserve').forEach(btn => {
                    btn.addEventListener('click', () => {
                        reserveOrder = reserveOrder.filter(x => x !== btn.dataset.id);
                        renderSelectedSlots();
                        renderPickerTable();
                    });
                });
            }
        }
    }

    function renderPickerTable() {
        if (!tbody) return;
        const uVal = filterUni ? filterUni.value : '';
        const fVal = filterFac ? filterFac.value : '';
        const gVal = filterGen ? filterGen.value : '';
        const eVal = filterExact ? filterExact.value : '';
        const rVal = filterRank ? filterRank.value : '';
        const qNorm = normalizeArJs(filterText ? filterText.value : '');
        const activeOnly = filterActiveOnly ? filterActiveOnly.checked : false;
        const sortMode = sortModeEl ? sortModeEl.value : 'local_match';

        let filtered = members.filter(m => {
            if (uVal && m.university !== uVal) return false;
            if (fVal && m.faculty !== fVal) return false;
            if (gVal && m.specialization !== gVal) return false;
            if (eVal && m.exact_specialization !== eVal) return false;
            if (rVal && m.academic_rank !== rVal) return false;
            if (activeOnly && !m.is_active) return false;
            if (qNorm) {
                const terms = qNorm.split(' ').filter(Boolean);
                for (const t of terms) {
                    if (!m.normalized_search.includes(t)) return false;
                }
            }
            return true;
        });

        if (sortMode === 'alpha') {
            filtered = [...filtered].sort((a, b) => a.full_name.localeCompare(b.full_name, 'ar'));
        } else if (sortMode === 'least_load') {
            filtered = [...filtered].sort((a, b) => (a.active_assignments - b.active_assignments) || (b.sort_score - a.sort_score));
        } else {
            filtered = [...filtered].sort((a, b) => b.sort_score - a.sort_score);
        }

        if (filteredCountEl) filteredCountEl.textContent = String(filtered.length);

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        لا توجد نتائج مطابقة لمعايير التصفية الحالية.
                    </td>
                </tr>`;
            return;
        }

        const isPrimaryFull = selectedOrder.length >= 3;
        tbody.innerHTML = filtered.map(m => {
            const isPrimary = selectedOrder.includes(m.id);
            const isReserve = reserveOrder.includes(m.id);
            const primaryDisabled = (!isPrimary && isPrimaryFull) ? 'disabled' : '';

            const statusHtml = m.is_active
                ? `<span class="sp-pill sp-pill-muted">${escHtml(m.current_status)}</span>`
                : `<span class="sp-pill sp-pill-gold"><i class="fa-solid fa-triangle-exclamation"></i> ${escHtml(m.current_status)}</span>`;

            const loadBadge = m.active_assignments > 0
                ? `<span class="sp-pill sp-pill-gold" title="التكليفات الجارية">تكليفات: ${m.active_assignments}</span>`
                : '';

            const matchBadge = m.match_percent > 0
                ? `<span class="sp-pill ${m.match_percent >= 65 ? 'sp-pill-navy' : 'sp-pill-muted'}">${m.match_percent}%</span>`
                : `<span class="text-muted small">---</span>`;

            const matchedTags = (m.matched_terms || []).slice(0, 2).map(t => `<span class="sp-kw-chip">${escHtml(t)}</span>`).join(' ');

            return `
                <tr class="${isPrimary ? 'sp-row-primary' : (isReserve ? 'sp-row-reserve' : '')}">
                    <td class="text-center">
                        <input type="checkbox"
                               class="form-check-input doctor-pick-checkbox"
                               style="width: 1.05rem; height: 1.05rem; cursor: pointer;"
                               value="${escHtml(m.id)}"
                               ${isPrimary ? 'checked' : ''}
                               ${primaryDisabled}>
                    </td>
                    <td class="text-center">
                        <button type="button"
                                class="sp-act-icon ${isReserve ? 'sp-act-gold active' : 'sp-act-neutral'} btn-toggle-reserve"
                                title="${isReserve ? 'إزالة من الاحتياط' : 'إضافة للاحتياط'}"
                                aria-label="${isReserve ? 'إزالة من الاحتياط' : 'إضافة للاحتياط'}"
                                data-id="${escHtml(m.id)}"
                                ${isPrimary ? 'disabled' : ''}>
                            <i class="fa-solid fa-user-shield"></i>
                        </button>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">${escHtml(m.full_name)}</div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                            <span class="sp-pill sp-pill-muted">${escHtml(m.academic_rank)}</span>
                            ${loadBadge}
                        </div>
                    </td>
                    <td>
                        <div class="fw-semibold" style="color: var(--mohe-primary); font-size: 0.79rem;">${escHtml(m.university)}</div>
                        <div class="small text-dark">${escHtml(m.faculty)}</div>
                        ${m.department ? `<div class="small text-muted">${escHtml(m.department)}</div>` : ''}
                    </td>
                    <td class="small">${escHtml(m.specialization || '---')}</td>
                    <td class="small fw-semibold text-dark">${escHtml(m.exact_specialization || '---')}</td>
                    <td>
                        <div>${matchBadge}</div>
                        <div class="mt-1 d-flex flex-wrap gap-1">${matchedTags}</div>
                    </td>
                    <td>${statusHtml}</td>
                </tr>
            `;
        }).join('');

        tbody.querySelectorAll('.doctor-pick-checkbox').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = cb.value;
                if (cb.checked) {
                    if (selectedOrder.length >= 3) {
                        cb.checked = false;
                        return;
                    }
                    reserveOrder = reserveOrder.filter(x => x !== id);
                    if (!selectedOrder.includes(id)) selectedOrder.push(id);
                } else {
                    selectedOrder = selectedOrder.filter(x => x !== id);
                }
                renderSelectedSlots();
                renderPickerTable();
            });
        });

        tbody.querySelectorAll('.btn-toggle-reserve').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                if (selectedOrder.includes(id)) return;
                if (reserveOrder.includes(id)) {
                    reserveOrder = reserveOrder.filter(x => x !== id);
                } else {
                    if (reserveOrder.length >= 4) {
                        alert('الحد الأقصى لقائمة الاحتياط 4 أساتذة.');
                        return;
                    }
                    reserveOrder.push(id);
                }
                renderSelectedSlots();
                renderPickerTable();
            });
        });
    }

    if (tbody) {
        renderSelectedSlots();
        renderPickerTable();

        if (filterUni) filterUni.addEventListener('change', () => { syncMainCascades('uni'); renderPickerTable(); });
        if (filterFac) filterFac.addEventListener('change', () => { syncMainCascades('fac'); renderPickerTable(); });
        if (filterGen) filterGen.addEventListener('change', () => { syncMainCascades('gen'); renderPickerTable(); });
        [filterExact, filterRank, filterActiveOnly, sortModeEl].forEach(el => {
            if (el) el.addEventListener('change', renderPickerTable);
        });
        if (filterText) filterText.addEventListener('input', renderPickerTable);

        const btnClear = document.getElementById('btnClearPickedDoctors');
        if (btnClear) {
            btnClear.addEventListener('click', () => {
                selectedOrder = [];
                reserveOrder = [];
                renderSelectedSlots();
                renderPickerTable();
            });
        }

        const btnResetFilters = document.getElementById('btnResetFilters');
        if (btnResetFilters) {
            btnResetFilters.addEventListener('click', () => {
                if (filterUni) filterUni.value = '';
                syncMainCascades('uni');
                if (filterRank) filterRank.value = '';
                if (filterText) filterText.value = '';
                if (filterActiveOnly) filterActiveOnly.checked = true;
                if (sortModeEl) sortModeEl.value = 'local_match';
                renderPickerTable();
            });
        }
    }

    const committeeForm = document.getElementById('committeeFormationForm');
    if (committeeForm) {
        committeeForm.addEventListener('submit', function (e) {
            if (selectedOrder.length !== 3) {
                e.preventDefault();
                alert('يرجى وضع علامة (✓) لاختيار 3 أساتذة أساسيين لتأليف اللجنة.');
            }
        });
    }

    // ===== 2. زر الذكاء الاصطناعي الاختياري (Gemini AI) =====
    const btnAi = document.getElementById('btnGeminiAiRecommend');
    const aiBox = document.getElementById('aiRecommendationBox');
    const aiContent = document.getElementById('aiRecommendationContent');
    const aiError = document.getElementById('aiErrorAlert');
    const aiDetectedBadge = document.getElementById('aiDetectedSpecBadge');
    const aiModelBadge = document.getElementById('aiModelMetaBadge');
    const btnApplyAllAi = document.getElementById('btnApplyAllAiPicks');
    const btnCloseAi = document.getElementById('btnCloseAiBox');
    let lastAiData = null;

    if (btnCloseAi && aiBox) {
        btnCloseAi.addEventListener('click', () => aiBox.classList.add('d-none'));
    }

    if (btnApplyAllAi) {
        btnApplyAllAi.addEventListener('click', () => {
            if (!lastAiData) return;
            selectedOrder = (lastAiData.primary || [])
                .map(x => String(x.faculty_member_id))
                .filter(id => memberById.has(id))
                .slice(0, 3);
            reserveOrder = (lastAiData.reserve || [])
                .map(x => String(x.faculty_member_id))
                .filter(id => memberById.has(id) && !selectedOrder.includes(id))
                .slice(0, 3);

            [...(lastAiData.primary || []), ...(lastAiData.reserve || [])].forEach(x => {
                const id = String(x.faculty_member_id);
                if (x.reason) aiReasonsMap[id] = x.reason;
                if (x.gender === 'ذكر' || x.gender === 'أنثى') {
                    selectedGenderOverrides[id] = x.gender;
                }
            });

            renderSelectedSlots();
            renderPickerTable();
        });
    }

    if (btnAi) {
        btnAi.addEventListener('click', async () => {
            aiError.classList.add('d-none');
            const origHtml = btnAi.innerHTML;
            btnAi.disabled = true;
            btnAi.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> جاري قراءة الأطروحة...';

            try {
                const resp = await fetch(btnAi.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({}),
                });
                const json = await resp.json();
                if (!resp.ok || !json.ok) {
                    throw new Error(json.message || 'تعذر الحصول على اقتراحات الذكاء الاصطناعي.');
                }

                lastAiData = json.data;

                if (aiDetectedBadge) {
                    const specParts = [lastAiData.detected_general_spec, lastAiData.detected_exact_spec].filter(Boolean);
                    if (specParts.length > 0) {
                        aiDetectedBadge.textContent = specParts.join(' · ');
                        aiDetectedBadge.classList.remove('d-none');
                    } else {
                        aiDetectedBadge.classList.add('d-none');
                    }
                }
                if (aiModelBadge) {
                    const pdfTag = lastAiData.pdf_sent_directly ? 'PDF مباشر' : 'بيانات مسجلة';
                    aiModelBadge.textContent = `${lastAiData.model || 'Gemini'} · ${pdfTag}`;
                    aiModelBadge.classList.remove('d-none');
                }

                const renderGroup = (title, items, pillClass, isRes) => {
                    if (!items || items.length === 0) return '';
                    return `
                        <div class="mb-2">
                            <div class="small fw-bold mb-2" style="color: var(--mohe-primary);">${title}</div>
                            <div class="row g-2">
                                ${items.map(it => `
                                    <div class="col-md-4">
                                        <div class="p-2 px-3 rounded bg-white border h-100 small d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="sp-pill ${pillClass}">${escHtml(it.academic_rank || '')}</span>
                                                    <span class="sp-pill sp-pill-muted">تكليفات: ${it.active_assignments}</span>
                                                </div>
                                                <div class="fw-bold text-dark mb-1">${escHtml(it.full_name)}</div>
                                                <div style="font-size:0.73rem; line-height:1.55; color:#475569;">
                                                    <div><span class="text-muted">الجامعة:</span> <strong style="color:var(--mohe-primary);">${escHtml(it.university_name || '---')}</strong></div>
                                                    <div><span class="text-muted">الكلية:</span> ${escHtml(it.faculty || '---')} <span class="text-muted mx-1">|</span> <span class="text-muted">القسم:</span> ${escHtml(it.department || '---')}</div>
                                                    <div><span class="text-muted">الاختصاص العام:</span> ${escHtml(it.specialization || '---')}</div>
                                                    <div><span class="text-muted">الاختصاص الدقيق:</span> <strong style="color:var(--mohe-primary);">${escHtml(it.exact_specialization || '---')}</strong></div>
                                                </div>
                                                <div class="mt-2 p-2 rounded bg-light text-dark" style="font-size:0.75rem;">
                                                    ${escHtml(it.reason)}
                                                </div>
                                            </div>
                                            <div class="mt-2 d-flex justify-content-end">
                                                <button type="button"
                                                        class="sp-act-icon ${isRes ? 'sp-act-gold' : 'sp-act-navy'} btn-ai-pick-one"
                                                        title="${isRes ? 'إضافة للاحتياط' : 'اختيار كأساسي'}"
                                                        aria-label="${isRes ? 'إضافة للاحتياط' : 'اختيار كأساسي'}"
                                                        data-id="${escHtml(it.faculty_member_id)}"
                                                        data-gender="${escHtml(it.gender || '')}"
                                                        data-reason="${escHtml(it.reason)}"
                                                        data-role="${isRes ? 'reserve' : 'primary'}">
                                                    <i class="fa-solid ${isRes ? 'fa-user-shield' : 'fa-check'}"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    `;
                };

                aiContent.innerHTML =
                    renderGroup('المرشحون الأساسيون (3):', lastAiData.primary, 'sp-pill-navy', false) +
                    renderGroup('المرشحون الاحتياطيون (3):', lastAiData.reserve, 'sp-pill-gold', true);

                aiContent.querySelectorAll('.btn-ai-pick-one').forEach(b => {
                    b.addEventListener('click', () => {
                        const id = String(b.dataset.id);
                        aiReasonsMap[id] = b.dataset.reason;
                        if (b.dataset.gender === 'ذكر' || b.dataset.gender === 'أنثى') {
                            selectedGenderOverrides[id] = b.dataset.gender;
                        }
                        if (b.dataset.role === 'primary') {
                            if (selectedOrder.length >= 3 && !selectedOrder.includes(id)) {
                                alert('اللجنة الأساسية مكتملة (3/3)، أزل أحدهم أولاً.');
                                return;
                            }
                            reserveOrder = reserveOrder.filter(x => x !== id);
                            if (!selectedOrder.includes(id)) selectedOrder.push(id);
                        } else {
                            if (!selectedOrder.includes(id) && !reserveOrder.includes(id)) reserveOrder.push(id);
                        }
                        renderSelectedSlots();
                        renderPickerTable();
                    });
                });

                aiBox.classList.remove('d-none');
            } catch (err) {
                aiError.textContent = err.message;
                aiError.classList.remove('d-none');
            } finally {
                btnAi.disabled = false;
                btnAi.innerHTML = origHtml;
            }
        });
    }

    // ===== 3. نافذة تسجيل النتيجة =====
    const evalModalEl = document.getElementById('recordEvaluationModal');
    const evalModal = evalModalEl ? new bootstrap.Modal(evalModalEl) : null;
    const evalDateInput = document.getElementById('modalEvaluatedAt');
    const rewardMonthHint = document.getElementById('modalRewardMonthHint');

    function updateRewardMonthHint() {
        if (!rewardMonthHint || !evalDateInput) return;
        const val = evalDateInput.value;
        rewardMonthHint.textContent = val ? `كشف شام كاش لشهر: ${val.slice(0, 7)}` : '';
    }
    if (evalDateInput) evalDateInput.addEventListener('change', updateRewardMonthHint);

    document.querySelectorAll('.btn-open-eval-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('recordEvaluationForm').action = btn.dataset.action;
            document.getElementById('evalModalDoctorName').textContent = btn.dataset.evaluatorName;
            document.getElementById('modalEvaluationNotes').value = btn.dataset.currentNotes || '';
            document.getElementById('modalEvalSentAt').value = btn.dataset.currentSent || '';
            evalDateInput.value = btn.dataset.currentDate || new Date().toISOString().slice(0, 10);
            document.getElementById('modalResultPos').checked = (btn.dataset.currentStatus === 'positive');
            document.getElementById('modalResultNeg').checked = (btn.dataset.currentStatus === 'negative');
            updateRewardMonthHint();
            evalModal.show();
        });
    });

    // ===== 4. نافذة تعديل تاريخ الإرسال =====
    const sentModalEl = document.getElementById('editSentDateModal');
    const sentModal = sentModalEl ? new bootstrap.Modal(sentModalEl) : null;
    document.querySelectorAll('.btn-open-sent-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('editSentDateForm').action = btn.dataset.action;
            document.getElementById('sentModalDoctorName').textContent = btn.dataset.evaluatorName;
            document.getElementById('sentModalDateInput').value = btn.dataset.sentAt || new Date().toISOString().slice(0, 10);
            sentModal.show();
        });
    });

    // ===== 5. نافذة إضافة أستاذ للاحتياط للجان القائمة =====
    const addResSearch = document.getElementById('addResSearch');
    const addResSelect = document.getElementById('addResSelect');
    function populateAddReserveSelect() {
        if (!addResSelect) return;
        const q = normalizeArJs(addResSearch ? addResSearch.value : '');
        const existingResIds = new Set(reserveListExisting.map(r => r.member_id));
        const list = members.filter(m => {
            if (existingResIds.has(m.id)) return false;
            if (!q) return true;
            return m.normalized_search.includes(q);
        });
        addResSelect.innerHTML = '<option value="">-- اختر أستاذاً --</option>';
        list.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.id;
            opt.textContent = `${m.full_name} (${m.academic_rank}) — ${m.exact_specialization || m.specialization || ''} (${m.university})`;
            addResSelect.appendChild(opt);
        });
    }
    if (addResSelect) {
        populateAddReserveSelect();
        if (addResSearch) addResSearch.addEventListener('input', populateAddReserveSelect);
    }

    // ===== 6. نافذة الاعتذار: ترقية احتياطي أو استبدال يدوي =====
    const repModalEl = document.getElementById('replaceEvaluatorModal');
    const repModal = repModalEl ? new bootstrap.Modal(repModalEl) : null;
    const repFilterUni = document.getElementById('repFilterUni');
    const repFilterGen = document.getElementById('repFilterGenSpec');
    const repFilterExact = document.getElementById('repFilterExactSpec');
    const repSearch = document.getElementById('replaceSearchInput');
    const repSelect = document.getElementById('replaceMemberSelect');
    const repGender = document.getElementById('replaceModalGender');
    const repMeta = document.getElementById('replaceMemberMeta');
    const promoteSec = document.getElementById('promoteReserveSection');
    const promoteBtns = document.getElementById('promoteReserveButtons');

    function syncRepCascades(changedLevel) {
        const uVal = repFilterUni ? repFilterUni.value : '';
        const byUni = members.filter(m => !uVal || m.university === uVal);
        if (changedLevel === 'uni') {
            fillSelect(repFilterGen, uniqueSorted(byUni.map(m => m.specialization)), 'كل الاختصاصات', '');
        }
        const gVal = repFilterGen ? repFilterGen.value : '';
        const byGen = byUni.filter(m => !gVal || m.specialization === gVal);
        fillSelect(repFilterExact, uniqueSorted(byGen.map(m => m.exact_specialization)), gVal ? 'كل الاختصاصات الدقيقة المرتبطة' : 'كل الاختصاصات الدقيقة', '');
    }

    function updateReplaceMeta() {
        const m = memberById.get(String(repSelect.value));
        if (!m) {
            repMeta.innerHTML = '';
            return;
        }
        const badge = m.is_active
            ? `<span class="sp-pill sp-pill-muted">${escHtml(m.current_status)}</span>`
            : `<span class="sp-pill sp-pill-gold">${escHtml(m.current_status)}</span>`;
        repMeta.innerHTML = `<div class="p-2 rounded bg-white border">${escHtml(m.academic_rank)} — ${escHtml(m.formatted_college)} · ${escHtml(m.exact_specialization || m.specialization || '---')} · تكليفات: <strong>${m.active_assignments}</strong> ${badge}</div>`;
        if (repGender) repGender.value = m.gender;
    }

    function populateReplaceSelect() {
        if (!repSelect) return;
        const uVal = repFilterUni ? repFilterUni.value : '';
        const gVal = repFilterGen ? repFilterGen.value : '';
        const eVal = repFilterExact ? repFilterExact.value : '';
        const qNorm = normalizeArJs(repSearch ? repSearch.value : '');
        const curVal = String(repSelect.value || '');

        const filtered = members.filter(m => {
            if (m.id === curVal) return true;
            if (uVal && m.university !== uVal) return false;
            if (gVal && m.specialization !== gVal) return false;
            if (eVal && m.exact_specialization !== eVal) return false;
            if (qNorm && !m.normalized_search.includes(qNorm)) return false;
            return true;
        });

        repSelect.innerHTML = '<option value="">-- اختر المقيم البديل --</option>';
        filtered.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.id;
            const warn = m.is_active ? '' : ` [${m.current_status}]`;
            opt.textContent = `${m.full_name} — ${m.exact_specialization || m.specialization || m.department || '---'} (${m.faculty} - ${m.university}) [تكليفات: ${m.active_assignments}]${warn}`;
            if (m.id === curVal) opt.selected = true;
            repSelect.appendChild(opt);
        });
        updateReplaceMeta();
    }

    if (repSelect) {
        if (repFilterUni) repFilterUni.addEventListener('change', () => { syncRepCascades('uni'); populateReplaceSelect(); });
        if (repFilterGen) repFilterGen.addEventListener('change', () => { syncRepCascades('gen'); populateReplaceSelect(); });
        if (repFilterExact) repFilterExact.addEventListener('change', populateReplaceSelect);
        if (repSearch) repSearch.addEventListener('input', populateReplaceSelect);
        repSelect.addEventListener('change', updateReplaceMeta);
    }

    document.querySelectorAll('.btn-open-replace-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('replaceEvaluatorForm').action = btn.dataset.action;
            document.getElementById('replaceModalDoctorName').textContent = btn.dataset.evaluatorName;
            document.getElementById('replaceModalSlot').textContent = btn.dataset.slot;
            document.getElementById('replaceNewDecisionNo').value = btn.dataset.decisionNo || '';

            if (promoteSec && promoteBtns) {
                if (reserveListExisting.length > 0) {
                    const base = btn.dataset.promoteBase;
                    promoteBtns.innerHTML = reserveListExisting.map(r => `
                        <form method="POST" action="${escHtml(base)}/${escHtml(r.row_id)}" class="p-2 rounded bg-white border d-flex flex-wrap justify-content-between align-items-center gap-2 js-promote-reserve-form">
                            <input type="hidden" name="_token" value="${escHtml(csrfToken)}">
                            <input type="hidden" name="apology_reason" class="js-promote-apology-hidden" value="">
                            <div class="small">
                                <strong class="text-dark">${escHtml(r.name)}</strong>
                                <span class="text-muted">(${escHtml(r.college)})</span>
                                <div class="text-secondary" style="font-size:0.75rem;">${escHtml(r.rank)} · ${escHtml(r.exact_spec)}</div>
                            </div>
                            <button type="submit" class="sp-act-icon sp-act-gold" title="ترقية فورية بديلاً عن المعتذر" aria-label="ترقية فورية">
                                <i class="fa-solid fa-bolt"></i>
                            </button>
                        </form>
                    `).join('');
                    const reasonTop = document.getElementById('promoteApologyReasonInput');
                    if (reasonTop) reasonTop.value = '';
                    promoteBtns.querySelectorAll('.js-promote-reserve-form').forEach(f => {
                        f.addEventListener('submit', () => {
                            const hidden = f.querySelector('.js-promote-apology-hidden');
                            if (hidden && reasonTop) hidden.value = reasonTop.value.trim();
                        });
                    });
                    promoteSec.classList.remove('d-none');
                } else {
                    promoteSec.classList.add('d-none');
                }
            }

            if (repFilterUni) repFilterUni.value = '';
            syncRepCascades('uni');
            if (repSearch) repSearch.value = '';
            repSelect.value = '';
            populateReplaceSelect();
            repModal.show();
        });
    });
    const btnCopyApologized = document.getElementById('btnCopyApologizedList');
    if (btnCopyApologized) {
        btnCopyApologized.addEventListener('click', () => {
            const lines = Array.from(document.querySelectorAll('#apologizedEvaluatorsTable tbody tr[data-apology-line]'))
                .map(tr => tr.getAttribute('data-apology-line'))
                .filter(Boolean);
            if (!lines.length) return;
            const header = `قائمة الدكاترة المعتذرين عن تقييم الإنتاج العلمي للمرشح ({{ addslashes($candidate->full_name ?? '') }}):\n`;
            const text = header + lines.join('\n');
            navigator.clipboard?.writeText(text).then(() => {
                const orig = btnCopyApologized.innerHTML;
                btnCopyApologized.innerHTML = '<i class="fa-solid fa-check me-1"></i> تم النسخ';
                setTimeout(() => { btnCopyApologized.innerHTML = orig; }, 1800);
            });
        });
    }
});
</script>
@endsection

@extends('layouts.admin')

@section('title', 'شؤون وقرارات اللجنة العامة - مجلس التعليم العالي')

@push('styles')
<style>
    .committee-official-page {
        --cm-ink: #0f172a;
        --cm-slate: #475569;
        --cm-muted: #64748b;
        --cm-border: #e2e8f0;
        --cm-surface: #ffffff;
        --cm-soft: #f8fafc;
        font-family: 'Tajawal', 'IBM Plex Sans Arabic', sans-serif;
    }

    /* ترويسة الصفحة الرسمية الهادئة */
    .cm-hero-card {
        background: var(--cm-surface);
        border: 1px solid var(--cm-border);
        border-right: 3px solid var(--mohe-primary);
        border-radius: 10px;
        padding: 16px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }

    .cm-hero-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .cm-hero-icon {
        width: 42px;
        height: 42px;
        border-radius: 9px;
        background: var(--cm-soft);
        border: 1px solid var(--cm-border);
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .cm-hero-title {
        font-size: 1.08rem;
        font-weight: 600;
        color: var(--cm-ink);
        margin: 0 0 2px 0;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .cm-hero-tag {
        background: var(--cm-soft);
        color: var(--cm-slate);
        border: 1px solid var(--cm-border);
        padding: 2px 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 500;
    }

    .cm-hero-sub {
        font-size: 0.82rem;
        color: var(--cm-muted);
        margin: 0;
        font-weight: 400;
    }

    /* بطاقات الإحصائيات الرسمية أحادية اللون */
    .cm-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .cm-kpi-card {
        background: var(--cm-surface);
        border: 1px solid var(--cm-border);
        border-radius: 10px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .cm-kpi-label {
        font-size: 0.79rem;
        font-weight: 500;
        color: var(--cm-muted);
        display: block;
        margin-bottom: 4px;
    }

    .cm-kpi-value {
        font-size: 1.48rem;
        font-weight: 600;
        color: var(--cm-ink);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .cm-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: var(--cm-soft);
        border: 1px solid var(--cm-border);
        color: var(--cm-slate);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.96rem;
        flex-shrink: 0;
    }

    /* شريط البحث والتصفية */
    .cm-filter-panel {
        background: var(--cm-surface);
        border: 1px solid var(--cm-border);
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .cm-search-box {
        flex: 1;
        min-width: 260px;
        position: relative;
    }

    .cm-search-box input {
        width: 100%;
        padding: 8px 36px 8px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.86rem;
        background: var(--cm-soft);
        color: var(--cm-ink);
        outline: none;
        transition: border-color 0.16s ease, background 0.16s ease;
    }

    .cm-search-box input:focus {
        background: #ffffff;
        border-color: var(--mohe-primary);
    }

    .cm-search-box i {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.85rem;
    }

    .cm-select-filter {
        padding: 8px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 500;
        color: var(--cm-ink);
        background: var(--cm-soft);
        outline: none;
        cursor: pointer;
    }

    /* جدول اللجنة العامة الرسمي */
    .cm-table-card {
        background: var(--cm-surface);
        border: 1px solid var(--cm-border);
        border-radius: 10px;
        overflow: hidden;
    }

    .cm-table {
        width: 100%;
        border-collapse: collapse;
        text-align: right;
    }

    .cm-table th {
        background: var(--cm-soft);
        color: var(--cm-slate);
        font-size: 0.8rem;
        font-weight: 600;
        padding: 12px 14px;
        border-bottom: 1px solid var(--cm-border);
        white-space: nowrap;
    }

    .cm-table td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        vertical-align: middle;
        color: var(--cm-ink);
    }

    .cm-table tbody tr:hover td {
        background: #fafbfc;
    }

    .cm-app-no {
        font-family: ui-monospace, 'Cascadia Mono', monospace;
        font-size: 0.82rem;
        font-weight: 500;
        color: #334155;
        background: var(--cm-soft);
        border: 1px solid var(--cm-border);
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
        display: inline-block;
    }

    .cm-type-pill {
        background: var(--cm-soft);
        color: #334155;
        border: 1px solid var(--cm-border);
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 500;
        white-space: nowrap;
        display: inline-block;
    }

    .cm-next-hint {
        display: block;
        font-size: 0.72rem;
        color: var(--cm-muted);
        margin-top: 3px;
    }

    /* أزرار البت المباشر: موافقة (✓) ورفض (✕) فقط بتصميم رسمي هادئ */
    .cm-decision-bar {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .cm-btn-approve {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 12px;
        border-radius: 7px;
        font-size: 0.8rem;
        font-weight: 500;
        background: var(--mohe-primary);
        color: #ffffff;
        border: 1px solid var(--mohe-primary);
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .cm-btn-approve:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
    }

    .cm-btn-reject {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 12px;
        border-radius: 7px;
        font-size: 0.8rem;
        font-weight: 500;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .cm-btn-reject:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #64748b;
    }

    .cm-empty-state {
        padding: 56px 24px;
        text-align: center;
        max-width: 560px;
        margin: 0 auto;
    }

    .cm-empty-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--cm-soft);
        border: 1px solid var(--cm-border);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        color: var(--cm-slate);
        margin: 0 auto 14px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 committee-official-page" dir="rtl">

    <!-- 1. الترويسة الرسمية -->
    <section class="cm-hero-card">
        <div class="cm-hero-left">
            <div class="cm-hero-icon">
                <i class="fa-solid fa-users-rectangle"></i>
            </div>
            <div>
                <h2 class="cm-hero-title">
                    شؤون وقرارات اللجنة العامة لمعادلة الشهادات
                    <span class="cm-hero-tag">جلسة عام {{ date('Y') }}</span>
                </h2>
                <p class="cm-hero-sub">البت المباشر في المعاملات المحالة للجنة العامة (موافقة للانتقال للمرحلة التالية حسب نوع الطلب، أو رفض).</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="mohe-icon-btn" onclick="window.print()" title="طباعة جدول الأعمال" aria-label="طباعة جدول الأعمال">
                <i class="fa-solid fa-print"></i>
            </button>
            <a href="{{ route('admin.archive.index') }}" class="mohe-icon-btn" title="الأرشيف المركزي" aria-label="الأرشيف المركزي">
                <i class="fa-solid fa-box-archive"></i>
            </a>
        </div>
    </section>

    <!-- 2. مؤشرات الجلسة (أحادية اللون وهادئة) -->
    <section class="cm-kpi-grid">
        <div class="cm-kpi-card">
            <div>
                <span class="cm-kpi-label">المعاملات المدرجة بالجلسة</span>
                <strong class="cm-kpi-value" id="kpi-total">{{ $totalCount ?? $committeeApps->count() }}</strong>
            </div>
            <div class="cm-kpi-icon"><i class="fa-solid fa-folder-tree"></i></div>
        </div>

        <div class="cm-kpi-card">
            <div>
                <span class="cm-kpi-label">بانتظار البت</span>
                <strong class="cm-kpi-value" id="kpi-pending">{{ $pendingCount ?? $committeeApps->count() }}</strong>
            </div>
            <div class="cm-kpi-icon"><i class="fa-regular fa-clock"></i></div>
        </div>

        <div class="cm-kpi-card">
            <div>
                <span class="cm-kpi-label">تمت الموافقة</span>
                <strong class="cm-kpi-value" id="kpi-approved">{{ $approvedCount ?? 0 }}</strong>
            </div>
            <div class="cm-kpi-icon"><i class="fa-regular fa-circle-check"></i></div>
        </div>

        <div class="cm-kpi-card">
            <div>
                <span class="cm-kpi-label">عدم موافقة</span>
                <strong class="cm-kpi-value" id="kpi-rejected">{{ $rejectedCount ?? 0 }}</strong>
            </div>
            <div class="cm-kpi-icon"><i class="fa-regular fa-circle-xmark"></i></div>
        </div>
    </section>

    <!-- 3. البحث والتصفية -->
    <section class="cm-filter-panel">
        <div class="cm-search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="liveSearch" placeholder="ابحث باسم المرشح، الكلية، رقم المعاملة، أو الجامعة..." onkeyup="filterTable()">
        </div>
        <select class="cm-select-filter" id="uniFilter" onchange="filterTable()">
            <option value="">-- كافة الجامعات الطالبة --</option>
            @php
                $uniqueUnis = $committeeApps->pluck('workUniversity.name')->filter()->unique();
            @endphp
            @foreach($uniqueUnis as $uniName)
                <option value="{{ $uniName }}">{{ $uniName }}</option>
            @endforeach
        </select>
    </section>

    <!-- 4. جدول معاملات اللجنة العامة -->
    <section class="cm-table-card">
        @if($committeeApps->count() > 0)
        <div class="table-responsive" id="populatedView">
            <table class="cm-table" id="committeeTable">
                <thead>
                    <tr>
                        <th>معرّف المعاملة</th>
                        <th>نوع الطلب والمسار</th>
                        <th>الجامعة الطالبة</th>
                        <th>اسم المرشح والرقم الوطني</th>
                        <th>الكلية والقسم</th>
                        <th>المؤهل والجامعة المانحة</th>
                        <th style="text-align: center;">قرار اللجنة العامة</th>
                        <th style="text-align: center;">الإضبارة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($committeeApps as $app)
                    @php
                        $lastEd = $app->educations->last();
                        $isDoctorate = $app->requiresScientificProduction();
                        $isInternalDoctorate = $app->isInternalDoctorate();
                        $nextStageLabel = $isDoctorate
                            ? 'لجنة الإنتاج العلمي'
                            : ($app->requiresEligibility() ? 'بانتظار المقابلة' : 'بانتظار إصدار القرار');
                        $grantingUni = optional($lastEd)->university?->name
                            ?: (optional($lastEd)->university_other ?: (optional($lastEd)->university_text ?: 'جامعة مانحة'));
                        $grantingCountry = optional(optional($lastEd)->country)->name ?: 'خارج القطر';
                        $candNameSafe = addslashes($app->candidate->full_name ?? 'المرشح');
                    @endphp
                    <tr>
                        <td style="white-space: nowrap;">
                            <span class="cm-app-no" dir="ltr">{{ $app->application_no ?? ('#' . $app->id) }}</span>
                        </td>
                        <td style="white-space: nowrap;">
                            <span class="cm-type-pill">
                                @if($isDoctorate)
                                    {{ $isInternalDoctorate ? 'دكتوراه داخلية' : 'دكتوراه خارجية' }}
                                @else
                                    {{ $app->request_type ?? 'تعادل شهادة' }}
                                @endif
                            </span>
                            <span class="cm-next-hint">المرحلة التالية: {{ $nextStageLabel }}</span>
                        </td>
                        <td style="font-weight: 500; color: var(--cm-ink);">
                            {{ $app->workUniversity->name ?? 'غير محددة' }}
                        </td>
                        <td style="white-space: nowrap;">
                            <div style="font-weight: 500; color: var(--cm-ink);">{{ $app->candidate->full_name ?? 'غ/م' }}</div>
                            <span style="display: block; font-size: 0.75rem; color: var(--cm-muted); font-family: ui-monospace, monospace;">{{ $app->candidate->national_id ?? '---' }}</span>
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ $app->work_faculty ?? 'إدارة الجامعة' }}</div>
                            @if($app->work_department)
                                <span style="display: block; font-size: 0.75rem; color: var(--cm-muted);">{{ $app->work_department }}</span>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight: 500;">{{ optional($lastEd?->level)->name ?? 'مؤهل جامعي' }}</div>
                            <span style="display: block; font-size: 0.75rem; color: var(--cm-muted);">{{ $grantingUni }} ({{ $grantingCountry }})</span>
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <form action="{{ route('admin.committee.decide', $app->id) }}" method="POST" class="cm-decision-bar m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        name="decision_action"
                                        value="approve"
                                        class="cm-btn-approve"
                                        title="موافقة اللجنة العامة والانتقال إلى ({{ $nextStageLabel }})"
                                        onclick="return confirm('تأكيد موافقة اللجنة العامة على طلب ({{ $candNameSafe }}) ونقله إلى ({{ $nextStageLabel }})؟');">
                                    <i class="fa-solid fa-check"></i>
                                    <span>موافقة</span>
                                </button>
                                <button type="submit"
                                        name="decision_action"
                                        value="rejected"
                                        class="cm-btn-reject"
                                        title="رفض / عدم موافقة اللجنة العامة"
                                        onclick="return confirm('تأكيد عدم الموافقة (رفض) على طلب ({{ $candNameSafe }}) ونقله إلى قرارات عدم الموافقة؟');">
                                    <i class="fa-solid fa-xmark"></i>
                                    <span>رفض</span>
                                </button>
                            </form>
                        </td>
                        <td style="text-align: center;">
                            <a href="{{ route('admin.reports.show', $app->id) }}" class="mohe-icon-btn" title="معاينة إضبارة ومذكرة المعاملة" aria-label="معاينة الإضبارة">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="cm-empty-state" id="emptyView">
            <div class="cm-empty-icon">
                <i class="fa-regular fa-clipboard"></i>
            </div>
            <h5 style="font-weight: 600; color: var(--cm-ink); margin-bottom: 6px;">لا توجد معاملات محالة إلى اللجنة العامة حالياً</h5>
            <p style="font-size: 0.85rem; color: var(--cm-muted); margin-bottom: 16px;">
                تم البت في كافة الملفات المدرجة على جدول أعمال الجلسة الحالية.
            </p>
            <a href="{{ route('admin.archive.index') }}" class="mohe-icon-btn" title="الأرشيف المركزي" aria-label="الأرشيف المركزي">
                <i class="fa-solid fa-box-archive"></i>
            </a>
        </div>
        @endif
    </section>

</div>

<script>
    function filterTable() {
        const query = (document.getElementById('liveSearch')?.value || '').toLowerCase().trim();
        const uniFilter = (document.getElementById('uniFilter')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#committeeTable tbody tr');

        rows.forEach(r => {
            const text = r.innerText.toLowerCase();
            const matchesQuery = !query || text.includes(query);
            const matchesUni = !uniFilter || text.includes(uniFilter);
            r.style.display = (matchesQuery && matchesUni) ? '' : 'none';
        });
    }
</script>
@endsection

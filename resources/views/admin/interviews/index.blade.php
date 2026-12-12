@extends('layouts.admin')

@section('title', 'إدارة وحجز مواعيد المقابلات الشفهية والعملية - مجلس التعليم العالي')

@push('styles')
<style>
    .int-page {
        --int-ink: #0f172a;
        --int-slate: #334155;
        --int-muted: #64748b;
        --int-border: #e2e8f0;
        --int-soft: #f8fafc;
        color: var(--int-ink);
    }

    /* 1. شريط العنوان الوزاري */
    .int-header {
        background: #ffffff;
        border: 1px solid var(--int-border);
        border-right: 3px solid var(--mohe-primary);
        border-radius: 10px;
        padding: 15px 20px;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .int-header-main {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .int-header-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: var(--int-soft);
        border: 1px solid var(--int-border);
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
    }

    .int-header h1 {
        font-size: 1.04rem;
        font-weight: 600;
        color: var(--int-ink);
        margin: 0 0 2px;
    }

    .int-header p {
        font-size: 0.78rem;
        font-weight: 400;
        color: var(--int-muted);
        margin: 0;
    }

    .int-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .int-policy-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 7px;
        background: var(--int-soft);
        border: 1px solid var(--int-border);
        color: #475569;
        font-size: 0.76rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .int-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 34px;
        padding: 0 14px;
        border-radius: 7px;
        background: var(--mohe-primary);
        border: 1px solid var(--mohe-primary);
        color: #ffffff;
        font-size: 0.81rem;
        font-weight: 500;
        cursor: pointer;
        transition: background-color 0.15s ease;
        white-space: nowrap;
    }

    .int-btn-primary:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff;
    }

    /* 2. شريط المؤشرات الموحد (صف أفقي نظيف دون ألوان متعددة) */
    .int-kpi-strip {
        background: #ffffff;
        border: 1px solid var(--int-border);
        border-radius: 10px;
        margin-bottom: 14px;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        overflow: hidden;
    }

    @media (max-width: 991.98px) {
        .int-kpi-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .int-kpi-cell {
        padding: 13px 16px;
        border-left: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .int-kpi-cell:last-child {
        border-left: 0;
    }

    .int-kpi-label {
        font-size: 0.75rem;
        font-weight: 500;
        color: var(--int-muted);
        margin-bottom: 3px;
        line-height: 1.35;
    }

    .int-kpi-num {
        font-size: 1.32rem;
        font-weight: 600;
        color: var(--int-ink);
        font-variant-numeric: tabular-nums;
        line-height: 1.1;
    }

    .int-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: var(--int-soft);
        border: 1px solid #eef2f6;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.86rem;
        flex-shrink: 0;
    }

    /* 3. لوحة الجدولة الموحدة */
    .int-scheduler-card {
        background: #ffffff;
        border: 1px solid var(--int-border);
        border-radius: 10px;
        margin-bottom: 14px;
        overflow: hidden;
    }

    .int-scheduler-head {
        background: var(--int-soft);
        border-bottom: 1px solid var(--int-border);
        padding: 10px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .int-scheduler-title {
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--int-ink);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .int-selected-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 11px;
        border-radius: 6px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
        font-size: 0.76rem;
        font-weight: 500;
        transition: all 0.15s ease;
    }

    .int-selected-chip.has-selection {
        background: var(--mohe-tint-bg);
        border-color: var(--mohe-tint-border);
        color: var(--mohe-primary);
    }

    .int-scheduler-body {
        padding: 14px 18px;
    }

    .int-scheduler-grid {
        display: grid;
        grid-template-columns: 1.05fr 1.15fr 0.9fr 1.55fr auto;
        gap: 10px;
        align-items: end;
    }

    @media (max-width: 1180px) {
        .int-scheduler-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 680px) {
        .int-scheduler-grid {
            grid-template-columns: 1fr;
        }
    }

    .int-field label {
        display: block;
        font-size: 0.74rem;
        font-weight: 500;
        color: #475569;
        margin-bottom: 5px;
    }

    .int-field input,
    .int-field select {
        width: 100%;
        height: 36px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: var(--int-ink);
        font-size: 0.82rem;
        font-weight: 400;
        outline: none;
        transition: border-color 0.15s ease;
    }

    .int-field input:focus,
    .int-field select:focus {
        border-color: var(--mohe-primary);
        box-shadow: 0 0 0 3px rgba(15, 42, 36, 0.08);
    }

    .int-time-combo {
        display: grid;
        grid-template-columns: 1fr 0.95fr;
        gap: 6px;
    }

    .int-sched-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .int-btn-submit {
        height: 36px;
        padding: 0 15px;
        border-radius: 7px;
        background: var(--mohe-primary);
        border: 1px solid var(--mohe-primary);
        color: #ffffff;
        font-size: 0.81rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }

    .int-btn-submit:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff;
    }

    /* 4. بطاقة الجدول وشريط البحث المدمج */
    .int-table-card {
        background: #ffffff;
        border: 1px solid var(--int-border);
        border-radius: 10px;
        overflow: hidden;
    }

    .int-filter-bar {
        background: var(--int-soft);
        border-bottom: 1px solid var(--int-border);
        padding: 11px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .int-search-wrap {
        flex: 1;
        min-width: 240px;
        position: relative;
    }

    .int-search-wrap input {
        width: 100%;
        height: 34px;
        padding: 0 34px 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-size: 0.81rem;
        font-weight: 400;
        background: #ffffff;
        color: var(--int-ink);
        outline: none;
    }

    .int-search-wrap input:focus {
        border-color: var(--mohe-primary);
        box-shadow: 0 0 0 3px rgba(15, 42, 36, 0.08);
    }

    .int-search-wrap i {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.78rem;
        pointer-events: none;
    }

    .int-filter-select {
        height: 34px;
        padding: 0 10px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-size: 0.79rem;
        font-weight: 400;
        color: var(--int-slate);
        background: #ffffff;
        outline: none;
        cursor: pointer;
    }

    .int-filter-select:focus {
        border-color: var(--mohe-primary);
    }

    table.int-table {
        width: 100%;
        border-collapse: collapse;
        text-align: right;
    }

    table.int-table thead th {
        background: #ffffff;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 11px 14px;
        border-bottom: 1px solid var(--int-border);
        white-space: nowrap;
    }

    table.int-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.83rem;
        color: var(--int-ink);
        vertical-align: middle;
    }

    table.int-table tbody tr:last-child td {
        border-bottom: 0;
    }

    table.int-table tbody tr:hover td {
        background: #fafbfc;
    }

    table.int-table tbody tr.row-selected td {
        background: #f1f5f9;
    }

    .int-checkbox {
        width: 16px;
        height: 16px;
        cursor: pointer;
        accent-color: var(--mohe-primary);
    }

    .int-app-no {
        font-family: monospace;
        font-size: 0.8rem;
        font-weight: 500;
        color: var(--int-ink);
        white-space: nowrap;
    }

    .int-sub-meta {
        display: block;
        font-size: 0.73rem;
        color: var(--int-muted);
        font-weight: 400;
        margin-top: 2px;
    }

    .int-cand-name {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--int-ink);
        white-space: nowrap;
    }

    .int-cand-nid {
        font-size: 0.74rem;
        color: var(--int-muted);
        font-family: monospace;
        margin-top: 2px;
    }

    /* شارات الحالة الرسمية الهادئة */
    .int-status-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 500;
        background: var(--int-soft);
        border: 1px solid var(--int-border);
        color: #475569;
        white-space: nowrap;
    }

    .int-status-tag.is-scheduled {
        background: var(--mohe-tint-bg);
        border-color: var(--mohe-tint-border);
        color: var(--mohe-primary);
    }

    .int-status-tag.is-absent {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #334155;
    }

    .int-status-tag.is-critical {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    .int-attempts-row {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 4px;
        font-size: 0.72rem;
        color: var(--int-muted);
    }

    .int-attempt-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        background: #e2e8f0;
        border: 1px solid #cbd5e1;
    }

    .int-attempt-dot.missed {
        background: #64748b;
        border-color: #475569;
    }

    .int-attempt-dot.missed-critical {
        background: #991b1b;
        border-color: #7f1d1d;
    }

    .int-absence-details {
        margin-top: 3px;
        font-size: 0.72rem;
        color: #475569;
    }

    .int-absence-details summary {
        cursor: pointer;
        font-weight: 500;
        color: #475569;
        user-select: none;
    }

    .int-absence-list {
        margin: 4px 0 0;
        padding: 6px 10px;
        background: var(--int-soft);
        border: 1px solid var(--int-border);
        border-radius: 6px;
        list-style: none;
    }

    .int-absence-list li {
        padding: 2px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .int-absence-list li:last-child {
        border-bottom: 0;
    }

    /* أزرار الإجراءات الأحادية النظيفة */
    .int-actions-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        white-space: nowrap;
    }

    .int-icon-action {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }

    .int-icon-action:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .int-icon-action.is-pass:hover {
        background: var(--mohe-primary);
        border-color: var(--mohe-primary);
        color: #ffffff;
    }

    .int-icon-action.is-reject:hover {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    /* خطوات نافذة الغياب */
    .int-attempts-stepper {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 14px;
    }

    .int-step-box {
        border-radius: 7px;
        padding: 8px 10px;
        text-align: center;
        font-size: 0.75rem;
        font-weight: 500;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
    }

    .int-step-box.is-past {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #334155;
    }

    .int-step-box.is-current {
        background: var(--mohe-tint-bg);
        border-color: var(--mohe-tint-border);
        color: var(--mohe-primary);
    }

    .int-step-box.is-final {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    .int-modal-content {
        border: 1px solid #e2e8f0 !important;
        border-top: 3px solid var(--mohe-primary) !important;
        border-radius: 10px !important;
        overflow: hidden;
    }

    .int-modal-content.is-danger-top {
        border-top-color: #991b1b !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 int-page" dir="rtl">

    {{-- 1. الترويسة الرسمية --}}
    <section class="int-header">
        <div class="int-header-main">
            <div class="int-header-icon">
                <i class="fa-regular fa-calendar-check"></i>
            </div>
            <div>
                <h1>مواعيد ومقابلات الأهلية التدريسية</h1>
                <p>تحديد مواعيد وساعة وطابق المقابلات، ورصد نتائج الاجتياز أو الغياب (حتى 3 فرص تلقائياً)، وتوليد التقرير الرسمي.</p>
            </div>
        </div>
        <div class="int-header-actions">
            <span class="int-policy-chip">
                <i class="fa-regular fa-circle-dot" style="font-size: 0.65rem; color: var(--mohe-primary);"></i>
                الحد الأقصى للغياب: {{ \App\Models\Application::MAX_INTERVIEW_ATTEMPTS }} فرص
            </span>
            <button type="button" onclick="openInterviewReport(false)" class="int-btn-primary">
                <i class="fa-solid fa-print"></i>
                <span>تقرير مقابلات الأهلية</span>
            </button>
        </div>
    </section>

    {{-- 2. شريط الإحصائيات الموحد --}}
    <section class="int-kpi-strip">
        <div class="int-kpi-cell">
            <div>
                <div class="int-kpi-label">إجمالي بانتظار المقابلة</div>
                <div class="int-kpi-num">{{ $totalAwaitingCount }}</div>
            </div>
            <div class="int-kpi-icon"><i class="fa-regular fa-clock"></i></div>
        </div>

        <div class="int-kpi-cell">
            <div>
                <div class="int-kpi-label">تم تحديد الموعد لهم</div>
                <div class="int-kpi-num">{{ $scheduledCount }}</div>
            </div>
            <div class="int-kpi-icon"><i class="fa-regular fa-calendar-check"></i></div>
        </div>

        <div class="int-kpi-cell">
            <div>
                <div class="int-kpi-label">متغيبون (فرص متبقية)</div>
                <div class="int-kpi-num">{{ $absentCount ?? 0 }}</div>
            </div>
            <div class="int-kpi-icon"><i class="fa-solid fa-user-clock"></i></div>
        </div>

        <div class="int-kpi-cell">
            <div>
                <div class="int-kpi-label">اجتازوا المقابلة (مؤهلون)</div>
                <div class="int-kpi-num">{{ $passedCount ?? 0 }}</div>
            </div>
            <div class="int-kpi-icon"><i class="fa-solid fa-user-check"></i></div>
        </div>

        <div class="int-kpi-cell">
            <div>
                <div class="int-kpi-label">مرفوضون / استنفدوا الفرص</div>
                <div class="int-kpi-num">{{ $failedCount ?? 0 }}</div>
            </div>
            <div class="int-kpi-icon"><i class="fa-solid fa-user-xmark"></i></div>
        </div>
    </section>

    {{-- 3. لوحة الجدولة الموحدة للمرشحين المحددين --}}
    <form action="{{ route('admin.interviews.batch_schedule') }}" method="POST" id="batchInterviewForm" onsubmit="return validateBatchSchedule()">
        @csrf
        <section class="int-scheduler-card">
            <div class="int-scheduler-head">
                <div class="int-scheduler-title">
                    <i class="fa-regular fa-calendar-plus" style="color: var(--mohe-primary);"></i>
                    <span>تحديد موعد وساعة وطابق المقابلة للمرشحين المحددين</span>
                </div>
                <span class="int-selected-chip" id="selectedCounter">
                    <i class="fa-solid fa-check-double" style="font-size: 0.72rem;"></i>
                    <span id="countNum">0</span> مرشح محدد
                </span>
            </div>

            <div class="int-scheduler-body">
                <div class="int-scheduler-grid">
                    <div class="int-field">
                        <label for="batchDate">تاريخ المقابلة</label>
                        <input type="date" id="batchDate" name="interview_date" value="{{ date('Y-m-d', strtotime('+3 days')) }}" required>
                    </div>

                    <div class="int-field">
                        <label for="batchHour">الساعة والفترة</label>
                        <div class="int-time-combo">
                            <input type="text" id="batchHour" name="interview_hour" value="10:00" placeholder="10:00" required>
                            <select id="batchPeriod" name="interview_period">
                                <option value="صباحاً" selected>صباحاً</option>
                                <option value="ظهراً">ظهراً</option>
                                <option value="مساءً">مساءً</option>
                            </select>
                        </div>
                    </div>

                    <div class="int-field">
                        <label for="batchFloor">الطابق</label>
                        <select id="batchFloor" name="interview_floor" onchange="syncBatchLocation()">
                            <option value="ط -1" selected>الطابق -1 (ط -1)</option>
                            <option value="ط 6">الطابق السادس (ط 6)</option>
                        </select>
                    </div>

                    <div class="int-field">
                        <label for="batchNotes">مكان المقابلة</label>
                        <input type="text" id="batchNotes" name="interview_notes" value="وزارة التعليم العالي والبحث العلمي ط -1">
                    </div>

                    <div class="int-sched-actions">
                        <button type="submit" class="int-btn-submit" title="تثبيت وحفظ الموعد للمرشحين المحددين">
                            <i class="fa-regular fa-floppy-disk"></i>
                            <span>تثبيت الموعد</span>
                        </button>
                        <button type="button"
                                onclick="openInterviewReport(true)"
                                class="int-icon-action"
                                style="width: 36px; height: 36px;"
                                title="توليد وطباعة التقرير للمحددين"
                                aria-label="توليد وطباعة التقرير للمحددين">
                            <i class="fa-solid fa-print"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </form>

    {{-- 4. جدول المرشحين وشريط البحث والتصفية المدمج --}}
    <section class="int-table-card">
        <div class="int-filter-bar">
            <div class="int-search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="candSearch" placeholder="بحث باسم المرشح، الرقم الوطني، أو رقم المعاملة..." onkeyup="filterCandidates()">
            </div>
            <select class="int-filter-select" id="uniFilter" onchange="filterCandidates()">
                <option value="">كافة الجامعات</option>
                @foreach($universities as $u)
                    <option value="{{ $u->name }}" {{ $universityFilter == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
            <select class="int-filter-select" id="degreeFilter" onchange="filterCandidates()">
                <option value="">كل الدرجات</option>
                <option value="doctorate">دكتوراه</option>
                <option value="masters">ماجستير</option>
            </select>
            <select class="int-filter-select" id="attendanceFilter" onchange="filterCandidates()">
                <option value="">كل حالات الجدولة</option>
                <option value="scheduled">تم تحديد الموعد</option>
                <option value="absent">مسجل غائب (فرص متبقية)</option>
                <option value="unscheduled">لم يحدد موعد بعد</option>
            </select>
        </div>

        <div class="table-responsive">
            <table class="int-table" id="candidatesTable">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" class="int-checkbox" id="selectAllMaster" onchange="toggleSelectAll(this)">
                        </th>
                        <th>رقم المعاملة</th>
                        <th>المرشح</th>
                        <th>الجامعة والكلية</th>
                        <th>المؤهل العلمي</th>
                        <th>موعد المقابلة وحالة الفرص</th>
                        <th style="text-align: center;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                    @php
                        $lastEd = $app->educations->last();
                        $reqTypeStr = (string) ($app->request_type ?? '');
                        $isMasterRow = str_contains($reqTypeStr, 'ماجستير') || str_contains($reqTypeStr, 'ماستر');
                        $rowDegreeGroup = $isMasterRow ? 'masters' : 'doctorate';

                        $maxAttempts = \App\Models\Application::MAX_INTERVIEW_ATTEMPTS;
                        $absencesCount = (int) ($app->interview_absences_count ?? 0);
                        $absenceHistory = is_array($app->interview_absence_history) ? $app->interview_absence_history : [];
                        $isScheduled = !empty($app->interview_date);
                        $isAbsentWaiting = !$isScheduled && $absencesCount > 0;
                    @endphp
                    <tr id="row-{{ $app->id }}"
                        data-degree="{{ $rowDegreeGroup }}"
                        data-scheduled="{{ $isScheduled ? '1' : '0' }}"
                        data-absent="{{ $absencesCount > 0 ? '1' : '0' }}">
                        <td style="text-align: center;">
                            <input type="checkbox" name="application_ids[]" value="{{ $app->id }}" form="batchInterviewForm" class="int-checkbox row-check" onchange="handleRowCheck(this)">
                        </td>
                        <td>
                            <span class="int-app-no">{{ $app->application_no }}</span>
                            <span class="int-sub-meta">{{ $app->request_type ?? 'تعادل جديد' }}</span>
                        </td>
                        <td>
                            <div class="int-cand-name">{{ $app->candidate->full_name ?? 'غ/م' }}</div>
                            <div class="int-cand-nid">{{ $app->candidate->national_id ?? '---' }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 500; color: #0f172a;">{{ $app->workUniversity->name ?? 'غير محددة' }}</div>
                            <span class="int-sub-meta">{{ $app->work_faculty ?? 'إدارة جامعة' }}</span>
                        </td>
                        <td>
                            <div style="font-weight: 500; color: #334155;">{{ $isMasterRow ? 'ماجستير' : 'دكتوراه' }}</div>
                            <span class="int-sub-meta">{{ $lastEd->exact_specialization ?? ($lastEd->general_specialization ?? 'تخصص عام') }}</span>
                        </td>
                        <td>
                            <div class="d-flex flex-column align-items-start gap-1">
                                @if($isScheduled)
                                    <span class="int-status-tag is-scheduled">
                                        <i class="fa-regular fa-calendar-check"></i>
                                        {{ format_sys_date($app->interview_date) }} — {{ $app->interview_time ?? 'الساعة 10:00 صباحاً' }}
                                    </span>
                                    @if(!empty($app->interview_notes))
                                        <span class="int-sub-meta">{{ $app->interview_notes }}</span>
                                    @endif
                                @elseif($isAbsentWaiting)
                                    <span class="int-status-tag {{ $absencesCount >= 2 ? 'is-critical' : 'is-absent' }}">
                                        <i class="fa-solid fa-user-clock"></i>
                                        غائب ({{ $absencesCount }}/{{ $maxAttempts }}) — بانتظار إعادة الجدولة
                                    </span>
                                @else
                                    <span class="int-status-tag">
                                        <i class="fa-regular fa-hourglass"></i>
                                        لم يحدد الموعد بعد
                                    </span>
                                @endif

                                <div class="int-attempts-row" title="سجل فرص مقابلات الأهلية (الحد الأقصى 3 فرص)">
                                    @for($dot = 1; $dot <= $maxAttempts; $dot++)
                                        @php
                                            $dotClass = '';
                                            if ($dot <= $absencesCount) {
                                                $dotClass = $absencesCount >= 2 ? 'missed-critical' : 'missed';
                                            }
                                        @endphp
                                        <span class="int-attempt-dot {{ $dotClass }}"></span>
                                    @endfor
                                    @if($absencesCount === 0)
                                        <span>الفرصة 1 من {{ $maxAttempts }}</span>
                                    @elseif($absencesCount === 1)
                                        <span>غياب (1/{{ $maxAttempts }}) — متبقي فرصتان</span>
                                    @else
                                        <span style="color: #991b1b;">غياب ({{ $absencesCount }}/{{ $maxAttempts }}) — الفرصة الأخيرة</span>
                                    @endif
                                </div>

                                @if(count($absenceHistory) > 0)
                                    <details class="int-absence-details">
                                        <summary>سجل الغيابات السابقة ({{ count($absenceHistory) }})</summary>
                                        <ul class="int-absence-list">
                                            @foreach($absenceHistory as $entry)
                                                <li>
                                                    <strong>الغياب #{{ $entry['attempt'] ?? $loop->iteration }}:</strong>
                                                    {{ !empty($entry['date']) ? format_sys_date($entry['date']) : 'بدون تاريخ محدد' }}
                                                    @if(!empty($entry['time'])) — {{ $entry['time'] }} @endif
                                                    @if(!empty($entry['notes'])) <span class="text-muted">({{ $entry['notes'] }})</span> @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <div class="int-actions-group">
                                <button type="button" class="int-icon-action is-pass" data-bs-toggle="modal" data-bs-target="#passModal{{ $app->id }}" title="اعتماد اجتياز المقابلة وإدخال رقم قرار الأهلية" aria-label="اجتياز">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button type="button" class="int-icon-action" data-bs-toggle="modal" data-bs-target="#absentModal{{ $app->id }}"
                                    title="{{ $absencesCount >= 2 ? 'تسجيل الغياب الثالث (3/3) — إلغاء تلقائي للطلب بدون قرار رفض' : 'تسجيل غياب (الغياب ' . ($absencesCount + 1) . ' من ' . $maxAttempts . ') وجدولة الموعد القادم' }}"
                                    aria-label="غائب">
                                    <i class="fa-solid fa-user-slash"></i>
                                </button>
                                <button type="button" class="int-icon-action is-reject" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $app->id }}" title="رصد عدم اجتياز المقابلة (رفض)" aria-label="لم يجتز">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                                <button type="button" class="int-icon-action" data-bs-toggle="modal" data-bs-target="#singleScheduleModal{{ $app->id }}" title="تحديد أو تعديل موعد المقابلة" aria-label="تعديل الموعد">
                                    <i class="fa-solid fa-pen" style="font-size: 0.72rem;"></i>
                                </button>
                                <a href="{{ route('admin.reports.show', $app->id) }}" target="_blank" class="int-icon-action" title="مذكرة العرض الرسمية (PDF / طباعة)" aria-label="مذكرة العرض">
                                    <i class="fa-regular fa-file-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa-regular fa-calendar-xmark mb-2 d-block" style="font-size: 1.65rem; color: #94a3b8;"></i>
                            <div style="font-size: 0.85rem; color: #475569; font-weight: 500;">لا يوجد مرشحون بانتظار المقابلة حالياً</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
        <div class="p-3 border-top bg-white d-flex justify-content-center">
            {{ $applications->withQueryString()->links() }}
        </div>
        @endif
    </section>

</div>

<!-- MODALS FOR EACH CANDIDATE -->
@foreach($applications as $app)
@php
    $maxAttempts = \App\Models\Application::MAX_INTERVIEW_ATTEMPTS;
    $absencesCount = (int) ($app->interview_absences_count ?? 0);
    $nextAbsenceNo = $absencesCount + 1;
    $isThirdAbsence = $nextAbsenceNo >= $maxAttempts;
    $absenceHistory = is_array($app->interview_absence_history) ? $app->interview_absence_history : [];

    $rawTimeVal = (string) ($app->interview_time ?? '');
    $defaultPeriodVal = str_contains($rawTimeVal, 'مساء') ? 'مساءً' : (str_contains($rawTimeVal, 'ظهر') ? 'ظهراً' : 'صباحاً');
    $cleanHourVal = trim(preg_replace('/(الساعة|صباحاً|صباحا|مساءً|مساء|ظهراً|ظهرا)/u', '', $rawTimeVal));
    $defaultHourVal = $cleanHourVal !== '' ? $cleanHourVal : '10:00';
    $rawNotesVal = (string) ($app->interview_notes ?? '');
    $defaultFloorVal = (str_contains($rawNotesVal, '6') || str_contains($rawNotesVal, '٦') || str_contains($rawNotesVal, 'السادس')) ? 'ط 6' : 'ط -1';
@endphp

<!-- 1. ABSENT MODAL -->
<div class="modal fade" id="absentModal{{ $app->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content int-modal-content {{ $isThirdAbsence ? 'is-danger-top' : '' }} shadow">
            <form action="{{ route('admin.interviews.decide_outcome', $app->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="outcome" value="absent">

                <div class="modal-header bg-light">
                    <h6 class="modal-title mb-0" style="font-size: 0.92rem; font-weight: 600; color: {{ $isThirdAbsence ? '#991b1b' : '#0f172a' }};">
                        <i class="fa-solid fa-user-slash me-1.5"></i>
                        تسجيل غياب عن مقابلة الأهلية: {{ $app->candidate->full_name ?? '' }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 text-start">
                    <div class="int-attempts-stepper">
                        @for($step = 1; $step <= $maxAttempts; $step++)
                            @php
                                $stepCls = '';
                                $stepText = 'فرصة قادمة';
                                if ($step <= $absencesCount) {
                                    $stepCls = 'is-past';
                                    $stepText = 'غائب (سابقاً)';
                                } elseif ($step === $nextAbsenceNo) {
                                    $stepCls = $isThirdAbsence ? 'is-final' : 'is-current';
                                    $stepText = $isThirdAbsence ? 'الغياب الثالث (إلغاء تلقائي)' : 'الغياب الحالي';
                                }
                            @endphp
                            <div class="int-step-box {{ $stepCls }}">
                                <div>الفرصة {{ $step }} من {{ $maxAttempts }}</div>
                                <small class="d-block mt-1 fw-normal">{{ $stepText }}</small>
                            </div>
                        @endfor
                    </div>

                    @if($isThirdAbsence)
                        <div class="p-3 rounded-2 border bg-white mb-3" style="font-size: 0.83rem; border-color: #e2e8f0 !important; border-right: 3px solid #991b1b !important; color: #334155;">
                            <strong>الغياب الثالث ({{ $nextAbsenceNo }}/{{ $maxAttempts }}) — إلغاء تلقائي للطلب:</strong>
                            لقد تغيّب المرشح سابقاً مرتين. عند تأكيد هذا الغياب الثالث سيقوم النظام <strong>تلقائياً بإلغاء الطلب (ملغى) دون إصدار قرار رفض</strong>، مع إبقاء أي سجل مؤرشف سابق سليماً وإتاحة إعادة التقديم من نفس الجامعة أو أي جامعة أخرى.
                        </div>
                    @else
                        @php $remAfter = $maxAttempts - $nextAbsenceNo; @endphp
                        <div class="p-3 rounded-2 border mb-3" style="font-size: 0.83rem; background: #f8fafc; border-color: #e2e8f0 !important; color: #334155;">
                            سيتم تسجيل <strong>الغياب رقم {{ $nextAbsenceNo }} من {{ $maxAttempts }}</strong> (متبقي للمرشح <strong>{{ $remAfter === 1 ? 'فرصة أخيرة واحدة' : 'فرصتان' }}</strong>)، وسيبقى الطلب ظاهراً في سجل مقابلات الأهلية.
                        </div>
                    @endif

                    @if(count($absenceHistory) > 0)
                        <div class="mb-3 p-2.5 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.79rem;">
                            <div class="fw-semibold text-dark mb-1">الغيابات المسجلة سابقاً:</div>
                            @foreach($absenceHistory as $entry)
                                <div class="text-muted">
                                    • الغياب #{{ $entry['attempt'] ?? $loop->iteration }}:
                                    {{ !empty($entry['date']) ? format_sys_date($entry['date']) : 'بدون تاريخ' }}
                                    @if(!empty($entry['time'])) — {{ $entry['time'] }} @endif
                                    @if(!empty($entry['notes'])) ({{ $entry['notes'] }}) @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-medium small text-dark">ملاحظات حول الغياب (اختياري)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="مثال: لم يحضر المرشح في الموعد المحدد دون عذر مسبق..."></textarea>
                    </div>

                    @if(!$isThirdAbsence)
                        <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="rescheduleToggle{{ $app->id }}" checked onchange="toggleRescheduleFields({{ $app->id }}, this.checked)">
                                <label class="form-check-label fw-medium text-dark small" for="rescheduleToggle{{ $app->id }}">
                                    جدولة موعد مقابلة الأهلية القادمة مباشرة الآن (الفرصة {{ $nextAbsenceNo + 1 }} من {{ $maxAttempts }})
                                </label>
                            </div>
                            <div id="rescheduleFields{{ $app->id }}" class="row g-2 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label small text-muted mb-1">تاريخ المقابلة القادمة</label>
                                    <input type="date" name="next_interview_date" class="form-control form-control-sm reschedule-input-{{ $app->id }}" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-muted mb-1">الساعة والفترة</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="next_interview_hour" class="form-control reschedule-input-{{ $app->id }}" value="{{ $defaultHourVal }}" placeholder="10:00">
                                        <select name="next_interview_period" class="form-select reschedule-input-{{ $app->id }}">
                                            <option value="صباحاً" {{ $defaultPeriodVal === 'صباحاً' ? 'selected' : '' }}>صباحاً</option>
                                            <option value="ظهراً" {{ $defaultPeriodVal === 'ظهراً' ? 'selected' : '' }}>ظهراً</option>
                                            <option value="مساءً" {{ $defaultPeriodVal === 'مساءً' ? 'selected' : '' }}>مساءً</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small text-muted mb-1">الطابق</label>
                                    <select name="next_interview_floor" class="form-select form-select-sm reschedule-input-{{ $app->id }}">
                                        <option value="ط -1" {{ $defaultFloorVal === 'ط -1' ? 'selected' : '' }}>الطابق -1 (ط -1)</option>
                                        <option value="ط 6" {{ $defaultFloorVal === 'ط 6' ? 'selected' : '' }}>الطابق السادس (ط 6)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="small text-muted mt-2" id="rescheduleHintOff{{ $app->id }}" style="display: none;">
                                سيتم تسجيل الغياب فقط وإبقاء المرشح في القائمة بحالة (غائب — بانتظار إعادة الجدولة) لتحديد موعده لاحقاً.
                            </div>
                        </div>
                    @endif
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    @if($isThirdAbsence)
                        <button type="submit" class="btn btn-sm px-4" style="background: #991b1b; color: #ffffff; font-weight: 500;">
                            تأكيد الغياب الثالث (3/3) وإلغاء الطلب
                        </button>
                    @else
                        <button type="submit" class="btn btn-sm px-4" style="background: var(--mohe-primary); color: #ffffff; font-weight: 500;">
                            تسجيل الغياب ({{ $nextAbsenceNo }}/{{ $maxAttempts }}) وحفظ الموعد
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. INDIVIDUAL SCHEDULE MODAL -->
<div class="modal fade" id="singleScheduleModal{{ $app->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content int-modal-content shadow">
            <form action="{{ route('admin.interviews.batch_schedule') }}" method="POST">
                @csrf
                <input type="hidden" name="application_ids[]" value="{{ $app->id }}">

                <div class="modal-header bg-light">
                    <h6 class="modal-title mb-0" style="font-size: 0.92rem; font-weight: 600; color: #0f172a;">
                        تحديد موعد المقابلة: {{ $app->candidate->full_name ?? '' }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 text-start">
                    @if($absencesCount > 0)
                        <div class="p-2.5 rounded border small mb-3" style="background: #f8fafc; border-color: #e2e8f0; color: #334155;">
                            المرشح مسجل غائب سابقاً <strong>({{ $absencesCount }}/{{ $maxAttempts }})</strong> — هذا الموعد يمثل <strong>الفرصة {{ min($absencesCount + 1, $maxAttempts) }} من {{ $maxAttempts }}</strong>.
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-medium small text-dark">تاريخ المقابلة</label>
                        <input type="date" name="interview_date" class="form-control" value="{{ $app->interview_date ? \Carbon\Carbon::parse($app->interview_date)->format('Y-m-d') : date('Y-m-d', strtotime('+3 days')) }}" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-medium small text-dark">الساعة</label>
                            <input type="text" name="interview_hour" class="form-control" value="{{ $defaultHourVal }}" placeholder="10:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium small text-dark">الفترة</label>
                            <select name="interview_period" class="form-select">
                                <option value="صباحاً" {{ $defaultPeriodVal === 'صباحاً' ? 'selected' : '' }}>صباحاً</option>
                                <option value="ظهراً" {{ $defaultPeriodVal === 'ظهراً' ? 'selected' : '' }}>ظهراً</option>
                                <option value="مساءً" {{ $defaultPeriodVal === 'مساءً' ? 'selected' : '' }}>مساءً</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium small text-dark">الطابق</label>
                        <select name="interview_floor" id="singleFloor{{ $app->id }}" class="form-select" onchange="syncSingleLocation({{ $app->id }})">
                            <option value="ط -1" {{ $defaultFloorVal === 'ط -1' ? 'selected' : '' }}>الطابق -1 (ط -1)</option>
                            <option value="ط 6" {{ $defaultFloorVal === 'ط 6' ? 'selected' : '' }}>الطابق السادس (ط 6)</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-medium small text-dark">المكان / الملاحظات</label>
                        <input type="text" name="interview_notes" id="singleNotes{{ $app->id }}" class="form-control" value="{{ $app->interview_notes ?: ('وزارة التعليم العالي والبحث العلمي ' . $defaultFloorVal) }}">
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm px-4" style="background: var(--mohe-primary); color: #ffffff; font-weight: 500;">حفظ الموعد</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. PASS / ELIGIBILITY APPROVAL MODAL -->
<div class="modal fade" id="passModal{{ $app->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content int-modal-content shadow">
            <form action="{{ route('admin.interviews.decide_outcome', $app->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="outcome" value="pass">

                <div class="modal-header bg-light">
                    <h6 class="modal-title mb-0" style="font-size: 0.92rem; font-weight: 600; color: var(--mohe-primary);">
                        اعتماد موافقة الأهلية: {{ $app->candidate->full_name ?? '' }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 text-start">
                    <p class="small text-muted mb-3">
                        سيتم اعتماد اجتياز المرشح وتحويل طلبه إلى <strong>(بانتظار إصدار القرار)</strong> وإدراج بيانات الأهلية تلقائياً في ديباجة القرار الموحد.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium small text-dark">رقم قرار الأهلية</label>
                            <input type="text" name="eligibility_decision_no" class="form-control" value="{{ $app->eligibility_decision_no ?? '' }}" placeholder="مثال: 502/2026" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium small text-dark">تاريخ قرار الأهلية</label>
                            <input type="date" name="eligibility_decision_date" class="form-control" value="{{ $app->eligibility_decision_date ? \Carbon\Carbon::parse($app->eligibility_decision_date)->format('Y-m-d') : ($app->interview_date ? \Carbon\Carbon::parse($app->interview_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="form-label fw-medium small text-dark">ملاحظات لجنة الأهلية (اختياري)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="أدخل أي ملاحظات إضافية إن وجدت...">{{ $app->interview_notes }}</textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm px-4" style="background: var(--mohe-primary); color: #ffffff; font-weight: 500;">
                        اعتماد الموافقة وتثبيت الأهلية
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. REJECTION CONFIRMATION MODAL -->
<div class="modal fade" id="rejectModal{{ $app->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content int-modal-content is-danger-top shadow">
            <form action="{{ route('admin.interviews.decide_outcome', $app->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="outcome" value="fail">

                <div class="modal-header bg-light">
                    <h6 class="modal-title mb-0" style="font-size: 0.92rem; font-weight: 600; color: #991b1b;">
                        تأكيد عدم اجتياز المقابلة: {{ $app->candidate->full_name ?? '' }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 text-start">
                    <p class="small text-muted mb-3">سيتم تغيير حالة الطلب رسمياً إلى <strong style="color: #991b1b;">(مرفوض)</strong> بناءً على نتيجة المقابلة الشفهية والعملية.</p>

                    <div class="mb-2">
                        <label class="form-label fw-medium small text-dark">ملاحظات / سبب عدم الاجتياز (اختياري)</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="أدخل أسباب عدم اجتياز المقابلة..."></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm px-4" style="background: #991b1b; color: #ffffff; font-weight: 500;">تأكيد عدم الاجتياز</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
    function syncBatchLocation() {
        const floor = document.getElementById('batchFloor')?.value || 'ط -1';
        const notesEl = document.getElementById('batchNotes');
        if (notesEl) {
            notesEl.value = `وزارة التعليم العالي والبحث العلمي ${floor}`;
        }
    }

    function syncSingleLocation(appId) {
        const floor = document.getElementById(`singleFloor${appId}`)?.value || 'ط -1';
        const notesEl = document.getElementById(`singleNotes${appId}`);
        if (notesEl) {
            notesEl.value = `وزارة التعليم العالي والبحث العلمي ${floor}`;
        }
    }

    function toggleRescheduleFields(appId, enabled) {
        const container = document.getElementById(`rescheduleFields${appId}`);
        const hintOff = document.getElementById(`rescheduleHintOff${appId}`);
        const inputs = document.querySelectorAll(`.reschedule-input-${appId}`);

        if (container) container.style.display = enabled ? '' : 'none';
        if (hintOff) hintOff.style.display = enabled ? 'none' : 'block';
        inputs.forEach(inp => {
            inp.disabled = !enabled;
        });
    }

    function handleRowCheck(box) {
        const row = box.closest('tr');
        if (box.checked) {
            row.classList.add('row-selected');
        } else {
            row.classList.remove('row-selected');
        }
        updateCounter();
    }

    function toggleSelectAll(masterBox) {
        const rows = document.querySelectorAll('#candidatesTable tbody tr');
        rows.forEach(row => {
            if (row.style.display === 'none') return;
            const chk = row.querySelector('.row-check');
            if (chk) {
                chk.checked = masterBox.checked;
                handleRowCheck(chk);
            }
        });
    }

    function updateCounter() {
        const count = document.querySelectorAll('.row-check:checked').length;
        const countEl = document.getElementById('countNum');
        const chipEl = document.getElementById('selectedCounter');
        if (countEl) countEl.innerText = count;
        if (chipEl) chipEl.classList.toggle('has-selection', count > 0);
    }

    function validateBatchSchedule() {
        const count = document.querySelectorAll('.row-check:checked').length;
        if (count === 0) {
            alert('يرجى تحديد مرشح واحد على الأقل من الجدول أولاً.');
            return false;
        }
        return true;
    }

    function filterCandidates() {
        const query = (document.getElementById('candSearch')?.value || '').toLowerCase().trim();
        const uniFilter = (document.getElementById('uniFilter')?.value || '').toLowerCase().trim();
        const degFilter = (document.getElementById('degreeFilter')?.value || '').trim();
        const attFilter = (document.getElementById('attendanceFilter')?.value || '').trim();
        const rows = document.querySelectorAll('#candidatesTable tbody tr');

        rows.forEach(r => {
            if (!r.hasAttribute('data-degree')) return;
            const text = r.innerText.toLowerCase();
            const matchesQuery = !query || text.includes(query);
            const matchesUni = !uniFilter || text.includes(uniFilter);
            const matchesDeg = !degFilter || r.dataset.degree === degFilter;

            let matchesAtt = true;
            if (attFilter === 'scheduled') {
                matchesAtt = r.dataset.scheduled === '1';
            } else if (attFilter === 'absent') {
                matchesAtt = r.dataset.absent === '1';
            } else if (attFilter === 'unscheduled') {
                matchesAtt = r.dataset.scheduled === '0';
            }

            r.style.display = (matchesQuery && matchesUni && matchesDeg && matchesAtt) ? '' : 'none';
        });
    }

    function openInterviewReport(requireSelection = false) {
        const checkedBoxes = Array.from(document.querySelectorAll('.row-check:checked'));
        const checkedIds = checkedBoxes.map(el => el.value);

        if (requireSelection && checkedIds.length === 0) {
            alert('يرجى تحديد مرشح واحد على الأقل من الجدول أو استخدام زر تقرير مقابلات الأهلية أعلى الصفحة.');
            return;
        }

        const params = new URLSearchParams();
        if (checkedIds.length > 0) {
            params.set('ids', checkedIds.join(','));
        }

        const hasAnyScheduled = checkedBoxes.some(box => box.closest('tr')?.dataset.scheduled === '1');
        if (!hasAnyScheduled) {
            const batchDate = document.getElementById('batchDate')?.value || '';
            const batchHour = (document.getElementById('batchHour')?.value || '').trim();
            const batchPeriod = document.getElementById('batchPeriod')?.value || 'صباحاً';
            const batchFloor = document.getElementById('batchFloor')?.value || 'ط -1';

            if (batchDate) params.set('date', batchDate);
            if (batchHour) params.set('time', `الساعة ${batchHour} ${batchPeriod}`.trim());
            if (batchFloor) params.set('floor', batchFloor);
        }

        const baseUrl = "{{ route('admin.interviews.report') }}";
        const queryString = params.toString();
        window.location.href = queryString ? `${baseUrl}?${queryString}` : baseUrl;
    }
</script>
@endsection

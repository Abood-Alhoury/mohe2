@extends('layouts.admin')

@section('title', 'إصدار ورصد القرارات الرسمية - مجلس التعليم العالي')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<style>
    main.flex-grow-1 {
        min-width: 0 !important;
    }

    .decisions-scope {
        --dec-ink: #0f172a;
        --dec-slate: #334155;
        --dec-muted: #64748b;
        --dec-border: #e2e8f0;
        --dec-border-strong: #cbd5e1;
        --dec-soft: #f8fafc;
        --dec-danger: #991b1b;
        font-family: 'Tajawal', 'IBM Plex Sans Arabic', sans-serif;
        color: var(--dec-ink);
        width: 100%;
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    /* الترويسة الرسمية للصفحة */
    .dec-hero-bar {
        background: #ffffff;
        border: 1px solid var(--dec-border);
        border-right: 3px solid var(--mohe-primary);
        border-radius: 10px;
        padding: 14px 20px;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .dec-hero-title {
        font-size: 1.05rem;
        font-weight: 600;
        color: var(--dec-ink);
        margin: 0 0 2px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dec-hero-sub {
        font-size: 0.8rem;
        color: var(--dec-muted);
        margin: 0;
    }

    /* شريط التبويبات الخمسة الرسمي */
    .tracks-nav {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 14px;
        background: #ffffff;
        padding: 6px;
        border-radius: 10px;
        border: 1px solid var(--dec-border);
        width: 100%;
        box-sizing: border-box;
    }

    .track-btn {
        background: transparent;
        border: 1px solid transparent;
        padding: 7px 12px;
        border-radius: 7px;
        font-size: 0.82rem;
        font-weight: 500;
        color: var(--dec-slate);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .track-btn i {
        color: var(--dec-muted);
        font-size: 0.82rem;
    }

    .track-btn:hover {
        background: var(--dec-soft);
        color: var(--mohe-primary);
    }

    .track-btn.active {
        background: var(--mohe-primary);
        border-color: var(--mohe-primary);
        color: #ffffff;
    }

    .track-btn.active i {
        color: #ffffff;
        opacity: 0.9;
    }

    .track-btn.btn-rejected.active {
        background: #7f1d1d;
        border-color: #7f1d1d;
        color: #ffffff;
    }

    .track-counter {
        background: #f1f5f9;
        color: var(--dec-slate);
        border: 1px solid var(--dec-border);
        padding: 0 7px;
        height: 20px;
        line-height: 18px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .track-btn.active .track-counter {
        background: rgba(255, 255, 255, 0.18);
        border-color: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }

    /* شبكة مساحة العمل */
    .workspace-grid {
        display: grid;
        grid-template-columns: 390px minmax(0, 1fr);
        gap: 16px;
        align-items: start;
        width: 100%;
        box-sizing: border-box;
    }

    @media (max-width: 1120px) {
        .workspace-grid {
            grid-template-columns: 1fr;
        }
    }

    /* لوحة إصدار القرار (يمين) */
    .form-card {
        background: #ffffff;
        border-radius: 10px;
        border: 1px solid var(--dec-border);
        position: sticky;
        top: 16px;
        overflow: hidden;
        box-sizing: border-box;
        min-width: 0;
    }

    .form-card-header {
        padding: 13px 16px;
        border-bottom: 1px solid var(--dec-border);
        background: var(--dec-soft);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }

    .form-card-header h2 {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--dec-ink);
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0;
        line-height: 1.35;
    }

    .form-card-header h2 i {
        color: var(--mohe-primary);
        font-size: 0.88rem;
    }

    .form-type-chip {
        background: #ffffff;
        color: var(--dec-slate);
        border: 1px solid var(--dec-border-strong);
        padding: 2px 9px;
        border-radius: 6px;
        font-weight: 500;
        font-size: 0.72rem;
        white-space: nowrap;
    }

    .form-body {
        padding: 16px;
    }

    .form-group {
        margin-bottom: 11px;
    }

    .form-label {
        display: block;
        font-size: 0.78rem;
        font-weight: 500;
        color: var(--dec-slate);
        margin-bottom: 4px;
        line-height: 1.35;
    }

    .form-control-custom {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        padding: 6px 10px;
        height: 36px;
        border: 1px solid var(--dec-border-strong);
        border-radius: 7px;
        font-size: 0.82rem;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        background: #ffffff;
        color: var(--dec-ink);
    }

    textarea.form-control-custom {
        height: auto;
        min-height: 62px;
        line-height: 1.5;
    }

    input[type="file"].form-control-custom {
        height: auto;
        padding: 7px 10px;
        font-size: 0.77rem;
        border: 1px dashed var(--dec-border-strong);
        background: var(--dec-soft);
    }

    .form-control-custom[readonly] {
        background: var(--dec-soft);
        border-color: var(--dec-border);
        color: var(--dec-ink);
        font-weight: 500;
    }

    .form-control-custom:focus {
        border-color: var(--mohe-primary);
        background: #ffffff;
        box-shadow: 0 0 0 3px var(--mohe-tint-bg-strong, rgba(15, 27, 45, 0.08));
    }

    /* أقسام النموذج الفرعية */
    .decision-block {
        background: var(--dec-soft);
        border: 1px solid var(--dec-border);
        border-radius: 8px;
        padding: 12px 13px;
        margin-bottom: 12px;
        box-sizing: border-box;
    }

    .decision-block.block-rejected {
        background: #fefcfc;
        border-color: #e5d5d5;
    }

    .block-title {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--dec-ink);
        margin-bottom: 10px;
        padding-bottom: 7px;
        border-bottom: 1px solid var(--dec-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .block-title i {
        color: var(--mohe-primary);
        font-size: 0.8rem;
    }

    .block-subtitle {
        font-size: 0.71rem;
        font-weight: 400;
        color: var(--dec-muted);
    }

    .row-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        align-items: end;
    }

    .row-2 > div {
        min-width: 0;
    }

    /* زر توليد المسودة الثانوي */
    .btn-draft-outline {
        width: 100%;
        height: 37px;
        padding: 0 12px;
        border-radius: 7px;
        font-size: 0.82rem;
        font-weight: 500;
        background: #ffffff;
        color: var(--dec-ink);
        border: 1px solid var(--dec-border-strong);
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        margin-bottom: 8px;
        transition: all 0.15s ease;
    }

    .btn-draft-outline:hover {
        background: var(--dec-soft);
        border-color: var(--mohe-primary);
        color: var(--mohe-primary);
    }

    /* زر الاعتماد النهائي الرسمي الوزاري */
    .btn-submit-decision {
        width: 100%;
        height: 40px;
        background: var(--mohe-primary);
        color: #ffffff;
        border: 1px solid var(--mohe-primary);
        padding: 0 16px;
        border-radius: 7px;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: background 0.15s ease, border-color 0.15s ease;
        margin-top: 4px;
    }

    .btn-submit-decision:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
    }

    .btn-submit-decision.is-rejected-mode {
        background: #7f1d1d;
        border-color: #7f1d1d;
    }

    .btn-submit-decision.is-rejected-mode:hover {
        background: #651717;
        border-color: #651717;
    }

    /* جدول الطلبات الجاهزة للإصدار (يسار) */
    .table-card {
        background: #ffffff;
        border-radius: 10px;
        border: 1px solid var(--dec-border);
        overflow: hidden;
        min-width: 0;
        width: 100%;
        box-sizing: border-box;
    }

    .table-card-header {
        padding: 12px 16px;
        border-bottom: 1px solid var(--dec-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--dec-soft);
        flex-wrap: wrap;
        gap: 10px;
    }

    .table-card-header h2 {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--dec-ink);
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0;
    }

    .table-card-header h2 i {
        color: var(--dec-muted);
    }

    .search-mini {
        position: relative;
        width: 240px;
        max-width: 100%;
    }

    .search-mini input {
        width: 100%;
        height: 34px;
        padding: 5px 32px 5px 10px;
        border: 1px solid var(--dec-border-strong);
        border-radius: 7px;
        font-size: 0.8rem;
        outline: none;
        background: #ffffff;
        color: var(--dec-ink);
        box-sizing: border-box;
    }

    .search-mini input:focus {
        border-color: var(--mohe-primary);
    }

    .search-mini i {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
    }

    table.requests-table {
        width: 100%;
        border-collapse: collapse;
        text-align: right;
        margin-bottom: 0;
    }

    table.requests-table th {
        background: var(--dec-soft);
        color: var(--dec-muted);
        font-size: 0.77rem;
        font-weight: 600;
        padding: 10px 12px;
        border-bottom: 1px solid var(--dec-border);
        white-space: nowrap;
    }

    table.requests-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.82rem;
        vertical-align: middle;
        color: var(--dec-ink);
    }

    table.requests-table tbody tr:hover td {
        background: #fafbfc;
    }

    table.requests-table tbody tr.selected td {
        background: #f1f5f9;
    }

    table.requests-table tbody tr.selected td:first-child {
        box-shadow: inset -3px 0 0 0 var(--mohe-primary);
    }

    .cand-info strong {
        display: block;
        color: var(--dec-ink);
        font-size: 0.84rem;
        font-weight: 500;
        cursor: pointer;
    }

    .cand-info span {
        font-size: 0.73rem;
        color: var(--dec-muted);
        font-family: ui-monospace, monospace;
    }

    .dec-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 500;
        background: var(--dec-soft);
        color: var(--dec-slate);
        border: 1px solid var(--dec-border);
        white-space: nowrap;
    }

    .dec-table-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        padding: 10px 16px;
        gap: 10px;
        background: var(--dec-soft);
        border-top: 1px solid var(--dec-border);
    }

    .toast-notify {
        position: fixed;
        bottom: 24px;
        left: 24px;
        background: var(--mohe-primary);
        color: #ffffff;
        padding: 11px 18px;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 500;
        display: none;
        align-items: center;
        gap: 8px;
        z-index: 10000;
        border: 1px solid var(--mohe-primary-dark);
    }
</style>
@endpush

@section('content')
<div class="decisions-scope" dir="rtl">

    <!-- ترويسة رسمية مختصرة -->
    <section class="dec-hero-bar">
        <div>
            <h1 class="dec-hero-title">
                <i class="fa-solid fa-stamp" style="color: var(--mohe-primary);"></i>
                <span>إصدار ورصد القرارات الرسمية</span>
            </h1>
            <p class="dec-hero-sub">رصد أرقام وتواريخ القرارات الموقّعة والمختومة ورفع نسخها الرسمية للترحيل التلقائي إلى الأرشيف المركزي.</p>
        </div>
        <a href="{{ route('admin.archive.index') }}" class="btn btn-sm btn-outline-secondary px-3" style="font-weight: 500;">
            <i class="fa-solid fa-box-archive me-1"></i> الأرشيف المركزي ({{ $issuedCount ?? 0 }})
        </a>
    </section>

    <!-- تبويبات المسارات الخمسة -->
    <nav class="tracks-nav">
        <button type="button" class="track-btn {{ $activeTrack === 'master-theo' ? 'active' : '' }}" onclick="switchTrack('master-theo', this)">
            <i class="fa-solid fa-book-open"></i> الماجستير النظري (داخلي وخارجي)
            <span class="track-counter" id="cnt-mtheo">{{ $cntMtheo }}</span>
        </button>
        <button type="button" class="track-btn {{ $activeTrack === 'master-app' ? 'active' : '' }}" onclick="switchTrack('master-app', this)">
            <i class="fa-solid fa-screwdriver-wrench"></i> الماجستير التطبيقي (داخلي وخارجي)
            <span class="track-counter" id="cnt-mapp">{{ $cntMapp }}</span>
        </button>
        <button type="button" class="track-btn {{ $activeTrack === 'phd' ? 'active' : '' }}" onclick="switchTrack('phd', this)">
            <i class="fa-solid fa-graduation-cap"></i> الدكتوراه (داخلية وخارجية)
            <span class="track-counter" id="cnt-phd">{{ $cntPhd }}</span>
        </button>
        <button type="button" class="track-btn {{ $activeTrack === 'faculty' ? 'active' : '' }}" onclick="switchTrack('faculty', this)">
            <i class="fa-solid fa-building-columns"></i> السماح بالتدريس (حكومي)
            <span class="track-counter" id="cnt-fac">{{ $cntFac }}</span>
        </button>
        <button type="button" class="track-btn btn-rejected {{ $activeTrack === 'rejected' ? 'active' : '' }}" onclick="switchTrack('rejected', this)">
            <i class="fa-regular fa-circle-xmark"></i> قرارات عدم الموافقة
            <span class="track-counter" id="cnt-rej">{{ $cntRej }}</span>
        </button>
    </nav>

    <!-- مساحة العمل (يمين: نموذج الرصد | يسار: جدول المعاملات الجاهزة) -->
    <div class="workspace-grid">

        <!-- نموذج إصدار ورصد القرار -->
        <section class="form-card">
            <div class="form-card-header">
                <h2><i class="fa-regular fa-file-lines"></i> <span id="form-title">إصدار ورصد قرار ماجستير نظري</span></h2>
                <span class="form-type-chip" id="form-badge">قرار موحد (يتضمن الأهلية)</span>
            </div>

            <div class="form-body">
                <form id="decision-form" method="POST" action="{{ route('admin.decisions.store') }}" enctype="multipart/form-data" onsubmit="return validateBeforeSubmit(event)">
                    @csrf
                    <input type="hidden" name="application_id" id="form-application-id" value="">

                    <div class="form-group">
                        <label class="form-label">المرشح والمعاملة المراد إصدار قرار لها :</label>
                        <select id="selected-candidate-id" class="form-control-custom" onchange="syncSelectedCandidate()"></select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">الجامعة الطالبة للتقويم :</label>
                        <input type="text" id="target-uni-name" class="form-control-custom" value="" readonly>
                    </div>

                    <!-- القسم 1: بيانات قرار الأهلية -->
                    <div class="decision-block block-eligibility" id="block-eligibility">
                        <div class="block-title">
                            <span><i class="fa-solid fa-certificate me-1"></i> 1. بيانات قرار الأهلية</span>
                            <span class="block-subtitle">ديباجة القرار الموحد</span>
                        </div>
                        <div class="row-2">
                            <div class="form-group mb-0">
                                <label class="form-label">رقم قرار الأهلية :</label>
                                <input type="text" name="eligibility_decision_no" id="elig-no" class="form-control-custom" placeholder="مثال: 502/2026" value="">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">تاريخ صدور الأهلية :</label>
                                <input type="date" name="eligibility_decision_date" id="elig-date" class="form-control-custom" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                    </div>

                    <!-- القسم 2: بيانات القرار الرسمي الموقّع -->
                    <div class="decision-block block-equivalence" id="block-equivalence">
                        <div class="block-title">
                            <span id="equiv-block-label"><i class="fa-solid fa-stamp me-1"></i> 2. بيانات القرار الموقّع (ورقة واحدة)</span>
                            <span class="block-subtitle">قرار لجنة التأهيل</span>
                        </div>
                        <div class="row-2 mb-2">
                            <div class="form-group mb-0">
                                <label class="form-label" id="lbl-equiv-no">رقم قرار التعادل :</label>
                                <input type="text" name="decision_no" id="equiv-no" class="form-control-custom" placeholder="مثال: 105/2026" value="" required>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">تاريخ صدور القرار :</label>
                                <input type="date" name="decision_date" id="equiv-date" class="form-control-custom" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" id="lbl-equiv-file">نسخة القرار الرسمي الموقّع (PDF أو صورة) :</label>
                            <input type="file" name="decision_file" id="equiv-file" class="form-control-custom" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>

                    <!-- القسم 3: بيانات كتاب عدم الموافقة (لمسار الرفض فقط) -->
                    <div class="decision-block block-rejected" id="block-rejected" style="display: none;">
                        <div class="block-title">
                            <span><i class="fa-solid fa-ban me-1" style="color: #7f1d1d;"></i> بيانات كتاب عدم الموافقة المسبّب</span>
                            <span class="block-subtitle">رفض رسمي</span>
                        </div>
                        <div class="row-2 mb-2">
                            <div class="form-group mb-0">
                                <label class="form-label">رقم كتاب عدم الموافقة :</label>
                                <input type="text" id="rej-no" class="form-control-custom" placeholder="مثال: 12/غ.م">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">تاريخ الجلسة / القرار :</label>
                                <input type="date" id="rej-date" class="form-control-custom" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label">أسباب عدم الموافقة (حيثيات المحضر) :</label>
                            <textarea id="rej-reason" class="form-control-custom" rows="2" placeholder="أدخل حيثيات وأسباب عدم الموافقة لتدوينها في الكتاب..."></textarea>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label">نسخة كتاب الرفض الموقّع (PDF أو صورة) :</label>
                            <input type="file" id="rej-file" class="form-control-custom" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>

                    <!-- الإجراءات الرسمية -->
                    <a href="#" id="btn-generate-selected-draft" target="_blank" class="btn-draft-outline d-none">
                        <i class="fa-regular fa-file-word"></i>
                        <span id="btn-generate-selected-label">توليد / تحميل Word مسودة القرار</span>
                    </a>
                    <button type="submit" id="btn-submit" class="btn-submit-decision">
                        <i class="fa-solid fa-check"></i>
                        <span>اعتماد ورصد القرار نهائياً</span>
                    </button>
                </form>
            </div>
        </section>

        <!-- جدول الطلبات الجاهزة للإصدار -->
        <section class="table-card">
            <div class="table-card-header">
                <h2>
                    <i class="fa-regular fa-clock"></i>
                    <span id="table-heading">طلبات الماجستير النظري الجاهزة للإصدار</span>
                </h2>
                <div class="search-mini">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="table-search" placeholder="ابحث بالاسم أو الرقم الوطني..." onkeyup="filterPendingTable()">
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th># الطلب</th>
                            <th>المرشح والرقم الوطني</th>
                            <th>المؤهل الأكاديمي المطلوب</th>
                            <th>الجامعة الطالبة</th>
                            <th>حالة المعاملة</th>
                            <th style="text-align: center;">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="pending-table-body"></tbody>
                </table>
            </div>

            <div class="dec-table-footer">
                <div class="text-muted d-flex align-items-center gap-2" style="font-size: 0.78rem;">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>القرارات المعتمدة هنا تُرحَّل تلقائياً إلى الأرشيف المركزي للوزارة ({{ $issuedCount ?? 0 }} قرار صادر).</span>
                </div>
                <a href="{{ route('admin.archive.index') }}" class="mohe-icon-btn" title="الانتقال إلى الأرشيف المركزي" aria-label="الأرشيف المركزي">
                    <i class="fa-solid fa-box-archive"></i>
                </a>
            </div>
        </section>

    </div>
</div>

<div class="toast-notify" id="toast">
    <i class="fa-solid fa-circle-check"></i>
    <span id="toast-msg">تم اعتماد القرار وحفظه بالأرشيف المركزي بنجاح.</span>
</div>

@push('scripts')
<script>
    const applicationsData = @json($applicationsData);

    const formRoutes = {
        'master-theo': "{{ route('admin.decisions.store') }}",
        'master-app': "{{ route('admin.applied_decisions.store') }}",
        'phd': "{{ route('admin.doctorate_decisions.store') }}",
        'faculty': "{{ route('admin.faculty_decisions.store') }}",
        'rejected': "{{ route('admin.rejected_decisions.store') }}"
    };

    let activeTrack = '{{ $activeTrack ?? "master-theo" }}';
    let currentSelectedCandidate = null;

    function switchTrack(trackKey, btnElement) {
        activeTrack = trackKey;

        document.querySelectorAll('.track-btn').forEach(btn => btn.classList.remove('active'));
        if (btnElement) {
            btnElement.classList.add('active');
        } else {
            const defaultBtn = document.querySelector(`.track-btn[onclick*="${trackKey}"]`);
            if (defaultBtn) defaultBtn.classList.add('active');
        }

        const form = document.getElementById('decision-form');
        const formTitle = document.getElementById('form-title');
        const formBadge = document.getElementById('form-badge');
        const blockElig = document.getElementById('block-eligibility');
        const blockEquiv = document.getElementById('block-equivalence');
        const blockRej = document.getElementById('block-rejected');
        const equivLabel = document.getElementById('lbl-equiv-no');
        const equivBlockLabel = document.getElementById('equiv-block-label');
        const submitBtn = document.getElementById('btn-submit');

        if (form && formRoutes[trackKey]) {
            form.action = formRoutes[trackKey];
        }

        if (submitBtn) {
            submitBtn.classList.toggle('is-rejected-mode', trackKey === 'rejected');
        }

        if (trackKey === 'master-theo') {
            formTitle.innerText = 'إصدار ورصد قرار ماجستير نظري';
            formBadge.innerText = 'قرار موحد (يتضمن الأهلية)';
            blockElig.style.display = 'block';
            blockEquiv.style.display = 'block';
            blockRej.style.display = 'none';
            equivLabel.innerText = 'رقم قرار التعادل :';
            if (equivBlockLabel) equivBlockLabel.innerHTML = '<i class="fa-solid fa-stamp me-1"></i> 2. بيانات القرار الموقّع (ورقة واحدة)';
            setInputsState(true, true, false);
        } else if (trackKey === 'master-app') {
            formTitle.innerText = 'إصدار ورصد قرار ماجستير تطبيقي';
            formBadge.innerText = 'قرار معادلة (بدون أهلية)';
            blockElig.style.display = 'none';
            blockEquiv.style.display = 'block';
            blockRej.style.display = 'none';
            equivLabel.innerText = 'رقم قرار التعادل :';
            if (equivBlockLabel) equivBlockLabel.innerHTML = '<i class="fa-solid fa-stamp me-1"></i> بيانات قرار التعادل الموقّع';
            setInputsState(false, true, false);
        } else if (trackKey === 'phd') {
            formTitle.innerText = 'إصدار ورصد قرار دكتوراه';
            formBadge.innerText = 'قرار موحد (يتضمن الأهلية)';
            blockElig.style.display = 'block';
            blockEquiv.style.display = 'block';
            blockRej.style.display = 'none';
            equivLabel.innerText = 'رقم قرار التعادل :';
            if (equivBlockLabel) equivBlockLabel.innerHTML = '<i class="fa-solid fa-stamp me-1"></i> 2. بيانات القرار الموقّع (ورقة واحدة)';
            setInputsState(true, true, false);
        } else if (trackKey === 'faculty') {
            formTitle.innerText = 'إصدار كتاب سماح بالتدريس';
            formBadge.innerText = 'كتاب سماح (بدون أهلية)';
            blockElig.style.display = 'none';
            blockEquiv.style.display = 'block';
            blockRej.style.display = 'none';
            equivLabel.innerText = 'رقم قرار السماح :';
            if (equivBlockLabel) equivBlockLabel.innerHTML = '<i class="fa-solid fa-stamp me-1"></i> بيانات كتاب السماح الموقّع';
            setInputsState(false, true, false);
        } else if (trackKey === 'rejected') {
            formTitle.innerText = 'إصدار كتاب عدم موافقة (رفض مسبّب)';
            formBadge.innerText = 'قرار عدم موافقة';
            blockElig.style.display = 'none';
            blockEquiv.style.display = 'none';
            blockRej.style.display = 'block';
            setInputsState(false, false, true);
        }

        renderTrackCandidates();
    }

    function setInputsState(enableElig, enableEquiv, enableRej) {
        const eligNo = document.getElementById('elig-no');
        const eligDate = document.getElementById('elig-date');
        if (eligNo) { eligNo.disabled = !enableElig; eligNo.required = enableElig; }
        if (eligDate) { eligDate.disabled = !enableElig; eligDate.required = enableElig; }

        const equivNo = document.getElementById('equiv-no');
        const equivDate = document.getElementById('equiv-date');
        const equivFile = document.getElementById('equiv-file');
        if (equivNo) { equivNo.disabled = !enableEquiv; if (enableEquiv) equivNo.name = 'decision_no'; else equivNo.removeAttribute('name'); }
        if (equivDate) { equivDate.disabled = !enableEquiv; if (enableEquiv) equivDate.name = 'decision_date'; else equivDate.removeAttribute('name'); }
        if (equivFile) { equivFile.disabled = !enableEquiv; if (enableEquiv) equivFile.name = 'decision_file'; else equivFile.removeAttribute('name'); }

        const rejNo = document.getElementById('rej-no');
        const rejDate = document.getElementById('rej-date');
        const rejReason = document.getElementById('rej-reason');
        const rejFile = document.getElementById('rej-file');
        if (rejNo) { rejNo.disabled = !enableRej; rejNo.required = enableRej; if (enableRej) rejNo.name = 'decision_no'; else rejNo.removeAttribute('name'); }
        if (rejDate) { rejDate.disabled = !enableRej; rejDate.required = enableRej; if (enableRej) rejDate.name = 'decision_date'; else rejDate.removeAttribute('name'); }
        if (rejReason) { rejReason.disabled = !enableRej; if (enableRej) rejReason.name = 'notes'; else rejReason.removeAttribute('name'); }
        if (rejFile) { rejFile.disabled = !enableRej; if (enableRej) rejFile.name = 'decision_file'; else rejFile.removeAttribute('name'); }
    }

    function renderTrackCandidates() {
        const select = document.getElementById('selected-candidate-id');
        const tbody = document.getElementById('pending-table-body');
        const heading = document.getElementById('table-heading');

        select.innerHTML = '';
        tbody.innerHTML = '';

        const filtered = applicationsData.filter(app => app.track === activeTrack);

        if (activeTrack === 'master-theo') heading.innerText = 'طلبات الماجستير النظري الجاهزة للإصدار';
        else if (activeTrack === 'master-app') heading.innerText = 'طلبات الماجستير التطبيقي الجاهزة للإصدار';
        else if (activeTrack === 'phd') heading.innerText = 'طلبات الدكتوراه الجاهزة للإصدار';
        else if (activeTrack === 'faculty') heading.innerText = 'طلبات السماح بالتدريس (الحكومية) الجاهزة';
        else if (activeTrack === 'rejected') heading.innerText = 'طلبات صدر بحقها عدم موافقة من اللجنة';

        if (filtered.length === 0) {
            select.innerHTML = '<option value="">-- لا توجد معاملات بانتظار هذا المسار --</option>';
            tbody.innerHTML = `<tr><td colspan="6" style="text-align: center; color: #94a3b8; padding: 36px;"><i class="fa-regular fa-folder-open fs-3 mb-2 d-block"></i> لا توجد معاملات بانتظار الإصدار في هذا المسار حالياً.</td></tr>`;
            document.getElementById('form-application-id').value = '';
            document.getElementById('target-uni-name').value = 'لا يوجد مرشح محدد';
            currentSelectedCandidate = null;
            updateGenerateDraftButton();
            return;
        }

        filtered.forEach((app) => {
            const opt = document.createElement('option');
            opt.value = app.id;
            opt.innerText = `${app.name} (${app.appNo} - ${app.degree})`;
            select.appendChild(opt);

            const tr = document.createElement('tr');
            tr.onclick = (e) => {
                if (e.target.tagName !== 'BUTTON' && !e.target.closest('button') && !e.target.closest('a')) {
                    selectCandidateFromRow(app.id, tr);
                }
            };

            const isRejected = (activeTrack === 'rejected');
            const statusBadge = isRejected
                ? `<span class="dec-status-pill">عدم موافقة</span>`
                : `<span class="dec-status-pill">جاهز للإصدار</span>`;

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            const safeAppId = parseInt(app.id, 10) || 0;

            tr.innerHTML = `
                <td style="font-family: ui-monospace, monospace; font-weight: 500; color: #334155; white-space: nowrap;">${esc(app.appNo)}</td>
                <td>
                    <div class="cand-info">
                        <strong>${esc(app.name)}</strong>
                        <span>${esc(app.natId)}</span>
                    </div>
                </td>
                <td>${esc(app.degree)}</td>
                <td style="font-weight: 500;">${esc(app.uni)}</td>
                <td>${statusBadge}</td>
                <td style="text-align: center;">
                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        <a href="/admin/reports/${safeAppId}/generate-decision" target="_blank" class="mohe-icon-btn" title="توليد / طباعة / Word مسودة القرار" aria-label="توليد مسودة Word">
                            <i class="fa-regular fa-file-word"></i>
                        </a>
                        <button type="button" class="mohe-icon-btn mohe-icon-navy" onclick="selectCandidateFromRow(${safeAppId}, this.closest('tr'))" title="تحديد ورصد القرار" aria-label="رصد القرار">
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });

        const preId = '{{ request("app_id") }}';
        let targetApp = filtered.find(a => a.id == preId) || filtered[0];
        const targetIndex = filtered.indexOf(targetApp);
        const targetRow = tbody.querySelectorAll('tr')[targetIndex >= 0 ? targetIndex : 0];

        selectCandidateFromRow(targetApp.id, targetRow);
    }

    function updateGenerateDraftButton() {
        const btn = document.getElementById('btn-generate-selected-draft');
        const labelEl = document.getElementById('btn-generate-selected-label');
        if (!btn || !labelEl) return;

        if (!currentSelectedCandidate) {
            btn.classList.add('d-none');
            btn.classList.remove('d-flex');
            return;
        }

        const decNoInput = activeTrack === 'rejected'
            ? document.getElementById('rej-no')
            : document.getElementById('equiv-no');
        const decNo = decNoInput ? decNoInput.value.trim() : '';
        const query = decNo ? `?decision_no=${encodeURIComponent(decNo)}` : '';

        btn.href = `/admin/reports/${currentSelectedCandidate.id}/generate-decision${query}`;
        labelEl.innerText = activeTrack === 'rejected'
            ? 'توليد / طباعة / Word كتاب عدم الموافقة'
            : 'توليد / طباعة / Word مسودة القرار';
        btn.classList.remove('d-none');
        btn.classList.add('d-flex');
    }

    function selectCandidateFromRow(candId, trElement) {
        document.querySelectorAll('#pending-table-body tr').forEach(r => r.classList.remove('selected'));
        if (trElement) trElement.classList.add('selected');

        document.getElementById('selected-candidate-id').value = candId;
        document.getElementById('form-application-id').value = candId;

        currentSelectedCandidate = applicationsData.find(a => a.id === candId);
        if (currentSelectedCandidate) {
            document.getElementById('target-uni-name').value = currentSelectedCandidate.uni;
            const eligNo = document.getElementById('elig-no');
            const eligDate = document.getElementById('elig-date');
            const rejReason = document.getElementById('rej-reason');
            if (eligNo) eligNo.value = currentSelectedCandidate.eligNo || '';
            if (eligDate) eligDate.value = currentSelectedCandidate.eligDate || '{{ date('Y-m-d') }}';
            if (rejReason) rejReason.value = currentSelectedCandidate.reason || '';
        }
        updateGenerateDraftButton();
    }

    function syncSelectedCandidate() {
        const candId = parseInt(document.getElementById('selected-candidate-id').value);
        if (candId) {
            const rows = document.querySelectorAll('#pending-table-body tr');
            const targetIndex = applicationsData.filter(a => a.track === activeTrack).findIndex(a => a.id === candId);
            const targetRow = targetIndex >= 0 ? rows[targetIndex] : null;
            selectCandidateFromRow(candId, targetRow);
        }
    }

    function filterPendingTable() {
        const query = document.getElementById('table-search').value.toLowerCase().trim();
        document.querySelectorAll('#pending-table-body tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none';
        });
    }

    function validateBeforeSubmit(e) {
        const appId = document.getElementById('form-application-id').value;
        if (!appId || !currentSelectedCandidate) {
            alert('يرجى اختيار مرشح أولاً لرصد واعتماد القرار له.');
            return false;
        }

        if (activeTrack === 'rejected') {
            const file = document.getElementById('rej-file');
            if (!file.files || file.files.length === 0) {
                alert('يرجى إرفاق نسخة كتاب عدم الموافقة الموقع (PDF أو صورة).');
                return false;
            }
        } else {
            const file = document.getElementById('equiv-file');
            if (!file.files || file.files.length === 0) {
                alert('يرجى إرفاق نسخة قرار التعادل أو السماح الموقع (PDF أو صورة).');
                return false;
            }
        }

        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        switchTrack(activeTrack, null);
        ['rej-no', 'equiv-no'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', updateGenerateDraftButton);
        });
    });
</script>
@endpush
@endsection

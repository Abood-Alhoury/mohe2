@extends('layouts.admin')

@section('title', 'الأرشيف المركزي وسجل القرارات الصادرة - مجلس التعليم العالي')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<style>
    .archive-page-wrapper {
        --bg-page: #f5f7fa;
        --surface-card: #ffffff;
        --border-subtle: #e2e8f0;
        --text-main: #0f172a;
        --text-muted: #64748b;
        --accent-gold: var(--heritage-gold, #b8964c);
        --secondary-navy: var(--mohe-primary, #18263d);
        font-family: 'Tajawal', 'IBM Plex Sans Arabic', sans-serif;
    }

    /* 1. شريط الأرشيف الرسمي الهادئ (أبيض نقي بطابع حكومي رسمي) */
    .hero-archive-card {
        background: #ffffff;
        border-radius: 10px;
        padding: 18px 24px;
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-right: 3px solid var(--mohe-primary);
        margin-bottom: 18px;
        flex-wrap: wrap;
        gap: 14px;
    }

    .hero-archive-text h2 {
        font-size: 1.2rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 4px;
        color: var(--mohe-primary);
    }

    .hero-archive-text p {
        color: #64748b;
        font-size: 0.86rem;
        font-weight: 400;
        margin-bottom: 0;
    }

    .hero-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--mohe-primary);
        color: #ffffff !important;
        font-weight: 500;
        font-size: 0.86rem;
        padding: 9px 18px;
        border-radius: 8px;
        border: 1px solid var(--mohe-primary);
        cursor: pointer;
        transition: all 0.16s ease;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .hero-cta-btn:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff !important;
    }

    /* 2. بطاقات المؤشرات (أحادية اللون وهادئة) */
    .archive-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .kpi-tile {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.16s ease;
        text-decoration: none !important;
        color: inherit;
        cursor: pointer;
    }

    .kpi-tile:hover {
        border-color: #cbd5e1;
        background: #fafbfc;
    }

    .kpi-tile.active {
        border-color: var(--mohe-primary);
        background: #f8fafc;
    }

    .kpi-tile-info span {
        display: block;
        font-size: 0.79rem;
        color: #64748b;
        font-weight: 400;
        margin-bottom: 3px;
    }

    .kpi-tile-info strong {
        font-size: 1.32rem;
        font-weight: 600;
        color: #0f172a;
        font-family: 'Plus Jakarta Sans', 'Tajawal', sans-serif;
    }

    .kpi-tile-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
    }

    .kpi-gold,
    .kpi-emerald,
    .kpi-sky,
    .kpi-indigo,
    .kpi-amber,
    .kpi-rose { background: #f8fafc; color: #475569; }

    /* 3. شريط البحث والتصفية وتبويبات المسارات */
    .archive-filter-slab {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 22px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
    }

    .filter-controls-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }

    .archive-search-box {
        position: relative;
        flex: 1;
        min-width: 260px;
    }

    .archive-search-box input {
        width: 100%;
        padding: 10px 42px 10px 14px;
        border: 1.5px solid var(--border-subtle);
        border-radius: 10px;
        font-size: 0.9rem;
        background: #f8fafc;
        outline: none;
        transition: all 0.2s;
        font-family: 'Tajawal', sans-serif;
    }

    .archive-search-box input:focus {
        border-color: var(--mohe-primary);
        background: #ffffff;
        box-shadow: 0 0 0 3px var(--mohe-tint-bg-strong);
    }

    .archive-search-box i {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }

    .archive-select {
        padding: 10px 14px;
        border: 1.5px solid var(--border-subtle);
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--text-main);
        background: #f8fafc;
        outline: none;
        cursor: pointer;
        font-family: 'Tajawal', sans-serif;
    }

    .archive-select:focus {
        border-color: var(--mohe-primary);
        background: #ffffff;
    }

    .btn-export-excel {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #f7f3ea;
        color: #6e531b;
        border: 1px solid #dfd1b1;
        padding: 9px 16px;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none !important;
        white-space: nowrap;
        min-height: 41px;
    }

    .btn-export-excel:hover {
        background: var(--heritage-gold);
        border-color: var(--heritage-gold);
        color: #ffffff;
    }

    .archive-track-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }

    .track-tab-btn {
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none !important;
        color: var(--text-muted);
        background: #f1f5f9;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .track-tab-btn:hover {
        background: var(--mohe-tint-bg-strong);
        color: var(--mohe-primary);
    }

    .track-tab-btn.active {
        background: var(--mohe-primary);
        color: #ffffff;
    }

    /* 4. جدول البيانات — مطابق تماماً لتصميم أرشيف الجامعات */
    .archive-table-card {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        overflow: hidden;
    }

    .archive-table-head {
        padding: 16px 22px;
        border-bottom: 1px solid var(--border-subtle);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #fafbfc;
    }

    .archive-table-head h3 {
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .archive-table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .archive-table {
        width: 100%;
        border-collapse: collapse;
        text-align: right;
    }

    .archive-table th {
        background: #f8fafc;
        color: #64748b;
        font-size: 0.8rem;
        font-weight: 500;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .archive-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        vertical-align: middle;
        color: #334155;
    }

    .archive-table tr:hover td {
        background: #fafbfc;
    }

    .app-no-badge {
        font-family: ui-monospace, 'Cascadia Mono', monospace;
        font-weight: 500;
        font-size: 0.82rem;
        color: #1e293b;
        background: #f8fafc;
        padding: 4px 9px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        display: inline-block;
        white-space: nowrap;
        letter-spacing: 0.2px;
    }

    .cand-name {
        font-weight: 500;
        color: #0f172a;
        display: block;
        font-size: 0.9rem;
        white-space: nowrap;
    }

    .cand-natid {
        font-family: ui-monospace, 'Cascadia Mono', monospace;
        font-size: 0.77rem;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
        white-space: nowrap;
    }

    .pill-degree {
        font-size: 0.79rem;
        font-weight: 500;
        padding: 4px 9px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #e2e8f0;
    }

    .pill-phd,
    .pill-theo,
    .pill-app,
    .pill-fac { background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; }

    .status-text-clean {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.82rem;
        font-weight: 500;
        color: #334155;
        white-space: nowrap;
    }

    .status-dot-issued {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--mohe-primary, #094239);
        flex-shrink: 0;
    }

    .status-dot-rejected {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #881337;
        flex-shrink: 0;
    }

    .decision-info-box {
        display: flex;
        flex-direction: column;
        gap: 2px;
        white-space: nowrap;
    }

    .decision-no {
        font-weight: 500;
        color: #0f172a;
        font-size: 0.84rem;
    }

    .decision-date {
        font-size: 0.75rem;
        color: #64748b;
    }

    /* أزرار الإجراءات (أيقونات موحدة وهادئة) */
    .action-btns-cluster {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
    }

    .btn-act-icon {
        width: 34px;
        height: 34px;
        border-radius: 7px;
        border: 1px solid #d5dde6;
        background: #ffffff;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        transition: all 0.15s ease;
        text-decoration: none !important;
        cursor: pointer;
    }

    .btn-act-icon-danger {
        color: #991b1b;
        border-color: #e5e7eb;
    }

    .btn-act-icon-danger:hover {
        background: #fef2f2;
        border-color: #fecaca;
        color: #7f1d1d;
    }

    .btn-act-icon:hover {
        background: var(--mohe-primary);
        color: #ffffff !important;
        border-color: var(--mohe-primary);
    }

    .btn-act-icon-primary {
        background: #f8fafc;
        color: var(--mohe-primary);
        border-color: #cbd5e1;
    }
</style>
@endpush

@section('content')
<div class="archive-page-wrapper" dir="rtl">

    <!-- 1. HERO BANNER (مطابق لتصميم الأرشيف في بوابة الجامعات) -->
    <section class="hero-archive-card">
        <div class="hero-archive-text">
            <h2>
                <i class="fa-solid fa-box-archive" style="color: var(--mohe-primary); opacity: 0.85;"></i>
                الأرشيف المركزي وسجل القرارات الصادرة
            </h2>
            <p>
                مستودع القرارات الأكاديمية الصادرة والمعتمدة رسمياً في مجلس التعليم العالي. يتيح البحث الفوري واستعراض القرارات وتنزيل الإضبارة المدمجة كاملة (Bundle PDF).
            </p>
        </div>
        <div>
            <a href="{{ route('admin.decisions.index') }}" class="hero-cta-btn">
                <i class="fa-solid fa-stamp"></i>
                إصدار وإرفاق القرارات
            </a>
        </div>
    </section>

    <!-- 2. KPI CARDS (مطابقة تماماً لبطاقات بوابة الجامعات) -->
    <section class="archive-kpi-grid">
        <div class="kpi-tile active" data-kpi-track="all" onclick="filterByTrack('all', this)">
            <div class="kpi-tile-info">
                <span>إجمالي القرارات</span>
                <strong id="stat-all">{{ $kpi['all'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-gold"><i class="fa-solid fa-stamp"></i></div>
        </div>

        <div class="kpi-tile" data-kpi-track="phd" onclick="filterByTrack('phd', this)">
            <div class="kpi-tile-info">
                <span>الدكتوراه</span>
                <strong id="stat-phd">{{ $kpi['phd'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-rose"><i class="fa-solid fa-graduation-cap"></i></div>
        </div>

        <div class="kpi-tile" data-kpi-track="master-theo" onclick="filterByTrack('master-theo', this)">
            <div class="kpi-tile-info">
                <span>الماجستير النظري</span>
                <strong id="stat-mtheo">{{ $kpi['master_theo'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-sky"><i class="fa-solid fa-book-bookmark"></i></div>
        </div>

        <div class="kpi-tile" data-kpi-track="master-app" onclick="filterByTrack('master-app', this)">
            <div class="kpi-tile-info">
                <span>الماجستير التطبيقي</span>
                <strong id="stat-mapp">{{ $kpi['master_app'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-emerald"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        </div>

        <div class="kpi-tile" data-kpi-track="faculty" onclick="filterByTrack('faculty', this)">
            <div class="kpi-tile-info">
                <span>سماح التدريس</span>
                <strong id="stat-fac">{{ $kpi['faculty'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-amber"><i class="fa-solid fa-chalkboard-user"></i></div>
        </div>

        <div class="kpi-tile" data-kpi-track="rejected" onclick="filterByTrack('rejected', this)">
            <div class="kpi-tile-info">
                <span>عدم الموافقة</span>
                <strong id="stat-rej">{{ $kpi['rejected'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-indigo"><i class="fa-solid fa-circle-xmark"></i></div>
        </div>
    </section>

    <!-- 3. SEARCH & FILTER SLAB -->
    <section class="archive-filter-slab">
        <div class="filter-controls-row">
            <div class="archive-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="live-search" autocomplete="off" placeholder="ابحث برقم المعاملة، اسم المرشح، الرقم الوطني، رقم القرار، أو الجامعة..." oninput="performSearch()">
            </div>

            <select id="filter-uni" class="archive-select" onchange="performSearch()">
                <option value="">جميع الجامعات (الحكومية والخاصة)</option>
                @foreach($universitiesGrouped as $groupLabel => $groupUnis)
                    @if($groupUnis->isNotEmpty())
                        <optgroup label="{{ $groupLabel }}">
                            @foreach($groupUnis as $u)
                                @php $uName = $u->official_label ?? $u->name; @endphp
                                <option value="{{ $uName }}">{{ $uName }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                @endforeach
                @if(isset($extraArchiveUnis) && $extraArchiveUnis->isNotEmpty())
                    <optgroup label="جامعات أخرى مضافة">
                        @foreach($extraArchiveUnis as $extraName)
                            <option value="{{ $extraName }}">{{ $extraName }}</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>

            <select id="filter-year" class="archive-select" onchange="syncAdminExportYearLabel(); performSearch();">
                <option value="">جميع السنوات</option>
                @foreach($years as $yr)
                    <option value="{{ $yr }}">عام {{ $yr }}</option>
                @endforeach
            </select>

            <button type="button" onclick="exportData()" class="btn-export-excel" id="adminArchiveExportBtn" title="تصدير نتائج الأرشيف الحالية إلى Excel">
                <i class="fa-solid fa-file-excel"></i>
                <span id="adminExportBtnText">تصدير Excel</span>
            </button>

            <button type="button" id="adminArchiveResetBtn" onclick="resetArchiveFilters()" class="btn btn-outline-secondary px-3 d-none" style="border-radius: 10px; font-size: 0.88rem; min-height: 41px; display: inline-flex; align-items: center;" title="إعادة تعيين الفلاتر">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>

        <!-- Track Tabs -->
        <div class="archive-track-tabs">
            <button type="button" class="track-tab-btn active" data-tab-track="all" onclick="filterByTrack('all', this)">
                <i class="fa-solid fa-list-check"></i> الكل
            </button>
            <button type="button" class="track-tab-btn" data-tab-track="phd" onclick="filterByTrack('phd', this)">
                <i class="fa-solid fa-graduation-cap"></i> الدكتوراه
            </button>
            <button type="button" class="track-tab-btn" data-tab-track="master-theo" onclick="filterByTrack('master-theo', this)">
                <i class="fa-solid fa-book-bookmark"></i> الماجستير النظري
            </button>
            <button type="button" class="track-tab-btn" data-tab-track="master-app" onclick="filterByTrack('master-app', this)">
                <i class="fa-solid fa-screwdriver-wrench"></i> الماجستير التطبيقي
            </button>
            <button type="button" class="track-tab-btn" data-tab-track="faculty" onclick="filterByTrack('faculty', this)">
                <i class="fa-solid fa-chalkboard-user"></i> سماح التدريس
            </button>
            <button type="button" class="track-tab-btn" data-tab-track="rejected" onclick="filterByTrack('rejected', this)">
                <i class="fa-solid fa-triangle-exclamation"></i> عدم الموافقة
            </button>
        </div>
    </section>

    <!-- 4. DATA TABLE -->
    <section class="archive-table-card">
        <div class="archive-table-head">
            <h3 style="font-weight: 500; font-size: 0.98rem;">
                <i class="fa-regular fa-folder-closed" style="color: #64748b;"></i>
                سجل القرارات الأكاديمية المؤرشفة
            </h3>
            <span class="text-muted fs-8" style="font-weight: 500;">عرض <span id="displayed-count">{{ $archiveItems->count() }}</span> معاملة</span>
        </div>

        <div class="archive-table-responsive">
            <table class="archive-table" id="archive-table">
                <thead>
                    <tr>
                        <th>رقم المعاملة</th>
                        <th>المرشح والرقم الوطني</th>
                        <th>المسار الأكاديمي</th>
                        <th>الجامعة والكلية</th>
                        <th>بيانات القرار الرسمي</th>
                        <th>الحالة</th>
                        <th style="text-align: center;">القرارات والإضبارة</th>
                    </tr>
                </thead>
                <tbody id="table-body">
                    @forelse($archiveItems as $item)
                        @php
                            $app = $item['app'];
                            $cand = $item['candidate'];
                            $dec = $item['decision'];
                            $track = $item['track'];
                            $candName = $cand->full_name ?? 'مرشح غير محدد';
                            $natId = $cand->national_id ?? $cand->id_number ?? '—';
                        @endphp
                        <tr data-track="{{ $track }}" data-year="{{ $item['year'] }}" data-uni="{{ $item['uniName'] }}">
                            <td style="white-space: nowrap;">
                                <span class="app-no-badge">{{ $app->application_no ?? ('#' . $app->id) }}</span>
                            </td>
                            <td style="white-space: nowrap;">
                                <span class="cand-name">{{ $candName }}</span>
                                <span class="cand-natid">
                                    <i class="fa-regular fa-id-card" style="color: #94a3b8;"></i>
                                    {{ $natId }}
                                </span>
                            </td>
                            <td style="white-space: nowrap;">
                                @if($track === 'phd')
                                    <span class="pill-degree"><i class="fa-solid fa-graduation-cap" style="color: #64748b;"></i> {{ $app->request_type ?? 'دكتوراه' }}</span>
                                @elseif($track === 'master-theo')
                                    <span class="pill-degree"><i class="fa-solid fa-book-open" style="color: #64748b;"></i> {{ $app->request_type ?? 'ماجستير نظري' }}</span>
                                @elseif($track === 'master-app')
                                    <span class="pill-degree"><i class="fa-solid fa-screwdriver-wrench" style="color: #64748b;"></i> {{ $app->request_type ?? 'ماجستير تطبيقي' }}</span>
                                @elseif($track === 'faculty')
                                    <span class="pill-degree"><i class="fa-solid fa-chalkboard-user" style="color: #64748b;"></i> {{ $app->request_type ?? 'سماح التدريس' }}</span>
                                @else
                                    <span class="pill-degree"><i class="fa-regular fa-file-lines" style="color: #64748b;"></i> {{ $app->request_type ?? 'تعادل' }}</span>
                                @endif
                                @if(method_exists($app, 'isTransfer') && $app->isTransfer())
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                                        <i class="fa-solid fa-right-left me-1" style="font-size: 0.65rem;"></i>
                                        منقول من: {{ $app->parentApplication?->workUniversity?->name ?? 'جامعة سابقة' }}
                                    </div>
                                @elseif(method_exists($app, 'isUpgradeWithTransfer') && $app->isUpgradeWithTransfer())
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                                        <i class="fa-solid fa-right-left me-1" style="font-size: 0.65rem;"></i>
                                        ترقية ونقل من: {{ $app->parentApplication?->workUniversity?->name ?? 'جامعة سابقة' }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 500; color: #1e293b;">{{ $item['uniName'] }}</div>
                                @if($app->work_faculty)
                                    <div style="font-size: 0.77rem; color: #64748b;">{{ $app->work_faculty }}{{ $app->work_department ? (' — ' . $app->work_department) : '' }}</div>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                @if($dec)
                                    <div class="decision-info-box">
                                        <span class="decision-no">
                                            <i class="fa-solid fa-stamp me-1" style="color: #64748b; font-size: 0.76rem;"></i>
                                            {{ $dec->decision_no ?: ('قرار #' . ($app->application_no ?? $app->id)) }}
                                        </span>
                                        <span class="decision-date">
                                            {{ $item['dateFormatted'] }}
                                        </span>
                                        @if(($track === 'phd' || $track === 'master-theo') && ($dec->eligibility_decision_no || $dec->eligibility_decision_date))
                                            <span class="decision-date" style="color: #475569; margin-top: 2px;">
                                                أهلية: {{ $dec->eligibility_decision_no ?: '—' }}
                                                @if($dec->eligibility_decision_date)
                                                    ({{ \Carbon\Carbon::parse($dec->eligibility_decision_date)->format('d/m/Y') }})
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted fs-8">صادر أصولاً ({{ $item['dateFormatted'] }})</span>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                @if($item['isRejected'])
                                    <span class="status-text-clean">
                                        <span class="status-dot-rejected"></span>
                                        <span>مرفوض</span>
                                    </span>
                                @else
                                    <span class="status-text-clean">
                                        <span class="status-dot-issued"></span>
                                        <span>تم الصدور</span>
                                    </span>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <div class="action-btns-cluster">
                                    @if($dec && $dec->file_path)
                                        <a href="{{ route('admin.decisions.view-file', ['id' => $dec->id, 'type' => 'equivalence']) }}" target="_blank" class="btn-act-icon btn-act-icon-primary" title="{{ $item['isRejected'] ? 'تحميل واستعراض كتاب عدم الموافقة (PDF)' : 'تحميل واستعراض القرار الرسمي الصادر (PDF)' }}" aria-label="{{ $item['isRejected'] ? 'كتاب عدم الموافقة' : 'القرار الرسمي' }}">
                                            <i class="fa-solid fa-stamp"></i>
                                        </a>
                                    @endif

                                    <a href="{{ route('admin.reports.download_consolidated_pdf', $app->id) }}" target="_blank" class="btn-act-icon btn-act-icon-primary" title="تحميل الإضبارة والمرفقات كاملة كملف مدمج (Bundle PDF)" aria-label="الإضبارة المدمجة">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>

                                    <a href="{{ route('admin.reports.show', $app->id) }}" target="_blank" class="btn-act-icon" title="معاينة مذكرة العرض" aria-label="مذكرة العرض">
                                        <i class="fa-regular fa-file-lines"></i>
                                    </a>

                                    <a href="{{ route('admin.messages.index', ['application_id' => $app->id]) }}" class="btn-act-icon" title="سجل المراسلات التاريخي (للاطلاع فقط)" aria-label="المراسلات">
                                        <i class="fa-regular fa-comment-dots"></i>
                                    </a>

                                    <form action="{{ route('admin.applications.destroy', $app->id) }}"
                                          method="POST"
                                          class="d-inline m-0"
                                          onsubmit="return confirm('تحذير: هذه المعاملة مؤرشفة رسمياً. هل أنت متأكد من الحذف النهائي للمعاملة رقم ({{ $app->application_no ?? '#' . $app->id }}) للمرشح ({{ addslashes(optional($app->candidate)->full_name ?? 'المرشح') }}) من النظام والأرشيف بالكامل؟\nسيتمكن المرشح بعد الحذف من التقديم مجدداً كأنه أول مرة ومن أي جامعة.');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_to" value="archive">
                                        <button type="submit" class="btn-act-icon btn-act-icon-danger" title="حذف المعاملة نهائياً من النظام والأرشيف" aria-label="حذف المعاملة نهائياً">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="archive-empty-row">
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-1 opacity-50 mb-3 d-block" style="color: var(--accent-gold);"></i>
                                <h6 class="fw-bold text-dark mb-1">لا توجد معاملات مؤرشفة مطابقة</h6>
                                <p class="fs-8 text-muted mb-0">لم يتم العثور على قرارات أو معاملات صادرة مطابقة للبحث أو التصفية الحالية.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>

@push('scripts')
<script>
    let currentTrack = 'all';

    function syncAdminExportYearLabel() {
        const yearEl = document.getElementById('filter-year');
        const labelEl = document.getElementById('adminExportBtnText');
        if (!yearEl || !labelEl) return;
        const val = (yearEl.value || '').trim();
        labelEl.textContent = val ? `تصدير Excel (${val})` : 'تصدير Excel';
    }

    function filterByTrack(track, element) {
        currentTrack = track;

        document.querySelectorAll('.track-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-tab-track') === track);
        });
        document.querySelectorAll('.kpi-tile').forEach(tile => {
            tile.classList.toggle('active', tile.getAttribute('data-kpi-track') === track);
        });

        performSearch();
    }

    function resetArchiveFilters() {
        const searchEl = document.getElementById('live-search');
        const yearEl = document.getElementById('filter-year');
        const uniEl = document.getElementById('filter-uni');
        if (searchEl) searchEl.value = '';
        if (yearEl) yearEl.value = '';
        if (uniEl) uniEl.value = '';
        syncAdminExportYearLabel();
        filterByTrack('all');
    }

    function performSearch() {
        const query = (document.getElementById('live-search')?.value || '').toLowerCase().trim();
        const year = document.getElementById('filter-year')?.value || '';
        const uni = document.getElementById('filter-uni')?.value || '';
        const resetBtn = document.getElementById('adminArchiveResetBtn');

        if (resetBtn) {
            const hasFilter = Boolean(query || year || uni || currentTrack !== 'all');
            resetBtn.classList.toggle('d-none', !hasFilter);
        }

        const rows = document.querySelectorAll('#table-body tr:not(.archive-empty-row):not(.archive-dynamic-empty)');
        let visibleCount = 0;

        rows.forEach(row => {
            const track = row.getAttribute('data-track');
            const rowYear = row.getAttribute('data-year');
            const rowUni = row.getAttribute('data-uni') || '';
            const text = row.innerText.toLowerCase();

            const matchTrack = (currentTrack === 'all' || track === currentTrack);
            const matchYear = (year === '' || rowYear === year);
            const matchUni = (uni === '' || rowUni.includes(uni));
            const matchQuery = (query === '' || text.includes(query));

            if (matchTrack && matchYear && matchUni && matchQuery) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const tbody = document.getElementById('table-body');
        let dynEmpty = tbody?.querySelector('.archive-dynamic-empty');
        if (rows.length > 0 && visibleCount === 0) {
            if (!dynEmpty && tbody) {
                dynEmpty = document.createElement('tr');
                dynEmpty.className = 'archive-dynamic-empty';
                dynEmpty.innerHTML = `
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-folder-open fs-1 opacity-50 mb-3 d-block" style="color: var(--accent-gold);"></i>
                        <h6 class="fw-bold text-dark mb-1">لا توجد معاملات مؤرشفة مطابقة</h6>
                        <p class="fs-8 text-muted mb-0">لم يتم العثور على قرارات أو معاملات صادرة مطابقة للبحث أو التصفية الحالية.</p>
                    </td>`;
                tbody.appendChild(dynEmpty);
            }
        } else if (dynEmpty) {
            dynEmpty.remove();
        }

        const counterEl = document.getElementById('displayed-count');
        if (counterEl) counterEl.innerText = visibleCount;
    }

    function exportData() {
        const rows = document.querySelectorAll('#table-body tr:not(.archive-empty-row):not(.archive-dynamic-empty)');
        let tableRowsHtml = '';
        let exportedCount = 0;

        rows.forEach(row => {
            if (row.style.display !== 'none') {
                const cols = row.querySelectorAll('td');
                if (cols.length >= 6) {
                    const appNo = cols[0].innerText.trim();
                    const candName = cols[1].querySelector('.cand-name')?.innerText.trim() || '';
                    const natId = cols[1].querySelector('.cand-natid')?.innerText.trim() || '';
                    const track = cols[2].innerText.trim();
                    const uni = cols[3].innerText.trim().replace(/[\r\n]+/g, ' - ');
                    const decInfo = cols[4].innerText.trim().replace(/[\r\n]+/g, ' - ');
                    const status = cols[5].innerText.trim();

                    tableRowsHtml += `
                    <tr>
                        <td style="mso-number-format:'\\@'; text-align:center;">${appNo}</td>
                        <td style="font-weight:bold;">${candName}</td>
                        <td style="mso-number-format:'\\@'; text-align:center;">${natId}</td>
                        <td>${track}</td>
                        <td>${uni}</td>
                        <td style="mso-number-format:'\\@';">${decInfo}</td>
                        <td style="text-align:center;">${status}</td>
                    </tr>`;
                    exportedCount++;
                }
            }
        });

        if (exportedCount === 0) {
            alert('لا توجد بيانات مطابقة للفلترة الحالية لتصديرها.');
            return;
        }

        const themeAccent = getComputedStyle(document.documentElement).getPropertyValue('--mohe-primary').trim() || '#18263d';
        const themeGold = getComputedStyle(document.documentElement).getPropertyValue('--heritage-gold').trim() || '#b8964c';
        const excelXml = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' +
        '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">' +
        '<!--[if gte mso 9]><xml>' +
        '<x' + ':ExcelWorkbook><x' + ':ExcelWorksheets><x' + ':ExcelWorksheet>' +
        '<x' + ':Name>الأرشيف المركزي</x' + ':Name>' +
        '<x' + ':WorksheetOptions><x' + ':DisplayRightToLeft/></x' + ':WorksheetOptions>' +
        '</x' + ':ExcelWorksheet></x' + ':ExcelWorksheets></x' + ':ExcelWorkbook>' +
        '</xml><![endif]-->' +
        '<style>' +
        'body { font-family: "Segoe UI", Tahoma, Arial, sans-serif; direction: rtl; text-align: right; }' +
        'table { border-collapse: collapse; direction: rtl; width: 100%; }' +
        'th { background-color: ' + themeAccent + '; color: #ffffff; font-weight: bold; border: 1px solid ' + themeGold + '; padding: 10px 14px; font-size: 13px; text-align: right; }' +
        'td { border: 1px solid #cbd5e1; padding: 8px 12px; font-size: 12px; vertical-align: middle; text-align: right; }' +
        'tr:nth-child(even) { background-color: #f8fafc; }' +
        '</style></head>' +
        '<body dir="rtl">' +
        '<h3 style="color:' + themeAccent + '; margin-bottom: 4px;">الجمهورية العربية السورية - مجلس التعليم العالي</h3>' +
        '<h4 style="color:' + themeGold + '; margin-top: 0; margin-bottom: 8px;">الأرشيف المركزي وسجل القرارات الأكاديمية الصادرة والمعتمدة</h4>' +
        '<p style="color:#64748b; font-size:12px; margin-bottom: 14px;">تاريخ استخراج الكشف: ' + new Date().toLocaleDateString('ar-SY') + ' | إجمالي السجلات: ' + exportedCount + '</p>' +
        '<table border="1"><thead><tr>' +
        '<th style="text-align:center;">رقم المعاملة</th><th>اسم المرشح</th><th style="text-align:center;">الرقم الوطني</th>' +
        '<th>المسار الأكاديمي</th><th>الجامعة والكلية</th><th>بيانات القرار الرسمي</th><th style="text-align:center;">الحالة</th>' +
        '</tr></thead><tbody>' +
        tableRowsHtml +
        '</tbody></table></body></html>';

        const blob = new Blob(['\uFEFF' + excelXml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', `كشف_القرارات_والأرشيف_المركزي_${new Date().toISOString().slice(0, 10)}.xls`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    document.addEventListener('DOMContentLoaded', function() {
        syncAdminExportYearLabel();
        const params = new URLSearchParams(window.location.search);
        const initialTrack = params.get('track');
        if (initialTrack) {
            filterByTrack(initialTrack);
        }
    });
</script>
@endpush
@endsection

@extends('layouts.university')

@section('title', 'أرشيف القرارات والمعاملات الصادرة - بوابة الجامعات')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<style>
    .archive-page-wrapper {
        --bg-page: #f5f7fa;
        --surface-card: #ffffff;
        --border-subtle: #e2e8f0;
        --text-main: #0f172a;
        --text-muted: #64748b;
        font-family: 'Tajawal', sans-serif;
    }

    /* شريط الأرشيف الرسمي بتدرج شفاف فاتح */
    .hero-archive-card {
        background: var(--mohe-banner-bg);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-radius: 14px;
        padding: 22px 28px;
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 27, 45, 0.04);
        border: 1px solid var(--mohe-tint-border);
        border-top: 3px solid var(--heritage-gold);
        margin-bottom: 22px;
        flex-wrap: wrap;
        gap: 14px;
    }

    .hero-archive-text h2 {
        font-size: 1.4rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 6px;
        color: var(--mohe-primary);
    }

    .hero-archive-text p {
        color: #475569;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .hero-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: var(--mohe-primary);
        color: #ffffff !important;
        font-weight: 700;
        font-size: 0.9rem;
        padding: 10px 20px;
        border-radius: 10px;
        border: 1px solid var(--mohe-primary);
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none !important;
        white-space: nowrap;
    }

    .hero-cta-btn:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff !important;
    }

    /* 2. KPI CARDS */
    .archive-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .kpi-tile {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.2s ease;
        text-decoration: none !important;
        color: inherit;
    }

    .kpi-tile:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.04);
        border-color: var(--accent-gold);
    }

    .kpi-tile.active {
        border-color: var(--accent-gold);
        background: #fffdf7;
        box-shadow: 0 4px 15px rgba(197, 155, 39, 0.12);
    }

    .kpi-tile-info span {
        display: block;
        font-size: 0.8rem;
        color: var(--text-muted);
        font-weight: 600;
        margin-bottom: 4px;
    }

    .kpi-tile-info strong {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--secondary-navy);
        font-family: 'Plus Jakarta Sans', 'Tajawal', sans-serif;
    }

    .kpi-tile-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }

    .kpi-gold { background: #f7f3ea; color: #6e531b; }
    .kpi-emerald,
    .kpi-sky,
    .kpi-indigo { background: var(--mohe-tint-bg); color: var(--mohe-primary); }
    .kpi-amber { background: #f1f5f9; color: #475569; }
    .kpi-rose { background: #fef2f2; color: #991b1b; }

    /* 3. FILTER SLAB */
    .archive-filter-slab {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 22px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.02);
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

    /* 4. DATA TABLE CARD */
    .archive-table-card {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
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
        color: var(--text-muted);
        font-size: 0.82rem;
        font-weight: 700;
        padding: 13px 18px;
        border-bottom: 1.5px solid var(--border-subtle);
        white-space: nowrap;
    }

    .archive-table td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.88rem;
        vertical-align: middle;
    }

    .archive-table tr:hover td {
        background: var(--mohe-tint-bg);
    }

    .app-no-badge {
        font-family: monospace;
        font-weight: 800;
        color: #334155;
        background: #f1f5f9;
        padding: 4px 8px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        display: inline-block;
    }

    .cand-name {
        font-weight: 800;
        color: var(--mohe-primary);
        display: block;
        font-size: 0.92rem;
    }

    .cand-natid {
        font-family: monospace;
        font-size: 0.76rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
    }

    .pill-degree {
        font-size: 0.8rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .pill-phd { background: var(--mohe-tint-bg-strong); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border); }
    .pill-theo { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .pill-app { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }
    .pill-fac { background: #f7f3ea; color: #6e531b; border: 1px solid #dfd1b1; }

    .status-badge-issued {
        background: var(--mohe-tint-bg-strong);
        color: var(--mohe-primary);
        border: 1px solid var(--mohe-tint-border);
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 800;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .status-badge-rejected {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 800;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .decision-info-box {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .decision-no {
        font-weight: 800;
        color: var(--mohe-primary);
        font-size: 0.85rem;
    }

    .decision-date {
        font-size: 0.76rem;
        color: #64748b;
    }

    /* ACTION BUTTONS */
    .action-btns-cluster {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .btn-act-gold {
        background: var(--heritage-gold);
        color: #ffffff !important;
        border: none;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none !important;
        box-shadow: 0 2px 8px rgba(184, 150, 76, 0.25);
        transition: all 0.2s;
        white-space: nowrap;
    }

    .btn-act-gold:hover {
        background: var(--heritage-gold-dark);
        transform: translateY(-1px);
    }

    .btn-act-bundle {
        background: var(--mohe-primary);
        color: #ffffff !important;
        border: none;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.14);
        transition: all 0.2s;
        white-space: nowrap;
    }

    .btn-act-bundle:hover {
        background: var(--mohe-primary-dark);
        transform: translateY(-1px);
    }

    .btn-act-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid var(--border-subtle);
        background: #ffffff;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        transition: all 0.2s;
        text-decoration: none !important;
    }

    .btn-act-icon:hover {
        background: var(--mohe-tint-bg);
        color: var(--mohe-primary);
        border-color: var(--mohe-tint-border);
    }
</style>
@endpush

@section('content')
<div class="archive-page-wrapper" dir="rtl">

    <!-- 1. HERO BENTO BANNER -->
    <section class="hero-archive-card">
        <div class="hero-archive-text">
            <h2>
                <i class="fa-solid fa-stamp" style="color: var(--accent-gold);"></i>
                أرشيف القرارات والمعاملات الصادرة
            </h2>
            <p>
                مستودع القرارات الأكاديمية الصادرة والمعتمدة رسمياً لجامعة ({{ $universityName }}). تتيح هذه البوابة تحميل القرارات الرسمية وتنزيل الإضبارة المدمجة كاملة (Bundle PDF).
            </p>
        </div>
        <div>
            <a href="{{ route('university.apply.options') }}" class="hero-cta-btn">
                <i class="fa-solid fa-plus"></i>
                تقديم معاملة تعادل جديدة
            </a>
        </div>
    </section>

    <!-- 2. KPI CARDS -->
    <section class="archive-kpi-grid">
        @php
            $kpiBaseParams = [
                'search' => $search,
                'year' => $yearFilter,
                'university_id' => $universityFilter ?: null,
            ];
        @endphp
        <a href="{{ route('university.archive', array_merge($kpiBaseParams, ['track' => 'all'])) }}" class="kpi-tile {{ (!request('track') || request('track') == 'all') ? 'active' : '' }}">
            <div class="kpi-tile-info">
                <span>إجمالي القرارات</span>
                <strong>{{ $kpi['total'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-gold"><i class="fa-solid fa-stamp"></i></div>
        </a>

        <a href="{{ route('university.archive', array_merge($kpiBaseParams, ['track' => 'phd'])) }}" class="kpi-tile {{ request('track') == 'phd' ? 'active' : '' }}">
            <div class="kpi-tile-info">
                <span>الدكتوراه</span>
                <strong>{{ $kpi['phd'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-rose"><i class="fa-solid fa-graduation-cap"></i></div>
        </a>

        <a href="{{ route('university.archive', array_merge($kpiBaseParams, ['track' => 'master-theo'])) }}" class="kpi-tile {{ request('track') == 'master-theo' ? 'active' : '' }}">
            <div class="kpi-tile-info">
                <span>الماجستير النظري</span>
                <strong>{{ $kpi['master_theo'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-sky"><i class="fa-solid fa-book-bookmark"></i></div>
        </a>

        <a href="{{ route('university.archive', array_merge($kpiBaseParams, ['track' => 'master-app'])) }}" class="kpi-tile {{ request('track') == 'master-app' ? 'active' : '' }}">
            <div class="kpi-tile-info">
                <span>الماجستير التطبيقي</span>
                <strong>{{ $kpi['master_app'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-emerald"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        </a>

        <a href="{{ route('university.archive', array_merge($kpiBaseParams, ['track' => 'faculty'])) }}" class="kpi-tile {{ request('track') == 'faculty' ? 'active' : '' }}">
            <div class="kpi-tile-info">
                <span>سماح التدريس</span>
                <strong>{{ $kpi['faculty'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-amber"><i class="fa-solid fa-chalkboard-user"></i></div>
        </a>

        <a href="{{ route('university.archive', array_merge($kpiBaseParams, ['track' => 'rejected'])) }}" class="kpi-tile {{ request('track') == 'rejected' ? 'active' : '' }}">
            <div class="kpi-tile-info">
                <span>عدم الموافقة</span>
                <strong>{{ $kpi['rejected'] }}</strong>
            </div>
            <div class="kpi-tile-icon kpi-indigo"><i class="fa-solid fa-circle-xmark"></i></div>
        </a>
    </section>

    <!-- 3. SEARCH & FILTER SLAB -->
    <section class="archive-filter-slab">
        <form method="GET" action="{{ route('university.archive') }}" id="uniArchiveFilterForm" data-server-search="true">
            <input type="hidden" name="track" id="uniArchiveTrackInput" value="{{ request('track', 'all') }}">
            
            <div class="filter-controls-row">
                <div class="archive-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" id="uniArchiveSearchInput" value="{{ $search }}" placeholder="ابحث برقم المعاملة، اسم المرشح، الرقم الوطني، أو رقم القرار...">
                </div>

                <select name="university_id" id="uniArchiveUniversitySelect" class="archive-select" onchange="this.form.submit()">
                    <option value="">جميع الجامعات (الحكومية والخاصة)</option>
                    @foreach($universitiesGrouped as $groupLabel => $groupUnis)
                        @if($groupUnis->isNotEmpty())
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($groupUnis as $u)
                                    <option value="{{ $u->id }}" {{ (int) request('university_id') === (int) $u->id ? 'selected' : '' }}>
                                        {{ $u->official_label ?? $u->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>

                <select name="year" id="uniArchiveYearSelect" class="archive-select" onchange="syncUniExportYearLabel(); this.form.submit()">
                    <option value="">جميع السنوات</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ (string) request('year') === (string) $y ? 'selected' : '' }}>عام {{ $y }}</option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-mohe-primary px-4 fw-bold" style="border-radius: 10px; font-size: 0.88rem; min-height: 41px;">
                    <i class="fa-solid fa-filter me-1"></i> تصفية
                </button>

                <button type="button" onclick="exportUniversityArchiveExcel()" class="btn-export-excel" id="uniArchiveExportBtn" title="تصدير نتائج الأرشيف الحالية إلى Excel">
                    <i class="fa-solid fa-file-excel"></i>
                    <span id="uniExportBtnText">{{ request('year') ? 'تصدير Excel (' . request('year') . ')' : 'تصدير Excel' }}</span>
                </button>

                @if($search || request('year') || request('university_id') || (request('track') && request('track') != 'all'))
                    <a href="{{ route('university.archive') }}" class="btn btn-outline-secondary px-3" style="border-radius: 10px; font-size: 0.88rem; min-height: 41px; display: inline-flex; align-items: center;" title="إعادة تعيين الفلاتر">
                        <i class="fa-solid fa-rotate-right"></i>
                    </a>
                @endif
            </div>

            <!-- Track Tabs -->
            <div class="archive-track-tabs">
                <a href="{{ route('university.archive', array_merge(request()->query(), ['track' => 'all'])) }}" class="track-tab-btn {{ (!request('track') || request('track') == 'all') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i> الكل
                </a>
                <a href="{{ route('university.archive', array_merge(request()->query(), ['track' => 'phd'])) }}" class="track-tab-btn {{ request('track') == 'phd' ? 'active' : '' }}">
                    <i class="fa-solid fa-graduation-cap"></i> الدكتوراه
                </a>
                <a href="{{ route('university.archive', array_merge(request()->query(), ['track' => 'master-theo'])) }}" class="track-tab-btn {{ request('track') == 'master-theo' ? 'active' : '' }}">
                    <i class="fa-solid fa-book-bookmark"></i> الماجستير النظري
                </a>
                <a href="{{ route('university.archive', array_merge(request()->query(), ['track' => 'master-app'])) }}" class="track-tab-btn {{ request('track') == 'master-app' ? 'active' : '' }}">
                    <i class="fa-solid fa-screwdriver-wrench"></i> الماجستير التطبيقي
                </a>
                <a href="{{ route('university.archive', array_merge(request()->query(), ['track' => 'faculty'])) }}" class="track-tab-btn {{ request('track') == 'faculty' ? 'active' : '' }}">
                    <i class="fa-solid fa-chalkboard-user"></i> سماح التدريس
                </a>
                <a href="{{ route('university.archive', array_merge(request()->query(), ['track' => 'rejected'])) }}" class="track-tab-btn {{ request('track') == 'rejected' ? 'active' : '' }}">
                    <i class="fa-solid fa-triangle-exclamation"></i> عدم الموافقة
                </a>
            </div>
        </form>
    </section>

    <!-- 4. DATA TABLE -->
    <section class="archive-table-card">
        <div class="archive-table-head">
            <h3>
                <i class="fa-solid fa-folder-closed" style="color: var(--accent-gold);"></i>
                سجل القرارات الأكاديمية المؤرشفة
            </h3>
            <span class="text-muted fs-8 fw-bold">عرض {{ $archivedApplications->total() }} معاملة</span>
        </div>

        <div class="archive-table-responsive">
            <table class="archive-table">
                <thead>
                    <tr>
                        <th>رقم المعاملة</th>
                        <th>المرشح والرقم الوطني</th>
                        <th>المسار الأكاديمي</th>
                        <th>الكلية والقسم</th>
                        <th>بيانات القرار الرسمي</th>
                        <th>الحالة</th>
                        <th style="text-align: center;">القرارات والإضبارة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($archivedApplications as $app)
                        @php
                            $reqType = (string)$app->request_type;
                            $reqTypeId = (int)$app->request_type_id;
                            $isDoc = $reqTypeId === 3 || $reqTypeId === 7 || str_contains($reqType, 'دكتور') || str_contains($reqType, 'دكتورة');
                            $isMasterTheo = $reqTypeId === 2 || $reqTypeId === 6 || (str_contains($reqType, 'ماجستير') && str_contains($reqType, 'نظري'));
                            $isMasterApp = $reqTypeId === 1 || $reqTypeId === 5 || (str_contains($reqType, 'ماجستير') && str_contains($reqType, 'تطبيقي'));
                            $isFac = $reqTypeId === 4 || str_contains($reqType, 'سماح') || str_contains($reqType, 'تدريس');
                            $isRejected = in_array($app->status, ['مرفوض', 9, '9', 10, '10']);
                            $decision = $app->latestDecision ?? $app->decisions->first();
                        @endphp
                        <tr>
                            <td>
                                <span class="app-no-badge">{{ $app->application_no ?? ('#' . $app->id) }}</span>
                            </td>
                            <td>
                                <span class="cand-name">{{ optional($app->candidate)->full_name ?? 'مرشح غير محدد' }}</span>
                                <span class="cand-natid">
                                    <i class="fa-regular fa-id-card text-muted"></i>
                                    {{ optional($app->candidate)->national_id ?? optional($app->candidate)->id_number ?? '—' }}
                                </span>
                            </td>
                            <td>
                                @if($isDoc)
                                    <span class="pill-degree pill-phd"><i class="fa-solid fa-graduation-cap"></i> {{ $app->request_type }}</span>
                                @elseif($isMasterTheo)
                                    <span class="pill-degree pill-theo"><i class="fa-solid fa-book-open"></i> {{ $app->request_type }}</span>
                                @elseif($isMasterApp)
                                    <span class="pill-degree pill-app"><i class="fa-solid fa-screwdriver-wrench"></i> {{ $app->request_type }}</span>
                                @elseif($isFac)
                                    <span class="pill-degree pill-fac"><i class="fa-solid fa-chalkboard-user"></i> {{ $app->request_type }}</span>
                                @else
                                    <span class="pill-degree pill-theo"><i class="fa-solid fa-file-lines"></i> {{ $app->request_type ?? 'تعادل' }}</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #1e293b;">{{ $app->work_faculty ?? 'غير محدد' }}</div>
                                <div style="font-size: 0.78rem; color: #64748b;">{{ $app->work_department ?? '' }}</div>
                            </td>
                            <td>
                                @if($decision)
                                    <div class="decision-info-box">
                                        <span class="decision-no">
                                            <i class="fa-solid fa-stamp text-warning me-1"></i>
                                            {{ $decision->decision_no ?? ('قرار #' . $app->application_no) }}
                                        </span>
                                        <span class="decision-date">
                                            {{ $decision->decision_date ? \Carbon\Carbon::parse($decision->decision_date)->format('d/m/Y') : ($app->updated_at ? $app->updated_at->format('d/m/Y') : '—') }}
                                        </span>
                                        @if(($isDoc || $isMasterTheo) && ($decision->eligibility_decision_no || $decision->eligibility_decision_date))
                                            <span class="decision-date" style="color: var(--mohe-primary); font-weight: 700; margin-top: 2px;">
                                                <i class="fa-solid fa-certificate me-1"></i>
                                                أهلية رقم: {{ $decision->eligibility_decision_no ?: '—' }}
                                                @if($decision->eligibility_decision_date)
                                                    ({{ \Carbon\Carbon::parse($decision->eligibility_decision_date)->format('d/m/Y') }})
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted fs-8">صادر أصولاً</span>
                                @endif
                            </td>
                            <td>
                                @if($isRejected)
                                    <span class="status-badge-rejected">
                                        <i class="fa-solid fa-circle-xmark"></i> مرفوض
                                    </span>
                                @else
                                    <span class="status-badge-issued">
                                        <i class="fa-solid fa-circle-check"></i> معتمدة (تم الصدور)
                                    </span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <div class="action-btns-cluster">
                                    {{-- 1. Download / View Official Decision PDF --}}
                                    <a href="{{ route('university.applications.view_decision_pdf', $app->id) }}" target="_blank" class="btn-act-gold" title="تحميل واستعراض القرار الرسمي الصادر">
                                        <i class="fa-solid fa-stamp"></i> القرار الرسمي
                                    </a>

                                    {{-- 2. Download Full Merged Package (Bundle PDF) --}}
                                    <a href="{{ route('university.applications.download_consolidated_pdf', $app->id) }}" target="_blank" class="btn-act-bundle" title="تحميل الإضبارة والمرفقات كاملة كملف مدمج (Bundle PDF)">
                                        <i class="fa-solid fa-file-zipper"></i> الإضبارة المدمجة
                                    </a>

                                    {{-- 3. View Mozhakkara --}}
                                    <a href="{{ route('university.applications.mozhakkara', $app->id) }}" target="_blank" class="btn-act-icon" title="معاينة مذكرة العرض">
                                        <i class="fa-solid fa-file-lines text-secondary"></i>
                                    </a>

                                    {{-- 4. Audit Trail Messages (Read-Only) --}}
                                    <a href="{{ route('university.messages', ['application_id' => $app->id]) }}" class="btn-act-icon" title="سجل المراسلات التاريخي (للاطلاع فقط)">
                                        <i class="fa-solid fa-comment-dots text-muted"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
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

        @if($archivedApplications->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $archivedApplications->links() }}
            </div>
        @endif
    </section>

</div>

@push('scripts')
<script>
    function syncUniExportYearLabel() {
        const yearEl = document.getElementById('uniArchiveYearSelect');
        const labelEl = document.getElementById('uniExportBtnText');
        if (!yearEl || !labelEl) return;
        const val = (yearEl.value || '').trim();
        labelEl.textContent = val ? `تصدير Excel (${val})` : 'تصدير Excel';
    }

    function exportUniversityArchiveExcel() {
        const params = new URLSearchParams();
        const trackVal = (document.getElementById('uniArchiveTrackInput')?.value || 'all').trim();
        const searchVal = (document.getElementById('uniArchiveSearchInput')?.value || '').trim();
        const uniVal = (document.getElementById('uniArchiveUniversitySelect')?.value || '').trim();
        const yearVal = (document.getElementById('uniArchiveYearSelect')?.value || '').trim();

        if (trackVal && trackVal !== 'all') params.set('track', trackVal);
        if (searchVal) params.set('search', searchVal);
        if (uniVal) params.set('university_id', uniVal);
        if (yearVal) params.set('year', yearVal);

        const baseUrl = "{{ route('university.archive.export_excel') }}";
        const query = params.toString();
        window.location.href = query ? `${baseUrl}?${query}` : baseUrl;
    }

    document.addEventListener('DOMContentLoaded', syncUniExportYearLabel);
</script>
@endpush
@endsection

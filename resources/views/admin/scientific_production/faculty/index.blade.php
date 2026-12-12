@extends('layouts.admin')

@section('title', 'أرشفة وإدارة أعضاء الهيئة التدريسية والمقيمين')

@section('content')
<style>
    /* =========================================================================
       تصميم وزاري رسمي هادئ ومُحكم لصفحة أعضاء الهيئة التدريسية والمقيمين
       لوحة ألوان رسمية موحدة: كحلي ملكي (#18263D) + رمادي صخري + أبيض نقي + لمسة ذهبية خفيفة
       ========================================================================= */
    :root,
    .fac-page,
    .modal {
        --fac-navy: var(--mohe-primary, #094239);
        --fac-navy-deep: var(--mohe-primary-dark, #002623);
        --fac-ink: #1e293b;
        --fac-muted: #64748b;
        --fac-slate: #475569;
        --fac-surface: #ffffff;
        --fac-soft: #f8fafc;
        --fac-mist: #f1f5f9;
        --fac-border: #e2e8f0;
        --fac-border-strong: #cbd5e1;
        --fac-gold: var(--heritage-gold, #b8964c);
        --fac-gold-soft: #f7f3ea;
        --fac-gold-border: #dfd1b1;
        --fac-gold-ink: #6e531b;
    }

    /* بطاقات الإحصائيات الهادئة */
    .fac-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    @media (max-width: 991.98px) {
        .fac-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .fac-kpi {
        background: var(--fac-surface);
        border: 1px solid var(--fac-border);
        border-radius: 12px;
        padding: 0.85rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        box-shadow: 0 1px 2px rgba(15, 27, 45, 0.03);
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .fac-kpi:hover {
        border-color: var(--fac-border-strong);
        box-shadow: 0 4px 14px -8px rgba(15, 27, 45, 0.14);
    }
    .fac-kpi-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--fac-muted);
        margin-bottom: 0.2rem;
    }
    .fac-kpi-num {
        font-size: 1.32rem;
        font-weight: 700;
        color: var(--fac-navy-deep);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .fac-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--fac-mist);
        border: 1px solid var(--fac-border);
        color: var(--fac-navy);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        flex-shrink: 0;
    }
    .fac-kpi-gold .fac-kpi-icon {
        background: var(--fac-gold-soft);
        border-color: var(--fac-gold-border);
        color: var(--fac-gold-ink);
    }

    /* لوحة التحكم والتصفية */
    .fac-panel {
        background: var(--fac-surface);
        border: 1px solid var(--fac-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 27, 45, 0.03);
        overflow: hidden;
    }
    .fac-toolbar {
        padding: 0.72rem 1rem;
        background: var(--fac-soft);
        border-bottom: 1px solid var(--fac-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
    }

    /* التبديل المقطعي الهادئ (الجميع / النشطون / الأرشيف) */
    .fac-segmented {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: #eaf0f6;
        border: 1px solid var(--fac-border);
        border-radius: 9px;
        padding: 3px;
    }
    .fac-seg-item {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.34rem 0.75rem;
        border-radius: 7px;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--fac-slate);
        text-decoration: none;
        transition: all 0.16s ease;
        white-space: nowrap;
    }
    .fac-seg-item:hover {
        color: var(--fac-navy-deep);
        background: rgba(255, 255, 255, 0.7);
    }
    .fac-seg-item.active {
        background: var(--fac-navy);
        color: #ffffff;
        box-shadow: 0 1px 4px rgba(15, 27, 45, 0.16);
    }
    .fac-seg-count {
        font-size: 0.7rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(24, 38, 61, 0.08);
        color: var(--fac-navy);
    }
    .fac-seg-item.active .fac-seg-count {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    /* أزرار الأدوات الوزارية الموحدة */
    .fac-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.42rem;
        height: 34px;
        min-height: 34px !important;
        padding: 0 0.85rem;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.16s ease;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .fac-btn-ghost {
        background: #ffffff;
        color: var(--fac-ink);
        border-color: var(--fac-border-strong);
    }
    .fac-btn-ghost:hover {
        background: var(--fac-mist);
        border-color: #94a3b8;
        color: var(--fac-navy-deep);
    }
    .fac-btn-subtle-gold {
        background: var(--fac-gold-soft);
        color: var(--fac-gold-ink);
        border-color: var(--fac-gold-border);
    }
    .fac-btn-subtle-gold:hover {
        background: #efe6d2;
        border-color: #c8b282;
        color: #4f3a10;
    }
    .fac-btn-navy {
        background: var(--fac-navy, var(--mohe-primary, #094239)) !important;
        color: #ffffff !important;
        border-color: var(--fac-navy, var(--mohe-primary, #094239)) !important;
    }
    .fac-btn-navy:hover {
        background: var(--fac-navy-deep, var(--mohe-primary-dark, #002623)) !important;
        border-color: var(--fac-navy-deep, var(--mohe-primary-dark, #002623)) !important;
        color: #ffffff !important;
    }

    /* شبكة الفلتر المترابطة في صف واحد متناسق */
    .fac-filter-body {
        padding: 0.82rem 1rem 0.9rem;
    }
    .fac-filter-grid {
        display: grid;
        grid-template-columns: 1.45fr 1.25fr 1fr 1.08fr 1.12fr auto;
        gap: 0.55rem;
        align-items: end;
    }
    @media (max-width: 1199.98px) {
        .fac-filter-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 767.98px) {
        .fac-filter-grid {
            grid-template-columns: 1fr;
        }
    }
    .fac-filter-label {
        display: block;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--fac-slate);
        margin-bottom: 0.25rem;
    }
    .fac-control,
    .fac-select {
        width: 100%;
        height: 34px;
        font-size: 0.78rem;
        color: var(--fac-ink);
        background-color: #ffffff;
        border: 1px solid #d5dee8;
        border-radius: 8px;
        padding: 0.25rem 0.65rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .fac-control:focus,
    .fac-select:focus {
        outline: none;
        border-color: var(--fac-navy);
        box-shadow: 0 0 0 3px rgba(24, 38, 61, 0.08);
    }
    .fac-filter-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    /* ترويسة بطاقة الجدول */
    .fac-table-headbar {
        background: var(--fac-navy);
        color: #ffffff;
        padding: 0.7rem 1rem;
        border-bottom: 2px solid var(--fac-gold);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .fac-table-title {
        font-size: 0.86rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        letter-spacing: 0.01em;
    }
    .fac-table-count {
        font-size: 0.74rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        padding: 0.22rem 0.68rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: #f8fafc;
    }

    /* جدول أعضاء الهيئة التدريسية (مرتب بدقة حسب الإكسل بدون سكرول جانبي) */
    #facultyDirectoryTable {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        font-size: 0.77rem;
        color: var(--fac-ink);
    }
    #facultyDirectoryTable thead th {
        background: #f5f7fa;
        color: var(--fac-slate);
        font-size: 0.73rem;
        font-weight: 700;
        padding: 0.56rem 0.48rem;
        border-bottom: 1px solid #dce4ee;
        white-space: nowrap;
    }
    #facultyDirectoryTable tbody td {
        padding: 0.48rem 0.48rem;
        vertical-align: middle;
        border-bottom: 1px solid #eef2f6;
        line-height: 1.42;
    }
    #facultyDirectoryTable tbody tr {
        transition: background-color 0.12s ease;
    }
    #facultyDirectoryTable tbody tr:hover {
        background-color: #f8fafd;
    }
    #facultyDirectoryTable tbody tr.fac-row-archived {
        background-color: #fafbfc;
        color: var(--fac-muted);
    }
    #facultyDirectoryTable tbody tr.fac-row-archived .fac-name-text {
        color: var(--fac-slate);
    }

    .fac-row-id {
        font-size: 0.73rem;
        font-weight: 700;
        color: var(--fac-muted);
        font-variant-numeric: tabular-nums;
        text-align: center;
        white-space: nowrap;
    }
    .fac-name-text {
        font-weight: 700;
        color: var(--fac-navy-deep);
        font-size: 0.79rem;
    }
    .fac-archived-tag {
        display: inline-block;
        margin-top: 2px;
        font-size: 0.65rem;
        font-weight: 600;
        color: var(--fac-muted);
        background: #eef2f6;
        border: 1px solid #dce4ee;
        border-radius: 4px;
        padding: 0 5px;
        line-height: 1.45;
    }
    .fac-faculty-main {
        font-weight: 600;
        color: var(--fac-ink);
    }
    .fac-dept-sub {
        font-size: 0.71rem;
        color: var(--fac-muted);
    }
    .fac-spec-general {
        color: var(--fac-slate);
    }
    .fac-spec-exact {
        font-weight: 600;
        color: var(--fac-navy);
    }

    /* التواصل (رقم الهاتف + أيقونة واتساب فقط بدون كلمة واتساب) */
    .fac-contact-inline {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        white-space: nowrap;
    }
    .fac-phone-line {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--fac-ink);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* الرقم الوطني وشام كاش بسطر واحد واضح */
    .fac-id-line {
        white-space: nowrap;
        font-size: 0.73rem;
        line-height: 1.48;
    }
    .fac-id-key {
        color: var(--fac-muted);
        font-weight: 500;
        margin-left: 2px;
    }
    .fac-mono {
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        display: inline-block;
        color: var(--fac-ink);
        font-weight: 600;
    }
    .fac-mono-sham {
        color: var(--fac-navy);
        font-weight: 700;
    }

    /* شارات التكليفات المحايدة */
    .fac-chip-stack {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
    }
    .fac-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 62px;
        padding: 1px 7px;
        border-radius: 6px;
        font-size: 0.68rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        background: var(--fac-soft);
        color: var(--fac-slate);
        border: 1px solid var(--fac-border);
    }
    .fac-chip-active {
        background: #edf1f7;
        color: var(--fac-navy);
        border-color: #cdd7e5;
        font-weight: 700;
    }

    /* أزرار الأيقونات المتساوية 100% بالحجم والارتفاع (تعديل / أرشفة / حذف / واتساب) */
    .fac-actions-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }
    .fac-actions-group form {
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center;
    }
    .fac-icon-btn {
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        max-width: 28px !important;
        max-height: 28px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 7px !important;
        border: 1px solid #d7e0ea !important;
        background: #ffffff !important;
        color: #475569 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.76rem !important;
        line-height: 1 !important;
        text-decoration: none !important;
        box-sizing: border-box !important;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, transform 0.12s ease !important;
        cursor: pointer;
        flex-shrink: 0;
        vertical-align: middle;
    }
    .fac-icon-btn i {
        line-height: 1;
        font-size: 0.78rem;
    }
    .fac-icon-btn:hover,
    .fac-icon-btn:focus-visible {
        background: var(--fac-navy) !important;
        border-color: var(--fac-navy) !important;
        color: #ffffff !important;
        outline: none;
    }
    .fac-icon-btn.fac-icon-wa i {
        font-size: 0.88rem;
    }

    /* ترقيم الصفحات والنوافذ المنبثقة بطابع وزاري هادئ */
    .fac-pagination-bar {
        padding: 0.7rem 1rem;
        background: var(--fac-soft);
        border-top: 1px solid var(--fac-border);
    }
    .fac-modal-header {
        background: var(--fac-navy, var(--mohe-primary, #094239)) !important;
        color: #ffffff !important;
        border-bottom: 2px solid var(--fac-gold, var(--heritage-gold, #b8964c));
    }
    .fac-modal-note {
        background: var(--fac-soft);
        border: 1px solid var(--fac-border);
        border-radius: 9px;
        padding: 0.75rem 0.9rem;
        font-size: 0.78rem;
        color: var(--fac-slate);
    }
    .fac-req-mark {
        color: var(--fac-gold-ink);
        font-weight: 700;
    }
</style>

<div class="container-fluid px-2 px-md-3 fac-page">

    @include('admin.scientific_production.partials._nav_tabs')

    {{-- شريط المؤشرات الوزاري الهادئ --}}
    <div class="fac-kpi-grid">
        <div class="fac-kpi">
            <div>
                <div class="fac-kpi-label">إجمالي أعضاء الهيئة التدريسية</div>
                <div class="fac-kpi-num">{{ number_format($stats['total']) }}</div>
            </div>
            <span class="fac-kpi-icon" aria-hidden="true">
                <i class="fa-solid fa-users"></i>
            </span>
        </div>
        <div class="fac-kpi">
            <div>
                <div class="fac-kpi-label">قائمون على رأس عملهم</div>
                <div class="fac-kpi-num">{{ number_format($stats['active']) }}</div>
            </div>
            <span class="fac-kpi-icon" aria-hidden="true">
                <i class="fa-solid fa-user-check"></i>
            </span>
        </div>
        <div class="fac-kpi">
            <div>
                <div class="fac-kpi-label">المؤرشفون / غير النشطين</div>
                <div class="fac-kpi-num">{{ number_format($stats['inactive']) }}</div>
            </div>
            <span class="fac-kpi-icon" aria-hidden="true">
                <i class="fa-solid fa-box-archive"></i>
            </span>
        </div>
        <div class="fac-kpi fac-kpi-gold">
            <div>
                <div class="fac-kpi-label">الجامعات المشمولة بالبيانات</div>
                <div class="fac-kpi-num">{{ $stats['universities_count'] }}</div>
            </div>
            <span class="fac-kpi-icon" aria-hidden="true">
                <i class="fa-solid fa-building-columns"></i>
            </span>
        </div>
    </div>

    {{-- شريط الأدوات والتصفية المترابطة (الجامعات من الدليل الوزاري PDF، والكلية والاختصاصات من الإكسل) --}}
    <div class="fac-panel mb-3">
        <div class="fac-toolbar">
            <div class="fac-segmented" id="fac-seg-tabs" data-ajax-sync="1" role="tablist" aria-label="تصفية حسب حالة العضو">
                <a href="{{ route('admin.faculty_members.index', array_filter(['search' => $search, 'university_id' => $uniFilter, 'faculty' => $facultyFilter, 'specialization' => $genSpecFilter, 'exact_specialization' => $exactSpecFilter])) }}"
                   data-ajax-nav="1"
                   class="fac-seg-item {{ $activeFilter === '' ? 'active' : '' }}">
                    <span>الجميع</span>
                    <span class="fac-seg-count">{{ number_format($stats['total']) }}</span>
                </a>
                <a href="{{ route('admin.faculty_members.index', array_filter(['status_filter' => 'active', 'search' => $search, 'university_id' => $uniFilter, 'faculty' => $facultyFilter, 'specialization' => $genSpecFilter, 'exact_specialization' => $exactSpecFilter])) }}"
                   data-ajax-nav="1"
                   class="fac-seg-item {{ $activeFilter === 'active' ? 'active' : '' }}">
                    <span>النشطون</span>
                    <span class="fac-seg-count">{{ number_format($stats['active']) }}</span>
                </a>
                <a href="{{ route('admin.faculty_members.index', array_filter(['status_filter' => 'inactive', 'search' => $search, 'university_id' => $uniFilter, 'faculty' => $facultyFilter, 'specialization' => $genSpecFilter, 'exact_specialization' => $exactSpecFilter])) }}"
                   data-ajax-nav="1"
                   class="fac-seg-item {{ $activeFilter === 'inactive' ? 'active' : '' }}">
                    <span>الأرشيف</span>
                    <span class="fac-seg-count">{{ number_format($stats['inactive']) }}</span>
                </a>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.scientific_production.faculty.sample_template') }}" class="fac-btn fac-btn-ghost">
                    <i class="fa-solid fa-download"></i>
                    <span>نموذج إكسل</span>
                </a>
                <button type="button" class="fac-btn fac-btn-subtle-gold" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>استيراد من إكسل</span>
                </button>
                <button type="button" class="fac-btn fac-btn-navy" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>إضافة عضو</span>
                </button>
            </div>
        </div>

        <div class="fac-filter-body">
            <form method="GET" action="{{ route('admin.faculty_members.index') }}" data-server-search="true" class="fac-filter-grid">
                @if($activeFilter !== '')
                    <input type="hidden" name="status_filter" value="{{ $activeFilter }}">
                @endif

                <div>
                    <label for="facFilterSearch" class="fac-filter-label">بحث عام</label>
                    <input type="search" name="search" id="facFilterSearch" value="{{ $search }}" class="fac-control"
                           autocomplete="off"
                           placeholder="الاسم، القسم، الاختصاص، الرقم الوطني، الهاتف...">
                </div>

                <div>
                    <label for="facFilterUni" class="fac-filter-label">الجامعة (حكومية / خاصة / معاهد)</label>
                    <select name="university_id" id="facFilterUni" class="fac-select">
                        <option value="">كل الجامعات</option>
                        @include('admin.scientific_production.partials._university_options', [
                            'universitiesGrouped' => $universitiesGrouped,
                            'selectedValue' => $uniFilter,
                            'valueField' => 'id',
                        ])
                    </select>
                </div>

                <div>
                    <label for="facFilterFaculty" class="fac-filter-label">الكلية</label>
                    <select name="faculty" id="facFilterFaculty" class="fac-select">
                        <option value="">كل الكليات</option>
                        @foreach($faculties as $fac)
                            <option value="{{ $fac }}" {{ $facultyFilter === $fac ? 'selected' : '' }}>{{ $fac }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="facFilterGenSpec" class="fac-filter-label">الاختصاص العام</label>
                    <select name="specialization" id="facFilterGenSpec" class="fac-select">
                        <option value="">كل الاختصاصات</option>
                        @foreach($generalSpecs as $gs)
                            <option value="{{ $gs }}" {{ $genSpecFilter === $gs ? 'selected' : '' }}>{{ $gs }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="facFilterExactSpec" class="fac-filter-label">الاختصاص الدقيق</label>
                    <select name="exact_specialization" id="facFilterExactSpec" class="fac-select">
                        <option value="">كل الاختصاصات الدقيقة</option>
                        @foreach($exactSpecs as $es)
                            <option value="{{ $es }}" {{ $exactSpecFilter === $es ? 'selected' : '' }}>{{ $es }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="fac-filter-actions">
                    <button type="submit" class="fac-btn fac-btn-navy px-3">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>تطبيق</span>
                    </button>
                    @if($search !== '' || $uniFilter !== '' || $facultyFilter !== '' || $genSpecFilter !== '' || $exactSpecFilter !== '' || $activeFilter !== '')
                        <a href="{{ route('admin.faculty_members.index') }}" class="fac-btn fac-btn-ghost px-2" title="إعادة ضبط الفلاتر">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- جدول دليل أعضاء الهيئة التدريسية (مرتب بدقة حسب ملف الإكسل وبنفس الـ ID بدون سكرول جانبي) --}}
    <div class="fac-panel" id="fac-index-results" data-ajax-results="1">
        <div class="fac-table-headbar">
            <div class="fac-table-title">
                <i class="fa-solid fa-address-book" style="color: #d4b475;"></i>
                <span>دليل وأرشيف أعضاء الهيئة التدريسية</span>
            </div>
            <span class="fac-table-count">إجمالي المطابق: {{ number_format($members->total()) }}</span>
        </div>

        <div class="table-responsive">
            <table id="facultyDirectoryTable">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>الاسم الثلاثي</th>
                        <th>الكلية والقسم</th>
                        <th>الاختصاص العام</th>
                        <th>الاختصاص الدقيق</th>
                        <th>التواصل</th>
                        <th>الوطني وشام كاش</th>
                        <th class="text-center">التكليفات</th>
                        <th class="text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $m)
                        <tr class="{{ !$m->is_active_for_evaluation ? 'fac-row-archived' : '' }}">
                            <td class="fac-row-id">{{ $m->id }}</td>
                            <td style="min-width: 138px;">
                                <div class="fac-name-text">{{ $m->full_name }}</div>
                                @if(!$m->is_active_for_evaluation)
                                    <span class="fac-archived-tag">مؤرشف</span>
                                @endif
                            </td>
                            <td style="min-width: 132px;">
                                <div class="fac-faculty-main">{{ $m->faculty ?: '---' }}</div>
                                @if($m->department && $m->department !== 'غير محدد')
                                    <div class="fac-dept-sub">{{ $m->department }}</div>
                                @endif
                            </td>
                            <td style="max-width: 165px;">
                                <span class="fac-spec-general">{{ $m->specialization ?: '---' }}</span>
                            </td>
                            <td style="max-width: 185px;">
                                <span class="fac-spec-exact">{{ $m->exact_specialization ?: '---' }}</span>
                            </td>
                            <td class="text-nowrap">
                                @if($m->phone_raw || $m->whatsapp_phone)
                                    @php
                                        $primaryPhone = $m->phone_raw ? trim(explode('/', (string) $m->phone_raw)[0]) : null;
                                    @endphp
                                    <div class="fac-contact-inline">
                                        @if($primaryPhone)
                                            <span class="fac-phone-line" dir="ltr" title="{{ $m->phone_raw }}">{{ $primaryPhone }}</span>
                                        @endif
                                        @if($m->whatsapp_phone)
                                            <a href="https://wa.me/{{ $m->whatsapp_phone }}" target="_blank" rel="noopener"
                                               class="fac-icon-btn fac-icon-wa" title="مراسلة عبر واتساب" aria-label="مراسلة عبر واتساب">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span style="color: #94a3b8;">---</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <div class="fac-id-line">
                                    <span class="fac-id-key">وطني:</span>
                                    <span class="fac-mono" dir="ltr">{{ $m->national_id ?: '---' }}</span>
                                </div>
                                <div class="fac-id-line">
                                    <span class="fac-id-key">شام:</span>
                                    <span class="fac-mono fac-mono-sham" dir="ltr">{{ $m->sham_cash_account ?: '---' }}</span>
                                </div>
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="fac-chip-stack">
                                    <span class="fac-chip {{ ($m->active_assignments_count ?? 0) > 0 ? 'fac-chip-active' : '' }}"
                                          title="عدد اللجان الجارية المكلف بها حالياً">
                                        حالية: {{ $m->active_assignments_count ?? 0 }}
                                    </span>
                                    <span class="fac-chip" title="الأطروحات المقيمة فعلياً">
                                        منجزة: {{ $m->evaluated_count }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="fac-actions-group">
                                    <button type="button"
                                            class="fac-icon-btn btn-edit-member"
                                            title="تعديل بيانات العضو"
                                            aria-label="تعديل بيانات العضو"
                                            data-action="{{ route('admin.scientific_production.faculty.update', $m->id) }}"
                                            data-member='@json($m)'>
                                        <i class="fa-solid fa-pen"></i>
                                    </button>

                                    <form method="POST" action="{{ route('admin.scientific_production.faculty.toggle_archive', $m->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="fac-icon-btn"
                                                title="{{ $m->is_active_for_evaluation ? 'أرشفة العضو' : 'استعادة العضو من الأرشيف' }}"
                                                aria-label="{{ $m->is_active_for_evaluation ? 'أرشفة العضو' : 'استعادة العضو من الأرشيف' }}">
                                            <i class="fa-solid {{ $m->is_active_for_evaluation ? 'fa-box-archive' : 'fa-rotate-left' }}"></i>
                                        </button>
                                    </form>

                                    @if(($m->evaluated_count + ($m->active_assignments_count ?? 0)) === 0)
                                        <form method="POST" action="{{ route('admin.scientific_production.faculty.destroy', $m->id) }}"
                                              onsubmit="return confirm('حذف سجل ({{ $m->full_name }})؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="fac-icon-btn" title="حذف السجل" aria-label="حذف السجل">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5" style="color: #64748b;">
                                <i class="fa-solid fa-users-slash fs-2 d-block mb-2 opacity-50"></i>
                                لا توجد سجلات مطابقة لمعايير البحث.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($members->hasPages())
            <div class="fac-pagination-bar">
                {{ $members->links() }}
            </div>
        @endif
    </div>

</div>

{{-- قوائم مقترحة للحقول (الكليات والأقسام والاختصاصات من بيانات الإكسل) --}}
<datalist id="academicRanksList">
    <option value="أستاذ">
    <option value="أستاذ مساعد">
    <option value="أستاذ دكتور">
    <option value="مدرس">
</datalist>
<datalist id="employmentStatusesList">
    <option value="قائم على رأس عمله">
    <option value="تمديد تعيين">
    <option value="مكلف بعمل إداري">
    <option value="إعارة">
    <option value="إجازة بلا أجر">
    <option value="تقاعد">
    <option value="كف يد">
    <option value="مؤرشف / غير متاح للتقييم">
</datalist>
<datalist id="facultiesDatalist">
    @foreach($faculties as $fac)
        <option value="{{ $fac }}">
    @endforeach
</datalist>
<datalist id="departmentsDatalist">
    @foreach($departments as $dept)
        <option value="{{ $dept }}">
    @endforeach
</datalist>
<datalist id="generalSpecsDatalist">
    @foreach($generalSpecs as $gs)
        <option value="{{ $gs }}">
    @endforeach
</datalist>
<datalist id="exactSpecsDatalistAdd"></datalist>
<datalist id="exactSpecsDatalistEdit"></datalist>

{{-- مودال استيراد ملف إكسل --}}
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('admin.faculty_members.import') }}" enctype="multipart/form-data" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header fac-modal-header">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-file-excel me-1" style="color: #d4b475;"></i> استيراد أعضاء الهيئة التدريسية من Excel
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                    <div class="fac-modal-note mb-3">
                        <div class="fw-bold mb-1" style="color: var(--mohe-primary);">النموذج القياسي المعتمد (Book1 — 12 عموداً):</div>
                        <div class="mb-2" style="font-size: 0.74rem; color: #334155;">
                            <code>م</code> · <code>الكلية</code> · <code>القسم</code> · <code>الاختصاص العام</code> · <code>الاختصاص الدقيق</code> · <code>الجامعة</code> · <code>الاسم الثلاثي</code> · <code>المرتبة العلمية</code> · <code>الوضع الحالي</code> · <code>رقم الهاتف</code> · <code>الرقم الوطني</code> · <code>حساب شام كاش</code>
                        </div>
                        <ul class="mb-0 pe-3">
                            <li>يُحفظ <strong>رقم الهاتف</strong> و<strong>الرقم الوطني</strong> و<strong>حساب شام كاش</strong> كنص صريح لمنع إسقاط الأصفار البادئة.</li>
                            <li>يتم التحديث الذكي (<code>updateOrCreate</code>) اعتماداً على <strong>الرقم الوطني</strong> لمنع التكرار، مع تحديث قوائم الكليات والاختصاصات تلقائياً.</li>
                            <li>يمكنك تنزيل النموذج الجاهز (<code>.xlsx</code>) بالضغط على زر <strong>نموذج إكسل</strong> أعلى الجدول.</li>
                        </ul>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">ملف الإكسل (.xlsx أو .xls أو .csv) <span class="fac-req-mark">*</span></label>
                        <input type="file" name="excel_file" accept=".xlsx,.xls,.csv" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small">جامعة احتياطية (في حال خلو الصف الأول وعمود الجامعة)</label>
                        <select name="fallback_university_id" class="form-select">
                            <option value="">-- اكتشاف تلقائي من الملف --</option>
                            @include('admin.scientific_production.partials._university_options', [
                                'universitiesGrouped' => $universitiesGrouped,
                                'selectedValue' => '',
                                'valueField' => 'id',
                            ])
                        </select>
                    </div>
                </div>
            <div class="modal-footer bg-light">
                <button type="button" class="fac-btn fac-btn-ghost" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="fac-btn fac-btn-navy px-4">استيراد ومعالجة الملف</button>
            </div>
        </form>
    </div>
</div>

{{-- مودال إضافة عضو هيئة تدريسية يدوياً --}}
<div class="modal fade" id="addFacultyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('admin.scientific_production.faculty.store') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header fac-modal-header">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-user-plus me-1" style="color: #d4b475;"></i> إضافة عضو هيئة تدريسية جديد يدوياً
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3.5">
                <div class="row g-2.5">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">الاسم الثلاثي (دون اللقب) <span class="fac-req-mark">*</span></label>
                            <input type="text" name="full_name" class="form-control" required placeholder="مثال: عبد الله محمد الأحمد">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">الجنس <span class="fac-req-mark">*</span></label>
                            <select name="gender" class="form-select" required>
                                <option value="ذكر">ذكر (السيد الدكتور)</option>
                                <option value="أنثى">أنثى (السيدة الدكتورة)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">المرتبة العلمية <span class="fac-req-mark">*</span></label>
                            <input type="text" name="academic_rank" list="academicRanksList" value="أستاذ مساعد" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الجامعة</label>
                            <select name="university_id" class="form-select">
                                <option value="">-- اختر من الجامعات والمعاهد المعتمدة --</option>
                                @include('admin.scientific_production.partials._university_options', [
                                    'universitiesGrouped' => $universitiesGrouped,
                                    'selectedValue' => '',
                                    'valueField' => 'id',
                                ])
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">أو اسم جامعة مخصص</label>
                            <input type="text" name="university_name_manual" class="form-control" placeholder="مثال: جامعة حلب">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الكلية <span class="fac-req-mark">*</span></label>
                            <input type="text" name="faculty" list="facultiesDatalist" class="form-control" required placeholder="اختر أو اكتب اسم الكلية...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">القسم</label>
                            <input type="text" name="department" list="departmentsDatalist" class="form-control" placeholder="اختر أو اكتب اسم القسم...">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الاختصاص العام</label>
                            <input type="text" name="specialization" id="addGenSpecInput" list="generalSpecsDatalist" class="form-control" placeholder="اختر أو اكتب الاختصاص العام...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الاختصاص الدقيق</label>
                            <input type="text" name="exact_specialization" id="addExactSpecInput" list="exactSpecsDatalistAdd" class="form-control" placeholder="اختر أو اكتب الاختصاص الدقيق المرتبط...">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">الوضع الحالي</label>
                            <input type="text" name="current_status" list="employmentStatusesList" value="قائم على رأس عمله" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">رقم الهاتف</label>
                            <input type="text" name="phone_raw" class="form-control" placeholder="09xxxxxxxx">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">الرقم الوطني</label>
                            <input type="text" name="national_id" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">حساب شام كاش</label>
                            <input type="text" name="sham_cash_account" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">ملاحظات</label>
                            <input type="text" name="notes" class="form-control">
                        </div>
                    </div>
                </div>
            <div class="modal-footer bg-light">
                <button type="button" class="fac-btn fac-btn-ghost" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="fac-btn fac-btn-navy px-4">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>حفظ وإضافة العضو</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- مودال تعديل بيانات عضو هيئة تدريسية --}}
<div class="modal fade" id="editFacultyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" id="editFacultyForm" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header fac-modal-header">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-pen-to-square me-1" style="color: #d4b475;"></i> تعديل بيانات: <span id="editModalTitleName"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3.5">
                <div class="row g-2.5">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">الاسم الثلاثي <span class="fac-req-mark">*</span></label>
                            <input type="text" name="full_name" id="efFullName" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">الجنس <span class="fac-req-mark">*</span></label>
                            <select name="gender" id="efGender" class="form-select" required>
                                <option value="ذكر">ذكر (السيد الدكتور)</option>
                                <option value="أنثى">أنثى (السيدة الدكتورة)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">المرتبة العلمية <span class="fac-req-mark">*</span></label>
                            <input type="text" name="academic_rank" id="efRank" list="academicRanksList" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الجامعة</label>
                            <select name="university_id" id="efUniId" class="form-select">
                                <option value="">-- استخدم الاسم اليدوي أدناه --</option>
                                @include('admin.scientific_production.partials._university_options', [
                                    'universitiesGrouped' => $universitiesGrouped,
                                    'selectedValue' => '',
                                    'valueField' => 'id',
                                ])
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">اسم الجامعة (نصي)</label>
                            <input type="text" name="university_name_manual" id="efUniManual" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الكلية <span class="fac-req-mark">*</span></label>
                            <input type="text" name="faculty" id="efFaculty" list="facultiesDatalist" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">القسم</label>
                            <input type="text" name="department" id="efDepartment" list="departmentsDatalist" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الاختصاص العام</label>
                            <input type="text" name="specialization" id="efSpec" list="generalSpecsDatalist" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">الاختصاص الدقيق</label>
                            <input type="text" name="exact_specialization" id="efExactSpec" list="exactSpecsDatalistEdit" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">الوضع الحالي</label>
                            <input type="text" name="current_status" id="efStatus" list="employmentStatusesList" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">أهلية التقييم</label>
                            <select name="is_active_for_evaluation" id="efIsActive" class="form-select">
                                <option value="1">نشط (على رأس عمله)</option>
                                <option value="0">مؤرشف / غير نشط</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">رقم الهاتف</label>
                            <input type="text" name="phone_raw" id="efPhone" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">الرقم الوطني</label>
                            <input type="text" name="national_id" id="efNationalId" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">حساب شام كاش</label>
                            <input type="text" name="sham_cash_account" id="efShamCash" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">ملاحظات</label>
                            <input type="text" name="notes" id="efNotes" class="form-control">
                        </div>
                    </div>
                </div>
            <div class="modal-footer bg-light">
                <button type="button" class="fac-btn fac-btn-ghost" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="fac-btn fac-btn-navy px-4">
                    <i class="fa-solid fa-check"></i>
                    <span>حفظ التعديلات</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const cascadeTuples = @json($cascadeTuples);

    const fUni = document.getElementById('facFilterUni');
    const fFac = document.getElementById('facFilterFaculty');
    const fGen = document.getElementById('facFilterGenSpec');
    const fExact = document.getElementById('facFilterExactSpec');

    function uniqueSorted(arr) {
        return Array.from(new Set(arr.filter(Boolean))).sort((a, b) => a.localeCompare(b, 'ar'));
    }

    function fillSelect(sel, values, defaultLabel, keepValue) {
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

    function refreshCascadingFilters(changedLevel) {
        const uniVal = fUni ? fUni.value : '';
        const scopedByUni = cascadeTuples.filter(t => !uniVal || String(t.university_id || '') === String(uniVal));

        if (changedLevel === 'uni' || changedLevel === 'init') {
            const facList = uniqueSorted(scopedByUni.map(t => t.faculty));
            const keepFac = facList.includes(fFac.value) ? fFac.value : '';
            fillSelect(fFac, facList, 'كل الكليات', keepFac);
        }

        const facVal = fFac ? fFac.value : '';
        const scopedByFac = scopedByUni.filter(t => !facVal || t.faculty === facVal);

        if (changedLevel === 'uni' || changedLevel === 'fac' || changedLevel === 'init') {
            const genList = uniqueSorted(scopedByFac.map(t => t.specialization));
            const keepGen = genList.includes(fGen.value) ? fGen.value : '';
            fillSelect(fGen, genList, 'كل الاختصاصات', keepGen);
        }

        const genVal = fGen ? fGen.value : '';
        const scopedByGen = scopedByFac.filter(t => !genVal || t.specialization === genVal);
        const exactList = uniqueSorted(scopedByGen.map(t => t.exact_specialization));
        const keepExact = exactList.includes(fExact.value) ? fExact.value : '';
        fillSelect(fExact, exactList, genVal ? 'كل الاختصاصات الدقيقة المرتبطة' : 'كل الاختصاصات الدقيقة', keepExact);
    }

    if (fUni && fFac && fGen && fExact) {
        refreshCascadingFilters('init');
        fUni.addEventListener('change', () => refreshCascadingFilters('uni'));
        fFac.addEventListener('change', () => refreshCascadingFilters('fac'));
        fGen.addEventListener('change', () => refreshCascadingFilters('gen'));
    }

    function bindExactDatalist(genInputId, datalistId) {
        const genEl = document.getElementById(genInputId);
        const dlEl = document.getElementById(datalistId);
        if (!genEl || !dlEl) return;

        const updateDl = () => {
            const gVal = genEl.value.trim();
            const items = uniqueSorted(
                cascadeTuples
                    .filter(t => !gVal || t.specialization === gVal)
                    .map(t => t.exact_specialization)
            );
            dlEl.innerHTML = '';
            items.forEach(v => {
                const o = document.createElement('option');
                o.value = v;
                dlEl.appendChild(o);
            });
        };

        genEl.addEventListener('input', updateDl);
        genEl.addEventListener('focus', updateDl);
        updateDl();
    }

    bindExactDatalist('addGenSpecInput', 'exactSpecsDatalistAdd');
    bindExactDatalist('efSpec', 'exactSpecsDatalistEdit');

    const editModalEl = document.getElementById('editFacultyModal');
    const editModal = editModalEl ? new bootstrap.Modal(editModalEl) : null;

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-edit-member');
        if (!btn || !editModal) return;
        const m = JSON.parse(btn.dataset.member);
        document.getElementById('editFacultyForm').action = btn.dataset.action;
        document.getElementById('editModalTitleName').textContent = m.full_name || '';

        document.getElementById('efFullName').value = m.full_name || '';
        document.getElementById('efGender').value = m.gender || 'ذكر';
        document.getElementById('efRank').value = m.academic_rank || '';
        document.getElementById('efUniId').value = m.university_id ? String(m.university_id) : '';
        document.getElementById('efUniManual').value = m.university_name || '';
        document.getElementById('efFaculty').value = m.faculty || '';
        document.getElementById('efDepartment').value = m.department || '';
        document.getElementById('efSpec').value = m.specialization || '';
        document.getElementById('efExactSpec').value = m.exact_specialization || '';
        document.getElementById('efStatus').value = m.current_status || 'قائم على رأس عمله';
        document.getElementById('efIsActive').value = m.is_active_for_evaluation ? '1' : '0';
        document.getElementById('efPhone').value = m.phone_raw || '';
        document.getElementById('efNationalId').value = m.national_id || '';
        document.getElementById('efShamCash').value = m.sham_cash_account || '';
        document.getElementById('efNotes').value = m.notes || '';

        document.getElementById('efSpec').dispatchEvent(new Event('input'));
        editModal.show();
    });
});
</script>
@endsection

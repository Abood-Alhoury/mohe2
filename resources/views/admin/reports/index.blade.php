@extends('layouts.admin')

@section('title', 'مركز التقارير والإحصائيات التنفيذية - مجلس التعليم العالي')

@php
    $numMode = $filters['numerals'] ?? 'hindi';
    $n = static fn ($val): string => \App\Services\ExecutiveReportsService::formatDigits((string) ($val ?? ''), $numMode);
    $nf = static fn ($val, int $dec = 0): string => \App\Services\ExecutiveReportsService::formatNumber($val ?? 0, $numMode, $dec);
    $activeType = $filters['report_type'] ?? 'executive';
    $fontsList = \App\Models\SiteSetting::decisionFonts();

    // البحث الديناميكي عن معرفات بعض الجامعات الشائعة لأزرار الوصول السريع دون افتراض أرقام ثابتة
    $allUnisFlat = collect($universitiesGrouped)->flatten(1);
    $findUniId = static function (string $needle) use ($allUnisFlat): ?int {
        $match = $allUnisFlat->first(fn ($u) => mb_stripos((string) ($u->name ?? ''), $needle) !== false);
        return $match ? (int) $match->id : null;
    };
    $homsUniId = $findUniId('حمص') ?? $findUniId('البعث');
    $damascusUniId = $findUniId('دمشق');
    $jazeeraUniId = $findUniId('الجزيرة');

    $baseQuery = request()->query();
    $buildExportUrl = static function (string $routeName, array $overrides = []) use ($baseQuery): string {
        return route($routeName, array_merge($baseQuery, $overrides));
    };
@endphp

@push('styles')
<style>
    .mohe-reports-hub {
        --rpt-border: #dce4ec;
        --rpt-surface: #ffffff;
        --rpt-muted: #64748b;
    }

    .mohe-reports-hero {
        background: var(--mohe-banner-bg, linear-gradient(135deg, #0f1b2d 0%, #18263d 100%));
        color: #ffffff;
        border-radius: 14px;
        padding: 1.35rem 1.5rem;
        border-right: 5px solid var(--heritage-gold, #b8964c);
        box-shadow: 0 8px 24px rgba(15, 27, 45, 0.12);
    }

    .mohe-reports-hero .hero-subtitle {
        color: rgba(255, 255, 255, 0.84);
        font-size: 0.9rem;
    }

    .mohe-btn-gold {
        background: var(--heritage-gold, #b8964c);
        color: #ffffff;
        border: 1px solid var(--heritage-gold, #b8964c);
        font-weight: 700;
    }

    .mohe-btn-gold:hover,
    .mohe-btn-gold:focus {
        background: #a48540;
        border-color: #a48540;
        color: #ffffff;
    }

    .mohe-btn-primary {
        background: var(--mohe-primary, #18263d);
        color: #ffffff;
        border: 1px solid var(--mohe-primary, #18263d);
        font-weight: 700;
    }

    .mohe-btn-primary:hover,
    .mohe-btn-primary:focus {
        background: var(--mohe-primary-dark, #0f1b2d);
        border-color: var(--mohe-primary-dark, #0f1b2d);
        color: #ffffff;
    }

    .rpt-card {
        background: var(--rpt-surface);
        border: 1px solid var(--rpt-border);
        border-radius: 12px;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
    }

    .rpt-card-header {
        background: var(--mohe-primary, #18263d);
        color: #ffffff;
        padding: 0.78rem 1.15rem;
        border-radius: 11px 11px 0 0;
        border-bottom: 2px solid var(--heritage-gold, #b8964c);
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .rpt-kpi-card {
        background: #ffffff;
        border: 1px solid var(--rpt-border);
        border-top: 3.5px solid var(--mohe-primary, #18263d);
        border-radius: 11px;
        padding: 1rem 1rem 0.9rem;
        height: 100%;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .rpt-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
    }

    .rpt-kpi-card.is-gold {
        border-top-color: var(--heritage-gold, #b8964c);
        background: linear-gradient(180deg, #fffdf8 0%, #ffffff 100%);
    }

    .rpt-kpi-num {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--mohe-primary-dark, #0f1b2d);
        line-height: 1.2;
    }

    .rpt-kpi-label {
        font-size: 0.83rem;
        font-weight: 700;
        color: #475569;
    }

    .rpt-preset-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: var(--mohe-tint-bg, #f4f7fb);
        color: var(--mohe-primary-dark, #0f1b2d);
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: 0.38rem 0.85rem;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.16s ease;
    }

    .rpt-preset-pill:hover {
        background: var(--mohe-primary, #18263d);
        border-color: var(--mohe-primary, #18263d);
        color: #ffffff;
    }

    .rpt-nav-pills {
        gap: 0.45rem;
        flex-wrap: wrap;
    }

    .rpt-nav-pills .nav-link {
        color: var(--mohe-primary-dark, #0f1b2d);
        background: #ffffff;
        border: 1px solid var(--rpt-border);
        border-radius: 9px;
        font-weight: 700;
        font-size: 0.86rem;
        padding: 0.55rem 0.95rem;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .rpt-nav-pills .nav-link:hover {
        border-color: var(--heritage-gold, #b8964c);
        background: var(--mohe-tint-bg, #f4f7fb);
    }

    .rpt-nav-pills .nav-link.active {
        background: var(--mohe-primary, #18263d);
        border-color: var(--mohe-primary, #18263d);
        color: #ffffff;
        box-shadow: 0 4px 10px rgba(15, 27, 45, 0.15);
    }

    .rpt-table th {
        background: var(--mohe-tint-bg, #f4f7fb);
        color: var(--mohe-primary-dark, #0f1b2d);
        font-weight: 700;
        font-size: 0.81rem;
        white-space: nowrap;
        border-bottom: 2px solid var(--heritage-gold, #b8964c);
    }

    .rpt-table td {
        font-size: 0.84rem;
        vertical-align: middle;
    }

    .rpt-progress {
        height: 8px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .rpt-progress-bar {
        height: 100%;
        border-radius: 999px;
        background: var(--mohe-primary, #18263d);
    }

    .rpt-progress-bar.is-gold {
        background: var(--heritage-gold, #b8964c);
    }

    .monthly-chart-wrap {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 0.55rem;
        align-items: end;
        min-height: 155px;
        padding: 1rem 0.5rem 0.35rem;
    }

    .monthly-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
    }

    .monthly-bar-rail {
        width: 100%;
        max-width: 28px;
        height: 105px;
        background: #f1f5f9;
        border-radius: 6px 6px 3px 3px;
        display: flex;
        align-items: flex-end;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }

    .monthly-bar-fill {
        width: 100%;
        background: linear-gradient(180deg, var(--heritage-gold, #b8964c) 0%, var(--mohe-primary, #18263d) 100%);
        border-radius: 4px 4px 0 0;
        min-height: 4px;
        transition: height 0.3s ease;
    }

    .monthly-lbl {
        font-size: 0.72rem;
        color: #475569;
        font-weight: 600;
        text-align: center;
        line-height: 1.2;
    }

    @media (max-width: 768px) {
        .monthly-chart-wrap {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-2 mohe-reports-hub">

    {{-- الترويسة التنفيذية لمركز التقارير --}}
    <div class="mohe-reports-hero mb-3">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-light text-dark fw-bold px-2 py-1">
                        <i class="fas fa-landmark ms-1"></i> الأمانة العامة لمجلس التعليم العالي
                    </span>
                    <span class="badge border border-light text-white fw-semibold px-2 py-1">
                        {{ $numMode === 'hindi' ? 'الأرقام الهندية الرسمية (٠١٢٣٤٥٦٧٨٩)' : 'الأرقام القياسية (0123456789)' }}
                    </span>
                </div>
                <h1 class="h4 fw-bold mb-1">
                    <i class="fas fa-chart-pie ms-2 text-warning"></i>
                    مركز التقارير والإحصائيات التنفيذية الشاملة
                </h1>
                <p class="hero-subtitle mb-0">
                    إعداد واستخراج التقارير الوزارية التخصصية للجامعات وأعضاء الهيئة التدريسية والإنتاج العلمي والمكافآت بصيغ PDF و Excel
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $buildExportUrl('admin.reports.pdf') }}"
                   id="btnExportPdf"
                   class="btn mohe-btn-gold btn-sm px-3 py-2">
                    <i class="fas fa-file-pdf ms-1"></i> تنزيل PDF للتقرير الحالي
                </a>
                <a href="{{ $buildExportUrl('admin.reports.pdf', ['preview' => 1]) }}"
                   id="btnPreviewPdf"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-outline-light btn-sm px-3 py-2 fw-bold">
                    <i class="fas fa-eye ms-1"></i> معاينة PDF
                </a>
                <a href="{{ $buildExportUrl('admin.reports.excel') }}"
                   id="btnExportExcel"
                   class="btn btn-light btn-sm px-3 py-2 fw-bold text-dark">
                    <i class="fas fa-file-excel ms-1 text-success"></i> تصدير Excel
                </a>
                <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'comprehensive']) }}"
                   id="btnExportComprehensive"
                   class="btn btn-outline-warning btn-sm px-3 py-2 fw-bold text-white">
                    <i class="fas fa-book-open ms-1"></i> التقرير الشامل PDF
                </a>
            </div>
        </div>
    </div>

    {{-- شريط التقارير الفورية (بنقرة واحدة) --}}
    <div class="rpt-card p-3 mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <div class="fw-bold small" style="color: var(--mohe-primary-dark, #0f1b2d);">
                <i class="fas fa-bolt ms-1 text-warning"></i> تقارير جاهزة للاستخراج الفوري (PDF احترافي بالأرقام الهندية):
            </div>
            <span class="small text-muted">تعمل هذه الروابط فوراً دون الحاجة لتعديل الفلاتر يدوياً</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($homsUniId)
                <a href="{{ route('admin.reports.pdf', ['report_type' => 'faculty', 'university_id' => $homsUniId, 'numerals' => $numMode, 'font' => $filters['font']]) }}"
                   class="rpt-preset-pill">
                    <i class="fas fa-users text-success"></i> كشف الهيئة التدريسية — جامعة حمص (PDF)
                </a>
            @endif
            @if($damascusUniId)
                <a href="{{ route('admin.reports.pdf', ['report_type' => 'faculty', 'university_id' => $damascusUniId, 'numerals' => $numMode, 'font' => $filters['font']]) }}"
                   class="rpt-preset-pill">
                    <i class="fas fa-user-graduate text-primary"></i> كشف مقيمي جامعة دمشق (PDF)
                </a>
            @endif
            @if($jazeeraUniId)
                <a href="{{ route('admin.reports.pdf', ['report_type' => 'universities', 'university_id' => $jazeeraUniId, 'numerals' => $numMode, 'font' => $filters['font']]) }}"
                   class="rpt-preset-pill">
                    <i class="fas fa-building-columns text-warning"></i> تقرير طلبات جامعة الجزيرة الخاصة (PDF)
                </a>
            @endif
            <a href="{{ route('admin.reports.pdf', ['report_type' => 'universities', 'orientation' => 'landscape', 'numerals' => $numMode, 'font' => $filters['font']]) }}"
               class="rpt-preset-pill">
                <i class="fas fa-table-columns"></i> مصفوفة الجامعات والمسارات الـ ٧ (أفقي PDF)
            </a>
            <a href="{{ route('admin.reports.pdf', ['report_type' => 'faculty', 'faculty_scope' => 'evaluated_only', 'numerals' => $numMode, 'font' => $filters['font']]) }}"
               class="rpt-preset-pill">
                <i class="fas fa-award"></i> نشاط المقيمين المكلفين فعلياً (PDF)
            </a>
            <a href="{{ route('admin.reports.pdf', ['report_type' => 'scientific_production', 'numerals' => $numMode, 'font' => $filters['font']]) }}"
               class="rpt-preset-pill">
                <i class="fas fa-flask"></i> تقرير الإنتاج العلمي والتظلمات والاعتذارات (PDF)
            </a>
            <a href="{{ route('admin.reports.pdf', ['report_type' => 'financial', 'numerals' => $numMode, 'font' => $filters['font']]) }}"
               class="rpt-preset-pill">
                <i class="fas fa-wallet"></i> الكشف المالي ومكافآت شام كاش (PDF)
            </a>
            <a href="{{ route('admin.reports.pdf', ['report_type' => 'decisions_interviews', 'numerals' => $numMode, 'font' => $filters['font']]) }}"
               class="rpt-preset-pill">
                <i class="fas fa-gavel"></i> سجل القرارات والمقابلات (PDF)
            </a>
        </div>
    </div>

    {{-- لوحة بناء وتخصيص التقرير --}}
    <div class="rpt-card mb-3">
        <div class="rpt-card-header">
            <span><i class="fas fa-sliders ms-2"></i> مخصص التقارير والفلاتر المتقدمة</span>
            <span class="badge bg-light text-dark">عدد المعاملات المطابقة: {{ $nf($totalApps) }} | الكادر المطابق: {{ $nf($facultyReport['total_matched']) }}</span>
        </div>
        <div class="p-3">
            <form method="GET" action="{{ route('admin.reports.index') }}" id="reportsFilterForm">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label small fw-bold mb-1" for="fltReportType">نوع التقرير</label>
                        <select name="report_type" id="fltReportType" class="form-select form-select-sm rpt-sync-filter">
                            @foreach(\App\Services\ExecutiveReportsService::REPORT_TYPES as $rKey => $rLabel)
                                <option value="{{ $rKey }}" @selected($activeType === $rKey)>{{ $rLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label small fw-bold mb-1" for="fltUniversity">الجامعة / الجهة</label>
                        <select name="university_id" id="fltUniversity" class="form-select form-select-sm rpt-sync-filter">
                            <option value="">— كافة الجامعات والمؤسسات —</option>
                            @foreach($universitiesGrouped as $groupTitle => $groupItems)
                                <optgroup label="{{ $groupTitle }}">
                                    @foreach($groupItems as $uni)
                                        <option value="{{ $uni->id }}" @selected((int) ($filters['university_id'] ?? 0) === (int) $uni->id)>
                                            {{ $uni->official_label ?? $uni->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-4 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltFaculty">الكلية (للهيئة التدريسية)</label>
                        <select name="faculty" id="fltFaculty" class="form-select form-select-sm rpt-sync-filter">
                            <option value="">كافة الكليات</option>
                            @foreach($facultyReport['available_faculties'] as $facName)
                                <option value="{{ $facName }}" @selected(($filters['faculty'] ?? '') === $facName)>{{ $facName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltFacultyScope">نطاق الكادر</label>
                        <select name="faculty_scope" id="fltFacultyScope" class="form-select form-select-sm rpt-sync-filter">
                            <option value="all" @selected(($filters['faculty_scope'] ?? 'all') === 'all')>كافة الأعضاء</option>
                            <option value="evaluated_only" @selected(($filters['faculty_scope'] ?? '') === 'evaluated_only')>المكلفون بالتقييم فقط</option>
                            <option value="active_only" @selected(($filters['faculty_scope'] ?? '') === 'active_only')>المؤهلون الفعالون</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltRequestType">المسار الأكاديمي</label>
                        <select name="request_type" id="fltRequestType" class="form-select form-select-sm rpt-sync-filter">
                            <option value="all">كافة المسارات (٧)</option>
                            @foreach($typeCatalog as $tid => $tname)
                                @if((int) $tid !== 8)
                                    <option value="{{ $tid }}" @selected((string) ($filters['request_type'] ?? 'all') === (string) $tid)>{{ $tname }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltYear">السنة</label>
                        <select name="year" id="fltYear" class="form-select form-select-sm rpt-sync-filter">
                            <option value="all" @selected(($filters['year'] ?? 'all') === 'all')>كافة السنوات</option>
                            @foreach($years as $yr)
                                <option value="{{ $yr }}" @selected((string) ($filters['year'] ?? 'all') === (string) $yr)>{{ $n($yr) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltMonth">الشهر</label>
                        <select name="month" id="fltMonth" class="form-select form-select-sm rpt-sync-filter">
                            <option value="all" @selected(($filters['month'] ?? 'all') === 'all')>كافة الأشهر</option>
                            @foreach($monthNames as $mNum => $mName)
                                <option value="{{ $mNum }}" @selected((string) ($filters['month'] ?? 'all') === (string) $mNum)>{{ $n($mNum) }} — {{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-4 col-lg-3">
                        <label class="form-label small fw-bold mb-1" for="fltFont">الخط العربي للتقرير (PDF)</label>
                        <select name="font" id="fltFont" class="form-select form-select-sm rpt-sync-filter">
                            @foreach($fontsList as $fKey => $fMeta)
                                <option value="{{ $fKey }}" @selected(($filters['font'] ?? '') === $fKey)>{{ $fMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-4 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltNumerals">نظام الأرقام</label>
                        <select name="numerals" id="fltNumerals" class="form-select form-select-sm rpt-sync-filter">
                            <option value="hindi" @selected($numMode === 'hindi')>أرقام هندية (٠١٢٣)</option>
                            <option value="arabic" @selected($numMode === 'arabic')>أرقام قياسية (0123)</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-4 col-lg-2">
                        <label class="form-label small fw-bold mb-1" for="fltOrientation">اتجاه صفحة PDF</label>
                        <select name="orientation" id="fltOrientation" class="form-select form-select-sm rpt-sync-filter">
                            <option value="portrait" @selected(($filters['orientation'] ?? 'portrait') === 'portrait')>عمودي (Portrait)</option>
                            <option value="landscape" @selected(($filters['orientation'] ?? '') === 'landscape')>أفقي (Landscape)</option>
                        </select>
                    </div>

                    <div class="col-12 col-lg-3 d-flex align-items-center justify-content-between gap-2 pt-2">
                        <div class="form-check mb-0">
                            <input class="form-check-input rpt-sync-filter" type="checkbox" value="1" id="fltOnlyWithApps" name="only_with_apps" @checked(!empty($filters['only_with_apps']))>
                            <label class="form-check-label small fw-semibold" for="fltOnlyWithApps">
                                الجامعات ذات الطلبات فقط
                            </label>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="submit" class="btn mohe-btn-primary btn-sm px-3">
                                <i class="fas fa-filter ms-1"></i> تطبيق
                            </button>
                            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary btn-sm">
                                إعادة ضبط
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- بطاقات المؤشرات التنفيذية السريعة --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="rpt-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="rpt-kpi-label">إجمالي الطلبات</span>
                    <i class="fas fa-folder-open text-muted"></i>
                </div>
                <div class="rpt-kpi-num">{{ $nf($totalApps) }}</div>
                <div class="small text-muted mt-1">مسودات: {{ $nf($draftsCount) }}</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="rpt-kpi-card is-gold">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="rpt-kpi-label">القرارات الصادرة</span>
                    <i class="fas fa-circle-check text-success"></i>
                </div>
                <div class="rpt-kpi-num">{{ $nf($issuedCount) }}</div>
                <div class="small text-muted mt-1">نسبة الإنجاز: {{ $nf($completionRate, 1) }}٪</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="rpt-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="rpt-kpi-label">قيد الدراسة</span>
                    <i class="fas fa-hourglass-half text-warning"></i>
                </div>
                <div class="rpt-kpi-num">{{ $nf($inProgressCount) }}</div>
                <div class="small text-muted mt-1">المرفوضة: {{ $nf($rejectedCount) }}</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="rpt-kpi-card is-gold">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="rpt-kpi-label">الهيئة التدريسية</span>
                    <i class="fas fa-chalkboard-user text-primary"></i>
                </div>
                <div class="rpt-kpi-num">{{ $nf($facultyReport['total_matched']) }}</div>
                <div class="small text-muted mt-1">تكليفات: {{ $nf($facultyReport['summary']['sum_assignments']) }}</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="rpt-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="rpt-kpi-label">لجان الإنتاج العلمي</span>
                    <i class="fas fa-flask text-info"></i>
                </div>
                <div class="rpt-kpi-num">{{ $nf($spReport['total_committees']) }}</div>
                <div class="small text-muted mt-1">تظلمات: {{ $nf($spReport['appeal_count']) }} | اعتذار: {{ $nf($spReport['apologized_slots']) }}</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="rpt-kpi-card is-gold">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="rpt-kpi-label">المكافآت (ل.س)</span>
                    <i class="fas fa-coins text-warning"></i>
                </div>
                <div class="rpt-kpi-num" style="font-size: 1.35rem;">{{ $nf($financialReport['total_amount_syp']) }}</div>
                <div class="small text-muted mt-1">مصروف: {{ $nf($financialReport['paid_amount_syp']) }}</div>
            </div>
        </div>
    </div>

    {{-- تبويبات استعراض محاور التقارير --}}
    <ul class="nav nav-pills rpt-nav-pills mb-3" id="reportSectionTabs" role="tablist">
        @php
            $tabMeta = [
                'executive'             => ['icon' => 'fa-gauge-high', 'label' => 'الملخص التنفيذي العام'],
                'universities'          => ['icon' => 'fa-building-columns', 'label' => 'أداء الجامعات والمسارات (٧)'],
                'faculty'               => ['icon' => 'fa-users-gear', 'label' => 'الهيئة التدريسية وتقييماتهم'],
                'scientific_production' => ['icon' => 'fa-microscope', 'label' => 'الإنتاج العلمي والاعتذارات'],
                'financial'             => ['icon' => 'fa-file-invoice-dollar', 'label' => 'المكافآت المالية (شام كاش)'],
                'decisions_interviews'  => ['icon' => 'fa-stamp', 'label' => 'القرارات والمقابلات'],
                'comprehensive'         => ['icon' => 'fa-layer-group', 'label' => 'التقرير الوزاري الشامل'],
            ];
        @endphp
        @foreach($tabMeta as $tKey => $tInfo)
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeType === $tKey ? 'active' : '' }}"
                        id="tab-btn-{{ $tKey }}"
                        data-bs-toggle="pill"
                        data-bs-target="#tab-pane-{{ $tKey }}"
                        data-report-key="{{ $tKey }}"
                        type="button"
                        role="tab">
                    <i class="fas {{ $tInfo['icon'] }}"></i>
                    <span>{{ $tInfo['label'] }}</span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content" id="reportSectionTabContent">

        {{-- ================================================================ --}}
        {{-- 1. الملخص التنفيذي العام                                          --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'executive' ? 'show active' : '' }}" id="tab-pane-executive" role="tabpanel">
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-6">
                    <div class="rpt-card h-100">
                        <div class="rpt-card-header">
                            <span><i class="fas fa-list-check ms-2"></i> توزيع المعاملات حسب الحالة الإجرائية</span>
                            <span class="badge bg-light text-dark">{{ $nf($totalApps) }} معاملة</span>
                        </div>
                        <div class="p-3">
                            @foreach($statusBreakdown as $stName => $stData)
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center small fw-bold mb-1">
                                        <span><i class="fas {{ $stData['icon'] }} ms-1 text-muted"></i> {{ $stName }}</span>
                                        <span>{{ $nf($stData['count']) }} طلب ({{ $nf($stData['pct'], 1) }}٪)</span>
                                    </div>
                                    <div class="rpt-progress">
                                        <div class="rpt-progress-bar" style="width: {{ min(100, (float) $stData['pct']) }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="rpt-card h-100">
                        <div class="rpt-card-header">
                            <span><i class="fas fa-graduation-cap ms-2"></i> توزيع الطلبات حسب المسار الأكاديمي (٧ درجات)</span>
                        </div>
                        <div class="p-3">
                            @foreach($typeBreakdown as $tb)
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center small fw-bold mb-1">
                                        <span>{{ $tb['label'] }}</span>
                                        <span>
                                            {{ $nf($tb['count']) }}
                                            <span class="text-muted fw-normal">
                                                (صادر: {{ $nf($tb['issued']) }} | قيد: {{ $nf($tb['in_progress']) }} | مرفوض: {{ $nf($tb['rejected']) }})
                                            </span>
                                        </span>
                                    </div>
                                    <div class="rpt-progress">
                                        <div class="rpt-progress-bar is-gold" style="width: {{ min(100, (float) $tb['pct']) }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- التوزيع الشهري --}}
            <div class="rpt-card">
                <div class="rpt-card-header">
                    <span><i class="fas fa-calendar-days ms-2"></i> المؤشر الشهري لتسجيل طلبات التعادل (١ — ١٢)</span>
                    <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'executive']) }}" class="btn btn-sm btn-light fw-bold">
                        <i class="fas fa-file-pdf text-danger ms-1"></i> تنزيل PDF
                    </a>
                </div>
                <div class="p-3">
                    @php $maxMonthly = max(1, (int) collect($monthlySeries)->max('total')); @endphp
                    <div class="monthly-chart-wrap">
                        @foreach($monthlySeries as $ms)
                            @php $barPct = $ms['total'] > 0 ? max(8, round(($ms['total'] / $maxMonthly) * 100)) : 4; @endphp
                            <div class="monthly-col" title="{{ $ms['name'] }}: {{ $nf($ms['total']) }}">
                                <div class="small fw-bold" style="color: var(--mohe-primary-dark, #0f1b2d);">{{ $nf($ms['total']) }}</div>
                                <div class="monthly-bar-rail">
                                    <div class="monthly-bar-fill" style="height: {{ $barPct }}%;"></div>
                                </div>
                                <div class="monthly-lbl">{{ $ms['name'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- 2. مصفوفة الجامعات والمسارات السبع                               --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'universities' ? 'show active' : '' }}" id="tab-pane-universities" role="tabpanel">
            <div class="rpt-card">
                <div class="rpt-card-header">
                    <span><i class="fas fa-building-columns ms-2"></i> مصفوفة أداء الجامعات وتوزع المسارات العلمية</span>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="search" id="uniSearchInput" class="form-control form-control-sm" placeholder="ابحث باسم الجامعة..." style="width: 210px;">
                        <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'universities', 'orientation' => 'landscape']) }}" class="btn btn-sm mohe-btn-gold">
                            <i class="fas fa-file-pdf ms-1"></i> مصفوفة PDF أفقية
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0 rpt-table" id="universitiesMatrixTable">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>الجامعة / المؤسسة</th>
                                <th class="text-center">القطاع</th>
                                <th class="text-center">الإجمالي</th>
                                <th class="text-center">دكتوراه داخلية</th>
                                <th class="text-center">دكتوراه خارجية</th>
                                <th class="text-center">ماجستير د. نظري</th>
                                <th class="text-center">ماجستير د. تطبيقي</th>
                                <th class="text-center">ماجستير خ. نظري</th>
                                <th class="text-center">ماجستير خ. تطبيقي</th>
                                <th class="text-center">سماح تدريس</th>
                                <th class="text-center">صادر</th>
                                <th class="text-center">مرفوض</th>
                                <th class="text-center">قيد الدراسة</th>
                                <th class="text-center">الكادر التدريسي</th>
                                <th class="text-center">تصدير الجامعة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($universityMatrix['rows'] as $idx => $r)
                                <tr data-search="{{ mb_strtolower($r['university_name'] . ' ' . $r['group_label']) }}">
                                    <td class="text-center fw-bold">{{ $n($idx + 1) }}</td>
                                    <td class="fw-bold" style="color: var(--mohe-primary-dark, #0f1b2d);">{{ $r['university_name'] }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $r['group_label'] }}</span></td>
                                    <td class="text-center fw-bold">{{ $nf($r['total']) }}</td>
                                    <td class="text-center">{{ $nf($r['syrian_phd']) }}</td>
                                    <td class="text-center">{{ $nf($r['foreign_phd']) }}</td>
                                    <td class="text-center">{{ $nf($r['syrian_master_theo']) }}</td>
                                    <td class="text-center">{{ $nf($r['syrian_master_app']) }}</td>
                                    <td class="text-center">{{ $nf($r['foreign_master_theo']) }}</td>
                                    <td class="text-center">{{ $nf($r['foreign_master_app']) }}</td>
                                    <td class="text-center">{{ $nf($r['faculty_perm']) }}</td>
                                    <td class="text-center fw-bold text-success">{{ $nf($r['issued']) }}</td>
                                    <td class="text-center text-danger">{{ $nf($r['rejected']) }}</td>
                                    <td class="text-center">{{ $nf($r['in_progress']) }}</td>
                                    <td class="text-center"><span class="badge bg-secondary-subtle text-dark">{{ $nf($r['faculty_members']) }}</span></td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ route('admin.reports.pdf', ['report_type' => 'universities', 'university_id' => $r['university_id'], 'numerals' => $numMode, 'font' => $filters['font']]) }}"
                                           class="btn btn-xs btn-outline-danger py-0 px-2" title="تقرير هذه الجامعة PDF">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="16" class="text-center py-4 text-muted">لا توجد جامعات مطابقة للفلاتر المختارة.</td></tr>
                            @endforelse
                        </tbody>
                        @php $tot = $universityMatrix['totals']; @endphp
                        <tfoot>
                            <tr class="table-warning fw-bold">
                                <td colspan="3" class="text-center">الإجمالي العام</td>
                                <td class="text-center">{{ $nf($tot['total']) }}</td>
                                <td class="text-center">{{ $nf($tot['syrian_phd']) }}</td>
                                <td class="text-center">{{ $nf($tot['foreign_phd']) }}</td>
                                <td class="text-center">{{ $nf($tot['syrian_master_theo']) }}</td>
                                <td class="text-center">{{ $nf($tot['syrian_master_app']) }}</td>
                                <td class="text-center">{{ $nf($tot['foreign_master_theo']) }}</td>
                                <td class="text-center">{{ $nf($tot['foreign_master_app']) }}</td>
                                <td class="text-center">{{ $nf($tot['faculty_perm']) }}</td>
                                <td class="text-center">{{ $nf($tot['issued']) }}</td>
                                <td class="text-center">{{ $nf($tot['rejected']) }}</td>
                                <td class="text-center">{{ $nf($tot['in_progress']) }}</td>
                                <td class="text-center">{{ $nf($tot['faculty_members']) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- 3. أعضاء الهيئة التدريسية ونشاط التقييم                           --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'faculty' ? 'show active' : '' }}" id="tab-pane-faculty" role="tabpanel">
            @php $fSum = $facultyReport['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-7">
                    <div class="rpt-card h-100">
                        <div class="rpt-card-header">
                            <span><i class="fas fa-school-flag ms-2"></i> ملخص أعضاء الهيئة التدريسية حسب الجامعة</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 rpt-table">
                                <thead>
                                    <tr>
                                        <th>الجامعة</th>
                                        <th class="text-center">إجمالي الأعضاء</th>
                                        <th class="text-center">مؤهل للتقييم</th>
                                        <th class="text-center">التكليفات</th>
                                        <th class="text-center">المقيم فعلياً</th>
                                        <th class="text-center">كشف PDF</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($facultyReport['by_university'] as $bu)
                                        @php $uMatchId = $bu->university_id ?: $allUnisFlat->firstWhere('name', $bu->university_name)?->id; @endphp
                                        <tr>
                                            <td class="fw-bold">{{ $bu->university_name ?: 'غير محدد' }}</td>
                                            <td class="text-center fw-bold">{{ $nf($bu->total_members) }}</td>
                                            <td class="text-center">{{ $nf($bu->eligible_members) }}</td>
                                            <td class="text-center">{{ $nf($bu->total_assigned) }}</td>
                                            <td class="text-center">{{ $nf($bu->total_evaluated) }}</td>
                                            <td class="text-center">
                                                @if($uMatchId)
                                                    <a href="{{ route('admin.reports.pdf', ['report_type' => 'faculty', 'university_id' => $uMatchId, 'numerals' => $numMode, 'font' => $filters['font']]) }}"
                                                       class="btn btn-xs btn-outline-danger py-0 px-2">
                                                        <i class="fas fa-file-pdf"></i> PDF
                                                    </a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-3 text-muted">لا يوجد أعضاء مسجلون.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="rpt-card h-100">
                        <div class="rpt-card-header">
                            <span><i class="fas fa-ranking-star ms-2"></i> توزع المرتب العلمية في النطاق المختار</span>
                        </div>
                        <div class="p-3">
                            @php $facDenom = max(1, (int) $fSum['total_members']); @endphp
                            @forelse($facultyReport['rank_breakdown'] as $rk)
                                @php $rkPct = round(($rk->cnt / $facDenom) * 100, 1); @endphp
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small fw-bold mb-1">
                                        <span>{{ $rk->academic_rank ?: 'غير محدد' }}</span>
                                        <span>{{ $nf($rk->cnt) }} ({{ $nf($rkPct, 1) }}٪)</span>
                                    </div>
                                    <div class="rpt-progress">
                                        <div class="rpt-progress-bar is-gold" style="width: {{ min(100, $rkPct) }}%;"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-muted small py-3">لا تتوفر بيانات للعرض.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="rpt-card">
                <div class="rpt-card-header">
                    <span>
                        <i class="fas fa-id-card ms-2"></i>
                        السجل التفصيلي لأعضاء الهيئة التدريسية ونشاط تقييم الرسائل ({{ $nf($facultyReport['total_matched']) }} عضو)
                    </span>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="search" id="facultySearchInput" class="form-control form-control-sm" placeholder="ابحث بالاسم، الكلية، الاختصاص..." style="width: 240px;">
                        <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'faculty']) }}" class="btn btn-sm mohe-btn-gold">
                            <i class="fas fa-file-pdf ms-1"></i> تنزيل الكشف الكامل PDF
                        </a>
                    </div>
                </div>

                @if(!empty($facultyReport['showing_limited']))
                    <div class="alert alert-info rounded-0 border-0 border-bottom mb-0 py-2 small">
                        <i class="fas fa-circle-info ms-1"></i>
                        يتم عرض أول <strong>{{ $n(150) }}</strong> عضو في المتصفح من أصل <strong>{{ $nf($facultyReport['total_matched']) }}</strong> عضو لسرعة الاستجابة؛ عند النقر على <strong>تنزيل PDF</strong> أو <strong>تصدير Excel</strong> يتم إدراج الكشف الكامل لجميع الأعضاء.
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0 rpt-table" id="facultyMembersTable">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>الاسم الكامل</th>
                                <th>الجامعة</th>
                                <th>الكلية / القسم</th>
                                <th>المرتبة</th>
                                <th>الاختصاص الدقيق</th>
                                <th class="text-center">التكليفات</th>
                                <th class="text-center">المقيم</th>
                                <th class="text-center">يرقى</th>
                                <th class="text-center">لا يرقى</th>
                                <th class="text-center">اعتذار</th>
                                <th class="text-center">المكافآت (ل.س)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($facultyReport['members'] as $idx => $m)
                                <tr data-search="{{ mb_strtolower($m->full_name . ' ' . $m->university_name . ' ' . $m->faculty . ' ' . $m->department . ' ' . $m->exact_specialization . ' ' . $m->specialization) }}">
                                    <td class="text-center fw-bold">{{ $n($idx + 1) }}</td>
                                    <td class="fw-bold">{{ $m->full_name }}</td>
                                    <td>{{ $m->university_name ?: '—' }}</td>
                                    <td>
                                        <div>{{ $m->faculty ?: '—' }}</div>
                                        @if($m->department)<div class="small text-muted">{{ $m->department }}</div>@endif
                                    </td>
                                    <td><span class="badge bg-light text-dark border">{{ $m->academic_rank ?: '—' }}</span></td>
                                    <td>{{ $m->exact_specialization ?: ($m->specialization ?: '—') }}</td>
                                    <td class="text-center fw-bold">{{ $nf($m->active_assignments) }}</td>
                                    <td class="text-center fw-bold text-primary">{{ $nf($m->evaluated_count) }}</td>
                                    <td class="text-center text-success fw-bold">{{ $nf($m->positive_count) }}</td>
                                    <td class="text-center text-danger">{{ $nf($m->negative_count) }}</td>
                                    <td class="text-center text-warning">{{ $nf($m->apologized_count) }}</td>
                                    <td class="text-center fw-bold">{{ $nf($m->total_reward_syp) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="12" class="text-center py-4 text-muted">لا يوجد أعضاء هيئة تدريسية مطابقون للفلاتر الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- 4. الإنتاج العلمي والتظلمات والاعتذارات                             --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'scientific_production' ? 'show active' : '' }}" id="tab-pane-scientific_production" role="tabpanel">
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4 col-lg-2"><div class="rpt-kpi-card"><div class="rpt-kpi-label">إجمالي اللجان</div><div class="rpt-kpi-num">{{ $nf($spReport['total_committees']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="rpt-kpi-card"><div class="rpt-kpi-label">اللجان الأساسية</div><div class="rpt-kpi-num">{{ $nf($spReport['first_round_count']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="rpt-kpi-card is-gold"><div class="rpt-kpi-label">لجان التظلم</div><div class="rpt-kpi-num">{{ $nf($spReport['appeal_count']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="rpt-kpi-card is-gold"><div class="rpt-kpi-label">مقبول (يرقى)</div><div class="rpt-kpi-num">{{ $nf($spReport['approved_count']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="rpt-kpi-card"><div class="rpt-kpi-label">مرفوض (لا يرقى)</div><div class="rpt-kpi-num">{{ $nf($spReport['rejected_count']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg-2"><div class="rpt-kpi-card"><div class="rpt-kpi-label">مقاعد الاعتذارات</div><div class="rpt-kpi-num">{{ $nf($spReport['apologized_slots']) }}</div></div></div>
            </div>

            <div class="rpt-card">
                <div class="rpt-card-header">
                    <span><i class="fas fa-microscope ms-2"></i> سجل لجان فحص الإنتاج العلمي والتظلمات</span>
                    <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'scientific_production']) }}" class="btn btn-sm mohe-btn-gold">
                        <i class="fas fa-file-pdf ms-1"></i> تنزيل PDF
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0 rpt-table">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>المرشح</th>
                                <th>الجامعة</th>
                                <th>التخصص</th>
                                <th class="text-center">الدورة</th>
                                <th class="text-center">رقم القرار</th>
                                <th class="text-center">يرقى / لا يرقى / اعتذار</th>
                                <th class="text-center">النتيجة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($spReport['committees'] as $idx => $comm)
                                @php
                                    $evs = $comm->evaluators;
                                    $pos = $evs->where('status', 'positive')->count();
                                    $neg = $evs->where('status', 'negative')->count();
                                    $apo = $evs->where('status', 'apologized')->count();
                                    $outLbl = match($comm->status) {
                                        'approved' => 'يرقى / مقبول',
                                        'rejected' => 'لا يرقى / مرفوض',
                                        'superseded' => 'ملغاة لتظلم لاحق',
                                        default => 'قيد التقييم',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $n($idx + 1) }}</td>
                                    <td class="fw-bold">{{ $comm->application?->candidate?->full_name ?? '—' }}</td>
                                    <td>{{ $comm->application?->workUniversity?->name ?? '—' }}</td>
                                    <td>{{ $comm->candidate_specialization ?: '—' }}</td>
                                    <td class="text-center">{{ $comm->round_number > 1 ? 'تظلم ' . $n($comm->round_number) : 'أساسية' }}</td>
                                    <td class="text-center">{{ $comm->decision_no ? $n($comm->decision_no) : '—' }}</td>
                                    <td class="text-center">{{ $nf($pos) }} / {{ $nf($neg) }} / {{ $nf($apo) }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $outLbl }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد لجان إنتاج علمي مسجلة حالياً ضمن النطاق المختار.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- 5. المكافآت المالية (شام كاش)                                    --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'financial' ? 'show active' : '' }}" id="tab-pane-financial" role="tabpanel">
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4 col-lg"><div class="rpt-kpi-card"><div class="rpt-kpi-label">عدد الاستحقاقات</div><div class="rpt-kpi-num">{{ $nf($financialReport['total_items']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg"><div class="rpt-kpi-card is-gold"><div class="rpt-kpi-label">إجمالي المبالغ (ل.س)</div><div class="rpt-kpi-num" style="font-size:1.35rem;">{{ $nf($financialReport['total_amount_syp']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg"><div class="rpt-kpi-card"><div class="rpt-kpi-label">المصروف (ل.س)</div><div class="rpt-kpi-num" style="font-size:1.35rem;">{{ $nf($financialReport['paid_amount_syp']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg"><div class="rpt-kpi-card"><div class="rpt-kpi-label">قيد الصرف (ل.س)</div><div class="rpt-kpi-num" style="font-size:1.35rem;">{{ $nf($financialReport['unpaid_amount_syp']) }}</div></div></div>
                <div class="col-6 col-md-4 col-lg"><div class="rpt-kpi-card is-gold"><div class="rpt-kpi-label">بلا حساب شام كاش</div><div class="rpt-kpi-num">{{ $nf($financialReport['missing_sham_cash']) }}</div></div></div>
            </div>

            <div class="rpt-card">
                <div class="rpt-card-header">
                    <span><i class="fas fa-wallet ms-2"></i> كشف مكافآت المقيمين وحسابات شام كاش</span>
                    <div class="d-flex gap-2">
                        <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'financial']) }}" class="btn btn-sm mohe-btn-gold">
                            <i class="fas fa-file-pdf ms-1"></i> تنزيل PDF
                        </a>
                        <a href="{{ $buildExportUrl('admin.reports.excel', ['report_type' => 'financial']) }}" class="btn btn-sm btn-light">
                            <i class="fas fa-file-excel text-success ms-1"></i> Excel
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0 rpt-table">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>المقيم</th>
                                <th>الجامعة</th>
                                <th class="text-center">الشهر</th>
                                <th>المرشح</th>
                                <th class="text-center">حساب شام كاش</th>
                                <th class="text-center">المبلغ (ل.س)</th>
                                <th class="text-center">الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($financialReport['items'] as $idx => $it)
                                <tr>
                                    <td class="text-center">{{ $n($idx + 1) }}</td>
                                    <td class="fw-bold">{{ $it->facultyMember?->full_name ?? $it->evaluator_name_snapshot }}</td>
                                    <td>{{ $it->facultyMember?->university_name ?? '—' }}</td>
                                    <td class="text-center">{{ $n($it->reward_month ?? '—') }}</td>
                                    <td>{{ $it->committee?->application?->candidate?->full_name ?? '—' }}</td>
                                    <td class="text-center">{{ $it->facultyMember?->sham_cash_account ? $n($it->facultyMember->sham_cash_account) : 'غير مسجل' }}</td>
                                    <td class="text-center fw-bold">{{ $nf($it->reward_amount) }}</td>
                                    <td class="text-center">
                                        @if($it->payout_status === 'paid')
                                            <span class="badge bg-success">تم الصرف</span>
                                        @else
                                            <span class="badge bg-warning text-dark">قيد الصرف</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد استحقاقات مالية مسجلة حالياً ضمن النطاق المختار.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- 6. القرارات الصادرة والمقابلات الشفهية                           --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'decisions_interviews' ? 'show active' : '' }}" id="tab-pane-decisions_interviews" role="tabpanel">
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3"><div class="rpt-kpi-card is-gold"><div class="rpt-kpi-label">إجمالي القرارات</div><div class="rpt-kpi-num">{{ $nf($decisionsInterviewsReport['decisions_count']) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="rpt-kpi-card"><div class="rpt-kpi-label">بانتظار المقابلة</div><div class="rpt-kpi-num">{{ $nf($decisionsInterviewsReport['awaiting_interview_count']) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="rpt-kpi-card"><div class="rpt-kpi-label">مقابلات محددة الموعد</div><div class="rpt-kpi-num">{{ $nf($decisionsInterviewsReport['scheduled_count']) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="rpt-kpi-card is-gold"><div class="rpt-kpi-label">مؤهلون بعد المقابلة</div><div class="rpt-kpi-num">{{ $nf($decisionsInterviewsReport['passed_interviews_count']) }}</div></div></div>
            </div>

            <div class="rpt-card">
                <div class="rpt-card-header">
                    <span><i class="fas fa-stamp ms-2"></i> سجل القرارات الوزارية الصادرة</span>
                    <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'decisions_interviews']) }}" class="btn btn-sm mohe-btn-gold">
                        <i class="fas fa-file-pdf ms-1"></i> تنزيل PDF
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0 rpt-table">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>المرشح</th>
                                <th>الجامعة</th>
                                <th>نوع القرار</th>
                                <th class="text-center">رقم القرار</th>
                                <th class="text-center">التاريخ</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($decisionsInterviewsReport['decisions'] as $idx => $dec)
                                @php
                                    $decNo = $dec->decision_no ?: $dec->eligibility_decision_no;
                                    $decDate = $dec->decision_date ?: $dec->eligibility_decision_date;
                                    $decKind = $dec->decision_no ? 'قرار نهائي' : ($dec->eligibility_decision_no ? 'قرار أهلية' : 'قرار وزاري');
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $n($idx + 1) }}</td>
                                    <td class="fw-bold">{{ $dec->application?->candidate?->full_name ?? '—' }}</td>
                                    <td>{{ $dec->application?->workUniversity?->name ?? '—' }}</td>
                                    <td>{{ $decKind }}</td>
                                    <td class="text-center fw-bold">{{ $n($decNo ?: '—') }}</td>
                                    <td class="text-center">{{ $n($decDate ? \Carbon\Carbon::parse($decDate)->format('Y/m/d') : '—') }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit((string) ($dec->notes ?: '—'), 80) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد قرارات صادرة مسجلة حالياً.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- 7. التقرير الوزاري الشامل الموحد                                --}}
        {{-- ================================================================ --}}
        <div class="tab-pane fade {{ $activeType === 'comprehensive' ? 'show active' : '' }}" id="tab-pane-comprehensive" role="tabpanel">
            <div class="rpt-card p-4 text-center">
                <div class="mb-3">
                    <i class="fas fa-book-open fa-3x" style="color: var(--heritage-gold, #b8964c);"></i>
                </div>
                <h3 class="h5 fw-bold mb-2" style="color: var(--mohe-primary-dark, #0f1b2d);">
                    الملف التنفيذي الوزاري الشامل الموحد (PDF Multi-Section Dossier)
                </h3>
                <p class="text-muted mx-auto mb-3" style="max-width: 680px;">
                    يجمع هذا الملف كافة المحاور الرسمية في وثيقة واحدة منسقة بترويسة الجمهورية العربية السورية، وأرقام هندية رسمية، وترقيم صفحات متسلسل، وتذييل التواقيع المعتمدة من إعدادات الموقع:
                </p>
                <div class="d-flex justify-content-center flex-wrap gap-2 mb-4">
                    <span class="badge bg-light text-dark border px-3 py-2">١. المؤشرات والمنحنى الشهري</span>
                    <span class="badge bg-light text-dark border px-3 py-2">٢. مصفوفة الجامعات والمسارات السبع</span>
                    <span class="badge bg-light text-dark border px-3 py-2">٣. سجل الكادر التدريسي وتقييماته</span>
                    <span class="badge bg-light text-dark border px-3 py-2">٤. لجان الإنتاج العلمي والاعتذارات</span>
                    <span class="badge bg-light text-dark border px-3 py-2">٥. المكافآت المالية (شام كاش)</span>
                    <span class="badge bg-light text-dark border px-3 py-2">٦. القرارات والمقابلات والاعتماد الرسمي</span>
                </div>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'comprehensive']) }}" class="btn mohe-btn-gold px-4 py-2">
                        <i class="fas fa-file-pdf ms-1"></i> تنزيل التقرير الوزاري الشامل PDF
                    </a>
                    <a href="{{ $buildExportUrl('admin.reports.pdf', ['report_type' => 'comprehensive', 'preview' => 1]) }}" target="_blank" rel="noopener" class="btn mohe-btn-primary px-4 py-2">
                        <i class="fas fa-eye ms-1"></i> معاينة في المتصفح
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('reportsFilterForm');
    const reportTypeSelect = document.getElementById('fltReportType');
    const btnPdf = document.getElementById('btnExportPdf');
    const btnPreview = document.getElementById('btnPreviewPdf');
    const btnExcel = document.getElementById('btnExportExcel');
    const btnComprehensive = document.getElementById('btnExportComprehensive');

    const pdfBase = @json(route('admin.reports.pdf'));
    const excelBase = @json(route('admin.reports.excel'));

    function syncExportLinks() {
        if (!form) return;
        const params = new URLSearchParams(new FormData(form));
        if (btnPdf) btnPdf.href = pdfBase + '?' + params.toString();
        if (btnExcel) btnExcel.href = excelBase + '?' + params.toString();

        const previewParams = new URLSearchParams(params);
        previewParams.set('preview', '1');
        if (btnPreview) btnPreview.href = pdfBase + '?' + previewParams.toString();

        const compParams = new URLSearchParams(params);
        compParams.set('report_type', 'comprehensive');
        if (btnComprehensive) btnComprehensive.href = pdfBase + '?' + compParams.toString();
    }

    document.querySelectorAll('.rpt-sync-filter').forEach(function (el) {
        el.addEventListener('change', syncExportLinks);
    });

    // مزامنة تبويب العرض المختار مع نوع التقرير في أزرار التنزيل
    document.querySelectorAll('#reportSectionTabs button[data-report-key]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            if (reportTypeSelect) {
                reportTypeSelect.value = btn.getAttribute('data-report-key') || 'executive';
                syncExportLinks();
            }
        });
    });

    // فلتر البحث الحي في جدول الجامعات
    const uniSearch = document.getElementById('uniSearchInput');
    if (uniSearch) {
        uniSearch.addEventListener('input', function () {
            const q = uniSearch.value.trim().toLowerCase();
            document.querySelectorAll('#universitiesMatrixTable tbody tr[data-search]').forEach(function (row) {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
            });
        });
    }

    // فلتر البحث الحي في جدول أعضاء الهيئة التدريسية
    const facSearch = document.getElementById('facultySearchInput');
    if (facSearch) {
        facSearch.addEventListener('input', function () {
            const q = facSearch.value.trim().toLowerCase();
            document.querySelectorAll('#facultyMembersTable tbody tr[data-search]').forEach(function (row) {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush

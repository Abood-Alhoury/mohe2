@extends('layouts.admin')

@section('title', 'التقارير الرسمية — مجلس التعليم العالي')

@php
    $activeType = ($filters['report_type'] ?? 'summary') === 'faculty' ? 'faculty' : 'summary';
    $uniRows = collect($universityMatrix['rows'] ?? []);
    $visibleUniRows = $selectedUniversity
        ? $uniRows
        : $uniRows->filter(fn ($r) => ($r['total'] ?? 0) > 0 || ($r['sp_applications'] ?? 0) > 0)->values();
    $uniTotals = $universityMatrix['totals'] ?? [];
    $facSummary = $facultyReport['summary'] ?? [];
    $facTotal = max(0, (int) ($facSummary['total_members'] ?? 0));

    $pdfUrl = route('admin.reports.pdf', array_filter([
        'report_type'   => $activeType,
        'university_id' => $filters['university_id'] ?? null,
        'year'          => ($filters['year'] ?? 'all') !== 'all' ? $filters['year'] : null,
    ]));
@endphp

@push('styles')
<style>
    .simple-reports-wrap {
        max-width: 1120px;
        margin: 0 auto;
        font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;
    }

    /* شريط التحكم المبسط والهادئ */
    .rpt-toolbar-card {
        background: #ffffff;
        border: 1px solid #dfe5ec;
        border-radius: 10px;
        padding: 14px 18px;
        margin-bottom: 18px;
        box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
    }

    .rpt-switch-group {
        display: inline-flex;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 3px;
        gap: 4px;
    }

    .rpt-switch-btn {
        padding: 7px 15px;
        border-radius: 6px;
        font-size: 0.9rem;
        font-weight: 500;
        color: #475569;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .rpt-switch-btn:hover {
        color: var(--mohe-primary, #0f1b2d);
    }

    .rpt-switch-btn.active {
        background: var(--mohe-primary, #0f1b2d);
        color: #ffffff !important;
    }

    .rpt-filter-select {
        height: 38px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #1e293b;
        font-size: 0.88rem;
        font-weight: 400;
        padding: 0 12px;
        min-width: 190px;
    }

    .rpt-filter-select:focus {
        border-color: var(--mohe-primary, #0f1b2d);
        box-shadow: 0 0 0 3px var(--mohe-tint-bg-strong);
    }

    .rpt-act-btn {
        height: 38px;
        padding: 0 15px;
        border-radius: 8px;
        font-size: 0.88rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none !important;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .rpt-act-outline {
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
    }

    .rpt-act-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .rpt-act-primary {
        background: var(--mohe-primary, #0f1b2d);
        color: #ffffff !important;
        border: 1px solid var(--mohe-primary, #0f1b2d);
    }

    .rpt-act-primary:hover {
        background: var(--mohe-primary-dark, #091524);
        border-color: var(--mohe-primary-dark, #091524);
    }

    /* ورقة التقرير الوزاري الرسمي (بالهيدر والفوتر الخاصين بالوزارة) */
    .mohe-report-paper {
        background: #ffffff;
        border: 1px solid #d8e0e8;
        border-radius: 10px;
        padding: 28px 34px 24px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        color: #1e293b;
    }

    /* الهيدر الرسمي للوزارة */
    .ministry-header-tbl {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
    }

    .ministry-header-tbl td {
        vertical-align: middle;
        padding: 0;
    }

    .ministry-hdr-ar {
        width: 39%;
        text-align: right;
        font-size: 0.94rem;
        font-weight: 600;
        line-height: 1.65;
        color: #0f172a;
    }

    .ministry-hdr-logo {
        width: 22%;
        text-align: center;
    }

    .ministry-hdr-logo img {
        width: 74px;
        max-height: 68px;
        object-fit: contain;
        display: inline-block;
    }

    .ministry-hdr-en {
        width: 39%;
        text-align: left;
        direction: ltr;
        font-size: 0.88rem;
        font-weight: 600;
        line-height: 1.6;
        color: #0f172a;
    }

    .ministry-divider {
        border: none;
        border-top: 2px solid var(--mohe-primary, #0f1b2d);
        margin: 10px 0 3px;
    }

    .ministry-divider-thin {
        border: none;
        border-top: 1px solid #b8964c;
        margin: 0 0 18px;
    }

    .report-doc-heading {
        text-align: center;
        margin-bottom: 20px;
    }

    .report-doc-heading h2 {
        font-size: 1.24rem;
        font-weight: 600;
        color: var(--mohe-primary, #0f1b2d);
        margin: 0 0 6px;
    }

    .report-doc-meta {
        font-size: 0.85rem;
        font-weight: 400;
        color: #526071;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 14px;
    }

    /* ملخص رقمي هادئ وبسيط */
    .report-kpi-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 22px;
    }

    @media (max-width: 768px) {
        .report-kpi-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .report-kpi-box {
        background: #fafbfc;
        border: 1px solid #dfe5ec;
        border-top: 2.5px solid var(--mohe-primary, #0f1b2d);
        border-radius: 8px;
        padding: 12px 14px;
        text-align: center;
    }

    .report-kpi-val {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--mohe-primary, #0f1b2d);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .report-kpi-lbl {
        font-size: 0.84rem;
        font-weight: 400;
        color: #526071;
    }

    /* عناوين الأقسام والجداول الرسمية */
    .report-sec-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--mohe-primary, #0f1b2d);
        padding: 6px 12px;
        background: #f8fafc;
        border-right: 3px solid var(--mohe-primary, #0f1b2d);
        border-bottom: 1px solid #e2e8f0;
        margin: 0 0 12px;
    }

    .report-clean-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 22px;
        font-size: 0.88rem;
    }

    .report-clean-table th {
        background: #f4f6f9;
        color: #1e293b;
        font-weight: 600;
        padding: 9px 10px;
        border: 1px solid #d5dde6;
        text-align: center;
        white-space: nowrap;
    }

    .report-clean-table th.tr-right,
    .report-clean-table td.tr-right {
        text-align: right;
    }

    .report-clean-table td {
        padding: 8px 10px;
        border: 1px solid #e2e8f0;
        color: #1e293b;
        font-weight: 400;
        text-align: center;
        vertical-align: middle;
    }

    .report-clean-table tbody tr:nth-child(even) td {
        background: #fbfcfd;
    }

    .report-clean-table tfoot td {
        background: #f1f5f9 !important;
        font-weight: 600;
        color: var(--mohe-primary, #0f1b2d);
        border-top: 1.5px solid #94a3b8;
    }

    /* الفوتر الرسمي للوزارة (التواقيع والتذييل المؤسسي) */
    .ministry-signatures {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        margin-top: 28px;
        padding-top: 16px;
        border-top: 1px solid #dfe5ec;
        text-align: center;
    }

    .ministry-sig-role {
        font-size: 0.86rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 4px;
    }

    .ministry-sig-name {
        font-size: 0.86rem;
        font-weight: 400;
        color: #475569;
        margin-bottom: 22px;
    }

    .ministry-sig-line {
        font-size: 0.76rem;
        color: #94a3b8;
        border-top: 1px dashed #cbd5e1;
        padding-top: 4px;
        width: 75%;
        margin: 0 auto;
    }

    .ministry-footer-bar {
        margin-top: 20px;
        padding-top: 10px;
        border-top: 1.5px solid var(--mohe-primary, #0f1b2d);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 0.78rem;
        color: #64748b;
    }

    @media print {
        .simple-reports-wrap {
            max-width: 100% !important;
            margin: 0 !important;
        }
        .mohe-report-paper {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="simple-reports-wrap" dir="rtl">

    {{-- 1. شريط اختيار التقرير والفلاتر المبسطة (يُخفى عند الطباعة) --}}
    <div class="rpt-toolbar-card no-print">
        <form method="GET" action="{{ route('admin.reports.index') }}" id="simpleReportsForm" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <input type="hidden" name="report_type" value="{{ $activeType }}">

            {{-- اختيار نوع التقرير (تقريران أساسيان واضحان فقط) --}}
            <div class="rpt-switch-group">
                <a href="{{ route('admin.reports.index', array_filter(['report_type' => 'summary', 'university_id' => $filters['university_id'], 'year' => $filters['year'] !== 'all' ? $filters['year'] : null])) }}"
                   class="rpt-switch-btn {{ $activeType === 'summary' ? 'active' : '' }}">
                    <i class="fa-solid fa-building-columns"></i>
                    <span>الجامعات والإنتاج العلمي</span>
                </a>
                <a href="{{ route('admin.reports.index', array_filter(['report_type' => 'faculty', 'university_id' => $filters['university_id'], 'year' => $filters['year'] !== 'all' ? $filters['year'] : null])) }}"
                   class="rpt-switch-btn {{ $activeType === 'faculty' ? 'active' : '' }}">
                    <i class="fa-solid fa-user-tie"></i>
                    <span>أعضاء الهيئة التدريسية</span>
                </a>
            </div>

            {{-- فلتران بسيطان: الجامعة والسنة --}}
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select name="university_id" class="form-select rpt-filter-select" onchange="this.form.submit()" aria-label="تصفية حسب الجامعة">
                    <option value="">كافة الجامعات</option>
                    @foreach($universitiesGrouped as $groupLabel => $groupUnis)
                        @if($groupUnis->isNotEmpty())
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($groupUnis as $uni)
                                    <option value="{{ $uni->id }}" {{ (int) ($filters['university_id'] ?? 0) === (int) $uni->id ? 'selected' : '' }}>
                                        {{ $uni->official_label ?? $uni->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>

                <select name="year" class="form-select rpt-filter-select" style="min-width: 135px;" onchange="this.form.submit()" aria-label="تصفية حسب السنة">
                    <option value="all">كافة السنوات</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ (string) ($filters['year'] ?? 'all') === (string) $y ? 'selected' : '' }}>عام {{ $y }}</option>
                    @endforeach
                </select>

                <button type="button" onclick="window.print()" class="rpt-act-btn rpt-act-outline" title="طباعة التقرير">
                    <i class="fa-solid fa-print"></i>
                    <span>طباعة</span>
                </button>

                <a href="{{ $pdfUrl }}" class="rpt-act-btn rpt-act-primary" title="تنزيل نسخة PDF رسمية">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>تنزيل PDF</span>
                </a>
            </div>
        </form>
    </div>

    {{-- 2. ورقة التقرير الرسمي بهيدر وفوتر الوزارة المعتمدين --}}
    <div class="mohe-report-paper">

        {{-- الهيدر الرسمي لوزارة التعليم العالي --}}
        <table class="ministry-header-tbl">
            <tr>
                <td class="ministry-hdr-ar">
                    <div>{{ $officials['country_header_ar'] ?? 'الجمهورية العربية السورية' }}</div>
                    <div>وزارة التعليم العالي والبحث العلمي</div>
                    <div>{{ $officials['council_header_ar'] ?? 'مجلس التعليم العالي' }}</div>
                    <div style="font-weight: 400; font-size: 0.84rem; color: #475569;">{{ $officials['committee_header_ar'] ?? 'لجنة التأهيل ومعادلة الدرجات العلمية' }}</div>
                </td>
                <td class="ministry-hdr-logo">
                    @if(file_exists(public_path('assets/syrian_eagle_gold.png')))
                        <img src="{{ asset('assets/syrian_eagle_gold.png') }}?v=20261210" alt="شعار الجمهورية العربية السورية">
                    @else
                        <img src="{{ asset('assets/logo.jpg') }}" alt="شعار الوزارة">
                    @endif
                </td>
                <td class="ministry-hdr-en">
                    <div>{{ $officials['country_header_en'] ?? 'Syrian Arab Republic' }}</div>
                    <div>Ministry of Higher Education</div>
                    <div>{{ $officials['council_header_en'] ?? 'Council of Higher Education' }}</div>
                </td>
            </tr>
        </table>
        <hr class="ministry-divider">
        <hr class="ministry-divider-thin">

        {{-- عنوان التقرير ونطاقه --}}
        <div class="report-doc-heading">
            <h2>{{ $filters['report_title'] }}</h2>
            <div class="report-doc-meta">
                <span>النطاق: <strong>{{ $selectedUniversity ? ($selectedUniversity->official_label ?? $selectedUniversity->name) : 'كافة الجامعات السورية' }}</strong></span>
                <span>•</span>
                <span>الفترة: <strong>{{ ($filters['year'] ?? 'all') !== 'all' ? ('عام ' . $filters['year']) : 'كافة السنوات' }}</strong></span>
                <span>•</span>
                <span>تاريخ الاستخراج: <strong dir="ltr">{{ now()->format('Y/m/d') }}</strong></span>
            </div>
        </div>

        @if($activeType === 'summary')
            {{-- =====================================================================
                 التقرير الأساسي (1): طلبات الجامعات (ماجستير داخلي وخارجي) والإنتاج العلمي
                 ===================================================================== --}}
            <div class="report-kpi-strip">
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($uniTotals['total'] ?? $totalApps) }}</div>
                    <div class="report-kpi-lbl">إجمالي الطلبات المقدّمة</div>
                </div>
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($uniTotals['sp_applications'] ?? 0) }}</div>
                    <div class="report-kpi-lbl">عدد طلبات الإنتاج العلمي</div>
                </div>
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($uniTotals['syrian_master_total'] ?? 0) }}</div>
                    <div class="report-kpi-lbl">طلبات الماجستير الداخلي</div>
                </div>
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($uniTotals['foreign_master_total'] ?? 0) }}</div>
                    <div class="report-kpi-lbl">طلبات الماجستير الخارجي</div>
                </div>
            </div>

            <h3 class="report-sec-title">أولاً: توزيع الطلبات المقدّمة من الجامعات (ماجستير داخلي وخارجي والإنتاج العلمي)</h3>
            <div class="table-responsive">
                <table class="report-clean-table">
                    <thead>
                        <tr>
                            <th style="width: 42px;">#</th>
                            <th class="tr-right">الجامعة</th>
                            <th>إجمالي الطلبات</th>
                            <th>ماجستير داخلي (نظري)</th>
                            <th>ماجستير داخلي (تطبيقي)</th>
                            <th>إجمالي الماجستير الداخلي</th>
                            <th>ماجستير خارجي</th>
                            <th>دكتوراه</th>
                            <th>سماح بالتدريس</th>
                            <th>طلبات الإنتاج العلمي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($visibleUniRows as $idx => $row)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="tr-right" style="font-weight: 500;">{{ $row['university_name'] }}</td>
                                <td style="font-weight: 600;">{{ $row['total'] }}</td>
                                <td>{{ $row['syrian_master_theo'] }}</td>
                                <td>{{ $row['syrian_master_app'] }}</td>
                                <td style="font-weight: 600;">{{ $row['syrian_master_total'] }}</td>
                                <td style="font-weight: 600;">{{ $row['foreign_master_total'] }}</td>
                                <td>{{ $row['phd_total'] }}</td>
                                <td>{{ $row['faculty_perm'] }}</td>
                                <td style="font-weight: 600;">{{ $row['sp_applications'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-4 text-muted">لا توجد طلبات مسجّلة ضمن النطاق المحدد حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($visibleUniRows->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="2" class="tr-right">الإجمالي العام</td>
                                <td>{{ $uniTotals['total'] ?? 0 }}</td>
                                <td>{{ $uniTotals['syrian_master_theo'] ?? 0 }}</td>
                                <td>{{ $uniTotals['syrian_master_app'] ?? 0 }}</td>
                                <td>{{ $uniTotals['syrian_master_total'] ?? 0 }}</td>
                                <td>{{ $uniTotals['foreign_master_total'] ?? 0 }}</td>
                                <td>{{ $uniTotals['phd_total'] ?? 0 }}</td>
                                <td>{{ $uniTotals['faculty_perm'] ?? 0 }}</td>
                                <td>{{ $uniTotals['sp_applications'] ?? 0 }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <h3 class="report-sec-title">ثانياً: ملخص حالة لجان فحص الإنتاج العلمي</h3>
            <div class="table-responsive">
                <table class="report-clean-table">
                    <thead>
                        <tr>
                            <th>عدد طلبات الإنتاج العلمي</th>
                            <th>إجمالي اللجان المشكّلة</th>
                            <th>لجان موافق عليها</th>
                            <th>لجان قيد التقييم</th>
                            <th>لجان مرفوضة</th>
                            <th>إجمالي التقييمات المنجزة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight: 600;">{{ $uniTotals['sp_applications'] ?? 0 }}</td>
                            <td>{{ $spReport['total_committees'] ?? 0 }}</td>
                            <td>{{ $spReport['approved_count'] ?? 0 }}</td>
                            <td>{{ $spReport['pending_count'] ?? 0 }}</td>
                            <td>{{ $spReport['rejected_count'] ?? 0 }}</td>
                            <td>{{ $spReport['evaluated_slots'] ?? 0 }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @else
            {{-- =====================================================================
                 التقرير الأساسي (2): أعضاء الهيئة التدريسية (أعدادهم ومقاييسهم وتفاصيلهم)
                 ===================================================================== --}}
            <div class="report-kpi-strip">
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($facTotal) }}</div>
                    <div class="report-kpi-lbl">إجمالي أعضاء الهيئة التدريسية</div>
                </div>
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($facSummary['eligible_members'] ?? 0) }}</div>
                    <div class="report-kpi-lbl">المؤهلون لتقييم الإنتاج العلمي</div>
                </div>
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($facSummary['members_assigned'] ?? 0) }}</div>
                    <div class="report-kpi-lbl">الأعضاء المكلّفون بالتقييم</div>
                </div>
                <div class="report-kpi-box">
                    <div class="report-kpi-val">{{ number_format($facSummary['sum_evaluated'] ?? 0) }}</div>
                    <div class="report-kpi-lbl">إجمالي التقييمات المنجزة</div>
                </div>
            </div>

            <div class="row g-3 mb-2">
                <div class="col-md-5">
                    <h3 class="report-sec-title">أولاً: مقاييس التوزيع حسب المرتبة العلمية</h3>
                    <table class="report-clean-table">
                        <thead>
                            <tr>
                                <th class="tr-right">المرتبة العلمية</th>
                                <th style="width: 85px;">العدد</th>
                                <th style="width: 90px;">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($facultyReport['rank_breakdown'] as $rk)
                                @php
                                    $rkPct = $facTotal > 0 ? round(($rk->cnt / $facTotal) * 100, 1) : 0;
                                @endphp
                                <tr>
                                    <td class="tr-right" style="font-weight: 500;">{{ $rk->academic_rank ?: 'غير محددة' }}</td>
                                    <td>{{ $rk->cnt }}</td>
                                    <td>{{ $rkPct }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted py-3">لا توجد بيانات مسجّلة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="col-md-7">
                    <h3 class="report-sec-title">ثانياً: توزيع أعضاء الهيئة التدريسية حسب الجامعة</h3>
                    <table class="report-clean-table">
                        <thead>
                            <tr>
                                <th class="tr-right">الجامعة</th>
                                <th>إجمالي الأعضاء</th>
                                <th>المؤهلون</th>
                                <th>التكليفات</th>
                                <th>التقييمات المنجزة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($facultyReport['by_university'] as $fu)
                                <tr>
                                    <td class="tr-right" style="font-weight: 500;">{{ $fu->university_name ?: 'غير محددة' }}</td>
                                    <td style="font-weight: 600;">{{ $fu->total_members }}</td>
                                    <td>{{ $fu->eligible_members }}</td>
                                    <td>{{ $fu->total_assigned }}</td>
                                    <td>{{ $fu->total_evaluated }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted py-3">لا توجد بيانات مسجّلة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <h3 class="report-sec-title">
                ثالثاً: تفاصيل أعضاء الهيئة التدريسية
                @if(!empty($facultyReport['showing_limited']))
                    <span class="text-muted" style="font-size: 0.8rem; font-weight: 400;">(عرض أول 150 عضو في المعاينة — نسخة PDF تتضمن الكشف الكامل: {{ number_format($facultyReport['total_matched']) }} عضو)</span>
                @endif
            </h3>
            <div class="table-responsive">
                <table class="report-clean-table">
                    <thead>
                        <tr>
                            <th style="width: 42px;">#</th>
                            <th class="tr-right">الاسم الكامل</th>
                            <th class="tr-right">الجامعة</th>
                            <th class="tr-right">الكلية</th>
                            <th>المرتبة العلمية</th>
                            <th class="tr-right">الاختصاص</th>
                            <th>التكليفات</th>
                            <th>المنجز</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($facultyReport['members'] as $idx => $m)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="tr-right" style="font-weight: 500;">{{ $m->full_name }}</td>
                                <td class="tr-right">{{ $m->university_name ?: '—' }}</td>
                                <td class="tr-right">{{ $m->faculty ?: '—' }}</td>
                                <td>{{ $m->academic_rank ?: '—' }}</td>
                                <td class="tr-right">{{ $m->exact_specialization ?: ($m->specialization ?: '—') }}</td>
                                <td>{{ $m->active_assignments }}</td>
                                <td>{{ $m->evaluated_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-4 text-muted">لا يوجد أعضاء هيئة تدريسية مطابقون للنطاق المحدد.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        {{-- الفوتر الرسمي للوزارة (التواقيع والتذييل) --}}
        <div class="ministry-signatures">
            <div>
                <div class="ministry-sig-role">{{ $officials['director_title'] ?? 'مدير تعادل الشهادات' }}</div>
                <div class="ministry-sig-name">{{ $officials['director_name'] ?? '—' }}</div>
                <div class="ministry-sig-line">التوقيع والختم الرسمي</div>
            </div>
            <div>
                <div class="ministry-sig-role">{{ $officials['committee_chair_title'] ?? 'رئيس لجنة التعادل' }}</div>
                <div class="ministry-sig-name">{{ $officials['committee_chair_name'] ?? '—' }}</div>
                <div class="ministry-sig-line">التدقيق والاعتماد</div>
            </div>
            <div>
                <div class="ministry-sig-role">{{ $officials['secretary_title'] ?? 'أمين مجلس التعليم العالي' }}</div>
                <div class="ministry-sig-name">{{ $officials['secretary_name'] ?? '—' }}</div>
                <div class="ministry-sig-line">المصادقة النهائية</div>
            </div>
        </div>

        <div class="ministry-footer-bar">
            <span>{{ $officials['country_header_ar'] ?? 'الجمهورية العربية السورية' }} — وزارة التعليم العالي والبحث العلمي — {{ $officials['council_header_ar'] ?? 'مجلس التعليم العالي' }}</span>
            <span>تاريخ الإصدار: <span dir="ltr">{{ now()->format('Y/m/d H:i') }}</span></span>
        </div>
    </div>

</div>
@endsection

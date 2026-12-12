<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $filters['report_title'] }} — وزارة التعليم العالي والبحث العلمي</title>
    @php
        $activeType = ($filters['report_type'] ?? 'summary') === 'faculty' ? 'faculty' : 'summary';
        $isGreen = ($themeMode ?? \App\Models\SiteSetting::SITE_THEME_BLUE) === \App\Models\SiteSetting::SITE_THEME_GREEN;
        $cPrimary = $isGreen ? '#094239' : '#18263d';
        $cGold = '#b8964c';
        $fontStack = "'IBMPlexArabicLocal', 'TajawalLocal', 'Traditional Arabic', 'Tahoma', sans-serif";

        $uniRows = collect($universityMatrix['rows'] ?? []);
        $visibleUniRows = $selectedUniversity
            ? $uniRows
            : $uniRows->filter(fn ($r) => ($r['total'] ?? 0) > 0 || ($r['sp_applications'] ?? 0) > 0)->values();
        $uniTotals = $universityMatrix['totals'] ?? [];
        $facSummary = $facultyReport['summary'] ?? [];
        $facTotal = max(0, (int) ($facSummary['total_members'] ?? 0));
    @endphp
    <style>
        {!! $localFontFaces ?? '' !!}

        @page {
            size: A4 portrait;
            margin: 14mm 12mm 18mm 12mm;
            @bottom-right {
                content: "{{ $officials['country_header_ar'] ?? 'الجمهورية العربية السورية' }} — وزارة التعليم العالي والبحث العلمي — {{ $officials['council_header_ar'] ?? 'مجلس التعليم العالي' }}";
                font-family: {!! $fontStack !!};
                font-size: 7.5pt;
                color: #475569;
            }
            @bottom-center {
                content: "صفحة " counter(page) " من " counter(pages);
                font-family: {!! $fontStack !!};
                font-size: 8pt;
                color: #334155;
            }
            @bottom-left {
                content: "تاريخ الإصدار: {{ now()->format('Y/m/d') }}";
                font-family: {!! $fontStack !!};
                font-size: 7.5pt;
                color: #475569;
            }
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            direction: rtl;
            font-family: {!! $fontStack !!};
            font-size: 9.5pt;
            line-height: 1.5;
            color: #1e293b;
            background: #ffffff;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .masthead {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .masthead td {
            vertical-align: middle;
            padding: 0;
        }

        .masthead-ar {
            width: 39%;
            text-align: right;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.55;
            color: #0f172a;
        }

        .masthead-logo {
            width: 22%;
            text-align: center;
        }

        .masthead-logo img {
            width: 64px;
            max-height: 58px;
            object-fit: contain;
        }

        .masthead-en {
            width: 39%;
            text-align: left;
            direction: ltr;
            font-size: 9pt;
            font-weight: 700;
            line-height: 1.5;
            color: #0f172a;
        }

        .line-primary {
            border: none;
            border-top: 2px solid {{ $cPrimary }};
            margin: 6px 0 2px;
        }

        .line-gold {
            border: none;
            border-top: 1px solid {{ $cGold }};
            margin: 0 0 12px;
        }

        .doc-title {
            text-align: center;
            margin-bottom: 14px;
        }

        .doc-title h1 {
            margin: 0 0 4px;
            font-size: 13pt;
            font-weight: 700;
            color: {{ $cPrimary }};
        }

        .doc-meta {
            font-size: 8.5pt;
            color: #526071;
        }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
            table-layout: fixed;
            break-inside: avoid;
        }

        .kpi-table td {
            background: #fafbfc;
            border: 1px solid #d8e0e8;
            border-top: 2.5px solid {{ $cPrimary }};
            border-radius: 5px;
            padding: 8px 6px;
            text-align: center;
        }

        .kpi-val {
            font-size: 13.5pt;
            font-weight: 700;
            color: {{ $cPrimary }};
            line-height: 1.2;
        }

        .kpi-lbl {
            font-size: 8pt;
            color: #526071;
            margin-top: 3px;
        }

        .sec-title {
            font-size: 10pt;
            font-weight: 700;
            color: {{ $cPrimary }};
            background: #f8fafc;
            border-right: 3px solid {{ $cPrimary }};
            border-bottom: 1px solid #e2e8f0;
            padding: 5px 10px;
            margin: 12px 0 8px;
            break-after: avoid;
        }

        table.data-tbl {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }

        table.data-tbl thead {
            display: table-header-group;
        }

        table.data-tbl tr {
            break-inside: avoid;
        }

        table.data-tbl th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            padding: 6px 6px;
            border: 1px solid #cbd5e1;
            text-align: center;
        }

        table.data-tbl td {
            padding: 5px 6px;
            border: 1px solid #dbe2ea;
            text-align: center;
            vertical-align: middle;
        }

        table.data-tbl th.tr,
        table.data-tbl td.tr {
            text-align: right;
        }

        table.data-tbl tbody tr:nth-child(even) td {
            background: #fbfcfd;
        }

        table.data-tbl tfoot td {
            background: #eef2f6 !important;
            font-weight: 700;
            color: {{ $cPrimary }};
        }

        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            border-top: 1px solid #d8e0e8;
            break-inside: avoid;
        }

        .signatures td {
            width: 33.33%;
            text-align: center;
            padding-top: 12px;
            vertical-align: top;
        }

        .sig-role {
            font-size: 8.8pt;
            font-weight: 700;
            color: #0f172a;
        }

        .sig-name {
            font-size: 8.5pt;
            color: #475569;
            margin: 3px 0 22px;
        }

        .sig-line {
            font-size: 7.5pt;
            color: #94a3b8;
            border-top: 1px dashed #cbd5e1;
            padding-top: 3px;
            width: 72%;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    {{-- الهيدر الرسمي للوزارة --}}
    <table class="masthead">
        <tr>
            <td class="masthead-ar">
                <div>{{ $officials['country_header_ar'] ?? 'الجمهورية العربية السورية' }}</div>
                <div>وزارة التعليم العالي والبحث العلمي</div>
                <div>{{ $officials['council_header_ar'] ?? 'مجلس التعليم العالي' }}</div>
                <div style="font-size: 8.5pt; font-weight: 400; color: #475569;">{{ $officials['committee_header_ar'] ?? 'لجنة التأهيل ومعادلة الدرجات العلمية' }}</div>
            </td>
            <td class="masthead-logo">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" alt="شعار الجمهورية العربية السورية">
                @endif
            </td>
            <td class="masthead-en">
                <div>{{ $officials['country_header_en'] ?? 'Syrian Arab Republic' }}</div>
                <div>Ministry of Higher Education</div>
                <div>{{ $officials['council_header_en'] ?? 'Council of Higher Education' }}</div>
            </td>
        </tr>
    </table>
    <hr class="line-primary">
    <hr class="line-gold">

    <div class="doc-title">
        <h1>{{ $filters['report_title'] }}</h1>
        <div class="doc-meta">
            النطاق: {{ $selectedUniversity ? ($selectedUniversity->official_label ?? $selectedUniversity->name) : 'كافة الجامعات السورية' }}
            &nbsp;•&nbsp;
            الفترة: {{ ($filters['year'] ?? 'all') !== 'all' ? ('عام ' . $filters['year']) : 'كافة السنوات' }}
            &nbsp;•&nbsp;
            تاريخ الإصدار: {{ now()->format('Y/m/d') }}
        </div>
    </div>

    @if($activeType === 'summary')
        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-val">{{ number_format($uniTotals['total'] ?? $totalApps) }}</div>
                    <div class="kpi-lbl">إجمالي الطلبات المقدّمة</div>
                </td>
                <td>
                    <div class="kpi-val">{{ number_format($uniTotals['sp_applications'] ?? 0) }}</div>
                    <div class="kpi-lbl">عدد طلبات الإنتاج العلمي</div>
                </td>
                <td>
                    <div class="kpi-val">{{ number_format($uniTotals['syrian_master_total'] ?? 0) }}</div>
                    <div class="kpi-lbl">طلبات الماجستير الداخلي</div>
                </td>
                <td>
                    <div class="kpi-val">{{ number_format($uniTotals['foreign_master_total'] ?? 0) }}</div>
                    <div class="kpi-lbl">طلبات الماجستير الخارجي</div>
                </td>
            </tr>
        </table>

        <div class="sec-title">أولاً: توزيع الطلبات المقدّمة من الجامعات (ماجستير داخلي وخارجي والإنتاج العلمي)</div>
        <table class="data-tbl">
            <thead>
                <tr>
                    <th style="width: 28px;">#</th>
                    <th class="tr">الجامعة</th>
                    <th>الإجمالي</th>
                    <th>ماجستير داخلي نظري</th>
                    <th>ماجستير داخلي تطبيقي</th>
                    <th>إجمالي الماجستير الداخلي</th>
                    <th>ماجستير خارجي</th>
                    <th>دكتوراه</th>
                    <th>سماح تدريس</th>
                    <th>الإنتاج العلمي</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visibleUniRows as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="tr">{{ $row['university_name'] }}</td>
                        <td><strong>{{ $row['total'] }}</strong></td>
                        <td>{{ $row['syrian_master_theo'] }}</td>
                        <td>{{ $row['syrian_master_app'] }}</td>
                        <td><strong>{{ $row['syrian_master_total'] }}</strong></td>
                        <td><strong>{{ $row['foreign_master_total'] }}</strong></td>
                        <td>{{ $row['phd_total'] }}</td>
                        <td>{{ $row['faculty_perm'] }}</td>
                        <td><strong>{{ $row['sp_applications'] }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="10">لا توجد طلبات مسجّلة ضمن هذا النطاق.</td></tr>
                @endforelse
            </tbody>
            @if($visibleUniRows->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="2" class="tr">الإجمالي العام</td>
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

        <div class="sec-title">ثانياً: ملخص حالة لجان فحص الإنتاج العلمي</div>
        <table class="data-tbl">
            <thead>
                <tr>
                    <th>عدد طلبات الإنتاج العلمي</th>
                    <th>إجمالي اللجان المشكّلة</th>
                    <th>لجان موافق عليها</th>
                    <th>لجان قيد التقييم</th>
                    <th>لجان مرفوضة</th>
                    <th>التقييمات المنجزة</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>{{ $uniTotals['sp_applications'] ?? 0 }}</strong></td>
                    <td>{{ $spReport['total_committees'] ?? 0 }}</td>
                    <td>{{ $spReport['approved_count'] ?? 0 }}</td>
                    <td>{{ $spReport['pending_count'] ?? 0 }}</td>
                    <td>{{ $spReport['rejected_count'] ?? 0 }}</td>
                    <td>{{ $spReport['evaluated_slots'] ?? 0 }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-val">{{ number_format($facTotal) }}</div>
                    <div class="kpi-lbl">إجمالي أعضاء الهيئة التدريسية</div>
                </td>
                <td>
                    <div class="kpi-val">{{ number_format($facSummary['eligible_members'] ?? 0) }}</div>
                    <div class="kpi-lbl">المؤهلون لتقييم الإنتاج العلمي</div>
                </td>
                <td>
                    <div class="kpi-val">{{ number_format($facSummary['members_assigned'] ?? 0) }}</div>
                    <div class="kpi-lbl">الأعضاء المكلّفون بالتقييم</div>
                </td>
                <td>
                    <div class="kpi-val">{{ number_format($facSummary['sum_evaluated'] ?? 0) }}</div>
                    <div class="kpi-lbl">إجمالي التقييمات المنجزة</div>
                </td>
            </tr>
        </table>

        <div class="sec-title">أولاً: مقاييس التوزيع حسب المرتبة العلمية</div>
        <table class="data-tbl">
            <thead>
                <tr>
                    <th class="tr">المرتبة العلمية</th>
                    <th style="width: 90px;">العدد</th>
                    <th style="width: 90px;">النسبة</th>
                </tr>
            </thead>
            <tbody>
                @forelse($facultyReport['rank_breakdown'] as $rk)
                    <tr>
                        <td class="tr">{{ $rk->academic_rank ?: 'غير محددة' }}</td>
                        <td>{{ $rk->cnt }}</td>
                        <td>{{ $facTotal > 0 ? round(($rk->cnt / $facTotal) * 100, 1) : 0 }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="3">لا توجد بيانات مسجّلة.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="sec-title">ثانياً: توزيع أعضاء الهيئة التدريسية حسب الجامعة</div>
        <table class="data-tbl">
            <thead>
                <tr>
                    <th class="tr">الجامعة</th>
                    <th>إجمالي الأعضاء</th>
                    <th>المؤهلون للتقييم</th>
                    <th>التكليفات</th>
                    <th>التقييمات المنجزة</th>
                </tr>
            </thead>
            <tbody>
                @forelse($facultyReport['by_university'] as $fu)
                    <tr>
                        <td class="tr">{{ $fu->university_name ?: 'غير محددة' }}</td>
                        <td><strong>{{ $fu->total_members }}</strong></td>
                        <td>{{ $fu->eligible_members }}</td>
                        <td>{{ $fu->total_assigned }}</td>
                        <td>{{ $fu->total_evaluated }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">لا توجد بيانات مسجّلة.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="sec-title">ثالثاً: كشف تفاصيل أعضاء الهيئة التدريسية ({{ number_format($facultyReport['total_matched'] ?? 0) }} عضو)</div>
        <table class="data-tbl">
            <thead>
                <tr>
                    <th style="width: 28px;">#</th>
                    <th class="tr">الاسم الكامل</th>
                    <th class="tr">الجامعة</th>
                    <th class="tr">الكلية</th>
                    <th>المرتبة العلمية</th>
                    <th class="tr">الاختصاص</th>
                    <th>التكليفات</th>
                    <th>المنجز</th>
                </tr>
            </thead>
            <tbody>
                @forelse($facultyReport['members'] as $idx => $m)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="tr">{{ $m->full_name }}</td>
                        <td class="tr">{{ $m->university_name ?: '—' }}</td>
                        <td class="tr">{{ $m->faculty ?: '—' }}</td>
                        <td>{{ $m->academic_rank ?: '—' }}</td>
                        <td class="tr">{{ $m->exact_specialization ?: ($m->specialization ?: '—') }}</td>
                        <td>{{ $m->active_assignments }}</td>
                        <td>{{ $m->evaluated_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">لا توجد بيانات مسجّلة ضمن هذا النطاق.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- الفوتر الرسمي للتواقيع الوزارية --}}
    <table class="signatures">
        <tr>
            <td>
                <div class="sig-role">{{ $officials['director_title'] ?? 'مدير تعادل الشهادات' }}</div>
                <div class="sig-name">{{ $officials['director_name'] ?? '—' }}</div>
                <div class="sig-line">التوقيع والختم الرسمي</div>
            </td>
            <td>
                <div class="sig-role">{{ $officials['committee_chair_title'] ?? 'رئيس لجنة التعادل' }}</div>
                <div class="sig-name">{{ $officials['committee_chair_name'] ?? '—' }}</div>
                <div class="sig-line">التدقيق والاعتماد</div>
            </td>
            <td>
                <div class="sig-role">{{ $officials['secretary_title'] ?? 'أمين مجلس التعليم العالي' }}</div>
                <div class="sig-name">{{ $officials['secretary_name'] ?? '—' }}</div>
                <div class="sig-line">المصادقة النهائية</div>
            </td>
        </tr>
    </table>
</body>
</html>

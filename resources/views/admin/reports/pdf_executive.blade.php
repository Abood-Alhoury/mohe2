<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $filters['report_title'] }} — مجلس التعليم العالي</title>
    @php
        $numMode = $filters['numerals'] ?? 'hindi';
        $n = static fn ($val): string => \App\Services\ExecutiveReportsService::formatDigits((string) ($val ?? ''), $numMode);
        $nf = static fn ($val, int $dec = 0): string => \App\Services\ExecutiveReportsService::formatNumber($val ?? 0, $numMode, $dec);

        $isGreen = ($themeMode ?? \App\Models\SiteSetting::SITE_THEME_BLUE) === \App\Models\SiteSetting::SITE_THEME_GREEN;
        $cPrimary = $isGreen ? '#094239' : '#18263d';
        $cPrimaryDark = $isGreen ? '#002623' : '#0f1b2d';
        $cGold = $isGreen ? '#b9a779' : '#b8964c';
        $cTint = $isGreen ? '#f2f7f5' : '#f4f7fb';
        $cGoldTint = $isGreen ? '#faf6ec' : '#fcf9f0';
        $cBorder = '#dbe3ea';

        $orientation = ($filters['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $fontStack = "'IBMPlexArabicLocal', " . ($fontConfig['css_stack'] ?? "'Traditional Arabic', 'Amiri', 'Tahoma', sans-serif");
        $reportType = $filters['report_type'] ?? 'executive';

        $isAll = $reportType === 'comprehensive';
        $showExecutive = $isAll || $reportType === 'executive';
        $showUniversities = $isAll || $reportType === 'universities';
        $showFaculty = $isAll || $reportType === 'faculty';
        $showSp = $isAll || $reportType === 'scientific_production';
        $showFinancial = $isAll || $reportType === 'financial';
        $showDecisions = $isAll || $reportType === 'decisions_interviews';

        $counterStyle = $numMode === 'hindi' ? 'arabic-indic' : 'decimal';
        $refSerial = 'MOHE-RPT-' . strtoupper(substr($reportType, 0, 4)) . '-' . date('Ymd');
    @endphp
    <style>
        {!! $localFontFaces ?? '' !!}
        @if(!empty($fontConfig['google_import_url']))
            @import url('{{ $fontConfig['google_import_url'] }}');
        @endif

        @page {
            size: A4 {{ $orientation }};
            margin: 13mm 10mm 16mm 10mm;
            @bottom-center {
                content: "صفحة " counter(page, {{ $counterStyle }}) " من " counter(pages, {{ $counterStyle }});
                font-family: {!! $fontStack !!};
                font-size: 8.5pt;
                color: #475569;
                font-weight: 700;
            }
            @bottom-right {
                content: "{{ $officials['country_header_ar'] ?? 'الجمهورية العربية السورية' }} — {{ $officials['council_header_ar'] ?? 'مجلس التعليم العالي' }}";
                font-family: {!! $fontStack !!};
                font-size: 8pt;
                color: #64748b;
            }
            @bottom-left {
                content: "تاريخ الإصدار: {{ $n(now()->format('Y/m/d H:i')) }}";
                font-family: {!! $fontStack !!};
                font-size: 8pt;
                color: #64748b;
            }
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            direction: rtl;
            unicode-bidi: isolate;
            font-family: {!! $fontStack !!};
            font-size: 10pt;
            line-height: 1.55;
            color: #1e293b;
            background: #ffffff;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .doc-wrap {
            width: 100%;
        }

        /* الترويسة الوزارية الرسمية */
        .masthead {
            display: table;
            width: 100%;
            border-bottom: 2.5px solid {{ $cPrimary }};
            padding-bottom: 10px;
            margin-bottom: 6px;
        }

        .masthead-cell {
            display: table-cell;
            vertical-align: middle;
        }

        .masthead-ar {
            width: 38%;
            text-align: right;
        }

        .masthead-logo {
            width: 24%;
            text-align: center;
        }

        .masthead-en {
            width: 38%;
            text-align: left;
            direction: ltr;
        }

        .masthead-title {
            font-size: 11pt;
            font-weight: 700;
            color: {{ $cPrimaryDark }};
            margin: 0;
        }

        .masthead-sub {
            font-size: 9pt;
            color: #475569;
            margin: 1px 0;
        }

        .masthead-logo img {
            width: 58px;
            height: 58px;
            object-fit: contain;
            border-radius: 50%;
            border: 1.5px solid {{ $cGold }};
            padding: 2px;
            background: #fff;
        }

        .gold-hairline {
            height: 2px;
            background: {{ $cGold }};
            margin-bottom: 12px;
        }

        /* بطاقة عنوان التقرير والفلاتر */
        .report-banner {
            background: linear-gradient(135deg, {{ $cPrimaryDark }} 0%, {{ $cPrimary }} 100%);
            color: #ffffff;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 12px;
            border-right: 5px solid {{ $cGold }};
        }

        .report-banner h1 {
            margin: 0 0 4px 0;
            font-size: 14pt;
            font-weight: 700;
            color: #ffffff;
        }

        .report-banner-meta {
            font-size: 8.5pt;
            color: #e2e8f0;
        }

        .filter-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
            padding: 8px 10px;
            background: {{ $cTint }};
            border: 1px solid {{ $cBorder }};
            border-radius: 6px;
            font-size: 8.5pt;
        }

        .filter-chip {
            display: inline-block;
            background: #ffffff;
            border: 1px solid {{ $cGold }};
            color: {{ $cPrimaryDark }};
            border-radius: 999px;
            padding: 2px 10px;
            font-weight: 700;
        }

        /* العناوين الداخلية للأقسام */
        .section-block {
            margin-bottom: 16px;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: {{ $cTint }};
            border-right: 4px solid {{ $cPrimary }};
            border-bottom: 1px solid {{ $cBorder }};
            padding: 6px 12px;
            margin-bottom: 10px;
            border-radius: 4px 0 0 4px;
            break-after: avoid;
            page-break-after: avoid;
        }

        .section-head h2 {
            margin: 0;
            font-size: 11.5pt;
            font-weight: 700;
            color: {{ $cPrimaryDark }};
        }

        .section-badge {
            font-size: 8pt;
            font-weight: 700;
            color: {{ $cPrimary }};
            background: {{ $cGoldTint }};
            border: 1px solid {{ $cGold }};
            padding: 1px 8px;
            border-radius: 4px;
        }

        /* شبكة البطاقات الرقمية */
        .kpi-grid {
            display: table;
            width: 100%;
            table-layout: fixed;
            border-spacing: 6px 0;
            margin: 0 -6px 12px -6px;
            break-inside: avoid;
        }

        .kpi-cell {
            display: table-cell;
            background: #ffffff;
            border: 1px solid {{ $cBorder }};
            border-top: 3px solid {{ $cPrimary }};
            border-radius: 6px;
            padding: 8px 6px;
            text-align: center;
            vertical-align: middle;
        }

        .kpi-cell.is-gold {
            border-top-color: {{ $cGold }};
            background: {{ $cGoldTint }};
        }

        .kpi-val {
            font-size: 15pt;
            font-weight: 700;
            color: {{ $cPrimaryDark }};
            line-height: 1.25;
        }

        .kpi-lbl {
            font-size: 7.8pt;
            color: #475569;
            margin-top: 2px;
            font-weight: 600;
        }

        /* تخطيط العمودين */
        .two-col {
            display: table;
            width: 100%;
            table-layout: fixed;
            border-spacing: 10px 0;
            margin: 0 -10px 12px -10px;
        }

        .col-half {
            display: table-cell;
            vertical-align: top;
            width: 50%;
        }

        /* الجداول الاحترافية */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }

        table.data-table thead {
            display: table-header-group;
        }

        table.data-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.data-table th {
            background: {{ $cPrimary }};
            color: #ffffff;
            font-weight: 700;
            padding: 6px 6px;
            border: 1px solid {{ $cPrimaryDark }};
            text-align: right;
            white-space: nowrap;
        }

        table.data-table th.tc,
        table.data-table td.tc {
            text-align: center;
        }

        table.data-table td {
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            color: #1e293b;
        }

        table.data-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        table.data-table tr.total-row td {
            background: {{ $cGoldTint }} !important;
            color: {{ $cPrimaryDark }};
            font-weight: 700;
            border-top: 2px solid {{ $cGold }};
        }

        table.compact th,
        table.compact td {
            padding: 4px 5px;
            font-size: 8pt;
        }

        /* أشرطة النسب الأفقية */
        .bar-track {
            width: 100%;
            height: 7px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .bar-fill {
            height: 7px;
            background: {{ $cPrimary }};
            border-radius: 4px;
        }

        .bar-fill.gold {
            background: {{ $cGold }};
        }

        /* بطاقة تسليط الضوء لجامعة مفردة */
        .spotlight-box {
            border: 1.5px solid {{ $cGold }};
            background: {{ $cGoldTint }};
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 12px;
            break-inside: avoid;
        }

        .spotlight-title {
            font-size: 11pt;
            font-weight: 700;
            color: {{ $cPrimaryDark }};
            margin-bottom: 6px;
        }

        /* التواقيع والختم الختامي */
        .signatures-grid {
            display: table;
            width: 100%;
            margin-top: 22px;
            border-top: 2px solid {{ $cGold }};
            padding-top: 14px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .sig-cell {
            display: table-cell;
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }

        .sig-role {
            font-size: 9pt;
            font-weight: 700;
            color: {{ $cPrimaryDark }};
            margin-bottom: 4px;
        }

        .sig-name {
            font-size: 9.5pt;
            font-weight: 700;
            color: {{ $cPrimary }};
            margin-bottom: 24px;
        }

        .sig-line {
            width: 75%;
            margin: 0 auto;
            border-top: 1px dashed #94a3b8;
            padding-top: 4px;
            font-size: 7.5pt;
            color: #64748b;
        }

        .badge-pill {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 7.5pt;
            font-weight: 700;
            background: {{ $cTint }};
            color: {{ $cPrimaryDark }};
            border: 1px solid #cbd5e1;
        }

        .badge-ok { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
        .badge-warn { background: #fffbeb; color: #92400e; border-color: #fde68a; }
        .badge-bad { background: #fef2f2; color: #991b1b; border-color: #fecaca; }

        .page-break-before {
            page-break-before: always;
            break-before: page;
        }

        .empty-note {
            text-align: center;
            color: #64748b;
            padding: 14px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            font-size: 9pt;
        }
    </style>
</head>
<body>
<div class="doc-wrap">
    {{-- الترويسة الوزارية --}}
    <div class="masthead">
        <div class="masthead-cell masthead-ar">
            <div class="masthead-title">{{ $officials['country_header_ar'] ?? 'الجمهورية العربية السورية' }}</div>
            <div class="masthead-sub">وزارة التعليم العالي والبحث العلمي</div>
            <div class="masthead-title">{{ $officials['council_header_ar'] ?? 'مجلس التعليم العالي' }}</div>
            <div class="masthead-sub">{{ $officials['committee_header_ar'] ?? 'لجنة تعادل الشهادات والدرجات العلمية' }}</div>
        </div>
        <div class="masthead-cell masthead-logo">
            @if(!empty($logoDataUri))
                <img src="{{ $logoDataUri }}" alt="شعار مجلس التعليم العالي">
            @endif
        </div>
        <div class="masthead-cell masthead-en">
            <div class="masthead-title">{{ $officials['country_header_en'] ?? 'Syrian Arab Republic' }}</div>
            <div class="masthead-sub">Ministry of Higher Education &amp; Scientific Research</div>
            <div class="masthead-title">{{ $officials['council_header_en'] ?? 'Council of Higher Education' }}</div>
            <div class="masthead-sub">Ref: {{ $n($refSerial) }} | {{ $n(now()->format('Y-m-d')) }}</div>
        </div>
    </div>
    <div class="gold-hairline"></div>

    {{-- شريط عنوان التقرير --}}
    <div class="report-banner">
        <h1>{{ $filters['report_title'] }}@if($selectedUniversity) — {{ $selectedUniversity->name }}@endif</h1>
        <div class="report-banner-meta">
            وثيقة إحصائية رسمية صادرة عن نظام الإدارة المركزية لتعادل الشهادات | نوع الخط: {{ $fontConfig['label'] ?? 'الخط الرسمي' }} | نظام الأرقام: {{ $numMode === 'hindi' ? 'هندية رسمية (٠١٢٣٤٥٦٧٨٩)' : 'عربية قياسية (0123456789)' }}
        </div>
    </div>

    {{-- فلاتر التقرير المطبقة --}}
    <div class="filter-strip">
        <span class="filter-chip">الجهة / الجامعة: {{ $selectedUniversity ? $selectedUniversity->name : 'كافة الجامعات والمؤسسات' }}</span>
        @if(!empty($filters['faculty']))
            <span class="filter-chip">الكلية: {{ $filters['faculty'] }}</span>
        @endif
        <span class="filter-chip">السنة: {{ ($filters['year'] ?? 'all') === 'all' ? 'كافة السنوات' : $n($filters['year']) }}</span>
        <span class="filter-chip">الشهر: {{ ($filters['month'] ?? 'all') === 'all' ? 'كافة الأشهر' : ($monthNames[(int)$filters['month']] ?? $n($filters['month'])) }}</span>
        <span class="filter-chip">نوع الطلب: {{ ($filters['request_type'] ?? 'all') === 'all' ? 'كافة المسارات (٧ مسارات)' : ($typeCatalog[(int)$filters['request_type']] ?? $filters['request_type']) }}</span>
        <span class="filter-chip">تاريخ الاستخراج: {{ $n(now()->format('Y/m/d — H:i')) }}</span>
    </div>

    {{-- ===================================================================== --}}
    {{-- أولاً: التقرير التنفيذي العام (الحالات + المسارات + التوزيع الشهري)      --}}
    {{-- ===================================================================== --}}
    @if($showExecutive)
        <div class="section-block">
            <div class="section-head">
                <h2>١. المؤشرات التنفيذية العليا لطلبات التعادل والأكاديميا</h2>
                <span class="section-badge">نسبة الإنجاز: {{ $nf($completionRate, 1) }}٪</span>
            </div>

            <div class="kpi-grid">
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($totalApps) }}</div>
                    <div class="kpi-lbl">إجمالي الطلبات المسجلة</div>
                </div>
                <div class="kpi-cell is-gold">
                    <div class="kpi-val">{{ $nf($issuedCount) }}</div>
                    <div class="kpi-lbl">القرارات الصادرة</div>
                </div>
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($inProgressCount) }}</div>
                    <div class="kpi-lbl">قيد الدراسة والإجراء</div>
                </div>
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($rejectedCount) }}</div>
                    <div class="kpi-lbl">المعاملات المرفوضة</div>
                </div>
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($draftsCount) }}</div>
                    <div class="kpi-lbl">المسودات غير المرفوعة</div>
                </div>
                <div class="kpi-cell is-gold">
                    <div class="kpi-val">{{ $nf($facultyReport['summary']['total_members'] ?? 0) }}</div>
                    <div class="kpi-lbl">أعضاء الهيئة التدريسية</div>
                </div>
            </div>

            <div class="two-col">
                <div class="col-half">
                    <table class="data-table compact">
                        <thead>
                            <tr>
                                <th>الحالة الإجرائية للمعاملة</th>
                                <th class="tc" style="width:16%;">العدد</th>
                                <th class="tc" style="width:16%;">النسبة</th>
                                <th style="width:26%;">المؤشر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($statusBreakdown as $stLabel => $stData)
                                <tr>
                                    <td><strong>{{ $stLabel }}</strong></td>
                                    <td class="tc">{{ $nf($stData['count']) }}</td>
                                    <td class="tc">{{ $nf($stData['pct'], 1) }}٪</td>
                                    <td>
                                        <div class="bar-track">
                                            <div class="bar-fill" style="width: {{ min(100, (float) $stData['pct']) }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="col-half">
                    <table class="data-table compact">
                        <thead>
                            <tr>
                                <th>المسار الأكاديمي (٧ درجات)</th>
                                <th class="tc" style="width:14%;">الكل</th>
                                <th class="tc" style="width:14%;">صادر</th>
                                <th class="tc" style="width:14%;">قيد</th>
                                <th class="tc" style="width:16%;">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($typeBreakdown as $tb)
                                <tr>
                                    <td><strong>{{ $tb['label'] }}</strong></td>
                                    <td class="tc">{{ $nf($tb['count']) }}</td>
                                    <td class="tc">{{ $nf($tb['issued']) }}</td>
                                    <td class="tc">{{ $nf($tb['in_progress']) }}</td>
                                    <td class="tc">{{ $nf($tb['pct'], 1) }}٪</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- السلسلة الشهرية --}}
            <table class="data-table compact">
                <thead>
                    <tr>
                        <th>التوزيع الشهري للمعاملات المسجلة</th>
                        @foreach($monthlySeries as $ms)
                            <th class="tc">{{ $ms['name'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>إجمالي الطلبات</strong></td>
                        @foreach($monthlySeries as $ms)
                            <td class="tc">{{ $nf($ms['total']) }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>تم الصدور</strong></td>
                        @foreach($monthlySeries as $ms)
                            <td class="tc">{{ $nf($ms['issued']) }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>مرفوض</strong></td>
                        @foreach($monthlySeries as $ms)
                            <td class="tc">{{ $nf($ms['rejected']) }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- ثانياً: مصفوفة أداء الجامعات والمسارات السبع                          --}}
    {{-- ===================================================================== --}}
    @if($showUniversities)
        <div class="section-block {{ ($isAll && $showExecutive) ? 'page-break-before' : '' }}">
            <div class="section-head">
                <h2>٢. تقرير أداء الجامعات وتفصيل الطلبات وفق المسارات السبع</h2>
                <span class="section-badge">عدد الجامعات المدرجة: {{ $nf(count($universityMatrix['rows'])) }}</span>
            </div>

            @if($selectedUniversity && count($universityMatrix['rows']) === 1)
                @php $uRow = $universityMatrix['rows'][0]; @endphp
                <div class="spotlight-box">
                    <div class="spotlight-title">بطاقة الأداء التفصيلية — {{ $uRow['university_name'] }} ({{ $uRow['group_label'] }})</div>
                    <div class="kpi-grid" style="margin-bottom:0;">
                        <div class="kpi-cell"><div class="kpi-val">{{ $nf($uRow['total']) }}</div><div class="kpi-lbl">إجمالي الطلبات</div></div>
                        <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($uRow['syrian_phd']) }}</div><div class="kpi-lbl">دكتوراه داخلية</div></div>
                        <div class="kpi-cell"><div class="kpi-val">{{ $nf($uRow['foreign_phd']) }}</div><div class="kpi-lbl">دكتوراه خارجية</div></div>
                        <div class="kpi-cell"><div class="kpi-val">{{ $nf($uRow['syrian_master_theo'] + $uRow['syrian_master_app']) }}</div><div class="kpi-lbl">ماجستير داخلي</div></div>
                        <div class="kpi-cell"><div class="kpi-val">{{ $nf($uRow['foreign_master_theo'] + $uRow['foreign_master_app']) }}</div><div class="kpi-lbl">ماجستير خارجي</div></div>
                        <div class="kpi-cell"><div class="kpi-val">{{ $nf($uRow['faculty_perm']) }}</div><div class="kpi-lbl">سماح بالتدريس</div></div>
                        <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($uRow['issued']) }}</div><div class="kpi-lbl">قرارات صادرة</div></div>
                        <div class="kpi-cell"><div class="kpi-val">{{ $nf($uRow['faculty_members']) }}</div><div class="kpi-lbl">كادر التقييم</div></div>
                    </div>
                </div>
            @endif

            <table class="data-table compact">
                <thead>
                    <tr>
                        <th class="tc" style="width:4%;">#</th>
                        <th style="width:20%;">الجامعة / المؤسسة</th>
                        <th class="tc">القطاع</th>
                        <th class="tc">الإجمالي</th>
                        <th class="tc">دكتوراه<br>داخلية</th>
                        <th class="tc">دكتوراه<br>خارجية</th>
                        <th class="tc">ماجستير<br>د. نظري</th>
                        <th class="tc">ماجستير<br>د. تطبيقي</th>
                        <th class="tc">ماجستير<br>خ. نظري</th>
                        <th class="tc">ماجستير<br>خ. تطبيقي</th>
                        <th class="tc">سماح<br>تدريس</th>
                        <th class="tc">تم<br>الصدور</th>
                        <th class="tc">مرفوض</th>
                        <th class="tc">قيد<br>الدراسة</th>
                        <th class="tc">أعضاء<br>الهيئة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($universityMatrix['rows'] as $idx => $row)
                        <tr>
                            <td class="tc">{{ $n($idx + 1) }}</td>
                            <td><strong>{{ $row['university_name'] }}</strong></td>
                            <td class="tc" style="font-size:7.2pt;">{{ str_contains($row['group_label'], 'الحكومية') ? 'حكومية' : (str_contains($row['group_label'], 'الخاصة') ? 'خاصة' : 'مقترحة') }}</td>
                            <td class="tc"><strong>{{ $nf($row['total']) }}</strong></td>
                            <td class="tc">{{ $nf($row['syrian_phd']) }}</td>
                            <td class="tc">{{ $nf($row['foreign_phd']) }}</td>
                            <td class="tc">{{ $nf($row['syrian_master_theo']) }}</td>
                            <td class="tc">{{ $nf($row['syrian_master_app']) }}</td>
                            <td class="tc">{{ $nf($row['foreign_master_theo']) }}</td>
                            <td class="tc">{{ $nf($row['foreign_master_app']) }}</td>
                            <td class="tc">{{ $nf($row['faculty_perm']) }}</td>
                            <td class="tc"><strong>{{ $nf($row['issued']) }}</strong></td>
                            <td class="tc">{{ $nf($row['rejected']) }}</td>
                            <td class="tc">{{ $nf($row['in_progress']) }}</td>
                            <td class="tc">{{ $nf($row['faculty_members']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="15" class="tc">لا توجد بيانات مطابقة للفلاتر المحددة.</td></tr>
                    @endforelse
                    @php $tot = $universityMatrix['totals']; @endphp
                    <tr class="total-row">
                        <td colspan="3" class="tc">الإجمالي العام لكافة الجامعات المعروضة</td>
                        <td class="tc">{{ $nf($tot['total']) }}</td>
                        <td class="tc">{{ $nf($tot['syrian_phd']) }}</td>
                        <td class="tc">{{ $nf($tot['foreign_phd']) }}</td>
                        <td class="tc">{{ $nf($tot['syrian_master_theo']) }}</td>
                        <td class="tc">{{ $nf($tot['syrian_master_app']) }}</td>
                        <td class="tc">{{ $nf($tot['foreign_master_theo']) }}</td>
                        <td class="tc">{{ $nf($tot['foreign_master_app']) }}</td>
                        <td class="tc">{{ $nf($tot['faculty_perm']) }}</td>
                        <td class="tc">{{ $nf($tot['issued']) }}</td>
                        <td class="tc">{{ $nf($tot['rejected']) }}</td>
                        <td class="tc">{{ $nf($tot['in_progress']) }}</td>
                        <td class="tc">{{ $nf($tot['faculty_members']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- ثالثاً: تقرير أعضاء الهيئة التدريسية ونشاط تقييم الرسائل والمكافآت    --}}
    {{-- ===================================================================== --}}
    @if($showFaculty)
        @php $facSum = $facultyReport['summary']; @endphp
        <div class="section-block {{ ($isAll) ? 'page-break-before' : '' }}">
            <div class="section-head">
                <h2>٣. سجل أعضاء الهيئة التدريسية ونشاط فحص الإنتاج العلمي</h2>
                <span class="section-badge">إجمالي الكادر المطابق: {{ $nf($facultyReport['total_matched']) }} عضو</span>
            </div>

            <div class="kpi-grid">
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($facSum['total_members']) }}</div>
                    <div class="kpi-lbl">إجمالي أعضاء الكادر</div>
                </div>
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($facSum['members_assigned']) }}</div>
                    <div class="kpi-lbl">الأعضاء المكلفون</div>
                </div>
                <div class="kpi-cell is-gold">
                    <div class="kpi-val">{{ $nf($facSum['sum_assignments']) }}</div>
                    <div class="kpi-lbl">إجمالي التكليفات</div>
                </div>
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($facSum['sum_evaluated']) }}</div>
                    <div class="kpi-lbl">الرسائل المقيمة فعلياً</div>
                </div>
                <div class="kpi-cell">
                    <div class="kpi-val">{{ $nf($facSum['sum_positive']) }} / {{ $nf($facSum['sum_negative']) }}</div>
                    <div class="kpi-lbl">يرقى / لا يرقى</div>
                </div>
                <div class="kpi-cell is-gold">
                    <div class="kpi-val">{{ $nf($facSum['sum_rewards_syp']) }}</div>
                    <div class="kpi-lbl">المكافآت (ل.س)</div>
                </div>
            </div>

            <div class="two-col">
                <div class="col-half">
                    <table class="data-table compact">
                        <thead>
                            <tr>
                                <th>توزيع الكادر حسب الجامعة</th>
                                <th class="tc">الأعضاء</th>
                                <th class="tc">مؤهل للتكليف</th>
                                <th class="tc">التكليفات</th>
                                <th class="tc">المنجز</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($facultyReport['by_university'] as $bu)
                                <tr>
                                    <td><strong>{{ $bu->university_name }}</strong></td>
                                    <td class="tc">{{ $nf($bu->total_members) }}</td>
                                    <td class="tc">{{ $nf($bu->eligible_members) }}</td>
                                    <td class="tc">{{ $nf($bu->total_assigned) }}</td>
                                    <td class="tc">{{ $nf($bu->total_evaluated) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="tc">لا يوجد بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="col-half">
                    <table class="data-table compact">
                        <thead>
                            <tr>
                                <th>توزع المرتب العلمية</th>
                                <th class="tc">العدد</th>
                                <th class="tc">النسبة من الكادر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $facTotRank = max(1, (int) $facSum['total_members']); @endphp
                            @forelse($facultyReport['rank_breakdown'] as $rk)
                                <tr>
                                    <td><strong>{{ $rk->academic_rank ?: 'غير محدد' }}</strong></td>
                                    <td class="tc">{{ $nf($rk->cnt) }}</td>
                                    <td class="tc">{{ $nf(round(($rk->cnt / $facTotRank) * 100, 1), 1) }}٪</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="tc">لا يوجد بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <table class="data-table compact">
                <thead>
                    <tr>
                        <th class="tc" style="width:4%;">#</th>
                        <th style="width:19%;">الاسم الكامل</th>
                        <th style="width:12%;">الجامعة</th>
                        <th style="width:14%;">الكلية / القسم</th>
                        <th style="width:9%;">المرتبة</th>
                        <th style="width:17%;">الاختصاص الدقيق</th>
                        <th class="tc">تكليف</th>
                        <th class="tc">منجز</th>
                        <th class="tc">يرقى</th>
                        <th class="tc">لا يرقى</th>
                        <th class="tc">اعتذار</th>
                        <th class="tc">المكافآت (ل.س)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facultyReport['members'] as $i => $m)
                        <tr>
                            <td class="tc">{{ $n($i + 1) }}</td>
                            <td><strong>{{ $m->full_name }}</strong></td>
                            <td>{{ $m->university_name ?: '—' }}</td>
                            <td>{{ $m->faculty ?: '—' }}@if($m->department)<br><span style="color:#64748b;font-size:7pt;">{{ $m->department }}</span>@endif</td>
                            <td>{{ $m->academic_rank ?: '—' }}</td>
                            <td>{{ $m->exact_specialization ?: ($m->specialization ?: '—') }}</td>
                            <td class="tc">{{ $nf($m->active_assignments) }}</td>
                            <td class="tc"><strong>{{ $nf($m->evaluated_count) }}</strong></td>
                            <td class="tc">{{ $nf($m->positive_count) }}</td>
                            <td class="tc">{{ $nf($m->negative_count) }}</td>
                            <td class="tc">{{ $nf($m->apologized_count) }}</td>
                            <td class="tc">{{ $nf($m->total_reward_syp) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="tc">لا يوجد أعضاء هيئة تدريسية مطابقون للفلاتر.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- رابعاً: تقرير لجان الإنتاج العلمي والتظلمات والاعتذارات               --}}
    {{-- ===================================================================== --}}
    @if($showSp)
        <div class="section-block {{ ($isAll) ? 'page-break-before' : '' }}">
            <div class="section-head">
                <h2>٤. إحصائيات لجان فحص الإنتاج العلمي والتظلمات والاعتذارات</h2>
                <span class="section-badge">إجمالي اللجان: {{ $nf($spReport['total_committees']) }}</span>
            </div>

            <div class="kpi-grid">
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($spReport['total_committees']) }}</div><div class="kpi-lbl">إجمالي اللجان</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($spReport['first_round_count']) }}</div><div class="kpi-lbl">لجان أساسية</div></div>
                <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($spReport['appeal_count']) }}</div><div class="kpi-lbl">لجان التظلم</div></div>
                <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($spReport['approved_count']) }}</div><div class="kpi-lbl">لجان مقبولة</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($spReport['rejected_count']) }}</div><div class="kpi-lbl">لجان مرفوضة</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($spReport['apologized_slots']) }}</div><div class="kpi-lbl">مقاعد الاعتذارات</div></div>
            </div>

            @if($spReport['top_specs']->isNotEmpty())
                <table class="data-table compact">
                    <thead>
                        <tr>
                            <th style="width:6%;">#</th>
                            <th>أكثر التخصصات المحالة للإنتاج العلمي</th>
                            <th class="tc" style="width:18%;">عدد اللجان</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($spReport['top_specs'] as $idx => $ts)
                            <tr>
                                <td class="tc">{{ $n($idx + 1) }}</td>
                                <td><strong>{{ $ts['spec'] }}</strong></td>
                                <td class="tc">{{ $nf($ts['count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <table class="data-table compact">
                <thead>
                    <tr>
                        <th class="tc">#</th>
                        <th>اسم المرشح</th>
                        <th>الجامعة الطالبة</th>
                        <th>التخصص</th>
                        <th class="tc">الدورة</th>
                        <th class="tc">رقم القرار وتاريخه</th>
                        <th class="tc">إيجابي / سلبي / اعتذار</th>
                        <th class="tc">نتيجة اللجنة</th>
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
                            <td class="tc">{{ $n($idx + 1) }}</td>
                            <td><strong>{{ $comm->application?->candidate?->full_name ?? '—' }}</strong></td>
                            <td>{{ $comm->application?->workUniversity?->name ?? '—' }}</td>
                            <td>{{ $comm->candidate_specialization ?: '—' }}</td>
                            <td class="tc">{{ $comm->round_number > 1 ? 'تظلم ' . $n($comm->round_number) : 'أساسية' }}</td>
                            <td class="tc">{{ $comm->decision_no ? $n($comm->decision_no) . ' (' . $n($comm->decision_date?->format('Y/m/d') ?? '—') . ')' : '—' }}</td>
                            <td class="tc">{{ $nf($pos) }} / {{ $nf($neg) }} / {{ $nf($apo) }}</td>
                            <td class="tc"><span class="badge-pill">{{ $outLbl }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="tc">لا توجد لجان فحص إنتاج علمي مسجلة ضمن النطاق المحدد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- خامساً: التقرير المالي ومكافآت المقيمين عبر شام كاش                   --}}
    {{-- ===================================================================== --}}
    @if($showFinancial)
        <div class="section-block {{ ($isAll) ? 'page-break-before' : '' }}">
            <div class="section-head">
                <h2>٥. التقرير المالي ومكافآت المقيمين (شام كاش)</h2>
                <span class="section-badge">الإجمالي المستحق: {{ $nf($financialReport['total_amount_syp']) }} ل.س</span>
            </div>

            <div class="kpi-grid">
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($financialReport['total_items']) }}</div><div class="kpi-lbl">عدد الاستحقاقات</div></div>
                <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($financialReport['total_amount_syp']) }}</div><div class="kpi-lbl">إجمالي المبالغ (ل.س)</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($financialReport['paid_amount_syp']) }}</div><div class="kpi-lbl">المبالغ المصروفة (ل.س)</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($financialReport['unpaid_amount_syp']) }}</div><div class="kpi-lbl">المبالغ قيد الصرف (ل.س)</div></div>
                <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($financialReport['missing_sham_cash']) }}</div><div class="kpi-lbl">مقيمون بلا حساب شام كاش</div></div>
            </div>

            @if($financialReport['by_month']->isNotEmpty())
                <table class="data-table compact">
                    <thead>
                        <tr>
                            <th>الشهر المالي</th>
                            <th class="tc">عدد المكافآت</th>
                            <th class="tc">إجمالي الاستحقاق (ل.س)</th>
                            <th class="tc">المصروف (ل.س)</th>
                            <th class="tc">قيد الصرف (ل.س)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($financialReport['by_month'] as $bm)
                            <tr>
                                <td><strong>{{ $n($bm['month']) }}</strong></td>
                                <td class="tc">{{ $nf($bm['count']) }}</td>
                                <td class="tc">{{ $nf($bm['total_amount']) }}</td>
                                <td class="tc">{{ $nf($bm['paid_amount']) }}</td>
                                <td class="tc">{{ $nf($bm['unpaid_amount']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <table class="data-table compact">
                <thead>
                    <tr>
                        <th class="tc">#</th>
                        <th>المقيم الأكاديمي</th>
                        <th>الجامعة</th>
                        <th class="tc">الشهر</th>
                        <th>المرشح</th>
                        <th class="tc">حساب شام كاش</th>
                        <th class="tc">المبلغ (ل.س)</th>
                        <th class="tc">الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($financialReport['items'] as $idx => $it)
                        <tr>
                            <td class="tc">{{ $n($idx + 1) }}</td>
                            <td><strong>{{ $it->facultyMember?->full_name ?? $it->evaluator_name_snapshot }}</strong></td>
                            <td>{{ $it->facultyMember?->university_name ?? '—' }}</td>
                            <td class="tc">{{ $n($it->reward_month ?? '—') }}</td>
                            <td>{{ $it->committee?->application?->candidate?->full_name ?? '—' }}</td>
                            <td class="tc">{{ $it->facultyMember?->sham_cash_account ? $n($it->facultyMember->sham_cash_account) : 'غير مسجل' }}</td>
                            <td class="tc"><strong>{{ $nf($it->reward_amount) }}</strong></td>
                            <td class="tc">{{ $it->payout_status === 'paid' ? 'تم الصرف' : 'قيد الصرف' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="tc">لا توجد مكافآت مالية مستحقة مسجلة ضمن هذا النطاق.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- سادساً: القرارات الوزارية الصادرة والمقابلات الشفهية                  --}}
    {{-- ===================================================================== --}}
    @if($showDecisions)
        <div class="section-block {{ ($isAll) ? 'page-break-before' : '' }}">
            <div class="section-head">
                <h2>٦. سجل القرارات الوزارية الصادرة والمقابلات الشفهية</h2>
                <span class="section-badge">القرارات الموثقة: {{ $nf($decisionsInterviewsReport['decisions_count']) }}</span>
            </div>

            <div class="kpi-grid">
                <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($decisionsInterviewsReport['decisions_count']) }}</div><div class="kpi-lbl">إجمالي القرارات المسجلة</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($decisionsInterviewsReport['awaiting_interview_count']) }}</div><div class="kpi-lbl">بانتظار المقابلة الشفهية</div></div>
                <div class="kpi-cell"><div class="kpi-val">{{ $nf($decisionsInterviewsReport['scheduled_count']) }}</div><div class="kpi-lbl">مقابلات محددة الموعد</div></div>
                <div class="kpi-cell is-gold"><div class="kpi-val">{{ $nf($decisionsInterviewsReport['passed_interviews_count']) }}</div><div class="kpi-lbl">مؤهلون بعد المقابلة</div></div>
            </div>

            @if($decisionsInterviewsReport['scheduled_list']->isNotEmpty())
                <table class="data-table compact">
                    <thead>
                        <tr>
                            <th class="tc">#</th>
                            <th>اسم المرشح المحدد للمقابلة</th>
                            <th>الجامعة</th>
                            <th>المسار</th>
                            <th class="tc">تاريخ المقابلة</th>
                            <th class="tc">التوقيت والمكان</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($decisionsInterviewsReport['scheduled_list'] as $idx => $sa)
                            <tr>
                                <td class="tc">{{ $n($idx + 1) }}</td>
                                <td><strong>{{ $sa->candidate?->full_name ?? '—' }}</strong></td>
                                <td>{{ $sa->workUniversity?->name ?? '—' }}</td>
                                <td>{{ $sa->resolved_type_name }}</td>
                                <td class="tc">{{ $n($sa->interview_date ? \Carbon\Carbon::parse($sa->interview_date)->format('Y/m/d') : '—') }}</td>
                                <td class="tc">{{ $n($sa->interview_time ?: '—') }} — {{ $sa->interview_notes ?: 'مبنى الوزارة' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <table class="data-table compact">
                <thead>
                    <tr>
                        <th class="tc">#</th>
                        <th>اسم المرشح</th>
                        <th>الجامعة الطالبة</th>
                        <th>نوع القرار</th>
                        <th class="tc">رقم القرار</th>
                        <th class="tc">تاريخ القرار</th>
                        <th>الملاحظات والتفاصيل</th>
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
                            <td class="tc">{{ $n($idx + 1) }}</td>
                            <td><strong>{{ $dec->application?->candidate?->full_name ?? '—' }}</strong></td>
                            <td>{{ $dec->application?->workUniversity?->name ?? '—' }}</td>
                            <td>{{ $decKind }}</td>
                            <td class="tc">{{ $n($decNo ?: '—') }}</td>
                            <td class="tc">{{ $n($decDate ? \Carbon\Carbon::parse($decDate)->format('Y/m/d') : '—') }}</td>
                            <td>{{ \Illuminate\Support\Str::limit((string) ($dec->notes ?: '—'), 90) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="tc">لا توجد قرارات صادرة مسجلة ضمن هذا النطاق.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- ذيل الاعتماد والتواقيع الوزارية الرسمية                               --}}
    {{-- ===================================================================== --}}
    <div class="signatures-grid">
        <div class="sig-cell">
            <div class="sig-role">{{ $officials['director_title'] ?? 'مدير تعادل الشهادات' }}</div>
            <div class="sig-name">{{ $officials['director_name'] ?? '—' }}</div>
            <div class="sig-line">التوقيع والختم الرسمي</div>
        </div>
        <div class="sig-cell">
            <div class="sig-role">{{ $officials['committee_chair_title'] ?? 'رئيس لجنة التعادل' }}</div>
            <div class="sig-name">{{ $officials['committee_chair_name'] ?? '—' }}</div>
            <div class="sig-line">التدقيق والاعتماد</div>
        </div>
        <div class="sig-cell">
            <div class="sig-role">{{ $officials['secretary_title'] ?? 'أمين مجلس التعليم العالي' }}</div>
            <div class="sig-name">{{ $officials['secretary_name'] ?? '—' }}</div>
            <div class="sig-line">المصادقة النهائية</div>
        </div>
    </div>
</div>
</body>
</html>

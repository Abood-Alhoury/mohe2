<!DOCTYPE html>
<html lang="ar">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $s = max(0.60, min(1.00, (float) ($pdfScale ?? 1.00)));
    $px = fn(float $base): string => number_format($base * $s, 2, '.', '') . 'px';
    $mm = fn(float $base): string => number_format($base * $s, 2, '.', '') . 'mm';
    $lh = number_format(max(1.10, 1.26 - (1.0 - $s) * 0.35), 2, '.', '');
@endphp
<style>
@page {
    size: A4 portrait;
    margin: {{ $mm(5.5) }} {{ $mm(10.0) }};
}

@font-face {
    font-family: 'Segoe UI';
    font-weight: normal;
    src: url("{{ str_replace('\\','/',public_path('fonts/segoeui.ttf')) }}") format("truetype");
}
@font-face {
    font-family: 'Segoe UI';
    font-weight: bold;
    src: url("{{ str_replace('\\','/',public_path('fonts/segoeuib.ttf')) }}") format("truetype");
}

* {
    font-family: 'Segoe UI', 'DejaVu Sans', sans-serif;
    box-sizing: border-box;
    color: #000000;
}

body {
    direction: rtl;
    text-align: right;
    font-size: {{ $px(9.8) }};
    color: #000000;
    margin: 0;
    padding: 0;
    background: #ffffff;
    line-height: {{ $lh }};
}

/* الترويسة الرسمية ثلاثية الأعمدة بالأبيض والأسود (مرتبة لـ DomPDF: يسار - وسط - يمين) */
.moz-header {
    width: 100%;
    border-collapse: collapse;
    border-bottom: 3px double #000000;
    margin-bottom: {{ $px(5.0) }};
}

.moz-header td {
    vertical-align: middle;
    padding: 0 0 {{ $px(4.0) }} 0;
    border: none;
}

.hdr-en {
    width: 39%;
    text-align: left;
    font-size: {{ $px(11.5) }};
    font-weight: bold;
    line-height: 1.4;
    color: #000000;
}

.hdr-emblem {
    width: 22%;
    text-align: center;
}

.hdr-emblem img {
    width: {{ $px(54.0) }};
    height: auto;
}

.hdr-ar {
    width: 39%;
    text-align: right;
    font-size: {{ $px(13.0) }};
    font-weight: bold;
    line-height: 1.4;
    color: #000000;
}

/* عنوان المذكرة */
.moz-title-box {
    text-align: center;
    margin: {{ $px(3.0) }} 0 {{ $px(4.0) }} 0;
    padding: {{ $px(3.0) }} {{ $px(8.0) }};
    border: 1.5px solid #000000;
    background-color: #f6f6f6;
}

.moz-title {
    font-size: {{ $px(13.0) }};
    font-weight: bold;
    color: #000000;
}

.moz-subtitle {
    font-size: {{ $px(9.5) }};
    font-weight: bold;
    color: #222222;
    margin-top: 0;
}

/* حاوية القسم لمنع فصل العنوان عن جدوله */
.moz-block {
    page-break-inside: avoid;
    margin-top: {{ $px(3.5) }};
}

/* عناوين الأقسام */
.moz-section {
    background-color: #ececec;
    color: #000000;
    font-weight: bold;
    font-size: {{ $px(9.8) }};
    padding: {{ $px(2.0) }} {{ $px(7.0) }};
    margin: 0 0 {{ $px(1.5) }} 0;
    border: 1px solid #000000;
    border-right: 4px solid #000000;
    text-align: right;
}

.moz-sub-note {
    background-color: #fafafa;
    border: 1px solid #222222;
    padding: {{ $px(2.0) }} {{ $px(6.0) }};
    margin-bottom: {{ $px(1.5) }};
    font-size: {{ $px(9.2) }};
    font-weight: bold;
    text-align: center;
    color: #000000;
}

.cname {
    background-color: #fafafa;
    border: 1.5px solid #000000;
    padding: {{ $px(2.5) }} {{ $px(8.0) }};
    font-size: {{ $px(11.0) }};
    font-weight: bold;
    color: #000000;
    text-align: center;
    margin: {{ $px(1.5) }} 0 {{ $px(2.0) }} 0;
}

/* جداول البيانات */
.mt {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    table-layout: fixed;
}

.mt td {
    padding: {{ $px(2.0) }} {{ $px(5.0) }};
    font-size: {{ $px(9.3) }};
    border: 1px solid #222222;
    color: #000000;
    text-align: right;
    vertical-align: middle;
    word-wrap: break-word;
}

.mt td.l {
    background-color: #f3f3f3;
    font-weight: bold;
    color: #000000;
    width: 19%;
    text-align: right;
}

.mt td.v {
    width: 31%;
}

/* جداول القوائم (الإقامات والخبرات) */
.ct {
    width: 100%;
    border-collapse: collapse;
    font-size: {{ $px(9.0) }};
    margin: 0;
}

.ct th {
    background-color: #eaeaea;
    color: #000000;
    border: 1px solid #000000;
    padding: {{ $px(2.0) }} {{ $px(4.0) }};
    text-align: center;
    font-weight: bold;
}

.ct td {
    border: 1px solid #222222;
    padding: {{ $px(2.0) }} {{ $px(4.0) }};
    text-align: center;
    color: #000000;
}

.wblock {
    background-color: #fafafa;
    border: 1px solid #222222;
    padding: {{ $px(3.0) }} {{ $px(7.0) }};
    font-size: {{ $px(9.3) }};
    color: #222222;
    text-align: right;
}

/* التذييل الرسمي */
.moz-footer {
    margin-top: {{ $px(6.0) }};
    border-top: 2px solid #000000;
    padding-top: {{ $px(5.0) }};
    page-break-inside: avoid;
}

.moz-declaration {
    font-size: {{ $px(9.2) }};
    font-weight: bold;
    background-color: #f7f7f7;
    border: 1px solid #222222;
    padding: {{ $px(3.0) }} {{ $px(7.0) }};
    margin-bottom: {{ $px(6.0) }};
    text-align: right;
    color: #000000;
    line-height: 1.35;
}
</style>
</head>
<body>
@php
    $eaglePath = public_path('assets/syrian_eagle_gold.png');
    $eagleDataUri = file_exists($eaglePath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($eaglePath))
        : '';

    $reqType = (string) ($application->request_type ?? '');
    $isForeignDoctorate = str_contains($reqType, 'دكتورة خارجية') || str_contains($reqType, 'دكتوراه خارجية');
    $isInternalDoctorate = !$isForeignDoctorate && (str_contains($reqType, 'دكتور') || str_contains($reqType, 'دكتورة'));
    $isAnyDoctorate = $isForeignDoctorate || $isInternalDoctorate;
    $isForeignMaster = !$isAnyDoctorate && (str_contains($reqType, 'ماجستير خارجي') || (str_contains($reqType, 'خارجي') && !str_contains($reqType, 'دكتور')) || str_contains($reqType, 'غير سوري'));
    $isFacultyPermission = !$isForeignMaster && !$isAnyDoctorate && (str_contains($reqType, 'سماح') || str_contains($reqType, 'هيئة تدريسية'));

    $govEd = $govEd ?? ($application->educations ? $application->educations->first(function($e) {
        return $e->thesis_title === 'عضو هيئة تدريسية في جامعة حكومية' || (optional($e->level)->name && str_contains(optional($e->level)->name, 'حكومية'));
    }) : null);

    if (!isset($phdEd) || str_contains($phdEd->thesis_title ?? '', 'هيئة تدريسية') || str_contains($phdEd->thesis_title ?? '', 'مركز بحوث')) {
        $phdEd = $application->educations ? $application->educations->first(function($e) {
            return $e->thesis_title === 'شهادة الدكتوراه'
                || ((optional($e->level)->name === 'دكتوراه' || (int) $e->education_level_id === 3)
                    && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية')
                    && !str_contains($e->thesis_title ?? '', 'مركز بحوث'));
        }) : null;
    }

    $residences = collect();
    if ($isForeignMaster && $masterEd && $masterEd->residences) {
        $residences = $masterEd->residences->sortBy('entry_date')->values();
    } elseif ($phdEd && $phdEd->residences && $phdEd->residences->count() > 0) {
        $residences = $phdEd->residences->sortBy('entry_date')->values();
    }
    $showResidencesSection = $isForeignMaster || $isForeignDoctorate || !empty($application->is_residence_exempt) || $residences->count() > 0;
    $staySummary = $showResidencesSection ? \App\Models\Application::calculateResidenceSummary($residences) : null;
@endphp

    {{-- الترويسة الرسمية (يسار: إنجليزي | وسط: شعار النسر الأسود | يمين: عربي) --}}
    <table class="moz-header">
        <tr>
            <td class="hdr-en">
                <div>Syrian Arab Republic</div>
                <div>Council of Higher Education</div>
            </td>
            <td class="hdr-emblem">
                @if($eagleDataUri)
                    <img src="{{ $eagleDataUri }}" alt="Syrian Emblem">
                @endif
            </td>
            <td class="hdr-ar">
                <div>الجمهورية العربية السورية</div>
                <div>مجلس التعليم العالي</div>
            </td>
        </tr>
    </table>

    {{-- عنوان المذكرة --}}
    <div class="moz-title-box">
        <div class="moz-title">مذكرة عرض بيانات المرشح</div>
        <div class="moz-subtitle">{{ $reqType ?: 'معادلة شهادة علمية' }}</div>
    </div>

    {{-- بيانات الطلب الأساسية --}}
    <table class="mt" style="margin-bottom: 4px;">
        <tr>
            <td class="v">{{ format_sys_date($application->created_at ?? now()) }}</td>
            <td class="l">تاريخ الطلب :</td>
            <td class="v" style="font-weight: bold;">{{ $application->application_no ?? ('#' . $application->id) }}</td>
            <td class="l">رقم الطلب :</td>
        </tr>
        <tr>
            <td class="v" style="font-weight: bold;">{{ optional($application->workUniversity)->name ?? '---' }}</td>
            <td class="l">الجامعة الطالبة :</td>
            <td class="v" style="font-weight: bold;">{{ $reqType ?: 'تعادل شهادة' }}</td>
            <td class="l">نوع الطلب :</td>
        </tr>
        @if($application->new_uni_request_no || $application->new_uni_request_date || $application->work_faculty || $application->work_department)
        <tr>
            <td class="v">{{ $application->work_faculty ?: '---' }}{{ $application->work_department ? (' - ' . $application->work_department) : '' }}</td>
            <td class="l">الكلية / القسم :</td>
            <td class="v">
                @if($application->new_uni_request_no || $application->new_uni_request_date)
                    {{ $application->new_uni_request_no ?: '---' }} &nbsp;|&nbsp; {{ format_sys_date($application->new_uni_request_date) }}
                @else
                    ---
                @endif
            </td>
            <td class="l">رقم وتاريخ الكتاب :</td>
        </tr>
        @endif
    </table>

    {{-- 1. البيانات الشخصية للمرشح --}}
    <div class="moz-block">
        <div class="moz-section">أولاً: البيانات الشخصية للمرشح</div>
        <div class="cname">الاسم الكامل للمرشح : {{ $candidate->full_name ?? '---' }}</div>
        <table class="mt">
            <tr>
                <td class="v">{{ $candidate->is_syrian ? 'سورية' : (optional($candidate->nationality)->name ?? 'غير سورية') }}</td>
                <td class="l">الجنسية :</td>
                <td class="v" style="font-weight: bold;">{{ $candidate->national_id ?? '---' }}</td>
                <td class="l">الرقم الوطني :</td>
            </tr>
            <tr>
                <td class="v">{{ $isFacultyPermission ? (optional($govEd)->rank ?? $candidate->job_title ?? 'عضو هيئة تدريسية') : ($candidate->job_title ?: '---') }}</td>
                <td class="l">الصفة / الوظيفة :</td>
                <td class="v">{{ format_sys_date($candidate->dob) }}</td>
                <td class="l">تاريخ الميلاد :</td>
            </tr>
            <tr>
                <td class="v">{{ $candidate->phone ?: '---' }}</td>
                <td class="l">رقم الهاتف :</td>
                <td class="v">{{ $candidate->mobile ?: '---' }}</td>
                <td class="l">رقم الجوال :</td>
            </tr>
            <tr>
                <td class="v">{{ $candidate->address ?: '---' }}</td>
                <td class="l">العنوان التفصيلي :</td>
                <td class="v">{{ $candidate->email ?: '---' }}</td>
                <td class="l">البريد الإلكتروني :</td>
            </tr>
        </table>
    </div>

    {{-- بيانات التعيين في الجامعة الحكومية (لمعاملة السماح بالتدريس فقط) --}}
    @if($isFacultyPermission)
    <div class="moz-block">
        <div class="moz-section">ثانياً: بيانات التعيين في الجامعة الحكومية السورية</div>
        <table class="mt">
            <tr>
                <td class="v" style="font-weight: bold;">{{ optional($govEd)->rank ?? 'مدرس' }}</td>
                <td class="l">الرتبة الأكاديمية :</td>
                <td class="v" style="font-weight: bold;">{{ $govEd?->university?->name ?? $govEd?->university_other ?? '---' }}</td>
                <td class="l">الجامعة الحكومية :</td>
            </tr>
            <tr>
                <td class="v">{{ optional($govEd)->department ?: optional($govEd)->exact_specialization ?: '---' }}</td>
                <td class="l">القسم :</td>
                <td class="v">{{ optional($govEd)->faculty ?: optional($govEd)->general_specialization ?: '---' }}</td>
                <td class="l">الكلية :</td>
            </tr>
        </table>
    </div>
    @endif

    {{-- 2. الشهادة الثانوية (البكالوريا) --}}
    @if(!$isFacultyPermission && $highSchoolEd)
    <div class="moz-block">
        <div class="moz-section">معلومات الشهادة الثانوية (البكالوريا)</div>
        <table class="mt">
            <tr>
                <td class="v">{{ $highSchoolEd->section_name ?: ($highSchoolEd->general_specialization ?: ($highSchoolEd->type_or_faculty ?: 'علمي')) }}</td>
                <td class="l">الفرع / النوع :</td>
                <td class="v">{{ optional($highSchoolEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">بلد المنح :</td>
            </tr>
            <tr>
                @if(!$isAnyDoctorate && ($highSchoolEd->notes || $highSchoolEd->decision_no))
                    <td class="v">{{ $highSchoolEd->notes ?: $highSchoolEd->decision_no }}</td>
                    <td class="l">قرار المعادلة :</td>
                @else
                    <td class="v">{{ $isAnyDoctorate ? '---' : ($highSchoolEd->notes ?: '---') }}</td>
                    <td class="l">ملاحظات :</td>
                @endif
                <td class="v">{{ format_sys_date($highSchoolEd->grant_date) }}</td>
                <td class="l">تاريخ / سنة المنح :</td>
            </tr>
        </table>
    </div>
    @endif

    {{-- 3. الإجازة الجامعية الأولى (البكالوريوس) --}}
    @if(!$isFacultyPermission && $bachelorEd)
    <div class="moz-block">
        <div class="moz-section">معلومات الإجازة الجامعية الأولى (البكالوريوس)</div>
        <table class="mt">
            <tr>
                <td class="v" style="font-weight: bold;">{{ optional($bachelorEd->university)->name ?? ($bachelorEd->university_other ?? '---') }}</td>
                <td class="l">الجامعة المانحة :</td>
                <td class="v">{{ optional($bachelorEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">بلد المنح :</td>
            </tr>
            <tr>
                <td class="v">{{ $bachelorEd->exact_specialization ?: ($bachelorEd->department ?: ($bachelorEd->section_name ?: '---')) }}</td>
                <td class="l">القسم / الاختصاص :</td>
                <td class="v">{{ $bachelorEd->faculty ?: ($bachelorEd->general_specialization ?: '---') }}</td>
                <td class="l">الكلية :</td>
            </tr>
            <tr>
                <td class="v">{{ $bachelorEd->rank_or_grade ?: '---' }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ format_sys_date($bachelorEd->grant_date) }}</td>
                <td class="l">تاريخ المنح :</td>
            </tr>
        </table>
    </div>
    @endif

    {{-- 4. دبلوم الدراسات العليا / التأهيل والتخصص (إن وُجد) --}}
    @if($diplomaEd)
    <div class="moz-block">
        <div class="moz-section">معلومات دبلوم الدراسات العليا / التأهيل والتخصص</div>
        <table class="mt">
            <tr>
                <td class="v">{{ $diplomaEd->exact_specialization ?: ($diplomaEd->department ?: ($diplomaEd->section_name ?: '---')) }}</td>
                <td class="l">الاختصاص :</td>
                <td class="v">{{ optional($diplomaEd->university)->name ?? ($diplomaEd->university_other ?? '---') }}{{ $diplomaEd->faculty ? (' - ' . $diplomaEd->faculty) : '' }}</td>
                <td class="l">الجامعة والكلية :</td>
            </tr>
            <tr>
                <td class="v">{{ $diplomaEd->rank_or_grade ?: '---' }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ format_sys_date($diplomaEd->grant_date) }}</td>
                <td class="l">تاريخ المنح :</td>
            </tr>
        </table>
    </div>
    @endif

    {{-- 5. معلومات درجة الماجستير --}}
    @if($masterEd)
    <div class="moz-block">
        <div class="moz-section">معلومات درجة الماجستير</div>
        <table class="mt">
            <tr>
                <td class="v" style="font-weight: bold;">{{ $masterEd->university_other ?: (optional($masterEd->university)->name ?? '---') }}</td>
                <td class="l">الجامعة المانحة :</td>
                <td class="v">{{ optional($masterEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">بلد الدراسة :</td>
            </tr>
            <tr>
                <td class="v">{{ $masterEd->department ?: '---' }}</td>
                <td class="l">القسم :</td>
                <td class="v">{{ $masterEd->faculty ?: '---' }}</td>
                <td class="l">الكلية :</td>
            </tr>
            <tr>
                <td class="v" style="font-weight: bold;">{{ $masterEd->exact_specialization ?: ($masterEd->section_name ?: '---') }}</td>
                <td class="l">الاختصاص الدقيق :</td>
                <td class="v">{{ $masterEd->general_specialization ?: '---' }}</td>
                <td class="l">الاختصاص العام :</td>
            </tr>
            @if($masterEd->registration_date || $masterEd->defense_date)
            <tr>
                <td class="v">{{ format_sys_date($masterEd->defense_date) }}</td>
                <td class="l">تاريخ المناقشة :</td>
                <td class="v">{{ format_sys_date($masterEd->registration_date) }}</td>
                <td class="l">تاريخ التسجيل :</td>
            </tr>
            @endif
            <tr>
                <td class="v">{{ $masterEd->rank_or_grade ?: '---' }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ format_sys_date($masterEd->grant_date) }}</td>
                <td class="l">تاريخ المنح :</td>
            </tr>
            @if($masterEd->supervisor_name || $masterEd->supervisor)
            <tr>
                <td colspan="3">{{ $masterEd->supervisor_name ?? $masterEd->supervisor }}</td>
                <td class="l">الأستاذ المشرف :</td>
            </tr>
            @endif
            @if($masterEd->thesis_title)
            <tr>
                <td colspan="3" style="font-weight: bold;">{{ $masterEd->thesis_title }}</td>
                <td class="l">عنوان الرسالة :</td>
            </tr>
            @endif
            @if($masterEd->notes)
            <tr>
                <td colspan="3">{{ $masterEd->notes }}</td>
                <td class="l">قرار معادلة الماجستير :</td>
            </tr>
            @endif
        </table>
    </div>
    @endif

    {{-- 6. معلومات درجة الدكتوراه --}}
    @if($phdEd)
    <div class="moz-block">
        <div class="moz-section">معلومات درجة الدكتوراه</div>
        <table class="mt">
            <tr>
                <td class="v" style="font-weight: bold;">{{ $phdEd->university_other ?: (optional($phdEd->university)->name ?? '---') }}</td>
                <td class="l">الجامعة المانحة :</td>
                <td class="v">{{ optional($phdEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">بلد الدراسة :</td>
            </tr>
            <tr>
                <td class="v">{{ $phdEd->department ?: '---' }}</td>
                <td class="l">القسم :</td>
                <td class="v">{{ $phdEd->faculty ?: ($phdEd->general_specialization ?: '---') }}</td>
                <td class="l">الكلية :</td>
            </tr>
            <tr>
                <td class="v" style="font-weight: bold;">{{ $phdEd->exact_specialization ?: ($phdEd->section_name ?: '---') }}</td>
                <td class="l">الاختصاص الدقيق :</td>
                <td class="v">{{ $phdEd->general_specialization ?: '---' }}</td>
                <td class="l">الاختصاص العام :</td>
            </tr>
            @if($phdEd->registration_date || $phdEd->defense_date)
            <tr>
                <td class="v">{{ format_sys_date($phdEd->defense_date) }}</td>
                <td class="l">تاريخ المناقشة :</td>
                <td class="v">{{ format_sys_date($phdEd->registration_date) }}</td>
                <td class="l">تاريخ التسجيل :</td>
            </tr>
            @endif
            <tr>
                <td class="v">{{ $phdEd->rank_or_grade ?: '---' }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ format_sys_date($phdEd->grant_date) }}</td>
                <td class="l">تاريخ المنح :</td>
            </tr>
            @if($phdEd->supervisor_name)
            <tr>
                <td colspan="3">{{ $phdEd->supervisor_name }}</td>
                <td class="l">الأستاذ المشرف :</td>
            </tr>
            @endif
            @if($phdEd->thesis_title && $phdEd->thesis_title !== 'شهادة الدكتوراه')
            <tr>
                <td colspan="3" style="font-weight: bold;">{{ $phdEd->thesis_title }}</td>
                <td class="l">عنوان الأطروحة :</td>
            </tr>
            @endif
        </table>
    </div>
    @endif

    {{-- 7. حركات الإقامة ببلد الدراسة --}}
    @if($showResidencesSection)
    <div class="moz-block">
        <div class="moz-section">بيان حركات الإقامة ببلد الدراسة</div>
        <div class="moz-sub-note">
            @if(!empty($application->is_residence_exempt))
                حالة الإقامة: معفى من شرط الإقامة (تخصص نظري / دراسة عن بُعد)
            @elseif($staySummary)
                إجمالي مدة الإقامة المحسوبة: {{ $staySummary['years'] }} سنة و {{ $staySummary['months'] }} شهر و {{ $staySummary['days'] }} يوم ({{ $staySummary['total_days'] ?? 0 }} يوماً)
            @endif
        </div>
        @if($residences->count() > 0)
            <table class="ct">
                <thead>
                    <tr>
                        <th style="width: 24%;">المدة المحسوبة</th>
                        <th style="width: 9%;">الصفحة</th>
                        <th style="width: 17%;">منفذ الخروج</th>
                        <th style="width: 13%;">تاريخ الخروج</th>
                        <th style="width: 17%;">منفذ الدخول</th>
                        <th style="width: 14%;">تاريخ الدخول</th>
                        <th style="width: 6%;">#</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($residences as $idx => $res)
                        @php
                            $inD = \Carbon\Carbon::parse($res->entry_date);
                            $outD = \Carbon\Carbon::parse($res->exit_date);
                            $diff = ($inD && $outD && $outD->gte($inD)) ? $inD->diff($outD) : null;
                        @endphp
                        <tr>
                            <td><strong>{{ $diff ? "{$diff->y} سنة و {$diff->m} شهر و {$diff->d} يوم" : '---' }}</strong></td>
                            <td>{{ $res->page_number ?: '---' }}</td>
                            <td>{{ $res->exit_airport ?: '---' }}</td>
                            <td>{{ format_sys_date($res->exit_date) }}</td>
                            <td>{{ $res->entry_airport ?: '---' }}</td>
                            <td>{{ format_sys_date($res->entry_date) }}</td>
                            <td>{{ $idx + 1 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif(empty($application->is_residence_exempt))
            <div class="wblock">لا توجد حركات إقامة مسجلة لهذه المعاملة.</div>
        @endif
    </div>
    @endif

    {{-- 8. بيان فترات الخبرة التدريسية المعتمدة --}}
    @if($application->experiences && $application->experiences->count() > 0)
    @php
        $expDays = $application->total_experience_days;
        $expYears = floor($expDays / 365);
        $expMonths = floor(($expDays % 365) / 30);
        $expRemDays = ($expDays % 365) % 30;
        $isTheoretical = $application->has_two_years_experience;
    @endphp
    <div class="moz-block">
        <div class="moz-section">بيان فترات الخبرة التدريسية المعتمدة</div>
        <div class="moz-sub-note">
            إجمالي الخبرة: {{ $expYears }} سنة و {{ $expMonths }} شهر و {{ $expRemDays }} يوم ({{ $expDays }} يوماً) - {{ $isTheoretical ? 'مستوفي شرط السنتين (نظري)' : 'تطبيقي' }}
        </div>
        <table class="ct">
            <thead>
                <tr>
                    <th style="width: 17%;">المدة</th>
                    <th style="width: 11%;">إلى تاريخ</th>
                    <th style="width: 11%;">من تاريخ</th>
                    <th style="width: 14%;">الاختصاص العام</th>
                    <th style="width: 13%;">القسم</th>
                    <th style="width: 15%;">الكلية</th>
                    <th style="width: 15%;">الجامعة</th>
                    <th style="width: 4%;">#</th>
                </tr>
            </thead>
            <tbody>
                @foreach($application->experiences as $idx => $exp)
                    <tr>
                        <td><strong>{{ $exp->formatted_duration }}</strong></td>
                        <td>{{ format_sys_date($exp->end_date) }}</td>
                        <td>{{ format_sys_date($exp->start_date) }}</td>
                        <td>{{ $exp->general_specialization ?: '---' }}</td>
                        <td>{{ $exp->department ?: ($exp->role_or_subject ?: '---') }}</td>
                        <td>{{ $exp->faculty ?: '---' }}</td>
                        <td><strong>{{ $exp->university_display_name ?: '---' }}</strong></td>
                        <td>{{ $idx + 1 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- التذييل الرسمي: الإقرار (مقسوم لسطرين قصيرين لمنع عكس الالتفاف في DomPDF) + التوقيع + تاريخ الطلب --}}
    <div class="moz-footer">
        <div class="moz-declaration">
            <div>أقرّ أنا المرشح المذكور أعلاه بصحة كافة البيانات الشخصية والأكاديمية الواردة في هذه المذكرة،</div>
            <div>وأتحمل كامل المسؤولية القانونية عن دقتها، وأتعهّد بإبرازها موقّعة أصولاً عند حضور المقابلة.</div>
        </div>
        <table style="width: 100%; border-collapse: collapse;" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td style="width: 46%; text-align: left; vertical-align: top;">
                    <div style="font-weight: bold; font-size: 10.5px; margin-bottom: 5px; text-align: left;">
                        <span>{{ format_sys_date($application->created_at ?? now()) }}</span> &nbsp; <span>تاريخ تقديم الطلب :</span>
                    </div>
                    <div style="font-weight: bold; font-size: 10.5px; margin-top: 14px; text-align: left;">
                        <span>............................</span> &nbsp; <span>تاريخ التوقيع :</span>
                    </div>
                </td>
                <td style="width: 54%; text-align: right; vertical-align: top;">
                    <div style="font-weight: bold; font-size: 10.5px; margin-bottom: 3px; text-align: right;">توقيع المرشح (العارض) :</div>
                    <div style="font-size: 10.5px; font-weight: bold; margin-bottom: 16px; text-align: right;">الاسم الثلاثي : {{ $candidate->full_name ?? '---' }}</div>
                    <div style="border-bottom: 1.5px dotted #000000; width: 200px; margin-right: 0; margin-left: auto;"></div>
                    <div style="font-size: 9px; color: #333333; margin-top: 2px; text-align: right;">(توقيع المرشح بخط اليد)</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>

@extends('layouts.university')

@section('title', 'اللائحة التنفيذية للأوراق والثبوتيات المطلوبة للتعادل - مجلس التعليم العالي')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<style>
    .req-docs-page {
        --rd-ink: #0f172a;
        --rd-slate: #334155;
        --rd-muted: #64748b;
        --rd-border: #e2e8f0;
        --rd-border-strong: #cbd5e1;
        --rd-soft: #f8fafc;
        max-width: 1320px;
        margin: 8px auto 36px;
        font-family: 'Tajawal', 'IBM Plex Sans Arabic', sans-serif;
    }

    /* الترويسة الرسمية للصفحة */
    .rd-hero-card {
        background: #ffffff;
        border: 1px solid var(--rd-border);
        border-right: 3px solid var(--mohe-primary);
        border-radius: 10px;
        padding: 16px 22px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .rd-hero-title {
        font-size: 1.08rem;
        font-weight: 600;
        color: var(--rd-ink);
        margin: 0 0 3px 0;
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .rd-hero-sub {
        font-size: 0.82rem;
        color: var(--rd-muted);
        margin: 0;
        font-weight: 400;
    }

    /* شريط التبويبات الوزاري المسطّح */
    .rd-tabs-bar {
        display: flex;
        gap: 6px;
        background: #ffffff;
        padding: 6px;
        border-radius: 10px;
        border: 1px solid var(--rd-border);
        margin-bottom: 16px;
        overflow-x: auto;
    }

    .rd-tab-btn {
        flex: 1;
        background: transparent;
        border: 1px solid transparent;
        padding: 9px 14px;
        border-radius: 7px;
        font-weight: 500;
        font-size: 0.84rem;
        color: var(--rd-slate);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .rd-tab-btn i {
        color: var(--rd-muted);
        font-size: 0.84rem;
    }

    .rd-tab-btn:hover {
        background: var(--rd-soft);
        color: var(--mohe-primary);
    }

    .rd-tab-btn.active {
        background: var(--mohe-primary);
        border-color: var(--mohe-primary);
        color: #ffffff;
    }

    .rd-tab-btn.active i {
        color: #ffffff;
        opacity: 0.9;
    }

    .rd-tab-panel {
        display: none;
    }

    .rd-tab-panel.active {
        display: block;
    }

    /* بطاقة القائمة الرسمية */
    .rd-sheet-card {
        background: #ffffff;
        border: 1px solid var(--rd-border);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 16px;
    }

    .rd-sheet-head {
        padding: 16px 22px;
        background: var(--rd-soft);
        border-bottom: 1px solid var(--rd-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .rd-sheet-head h3 {
        font-size: 0.98rem;
        font-weight: 600;
        color: var(--rd-ink);
        margin: 0 0 3px 0;
    }

    .rd-sheet-head p {
        font-size: 0.8rem;
        color: var(--rd-muted);
        margin: 0;
    }

    .rd-fee-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid var(--rd-border-strong);
        border-radius: 7px;
        padding: 6px 14px;
        font-size: 0.82rem;
        color: var(--rd-slate);
        white-space: nowrap;
    }

    .rd-fee-pill strong {
        color: var(--mohe-primary);
        font-weight: 600;
        font-size: 0.88rem;
    }

    /* جدول الأوراق المطلوبة الرسمي */
    .rd-table {
        width: 100%;
        border-collapse: collapse;
        text-align: right;
    }

    .rd-table thead th {
        background: #ffffff;
        color: var(--rd-muted);
        font-size: 0.77rem;
        font-weight: 600;
        padding: 10px 18px;
        border-bottom: 1px solid var(--rd-border);
        white-space: nowrap;
    }

    .rd-table tbody td {
        padding: 12px 18px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.87rem;
        color: var(--rd-slate);
        line-height: 1.6;
    }

    .rd-table tbody tr:last-child td {
        border-bottom: none;
    }

    .rd-table tbody tr:hover td {
        background: #fafbfc;
    }

    .rd-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        background: var(--rd-soft);
        border: 1px solid var(--rd-border);
        color: var(--rd-slate);
        font-size: 0.78rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .rd-doc-text strong {
        color: var(--rd-ink);
        font-weight: 600;
    }

    .rd-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 6px;
        background: var(--rd-soft);
        border: 1px solid var(--rd-border);
        color: var(--rd-slate);
        font-size: 0.74rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .rd-tag i {
        color: var(--rd-muted);
        font-size: 0.72rem;
    }

    /* تذييل البطاقة والزر الوزاري المعتمد */
    .rd-sheet-foot {
        padding: 13px 22px;
        background: var(--rd-soft);
        border-top: 1px solid var(--rd-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .rd-foot-hint {
        font-size: 0.79rem;
        color: var(--rd-muted);
    }

    .btn-ministerial {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 36px;
        padding: 0 16px;
        border-radius: 7px;
        background: var(--mohe-primary);
        border: 1px solid var(--mohe-primary);
        color: #ffffff !important;
        font-size: 0.83rem;
        font-weight: 500;
        text-decoration: none !important;
        transition: background 0.15s ease, border-color 0.15s ease;
        white-space: nowrap;
    }

    .btn-ministerial:hover {
        background: var(--mohe-primary-dark);
        border-color: var(--mohe-primary-dark);
        color: #ffffff !important;
    }

    .btn-ministerial-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 36px;
        padding: 0 15px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid var(--rd-border-strong);
        color: var(--rd-ink) !important;
        font-size: 0.83rem;
        font-weight: 500;
        text-decoration: none !important;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .btn-ministerial-outline:hover {
        background: var(--rd-soft);
        border-color: var(--mohe-primary);
        color: var(--mohe-primary) !important;
    }

    .rd-footer-bar {
        background: #ffffff;
        border: 1px solid var(--rd-border);
        border-radius: 10px;
        padding: 13px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
</style>
@endpush

@section('content')
@php
    $tracks = [
        'tab-master-sy' => [
            'tab_label' => 'الماجستير (جامعة سورية)',
            'tab_icon'  => 'fa-graduation-cap',
            'title'     => 'الوثائق المطلوبة لتعادل درجة الماجستير (الصادرة عن جامعة سورية)',
            'subtitle'  => 'للمرشحين للتعيين في الهيئة التدريسية بالجامعات الخاصة السورية',
            'fee'       => '10,000 ل.س',
            'cta_label' => 'البدء بتقديم طلب تعادل ماجستير سوري',
            'cta_route' => route('university.apply.portal'),
            'items'     => [
                ['text' => '<strong>صورة عن الهوية الشخصية أو جواز السفر.</strong>', 'tag' => 'ثبوتية شخصية', 'icon' => 'fa-id-card'],
                ['text' => '<strong>نسخة مصدقة عن الشهادة الثانوية</strong> (+ صورة عن قرار معادلة الشهادة الثانوية في حال كانت غير سورية).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>مصدقة الإجازة الجامعية الأولى</strong> (دون اشتراط قرار معادلة).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>نسخة مصدقة عن شهادة الماجستير.</strong>', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الماجستير</strong> (ملف PDF موحّد).', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-contract'],
                ['text' => '<strong>ملخص رسالة الماجستير باللغة العربية إلكترونياً</strong> (PDF - حد أقصى 5 ميغابايت).', 'tag' => 'PDF حتى 5MB', 'icon' => 'fa-file-pdf'],
                ['text' => '<strong>طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة)</strong> موجه أصولاً لمجلس التعليم العالي.', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-signature'],
                ['text' => '<strong>السيرة الذاتية للمرشح:</strong> متضمنة عنوان إقامته وبريده ورقم هاتفه.', 'tag' => 'سيرة ذاتية', 'icon' => 'fa-address-card'],
                ['text' => '<strong>إيصال تسديد رسم تعادل الماجستير (10,000 ل.س جديدة).</strong>', 'tag' => 'إيصال مالي', 'icon' => 'fa-receipt'],
                ['text' => '<strong>للمسار النظري فقط (خبرة ≥ سنتين):</strong> صور العقود التدريسية المصدقة لمدة لا تقل عن سنتين (2MB) + كشوفات الرواتب أو التحويلات البنكية المصدقة (حتى 5MB) + وثائق وشهادات الخبرة التدريسية (2MB).', 'tag' => 'مسار نظري', 'icon' => 'fa-briefcase'],
                ['text' => '<strong>مرفقات اختيارية:</strong> شهادة ICDL + شهادة اللغة الإنكليزية + إيصال المكتبة الوطنية لاستلام الرسالة + مرفقات أخرى.', 'tag' => 'اختياري', 'icon' => 'fa-paperclip'],
            ],
        ],
        'tab-master-foreign' => [
            'tab_label' => 'الماجستير (جامعة غير سورية)',
            'tab_icon'  => 'fa-globe',
            'title'     => 'الوثائق المطلوبة لتعادل درجة الماجستير (غير السورية - الخارجية)',
            'subtitle'  => 'للمرشحين الحاصلين على شهادات من جامعات عربية أو أجنبية',
            'fee'       => '10,000 ل.س',
            'cta_label' => 'تقديم طلب ماجستير خارجي (تطبيقي)',
            'cta_route' => route('university.apply.portal'),
            'items'     => [
                ['text' => '<strong>صورة عن الهوية الشخصية أو جواز السفر.</strong>', 'tag' => 'ثبوتية شخصية', 'icon' => 'fa-id-card'],
                ['text' => '<strong>نسخة مصدقة عن الشهادة الثانوية</strong> (+ صورة عن قرار معادلة الشهادة الثانوية في حال كانت غير سورية).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>مصدقة الإجازة الجامعية الأولى</strong> (دون اشتراط قرار معادلة).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>نسخة مصدقة عن شهادة الماجستير</strong> (مترجمة ومصدقة أصولاً).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الماجستير</strong> (ملف PDF موحّد).', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-contract'],
                ['text' => '<strong>ملخص رسالة الماجستير باللغة العربية إلكترونياً</strong> (PDF - حد أقصى 5 ميغابايت).', 'tag' => 'PDF حتى 5MB', 'icon' => 'fa-file-pdf'],
                ['text' => '<strong>طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة).</strong>', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-signature'],
                ['text' => '<strong>السيرة الذاتية للمرشح:</strong> متضمنة عنوان إقامته وعنوانه ورقم هاتفه.', 'tag' => 'سيرة ذاتية', 'icon' => 'fa-address-card'],
                ['text' => '<strong>إيصال تسديد رسم تعادل الماجستير (10,000 ل.س جديدة).</strong>', 'tag' => 'إيصال مالي', 'icon' => 'fa-receipt'],
                ['text' => '<strong>جواز السفر مع صفحات الأختام</strong> (إلزامي لغير المعفى من الإقامة، واختياري للتخصص النظري المعفى).', 'tag' => 'وثائق سفر', 'icon' => 'fa-passport'],
                ['text' => '<strong>بيان حركة من الهجرة والجوازات</strong> (إلزامي لغير المعفى من الإقامة، واختياري للتخصص النظري المعفى).', 'tag' => 'إثبات إقامة', 'icon' => 'fa-plane-arrival'],
                ['text' => '<strong>مرفقات اختيارية:</strong> شهادة ICDL + شهادة اللغة الإنكليزية + إيصال المكتبة الوطنية لاستلام الرسالة + مرفقات أخرى.', 'tag' => 'اختياري', 'icon' => 'fa-paperclip'],
            ],
        ],
        'tab-phd-sy' => [
            'tab_label' => 'الدكتوراه (جامعة سورية)',
            'tab_icon'  => 'fa-award',
            'title'     => 'الوثائق المطلوبة لتعادل درجة الدكتوراه (الصادرة عن جامعة سورية)',
            'subtitle'  => 'وفحص الإنتاج العلمي للمرشحين للتعيين في الجامعات الخاصة السورية',
            'fee'       => '20,000 ل.س',
            'cta_label' => 'البدء بتقديم طلب تعادل دكتوراه سورية',
            'cta_route' => route('university.apply.portal'),
            'items'     => [
                ['text' => '<strong>صورة عن الهوية الشخصية أو جواز السفر.</strong>', 'tag' => 'ثبوتية شخصية', 'icon' => 'fa-id-card'],
                ['text' => '<strong>نسخة مصدقة عن الشهادة الثانوية</strong> (دون اشتراط قرار معادلة حتى لو كانت غير سورية).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>مصدقة الإجازة الجامعية الأولى</strong> (دون اشتراط قرار معادلة).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>نسخة مصدقة عن شهادة الماجستير.</strong>', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صورة عن شهادة الدكتوراه</strong> (مصدقة أصولاً).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه</strong> (ملف PDF موحّد).', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-contract'],
                ['text' => '<strong>ملخص أطروحة الدكتوراه</strong> إلكترونياً (PDF - حد أقصى 5 ميغابايت) — يُعتمد عليه في ترشيح لجنة الإنتاج العلمي.', 'tag' => 'PDF حتى 5MB', 'icon' => 'fa-file-pdf'],
                ['text' => '<strong>أطروحة الدكتوراه كاملة</strong> إلكترونياً (PDF - حد أقصى 10 ميغابايت).', 'tag' => 'PDF حتى 10MB', 'icon' => 'fa-file-pdf'],
                ['text' => '<strong>طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة).</strong>', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-signature'],
                ['text' => '<strong>السيرة الذاتية للمرشح:</strong> متضمنة عنوان إقامته وعنوانه ورقم هاتفه.', 'tag' => 'سيرة ذاتية', 'icon' => 'fa-address-card'],
                ['text' => '<strong>إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة).</strong>', 'tag' => 'إيصال مالي', 'icon' => 'fa-receipt'],
                ['text' => '<strong>مرفقات اختيارية:</strong> كشف علامات الدكتوراه (2MB) + شهادة ICDL + شهادة اللغة الإنكليزية + إيصال المكتبة الوطنية لاستلام الرسالة + مرفقات أخرى.', 'tag' => 'اختياري', 'icon' => 'fa-paperclip'],
            ],
        ],
        'tab-phd-foreign' => [
            'tab_label' => 'الدكتوراه (غير سورية) والإنتاج',
            'tab_icon'  => 'fa-microscope',
            'title'     => 'الوثائق المطلوبة (للتعادل وفحص الإنتاج العلمي) للدكتوراه غير السورية',
            'subtitle'  => 'للمرشحين الحاصلين على الدكتوراه الخارجية للتعيين بوظيفة مدرس في الجامعات الخاصة',
            'fee'       => '20,000 ل.س',
            'cta_label' => 'تقديم تعادل دكتوراه خارجية',
            'cta_route' => route('university.apply.portal'),
            'items'     => [
                ['text' => '<strong>صورة عن الهوية الشخصية أو جواز السفر.</strong>', 'tag' => 'ثبوتية شخصية', 'icon' => 'fa-id-card'],
                ['text' => '<strong>نسخة مصدقة عن الشهادة الثانوية</strong> (دون اشتراط قرار معادلة حتى لو كانت غير سورية).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>مصدقة الإجازة الجامعية الأولى</strong> (دون اشتراط قرار معادلة).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>نسخة مصدقة عن شهادة الماجستير</strong> (+ صورة عن قرار معادلة شهادة الماجستير في حال تمت معادلتها من قبل).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صورة عن شهادة الدكتوراه</strong> (مترجمة ومصدقة أصولاً).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه</strong> (ملف PDF موحّد).', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-contract'],
                ['text' => '<strong>ملخص أطروحة الدكتوراه</strong> إلكترونياً (PDF - حد أقصى 5 ميغابايت) — يُعتمد عليه في ترشيح لجنة الإنتاج العلمي.', 'tag' => 'PDF حتى 5MB', 'icon' => 'fa-file-pdf'],
                ['text' => '<strong>أطروحة الدكتوراه كاملة</strong> إلكترونياً (PDF - حد أقصى 10 ميغابايت).', 'tag' => 'PDF حتى 10MB', 'icon' => 'fa-file-pdf'],
                ['text' => '<strong>طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة).</strong>', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-signature'],
                ['text' => '<strong>السيرة الذاتية للمرشح.</strong>', 'tag' => 'سيرة ذاتية', 'icon' => 'fa-address-card'],
                ['text' => '<strong>إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة).</strong>', 'tag' => 'إيصال مالي', 'icon' => 'fa-receipt'],
                ['text' => '<strong>جواز السفر مع صفحات الأختام</strong> (إلزامي لغير المعفى من الإقامة، واختياري للتخصص النظري المعفى).', 'tag' => 'وثائق سفر', 'icon' => 'fa-passport'],
                ['text' => '<strong>بيان حركة من الهجرة والجوازات</strong> (إلزامي لغير المعفى من الإقامة، واختياري للتخصص النظري المعفى).', 'tag' => 'إثبات إقامة', 'icon' => 'fa-plane-arrival'],
                ['text' => '<strong>مرفقات اختيارية:</strong> كشف علامات الدكتوراه (2MB) + شهادة ICDL + شهادة اللغة الإنكليزية + إيصال المكتبة الوطنية لاستلام الرسالة + مرفقات أخرى.', 'tag' => 'اختياري', 'icon' => 'fa-paperclip'],
            ],
        ],
        'tab-faculty' => [
            'tab_label' => 'أعضاء الهيئة التدريسية',
            'tab_icon'  => 'fa-building-columns',
            'title'     => 'الوثائق المطلوبة لأعضاء الهيئة التدريسية بالجامعات الحكومية السورية',
            'subtitle'  => 'حملة الدكتوراه من أعضاء الهيئة التدريسية بالجامعات الحكومية للمرشحين للتعيين بالجامعات الخاصة',
            'fee'       => '20,000 ل.س',
            'cta_label' => 'تقديم طلب سماح بالتدريس لعضو هيئة تدريسية',
            'cta_route' => route('university.apply.portal'),
            'items'     => [
                ['text' => '<strong>صورة عن الهوية الشخصية أو جواز السفر.</strong>', 'tag' => 'ثبوتية شخصية', 'icon' => 'fa-id-card'],
                ['text' => '<strong>صورة عن شهادة الدكتوراه</strong> (نسخة مصدقة أصولاً — 2 ميغا بحد أقصى).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>صورة عن شهادة الماجستير</strong> (مطلوب بالمرفقات فقط — 2 ميغا بحد أقصى).', 'tag' => 'نسخة مصدقة', 'icon' => 'fa-stamp'],
                ['text' => '<strong>بيان وضع أو بطاقة ذاتية من الجامعة الحكومية</strong> يثبت كونه عضو هيئة تدريسية رسمياً في إحدى الجامعات الحكومية السورية التسع.', 'tag' => 'بيان وضع رسمي', 'icon' => 'fa-user-tie'],
                ['text' => '<strong>إيصال تسديد رسم السماح بالتدريس (20,000 ل.س جديدة).</strong>', 'tag' => 'إيصال مالي', 'icon' => 'fa-receipt'],
                ['text' => '<strong>طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة)</strong> موجه أصولاً للوزارة.', 'tag' => 'وثيقة رسمية', 'icon' => 'fa-file-signature'],
                ['text' => '<strong>مرفقات أخرى</strong> (اختياري — 2 ميغا بحد أقصى).', 'tag' => 'اختياري', 'icon' => 'fa-paperclip'],
            ],
        ],
    ];
@endphp

<div class="req-docs-page" dir="rtl">

    <!-- ترويسة رسمية مختصرة -->
    <section class="rd-hero-card">
        <div>
            <h2 class="rd-hero-title">
                <i class="fa-regular fa-file-lines" style="color: var(--mohe-primary);"></i>
                <span>اللائحة التنفيذية للأوراق والثبوتيات المطلوبة للتعادل</span>
            </h2>
            <p class="rd-hero-sub">الدليل الرسمي المعتمد للمستندات المطلوبة لكل نوع من معاملات معادلة الشهادات والسماح بالتدريس.</p>
        </div>
        <a href="{{ route('university.apply.portal') }}" class="btn-ministerial">
            <i class="fa-solid fa-plus"></i>
            <span>تقديم معاملة جديدة</span>
        </a>
    </section>

    <!-- تبويبات أنواع المعاملات -->
    <div class="rd-tabs-bar" role="tablist">
        @foreach($tracks as $tabId => $t)
            <button type="button"
                    class="rd-tab-btn {{ $loop->first ? 'active' : '' }}"
                    onclick="switchRequirementTab('{{ $tabId }}', this)">
                <i class="fa-solid {{ $t['tab_icon'] }}"></i>
                <span>{{ $t['tab_label'] }}</span>
            </button>
        @endforeach
    </div>

    <!-- محتوى القوائم -->
    @foreach($tracks as $tabId => $t)
        <div class="rd-tab-panel {{ $loop->first ? 'active' : '' }}" id="{{ $tabId }}">
            <section class="rd-sheet-card">
                <div class="rd-sheet-head">
                    <div>
                        <h3>{{ $t['title'] }}</h3>
                        <p>{{ $t['subtitle'] }}</p>
                    </div>
                    <div class="rd-fee-pill">
                        <span>رسم التعادل المعتمد:</span>
                        <strong>{{ $t['fee'] }}</strong>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="rd-table">
                        <thead>
                            <tr>
                                <th style="width: 64px; text-align: center;">#</th>
                                <th>الوثيقة والمستند المطلوب</th>
                                <th style="width: 170px; text-align: left;">التصنيف</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($t['items'] as $idx => $item)
                                <tr>
                                    <td style="text-align: center;">
                                        <span class="rd-num">{{ $idx + 1 }}</span>
                                    </td>
                                    <td class="rd-doc-text">{!! $item['text'] !!}</td>
                                    <td style="text-align: left;">
                                        <span class="rd-tag">
                                            <i class="fa-solid {{ $item['icon'] }}"></i>
                                            <span>{{ $item['tag'] }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="rd-sheet-foot">
                    <span class="rd-foot-hint">عدد البنود المطلوبة في هذا المسار: <strong>{{ count($t['items']) }}</strong> بنداً.</span>
                    <a href="{{ $t['cta_route'] }}" class="btn-ministerial">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>{{ $t['cta_label'] }}</span>
                    </a>
                </div>
            </section>
        </div>
    @endforeach

    <!-- التذييل الرسمي -->
    <div class="rd-footer-bar">
        <div class="d-flex align-items-center gap-2 text-muted" style="font-size: 0.81rem;">
            <i class="fa-regular fa-file-lines"></i>
            <span>هذه اللائحة هي الدليل الإجرائي المعتمد قانوناً لدى وزارة التعليم العالي والبحث العلمي - مجلس التعليم العالي.</span>
        </div>
        <a href="{{ route('university.dashboard') }}" class="btn-ministerial-outline">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة إلى لوحة الجامعة</span>
        </a>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function switchRequirementTab(tabId, btn) {
        document.querySelectorAll('.rd-tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.rd-tab-panel').forEach(c => {
            c.classList.remove('active');
            c.style.display = 'none';
        });

        if (btn) btn.classList.add('active');
        const target = document.getElementById(tabId);
        if (target) {
            target.classList.add('active');
            target.style.display = 'block';
        }
    }
</script>
@endpush

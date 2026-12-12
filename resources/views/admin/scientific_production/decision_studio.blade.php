@extends('layouts.admin')

@section('title', 'محرر وتوليد قرارات الإنتاج العلمي - ' . ($studioData['candidate_name'] ?? ''))

@php
    $spDecisionFont = $studioData['decision_font'] ?? \App\Models\SiteSetting::decisionFontConfig();
    $spFontCss = $spDecisionFont['css_stack'] ?? "'Traditional Arabic', 'Amiri', 'Noto Naskh Arabic', serif";
    $spGoogleFontImport = !empty($spDecisionFont['google_import_url']) ? $spDecisionFont['google_import_url'] : asset('vendor/fonts/fonts.css');
@endphp

@push('styles')
<style>
@import url('{{ $spGoogleFontImport }}');

.sp-decision-paper,
.sp-decision-paper * {
    font-family: {!! $spFontCss !!} !important;
}
.sp-decision-paper [dir="ltr"],
.sp-decision-paper [dir="ltr"] * {
    font-family: 'Times New Roman', Georgia, serif !important;
}

.sp-decision-paper {
    direction: rtl;
    color: #000000;
    background: #ffffff;
    width: 210mm;
    min-height: 297mm;
    padding: 13mm 17mm;
    margin: 0 auto;
    box-shadow: 0 10px 35px rgba(0,0,0,0.12);
    border: 1px solid #cbd5e1;
    box-sizing: border-box;
    position: relative;
    overflow: hidden;
}

.sp-decision-watermark {
    position: absolute;
    top: 12mm;
    left: 50%;
    transform: translateX(-50%);
    width: 110px;
    opacity: 0.22;
    pointer-events: none;
}

.sp-decision-paper [contenteditable="true"] {
    transition: background-color 0.18s ease;
    border-radius: 3px;
    padding: 0 3px;
}
.sp-decision-paper [contenteditable="true"]:hover {
    background-color: #f1f5f9 !important;
    outline: 1px dashed #64748b !important;
    cursor: text;
}
.sp-decision-paper [contenteditable="true"]:focus {
    background-color: #fffdf5 !important;
    outline: 1.5px solid var(--mohe-primary) !important;
}

.sp-comm-table {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0 12px 0;
}
.sp-comm-table th,
.sp-comm-table td {
    border: 1.5px solid #000000;
    padding: 6px 10px;
    text-align: center;
    vertical-align: middle;
    font-size: 16pt;
    line-height: 1.35;
}
.sp-comm-table th {
    font-weight: 700;
    background: #f8fafc;
}

/* شريط أدوات محرر القرارات الرسمي المدمج */
.sp-ds-toolbar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 4px rgba(15, 27, 45, 0.04);
    padding: 0.72rem 0.9rem;
    margin: 0 auto 1rem auto;
    max-width: 1040px;
}
.sp-ds-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    height: 32px;
    min-height: 32px !important;
    padding: 0 0.72rem;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 700;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.sp-ds-btn:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    color: var(--mohe-primary-dark);
}
.sp-ds-icon {
    width: 32px !important;
    min-width: 32px !important;
    padding: 0 !important;
}
.sp-ds-word {
    color: var(--mohe-primary);
    border-color: #cbd5e1;
    background: #f8fafc;
}
.sp-ds-word:hover {
    background: var(--mohe-primary);
    border-color: var(--mohe-primary);
    color: #ffffff;
}
.sp-ds-gold {
    background: #f7f3ea;
    border-color: #d4be8d;
    color: #6e531b;
}
.sp-ds-gold:hover {
    background: var(--heritage-gold);
    border-color: var(--heritage-gold);
    color: #ffffff;
}
.sp-ds-pdf-outline {
    background: #ffffff;
    border-color: #e2a4a4;
    color: #991b1b;
}
.sp-ds-pdf-outline:hover {
    background: #fef2f2;
    border-color: #991b1b;
    color: #991b1b;
}
.sp-ds-pdf-red {
    background: #991b1b;
    border-color: #991b1b;
    color: #ffffff;
}
.sp-ds-pdf-red:hover {
    background: #7f1d1d;
    border-color: #7f1d1d;
    color: #ffffff;
}
.sp-ds-title-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.25rem 0.72rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 700;
    background: var(--mohe-tint-bg);
    color: var(--mohe-primary);
    border: 1px solid var(--mohe-tint-border);
}
.studio-tab-btn.is-active {
    background: var(--mohe-primary) !important;
    border-color: var(--mohe-primary) !important;
    color: #ffffff !important;
}
.sp-ds-tab-group {
    display: inline-flex;
    align-items: center;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    background: #ffffff;
}
.sp-ds-tab-group .studio-tab-btn {
    border: none !important;
    border-radius: 0 !important;
}
.sp-ds-tab-wa {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 31px;
    border: none;
    border-right: 1px solid #e2e8f0;
    background: #f8fafc;
    color: var(--mohe-primary);
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.15s ease;
}
.sp-ds-tab-wa:hover:not(:disabled) {
    background: var(--mohe-primary);
    color: #ffffff;
}
.sp-ds-tab-wa:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
</style>
@endpush

@section('content')
<div class="container-fluid px-2 px-md-3">

    {{-- شريط أدوات محرر القرارات --}}
    <div class="sp-ds-toolbar no-print">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.scientific_production.show', $application->id) }}"
                   class="sp-ds-btn sp-ds-icon" title="العودة لملف المرشح" aria-label="العودة لملف المرشح">
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
                <span class="sp-ds-title-pill">
                    <i class="fa-solid fa-file-signature" style="color: #b8964c;"></i>
                    {{ $committee->round_number === 1 ? 'القرار الأساسي (1/2)' : 'قرار التظلم (2/2)' }} — {{ $studioData['candidate_name'] }}
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" onclick="downloadLiveDocx('active', this)"
                        class="sp-ds-btn sp-ds-icon sp-ds-word"
                        title="تحميل الورقة الحالية (Word)" aria-label="تحميل الورقة الحالية (Word)">
                    <span style="font-family: Georgia, 'Times New Roman', serif; font-weight: 900; font-size: 0.96rem; line-height: 1;">W</span>
                </button>
                <button type="button" onclick="downloadLiveDocx('zip_all', this)"
                        class="sp-ds-btn sp-ds-gold"
                        title="تحميل الـ 4 ملفات Word مضغوطة (ZIP)">
                    <i class="fa-solid fa-file-zipper"></i>
                    <span>Word ZIP</span>
                </button>
                <button type="button" onclick="downloadLivePdf('active', this)"
                        class="sp-ds-btn sp-ds-icon sp-ds-pdf-outline"
                        title="تنزيل الورقة الحالية (PDF)" aria-label="تنزيل الورقة الحالية (PDF)">
                    <i class="fa-regular fa-file-pdf"></i>
                </button>
                <button type="button" onclick="downloadLivePdf('zip_all', this)"
                        class="sp-ds-btn sp-ds-pdf-red"
                        title="تنزيل 4 ملفات PDF منفصلة: القرار الرئيسي والثلاث فرعيات (ZIP)"
                        aria-label="تنزيل الـ 4 ملفات PDF">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>PDF ZIP</span>
                </button>
                <button type="button" onclick="printStudioPapers('all')"
                        class="sp-ds-btn sp-ds-icon"
                        title="طباعة الأوراق الأربعة" aria-label="طباعة الأوراق الأربعة">
                    <i class="fa-solid fa-print"></i>
                </button>
            </div>
        </div>

        {{-- أزرار التبديل بين الوثائق الـ 4 + أيقونة واتساب لإرسال القرار PDF + الحقول السريعة اليدوية --}}
        <div class="row g-2 align-items-center">
            <div class="col-lg-7 d-flex flex-wrap align-items-center gap-1">
                <button type="button" class="btn btn-sm fw-bold studio-tab-btn btn-outline-secondary is-active" data-target="main">
                    <i class="fa-solid fa-scroll me-1"></i> القرار الرئيسي
                </button>
                @foreach($studioData['doctors'] as $idx => $doc)
                    <div class="sp-ds-tab-group">
                        <button type="button" class="btn btn-sm fw-bold studio-tab-btn btn-outline-secondary" data-target="branch_{{ $idx + 1 }}">
                            <i class="fa-solid fa-envelope-open-text me-1"></i>
                            مقيم {{ $idx + 1 }}: {{ \Illuminate\Support\Str::limit($doc['name'], 18) }}
                        </button>
                        @if(!empty($doc['whatsapp_phone']))
                            <button type="button"
                                    class="sp-ds-tab-wa"
                                    onclick="sendEvaluatorWhatsapp({{ $idx }})"
                                    title="إرسال رسالة التكليف وتأكيد البيانات عبر واتساب ({{ $doc['phone_raw'] }})"
                                    aria-label="واتساب للمقيم {{ $idx + 1 }}">
                                <i class="fa-brands fa-whatsapp"></i>
                            </button>
                        @else
                            <button type="button" class="sp-ds-tab-wa" disabled title="رقم الواتساب غير مسجل" aria-label="لا يوجد رقم واتساب">
                                <i class="fa-brands fa-whatsapp"></i>
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                <form method="POST" action="{{ route('admin.scientific_production.committees.update_decision_meta', $committee->id) }}"
                      class="d-inline-flex flex-wrap align-items-center gap-2 bg-light px-2 py-1 rounded border">
                    @csrf
                    @method('PATCH')
                    <label class="small fw-bold mb-0">رقم القرار:</label>
                    <input type="text" name="decision_no" id="toolbarDecisionNo" value="{{ $studioData['decision_no'] }}"
                           class="form-control form-control-sm fw-bold" style="width: 95px;" placeholder="الرقم">
                    <label class="small fw-bold mb-0">التاريخ:</label>
                    <input type="date" name="decision_date" id="toolbarDecisionDate" value="{{ $studioData['decision_date_iso'] }}"
                           class="form-control form-control-sm" style="width: 132px;">
                    <input type="hidden" name="numeral_style" id="toolbarNumeralStyle" value="{{ $studioData['numeral_style'] }}">
                    <button type="submit" class="sp-ds-btn sp-ds-icon" style="background: var(--mohe-primary); color: #ffffff; border-color: var(--mohe-primary);" title="حفظ الرقم والتاريخ" aria-label="حفظ الرقم والتاريخ">
                        <i class="fa-solid fa-floppy-disk"></i>
                    </button>
                </form>

                <label class="form-check form-check-inline mb-0 d-inline-flex align-items-center gap-1 bg-light px-2 py-1 rounded border small fw-bold" style="cursor: pointer;">
                    <input class="form-check-input m-0" type="checkbox" id="chk-studio-hindi" {{ $studioData['numeral_style'] === 'indian' ? 'checked' : '' }}>
                    <span>أرقام هندية</span>
                </label>

                <label class="form-check form-check-inline mb-0 d-inline-flex align-items-center gap-1 bg-light px-2 py-1 rounded border small fw-bold" style="cursor: pointer;">
                    <input class="form-check-input m-0" type="checkbox" id="chk-studio-sign" checked>
                    <span>التوقيع</span>
                </label>
            </div>
        </div>

        <div class="small text-muted mt-2">
            <i class="fa-solid fa-pen-nib me-1" style="color: #b8964c;"></i>
            انقر على أي نص داخل الورقة لتعديله مباشرة؛ يظهر التمييز الأحمر للمعاينة فقط وتُصدّر جميع الملفات والمطبوعات باللون الأسود الرسمي.
        </div>
    </div>

    {{-- حاوية العرض الحي للأوراق الـ 4 --}}
    <div id="studioPapersContainer" class="pb-5 overflow-auto">

        {{-- ================= 1. القرار الرئيسي ================= --}}
        <div class="sp-decision-paper studio-paper-pane" id="pane-main" data-scope="main">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;" border="0">
                <tr>
                    <td style="width: 36%; text-align: center; vertical-align: top; font-size: 15pt; font-weight: 700; line-height: 1.4;">
                        {{ $studioData['country_header_ar'] ?? 'الجمهورية العربية السورية' }}<br>
                        {{ $studioData['council_header_ar'] ?? 'مجلس التعليم العالي' }}
                    </td>
                    <td style="width: 28%; text-align: center; vertical-align: top;">
                        <img src="{{ asset('assets/report_logo.png') }}?v=20261210" alt="الشعار الرسمي" style="width: 82px; height: auto; object-fit: contain;">
                    </td>
                    <td dir="ltr" style="width: 36%; text-align: center; vertical-align: top; font-size: 11.5pt; font-weight: 700; line-height: 1.4;">
                        {{ $studioData['country_header_en'] ?? 'Syrian Arab Republic' }}<br>
                        {{ $studioData['council_header_en'] ?? 'Council of Higher Education' }}
                    </td>
                </tr>
            </table>

            <div style="text-align: center; font-size: 17pt; font-weight: 700; margin: 6px 0 14px 0;">
                القرار رقم / <span contenteditable="true" id="main-dec-no" class="sync-dec-no" style="color: #ba1a1a;">{{ $studioData['decision_no'] !== '' ? $studioData['decision_no'] : '........' }}</span> / ل.ف
            </div>

            <div style="font-size: 15.5pt; line-height: 1.55; margin-bottom: 8px;">
                <div style="font-weight: 700; margin-bottom: 4px; text-decoration: underline;">{{ $studioData['secretary_title'] ?? 'أمين مجلس التعليم العالي' }}:</div>
                <div>بناءً على أحكام قانون تنظيم الجامعات رقم <span contenteditable="true">6</span> لعام <span contenteditable="true">2006</span> م وتعديلاته.</div>
                <div>وعلى أحكام اللائحة التنفيذية لقانون تنظيم الجامعات رقم <span contenteditable="true">250</span> لعام <span contenteditable="true">2006</span> م وتعديلاتها.</div>
                <div>وعلى قرار مجلس التعليم العالي رقم <span contenteditable="true">317</span> تاريخ <span contenteditable="true">10/8/2015</span> م.</div>
                <div>وعلى قرار مجلس التعليم العالي رقم <span contenteditable="true">233</span> تاريخ <span contenteditable="true">26/2/2017</span> م.</div>
            </div>

            <div style="text-align: center; font-size: 16pt; font-weight: 700; text-decoration: underline; margin: 10px 0;">
                يقرر الآتي:
            </div>

            <div style="font-size: 15.5pt; margin-bottom: 6px;">
                <strong>المادة 1-</strong> تؤلف لجنة علمية من:
            </div>

            <table class="sp-comm-table">
                <thead>
                    <tr>
                        <th style="width: 38%;">الاسم</th>
                        <th style="width: 38%;">الكلية</th>
                        <th style="width: 24%;">النتيجة</th>
                    </tr>
                </thead>
                <tbody>
                    @for($i = 0; $i < 3; $i++)
                        @php $d = $studioData['doctors'][$i] ?? ['name' => '---', 'college' => '---']; @endphp
                        <tr>
                            <td contenteditable="true" id="main-doc-name-{{ $i }}" class="sync-doc-name" data-idx="{{ $i }}" style="color: #93000a; font-weight: 700;">{{ $d['name'] }}</td>
                            <td contenteditable="true" id="main-doc-college-{{ $i }}" class="sync-doc-college" data-idx="{{ $i }}" style="color: #93000a;">{{ $d['college'] }}</td>
                            <td contenteditable="true"></td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div style="font-size: 15.5pt; line-height: 1.75; text-align: justify; margin: 12px 0;">
                <strong><u>مهمتها :</u></strong>
                فحص الإنتاج العلمي
                <span contenteditable="true" id="main-cand-prefix">{{ $studioData['candidate_for_prefix'] }}</span>
                <strong contenteditable="true" id="main-cand-name" class="sync-cand-name" style="color: #ba1a1a;">{{ $studioData['candidate_name'] }}</strong>
                <span contenteditable="true" id="main-cand-holder">{{ $studioData['candidate_holder_word'] }}</span>
                على شهادة الدكتوراه في اختصاص
                <strong contenteditable="true" id="main-cand-spec" style="color: #ba1a1a;">{{ $studioData['candidate_spec'] }}</strong>
                <span contenteditable="true" id="main-cand-nominee">{{ $studioData['candidate_nominee_word'] }}</span>
                للتعيين في عضو هيئة التدريس بالجامعات السورية الخاصة.
            </div>

            <div style="font-size: 15.5pt; line-height: 1.7; margin-top: 10px;">
                <div><strong>المادة 2-</strong> تكلف اللجنة بإنجاز مهمتها من تاريخ تبليغ القرار.</div>
                <div><strong>المادة 3-</strong> تتقاضى اللجنة المكافأة المحددة لذلك.</div>
                <div><strong>المادة 4-</strong> يبلغ هذا القرار من يلزم لتنفيذه.</div>
            </div>

            <div class="studio-signature-block" style="margin-top: 28px; display: flex; justify-content: flex-end;">
                <div style="text-align: center; width: 240px; font-size: 16pt; font-weight: 700; line-height: 1.8;">
                    <div>{{ $studioData['secretary_title'] ?? 'أمين مجلس التعليم العالي' }}</div>
                    <div contenteditable="true" id="main-secretary-name" class="sync-sec-name">{{ $studioData['secretary_name'] }}</div>
                </div>
            </div>

            <div style="position: absolute; bottom: 13mm; left: 20mm; font-size: 14pt; font-weight: 700; color: #ba1a1a;">
                <span contenteditable="true" id="main-dec-date" class="sync-dec-date">{{ $studioData['decision_date'] }}</span>
            </div>
        </div>

        {{-- ================= 2..4 الكتب الفرعية للمقيمين ================= --}}
        @foreach($studioData['doctors'] as $idx => $doc)
            <div class="sp-decision-paper studio-paper-pane d-none mt-3" id="pane-branch_{{ $idx + 1 }}" data-scope="branch_{{ $idx + 1 }}">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;" border="0">
                    <tr>
                        <td style="width: 38%; text-align: right; vertical-align: top; font-size: 15pt; font-weight: 700; line-height: 1.55;">
                            {{ $studioData['country_header_ar'] ?? 'الجمهورية العربية السورية' }}<br>
                            {{ $studioData['council_header_ar'] ?? 'مجلس التعليم العالي' }}<br>
                            الرقم : <span contenteditable="true" class="sync-dec-no">{{ $studioData['decision_no'] !== '' ? $studioData['decision_no'] : '........' }}</span> / ل.ف<br>
                            التاريخ : <span contenteditable="true" class="sync-dec-date">{{ $studioData['decision_date'] }}</span> م
                        </td>
                        <td style="width: 24%; text-align: center; vertical-align: top;">
                            <img src="{{ asset('assets/report_logo.png') }}?v=20261210" alt="الشعار الرسمي" style="width: 82px; height: auto; object-fit: contain;">
                        </td>
                        <td dir="ltr" style="width: 38%; text-align: left; vertical-align: top; font-size: 11.5pt; font-weight: 700; line-height: 1.4;">
                            {{ $studioData['country_header_en'] ?? 'Syrian Arab Republic' }}<br>
                            {{ $studioData['council_header_en'] ?? 'Council of Higher Education' }}
                        </td>
                    </tr>
                </table>

                <div style="text-align: center; font-size: 16pt; font-weight: 700; line-height: 1.6; margin: 10px 0 14px 0;">
                    <div contenteditable="true" class="sync-doc-name" data-idx="{{ $idx }}">{{ $doc['name'] }}</div>
                    <div contenteditable="true" class="sync-doc-college" data-idx="{{ $idx }}">{{ $doc['college'] }}</div>
                </div>

                <div style="font-size: 15pt; line-height: 1.75; text-align: justify; margin-bottom: 10px;">
                    إشارة إلى القرار رقم / <span contenteditable="true" class="sync-dec-no">{{ $studioData['decision_no'] !== '' ? $studioData['decision_no'] : '........' }}</span> / ل.ف تاريخ
                    <span contenteditable="true" class="sync-dec-date">{{ $studioData['decision_date'] }}</span> م. المتضمن تأليف لجنة فحص الإنتاج العلمي
                    <span contenteditable="true" class="branch-cand-prefix">{{ $studioData['candidate_for_prefix'] }}</span>
                    <strong contenteditable="true" class="sync-cand-name">{{ $studioData['candidate_name'] }}</strong>
                    <span contenteditable="true" class="branch-cand-nominee">{{ $studioData['candidate_nominee_word'] }}</span>
                    للتعيين في عضوية هيئة التدريس بالجامعات السورية الخاصة
                    <br>
                    يرجى موافاتنا بتقرير مفصل عن الإنتاج العلمي <u><strong>إلكترونياً</strong></u> يتضمن الإجابة عن الفقرات الآتية:
                </div>

                <div style="font-size: 14.5pt; line-height: 1.7; padding-right: 14px; margin-bottom: 12px;">
                    <div>1 – هل اتبع الباحث منهجية علمية صحيحة ؟</div>
                    <div>2 – الأصالة والابتكار وعمق المناقشة.</div>
                    <div>3 – سلامة اللغة ودقة التعبير.</div>
                    <div>4 – التوثيق ومدى شمولية المراجع وحداثتها.</div>
                    <div>5 – النقاط السلبية في البحث.</div>
                    <div>6 – أهمية النتائج التي توصل إليها الباحث (تمثيل هذه النتائج)</div>
                </div>

                <div style="font-size: 15pt; font-weight: 700; margin: 12px 0 18px 0;">
                    <u>النتيجة :</u> إن هذا الإنتاج العلمي يرقى [ &nbsp;&nbsp; ] &nbsp;&nbsp; لا يرقى [ &nbsp;&nbsp; ] بصاحبه للتعيين في الوظيفة المرشح إليها – واللجنة الرأي
                </div>

                <div style="font-size: 14pt; line-height: 1.65; margin-top: 14px;">
                    <div style="font-weight: 700; text-decoration: underline;">ملاحظات :</div>
                    <div>- الرجاء تسليم التقرير من قبلكم شخصياً إلينا (باليد) ليتسنى لنا تسليمكم المكافأة الخاصة بالتقرير مباشرة.</div>
                    <div>- في حال اعتذاركم عن فحص الإنتاج العلمي يرجى إرجاع الأطروحة لإرسالها إلى مقيم آخر.</div>
                </div>

                <div style="text-align: center; font-size: 15pt; font-weight: 700; margin-top: 14px;">
                    شاكرين حسن تعاونكم
                </div>

                <div class="studio-signature-block" style="margin-top: 18px; display: flex; justify-content: flex-end;">
                    <div style="text-align: center; width: 240px; font-size: 15.5pt; font-weight: 700; line-height: 1.75;">
                        <div>{{ $studioData['secretary_title'] ?? 'أمين مجلس التعليم العالي' }}</div>
                        <div contenteditable="true" class="sync-sec-name">{{ $studioData['secretary_name'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach

    </div>
</div>

{{-- نموذج مخفي لتدفق الوورد المباشر بالقالب الرسمي دون أي حفظ --}}
<form id="liveDocStreamForm" method="POST" action="{{ route('admin.scientific_production.committees.stream_live_doc', $committee->id) }}" class="d-none">
    @csrf
    <input type="hidden" name="doc_scope" id="streamDocScope">
    <input type="hidden" name="live_payload" id="streamLivePayload">
</form>

{{-- نموذج مخفي لتدفق ملفات الـ PDF الحية المباشرة دون أي حفظ --}}
<form id="livePdfStreamForm" method="POST" action="{{ route('admin.scientific_production.committees.stream_live_pdf', $committee->id) }}" class="d-none">
    @csrf
    <input type="hidden" name="pdf_scope" id="streamPdfScope">
    <input type="hidden" name="live_payload" id="streamPdfPayload">
    <input type="hidden" name="live_panes" id="streamPdfPanes">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const STUDIO_DOCTORS_META = @json($studioData['doctors']);
    const CANDIDATE_GENDER = @json($studioData['candidate_gender'] ?? 'ذكر');
    const HINDI_MAP = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    let activeScope = 'main';

    const chkHindi = document.getElementById('chk-studio-hindi');
    const chkSign = document.getElementById('chk-studio-sign');
    const toolbarDecNo = document.getElementById('toolbarDecisionNo');
    const toolbarDecDate = document.getElementById('toolbarDecisionDate');
    const toolbarNumStyle = document.getElementById('toolbarNumeralStyle');

    function toHindi(str) {
        return String(str ?? '').replace(/[0-9]/g, d => HINDI_MAP[Number(d)]);
    }
    function toEnglish(str) {
        return String(str ?? '').replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
    }

    function applyNumeralsToPane(rootEl, useHindi) {
        if (!rootEl) return;
        const walker = document.createTreeWalker(rootEl, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                if (!node.nodeValue || !/[0-9٠-٩]/.test(node.nodeValue)) return NodeFilter.FILTER_SKIP;
                const p = node.parentElement;
                if (!p || p.closest('[dir="ltr"]')) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        const list = [];
        while (walker.nextNode()) list.push(walker.currentNode);
        list.forEach(n => {
            n.nodeValue = useHindi ? toHindi(n.nodeValue) : toEnglish(n.nodeValue);
        });
    }

    function applyAllNumerals() {
        const useHindi = !!(chkHindi && chkHindi.checked);
        if (toolbarNumStyle) toolbarNumStyle.value = useHindi ? 'indian' : 'english';
        document.querySelectorAll('.studio-paper-pane').forEach(p => applyNumeralsToPane(p, useHindi));
    }

    // التبديل بين الأوراق الـ 4
    document.querySelectorAll('.studio-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            activeScope = btn.dataset.target;
            document.querySelectorAll('.studio-tab-btn').forEach(b => {
                b.classList.toggle('is-active', b === btn);
            });
            document.querySelectorAll('.studio-paper-pane').forEach(pane => {
                pane.classList.toggle('d-none', pane.dataset.scope !== activeScope);
            });
        });
    });

    // مزامنة رقم القرار بين الحقل العلوي وجميع الأوراق الـ 4
    function syncDecisionNoEverywhere(val, sourceEl) {
        const useHindi = !!(chkHindi && chkHindi.checked);
        const cleanEn = toEnglish(val).trim();
        if (toolbarDecNo && sourceEl !== toolbarDecNo) toolbarDecNo.value = cleanEn;
        document.querySelectorAll('.sync-dec-no').forEach(el => {
            if (el !== sourceEl) {
                const disp = cleanEn !== '' ? (useHindi ? toHindi(cleanEn) : cleanEn) : '........';
                el.textContent = disp;
            }
        });
    }

    if (toolbarDecNo) {
        toolbarDecNo.addEventListener('input', () => syncDecisionNoEverywhere(toolbarDecNo.value, toolbarDecNo));
    }
    document.querySelectorAll('.sync-dec-no').forEach(el => {
        el.addEventListener('input', () => syncDecisionNoEverywhere(el.textContent, el));
    });

    // مزامنة التاريخ
    if (toolbarDecDate) {
        toolbarDecDate.addEventListener('change', () => {
            if (!toolbarDecDate.value) return;
            const parts = toolbarDecDate.value.split('-');
            const dStr = `${Number(parts[2])}/${Number(parts[1])}/${parts[0]}`;
            const useHindi = !!(chkHindi && chkHindi.checked);
            document.querySelectorAll('.sync-dec-date').forEach(el => {
                el.textContent = useHindi ? toHindi(dStr) : dStr;
            });
        });
    }

    // مزامنة أسماء الدكاترة وكلياتهم بين الورقة الرئيسية والكتب الفرعية
    ['.sync-doc-name', '.sync-doc-college'].forEach(cls => {
        document.querySelectorAll(cls).forEach(el => {
            el.addEventListener('input', () => {
                const idx = el.dataset.idx;
                document.querySelectorAll(`${cls}[data-idx="${idx}"]`).forEach(other => {
                    if (other !== el) other.textContent = el.textContent;
                });
            });
        });
    });

    document.querySelectorAll('.sync-cand-name, .sync-sec-name').forEach(el => {
        const cls = el.classList.contains('sync-cand-name') ? '.sync-cand-name' : '.sync-sec-name';
        el.addEventListener('input', () => {
            document.querySelectorAll(cls).forEach(other => {
                if (other !== el) other.textContent = el.textContent;
            });
        });
    });

    if (chkHindi) {
        chkHindi.addEventListener('change', applyAllNumerals);
        applyAllNumerals();
    }

    if (chkSign) {
        chkSign.addEventListener('change', () => {
            document.querySelectorAll('.studio-signature-block').forEach(el => {
                el.style.visibility = chkSign.checked ? 'visible' : 'hidden';
            });
        });
    }

    // تجميع القيم الحية المعدلة من الشاشة لتدفق Word فوري دون حفظ
    window.collectLivePayload = function () {
        const decRaw = toEnglish((document.getElementById('main-dec-no')?.textContent || '').replace(/\.+/g, '')).trim();
        const dateRaw = toEnglish((document.getElementById('main-dec-date')?.textContent || '')).trim();
        const doctors = [0, 1, 2].map(i => ({
            name: (document.getElementById(`main-doc-name-${i}`)?.textContent || '---').trim(),
            college: (document.getElementById(`main-doc-college-${i}`)?.textContent || '---').trim(),
        }));

        return {
            decision_no: decRaw,
            decision_date: dateRaw,
            numeral_style: (chkHindi && chkHindi.checked) ? 'indian' : 'english',
            candidate_for_prefix: (document.getElementById('main-cand-prefix')?.textContent || '').trim(),
            candidate_name: (document.getElementById('main-cand-name')?.textContent || '').trim(),
            candidate_holder_word: (document.getElementById('main-cand-holder')?.textContent || '').trim(),
            candidate_spec: (document.getElementById('main-cand-spec')?.textContent || '').trim(),
            candidate_nominee_word: (document.getElementById('main-cand-nominee')?.textContent || '').trim(),
            secretary_name: (chkSign && !chkSign.checked) ? '' : (document.getElementById('main-secretary-name')?.textContent || '').trim(),
            doctors: doctors,
        };
    };

    async function triggerAsyncFileDownload(formId, triggerBtn) {
        const form = document.getElementById(formId);
        if (!form) return;

        let prevHtml = null;
        if (triggerBtn) {
            if (triggerBtn.dataset.busy === '1') return;
            triggerBtn.dataset.busy = '1';
            triggerBtn.disabled = true;
            prevHtml = triggerBtn.innerHTML;
            triggerBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        }

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!resp.ok) {
                throw new Error('HTTP ' + resp.status);
            }

            const disp = resp.headers.get('Content-Disposition') || '';
            let filename = 'decision';
            const utf8Match = disp.match(/filename\*=UTF-8''([^;\n]+)/i);
            const plainMatch = disp.match(/filename="?([^";\n]+)"?/i);
            if (utf8Match && utf8Match[1]) {
                try { filename = decodeURIComponent(utf8Match[1]); } catch (_) { filename = utf8Match[1]; }
            } else if (plainMatch && plainMatch[1]) {
                filename = plainMatch[1];
            }

            const blob = await resp.blob();
            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 4000);
        } catch (err) {
            console.error('Download failed:', err);
            alert('تعذر تحميل الملف حالياً، يرجى المحاولة مرة أخرى.');
        } finally {
            if (triggerBtn) {
                triggerBtn.dataset.busy = '0';
                triggerBtn.disabled = false;
                if (prevHtml !== null) triggerBtn.innerHTML = prevHtml;
            }
        }
    }

    window.downloadLiveDocx = function (mode, btnEl) {
        const scope = (mode === 'zip_all') ? 'zip_all' : activeScope;
        document.getElementById('streamDocScope').value = scope;
        document.getElementById('streamLivePayload').value = JSON.stringify(window.collectLivePayload());
        triggerAsyncFileDownload('liveDocStreamForm', btnEl || (window.event && window.event.currentTarget));
    };

    window.downloadLivePdf = function (mode, btnEl) {
        applyAllNumerals();
        const scope = (mode === 'merged_all' || mode === 'zip_all' || String(mode).startsWith('branch_')) ? mode : activeScope;
        const panesMap = {};
        document.querySelectorAll('.studio-paper-pane').forEach(p => {
            panesMap[p.dataset.scope] = p.innerHTML;
        });
        document.getElementById('streamPdfScope').value = scope;
        document.getElementById('streamPdfPayload').value = JSON.stringify(window.collectLivePayload());
        document.getElementById('streamPdfPanes').value = JSON.stringify(panesMap);
        triggerAsyncFileDownload('livePdfStreamForm', btnEl || (window.event && window.event.currentTarget));
    };

    window.sendEvaluatorWhatsapp = function (idx) {
        const meta = STUDIO_DOCTORS_META[idx];
        if (!meta || !meta.whatsapp_phone) {
            alert('رقم الواتساب غير مسجل لهذا المقيم.');
            return;
        }

        const live = window.collectLivePayload();
        const liveDocName = (live.doctors?.[idx]?.name || meta.name || '').trim();
        const cleanTriple = (liveDocName.replace(/^(السيدة الدكتورة|السيد الدكتور|الدكتورة|الدكتور|أ\.د\.|د\.)\s+/u, '').trim()) || meta.triple_name || liveDocName;
        const isFemaleEval = (meta.eval_gender === 'أنثى') || liveDocName.includes('السيدة') || liveDocName.includes('الدكتورة');
        const titledEval = (isFemaleEval ? 'السيدة الدكتورة ' : 'السيد الدكتور ') + cleanTriple;

        const candTitleWord = (CANDIDATE_GENDER === 'أنثى') ? 'للدكتورة' : 'للدكتور';
        const decNoClean = (live.decision_no || '').trim();
        const decDateIso = (toolbarDecDate?.value || '').trim() || (live.decision_date || '').trim();
        const decTxt = decNoClean !== ''
            ? `بموجب القرار رقم (${decNoClean})${decDateIso ? ` تاريخ (${decDateIso})` : ''}`
            : (decDateIso ? `تاريخ (${decDateIso})` : '');

        const msg = `السلام عليكم ${titledEval}، تحية طيبة من مجلس التعليم العالي.\n`
            + `نود إعلامكم بتكليفكم ضمن لجنة فحص الإنتاج العلمي (${candTitleWord} ${live.candidate_name}) في اختصاص (${live.candidate_spec})${decTxt ? ' ' + decTxt : ''}.\n`
            + `يرجى التفضل باستلام الملف وإفادتنا بالتقرير عند إنجاز التقييم.\n\n`
            + `يرجى تأكيد صحة المعلومات التالية الخاصة بكم قبل اعتمادها:\n`
            + `- الاسم الثلاثي: ${meta.triple_name || cleanTriple}\n`
            + `- الرقم الوطني: ${meta.national_id || 'غير مسجل'}\n`
            + `- رقم حساب شام كاش: ${meta.sham_cash_account || 'غير مسجل'}\n`
            + `يرجى الرد بتأكيد البيانات أو تزويدنا بأي تعديل لضمان دقة الصرف، ولكم جزيل الشكر.`;

        const waUrl = `https://wa.me/${meta.whatsapp_phone}?text=${encodeURIComponent(msg)}`;
        window.open(waUrl, '_blank', 'noopener');
    };

    window.printStudioPapers = function (mode) {
        applyAllNumerals();
        const panes = mode === 'all'
            ? Array.from(document.querySelectorAll('.studio-paper-pane'))
            : [document.getElementById('pane-' + activeScope)].filter(Boolean);

        const bodyHtml = panes.map((p, idx) => {
            const br = (idx < panes.length - 1) ? 'page-break-after: always;' : '';
            const cleanHtml = p.innerHTML.replace(/color\s*:\s*(?:#[0-9a-fA-F]{3,6}|rgb\([^)]+\))/gi, 'color: #000000');
            return `<div class="sp-decision-paper" style="box-shadow:none; border:none; margin:0 auto; ${br}">${cleanHtml}</div>`;
        }).join('');

        let iframe = document.getElementById('spPrintIframe');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.id = 'spPrintIframe';
            iframe.style.position = 'fixed';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);
        }

        const doc = iframe.contentDocument || iframe.contentWindow.document;
        doc.open();
        doc.write(`
            <!DOCTYPE html>
            <html lang="ar" dir="rtl">
            <head>
                <meta charset="UTF-8">
                <title>قرار لجنة الإنتاج العلمي</title>
                <link href="{{ $spGoogleFontImport }}" rel="stylesheet">
                <style>
                    @page { size: A4 portrait; margin: 10mm 14mm; }
                    body { margin: 0; padding: 0; background: #fff; color: #000; font-family: {!! $spFontCss !!}; direction: rtl; }
                    .sp-decision-paper { width: 100%; padding: 0; position: relative; box-sizing: border-box; color: #000 !important; }
                    .sp-decision-paper * { font-family: {!! $spFontCss !!} !important; color: #000000 !important; }
                    .sp-decision-paper [dir="ltr"] * { font-family: 'Times New Roman', Georgia, serif !important; }
                    .sp-comm-table { width: 100%; border-collapse: collapse; margin: 8px 0 12px 0; }
                    .sp-comm-table th, .sp-comm-table td { border: 1.5px solid #000; padding: 6px 10px; text-align: center; vertical-align: middle; font-size: 15.5pt; }
                    [contenteditable] { outline: none !important; background: transparent !important; }
                </style>
            </head>
            <body>${bodyHtml}</body>
            </html>
        `);
        doc.close();

        setTimeout(() => {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }, 450);
    };
});
</script>
@endsection

<style>
@import url('{{ asset('vendor/fonts/fonts.css') }}');

.moz-wrapper {
    --moz-font: 10.6px;
    --moz-cell-pad-y: 2.6px;
    --moz-cell-pad-x: 6px;
    --moz-sec-pad-y: 2.5px;
    --moz-sec-margin-top: 5px;
    --moz-emblem-w: 58px;
    --moz-line-height: 1.32;

    direction: rtl;
    font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, sans-serif;
    font-size: var(--moz-font);
    line-height: var(--moz-line-height);
    background: #ffffff;
    color: #000000;
    width: 210mm;
    max-width: 210mm;
    height: 297mm;
    max-height: 297mm;
    overflow: hidden;
    margin: 0 auto 24px auto !important;
    padding: 7.5mm 11mm 7.5mm 11mm;
    box-shadow: 0 8px 28px rgba(0, 0, 0, 0.10);
    border: 1px solid #d1d5db;
    box-sizing: border-box;
    position: relative;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.moz-wrapper.moz-compact-1 {
    --moz-font: 9.7px;
    --moz-cell-pad-y: 2px;
    --moz-cell-pad-x: 5px;
    --moz-sec-pad-y: 2px;
    --moz-sec-margin-top: 3.5px;
    --moz-emblem-w: 50px;
    --moz-line-height: 1.24;
    padding: 6mm 10mm 6mm 10mm;
}

.moz-wrapper.moz-compact-2 {
    --moz-font: 8.9px;
    --moz-cell-pad-y: 1.4px;
    --moz-cell-pad-x: 4.5px;
    --moz-sec-pad-y: 1.5px;
    --moz-sec-margin-top: 2.5px;
    --moz-emblem-w: 44px;
    --moz-line-height: 1.18;
    padding: 5mm 9mm 5mm 9mm;
}

.moz-fit-inner {
    width: 100%;
    transform-origin: top center;
}

.moz-wrapper * {
    color: #000000;
}

/* الترويسة الرسمية ثلاثية الأعمدة بالأبيض والأسود */
.moz-header-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 6px;
    border-bottom: 3px double #000000;
}

.moz-header-table td {
    border: none !important;
    padding: 0 0 5px 0;
    vertical-align: middle;
}

.moz-hdr-ar {
    width: 39%;
    text-align: right;
    font-size: calc(var(--moz-font) * 1.32);
    font-weight: 700;
    line-height: 1.48;
    color: #000000 !important;
}

.moz-hdr-emblem {
    width: 22%;
    text-align: center;
}

.moz-hdr-emblem img {
    width: var(--moz-emblem-w);
    height: auto;
    display: inline-block;
    object-fit: contain;
}

.moz-hdr-en {
    width: 39%;
    text-align: left;
    direction: ltr;
    font-family: 'Times New Roman', Georgia, serif;
    font-size: calc(var(--moz-font) * 1.2);
    font-weight: 700;
    line-height: 1.48;
    color: #000000 !important;
}

/* عنوان المذكرة الرئيسي */
.moz-title-box {
    text-align: center;
    margin: 4px 0 6px 0;
    padding: 3.5px 10px;
    border: 1.5px solid #000000;
    background: #f7f7f7;
}

.moz-title {
    font-size: calc(var(--moz-font) * 1.36);
    font-weight: 700;
    color: #000000 !important;
    margin: 0;
    letter-spacing: 0.2px;
}

.moz-subtitle {
    font-size: calc(var(--moz-font) * 0.96);
    font-weight: 600;
    color: #222222 !important;
    margin-top: 1px;
}

/* شريط معلومات الطلب السريع */
.moz-meta-strip {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 5px;
}

.moz-meta-strip td {
    border: 1px solid #000000;
    padding: var(--moz-cell-pad-y) var(--moz-cell-pad-x);
    font-size: var(--moz-font);
    vertical-align: middle;
}

.moz-meta-strip td.ml {
    background: #efefef;
    font-weight: 700;
    white-space: nowrap;
    width: 16%;
}

.moz-meta-strip td.mv {
    background: #ffffff;
    font-weight: 600;
    width: 34%;
}

/* عناوين الأقسام بالأبيض والأسود مع أيقونات أحادية اللون */
.moz-section {
    background: #eeeeee !important;
    color: #000000 !important;
    font-weight: 700;
    font-size: calc(var(--moz-font) * 1.02);
    padding: var(--moz-sec-pad-y) 8px;
    margin: var(--moz-sec-margin-top) 0 2px 0;
    border: 1px solid #000000;
    border-right: 4px solid #000000;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 5px;
}

.moz-section i {
    color: #000000 !important;
    margin-left: 5px;
    font-size: var(--moz-font);
}

.moz-section-badge {
    background: #ffffff;
    color: #000000 !important;
    border: 1px solid #000000;
    padding: 0 6px;
    font-size: calc(var(--moz-font) * 0.88);
    font-weight: 700;
    border-radius: 2px;
}

/* بطاقة اسم المرشح البارزة */
.cname {
    background: #fafafa;
    border: 1.5px solid #000000;
    padding: 3px 10px;
    font-size: calc(var(--moz-font) * 1.15);
    font-weight: 700;
    color: #000000 !important;
    text-align: center;
    margin: 2px 0 3px 0;
}

/* الجداول التفصيلية */
.mt {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    table-layout: fixed;
}

.mt td {
    padding: var(--moz-cell-pad-y) var(--moz-cell-pad-x);
    font-size: var(--moz-font);
    border: 1px solid #222222;
    color: #000000 !important;
    line-height: var(--moz-line-height);
    vertical-align: middle;
    word-wrap: break-word;
}

.mt td.l {
    background: #f5f5f5 !important;
    font-weight: 700;
    color: #000000 !important;
    width: 19%;
    white-space: normal;
}

.mt td.v {
    width: 31%;
}

/* جداول القوائم (الإقامات والخبرات) */
.ct {
    width: 100%;
    border-collapse: collapse;
    margin: 1px 0 2px 0;
    font-size: calc(var(--moz-font) * 0.93);
}

.ct th {
    background: #e9e9e9 !important;
    color: #000000 !important;
    border: 1px solid #000000;
    padding: var(--moz-cell-pad-y) 4px;
    text-align: center;
    font-weight: 700;
}

.ct td {
    border: 1px solid #222222;
    padding: var(--moz-cell-pad-y) 4px;
    text-align: center;
    color: #000000 !important;
    vertical-align: middle;
}

.wblock {
    background: #fafafa;
    border: 1px solid #222222;
    padding: 4px 8px;
    font-size: var(--moz-font);
    margin-top: 2px;
    color: #222222 !important;
}

/* التذييل الرسمي: الإقرار والتوقيع والتاريخ */
.moz-footer {
    margin-top: 8px;
    padding-top: 6px;
    border-top: 2px solid #000000;
}

.moz-declaration {
    font-size: calc(var(--moz-font) * 0.93);
    font-weight: 600;
    color: #000000;
    background: #f8f8f8;
    border: 1px solid #333333;
    padding: 3.5px 8px;
    margin-bottom: 7px;
    text-align: right;
    line-height: 1.38;
}

.moz-sign-table {
    width: 100%;
    border-collapse: collapse;
}

.moz-sign-table td {
    border: none !important;
    vertical-align: top;
    padding: 1px 4px;
}

.moz-sign-line {
    margin-top: 14px;
    border-bottom: 1.5px dotted #000000;
    width: 200px;
    height: 1px;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 0 !important;
    }

    html, body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 210mm !important;
        height: 296mm !important;
        overflow: hidden !important;
    }

    .no-print,
    .sidebar-container,
    .mohe-header,
    .mohe-nav,
    header,
    aside,
    footer,
    nav {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    main, .container-fluid, .moz-page-shell, .d-flex {
        margin: 0 !important;
        padding: 0 !important;
        width: 210mm !important;
        max-width: 210mm !important;
        overflow: visible !important;
        display: block !important;
    }

    .moz-wrapper {
        width: 210mm !important;
        max-width: 210mm !important;
        height: 296mm !important;
        max-height: 296mm !important;
        margin: 0 !important;
        box-shadow: none !important;
        border: none !important;
        background: #ffffff !important;
        overflow: hidden !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>

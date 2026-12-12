<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مذكرة عرض بيانات المرشح - {{ $candidate->full_name ?? ($application->application_no ?? '') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @include('admin.reports.partials._mozhakkara_styles')
    <style>
        body {
            background: #eef1f5;
            margin: 0;
            padding: 18px 14px 36px 14px;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, sans-serif;
        }
        .uni-memo-toolbar {
            max-width: 210mm;
            width: 100%;
            margin: 0 auto 18px auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-top: 4px solid #111111;
            border-radius: 10px;
            padding: 12px 18px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .uni-memo-title {
            font-weight: 800;
            font-size: 0.95rem;
            color: #111111;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .uni-memo-hint {
            max-width: 210mm;
            width: 100%;
            margin: 0 auto 14px auto;
            background: #ffffff;
            border: 1px dashed #64748b;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 0.82rem;
            color: #334155;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="moz-page-shell">
        <div class="uni-memo-toolbar no-print">
            <div class="uni-memo-title">
                <i class="fa-solid fa-file-lines"></i>
                <span>مذكرة عرض بيانات المرشح — {{ $application->application_no ?? ('#' . $application->id) }}</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('university.applications.download_pdf', $application->id) }}" class="btn btn-dark btn-sm fw-bold px-3 py-2">
                    <i class="fa-solid fa-file-pdf me-1"></i> تنزيل PDF
                </a>
                <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm fw-bold px-3 py-2">
                    <i class="fa-solid fa-print me-1"></i> طباعة A4
                </button>
                <a href="{{ route('university.dashboard') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3 py-2">
                    <i class="fa-solid fa-arrow-right me-1"></i> بوابة الجامعة
                </a>
            </div>
        </div>

        <div class="uni-memo-hint no-print">
            <i class="fa-solid fa-circle-info me-1 text-dark"></i>
            يمكنك تنزيل هذه المذكرة بصيغة <strong>PDF</strong> أو طباعتها مباشرةً ليسلّمها المرشح موقّعةً بخط يده عند حضور المقابلة.
        </div>

        <div class="d-flex justify-content-center w-100 overflow-auto">
            @include('admin.reports.mozhakkara_paper_snippet')
        </div>
    </div>
</body>
</html>

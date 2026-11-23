@php
    try {
        $themeMode = class_exists(\App\Models\SiteSetting::class) ? \App\Models\SiteSetting::themeMode() : 'blue';
    } catch (\Throwable) {
        $themeMode = 'blue';
    }
    $primary = $themeMode === 'green' ? '#094239' : '#18263d';
    $primaryDark = $themeMode === 'green' ? '#002623' : '#0f1b2d';
    $gold = $themeMode === 'green' ? '#b9a779' : '#b8964c';
    $tintBg = $themeMode === 'green' ? '#eef5f3' : '#edf2f7';
    $tintBorder = $themeMode === 'green' ? '#cddfd9' : '#cbd5e1';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-mohe-theme="{{ $themeMode }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $code }} | {{ $title }} - مجلس التعليم العالي</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background: #f4f6f9;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .error-card {
            max-width: 540px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid {{ $gold }};
            border-radius: 12px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 8px 28px rgba(15, 27, 45, 0.08);
        }
        .error-org {
            font-size: 0.85rem;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 18px;
        }
        .error-code {
            display: inline-block;
            font-size: 2.6rem;
            font-weight: 800;
            color: {{ $primary }};
            background: {{ $tintBg }};
            border: 1px solid {{ $tintBorder }};
            border-radius: 12px;
            padding: 8px 24px;
            margin-bottom: 18px;
            letter-spacing: 1px;
        }
        h1 {
            font-size: 1.35rem;
            font-weight: 800;
            color: {{ $primaryDark }};
            margin-bottom: 10px;
        }
        p {
            font-size: 0.95rem;
            line-height: 1.7;
            color: #475569;
            margin-bottom: 24px;
        }
        .error-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-primary-gov {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 22px;
            border-radius: 8px;
            background: {{ $primary }};
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .btn-primary-gov:hover { background: {{ $primaryDark }}; }
        .btn-outline-gov {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 8px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-outline-gov:hover { background: #f8fafc; border-color: #94a3b8; }
    </style>
</head>
<body>
    <main class="error-card" role="main">
        <div class="error-org">الجمهورية العربية السورية — وزارة التعليم العالي والبحث العلمي | مجلس التعليم العالي</div>
        <div class="error-code" dir="ltr">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
        <div class="error-actions">
            <a href="{{ url('/') }}" class="btn-primary-gov">العودة إلى الرئيسية</a>
            <button type="button" class="btn-outline-gov" onclick="history.back()">رجوع للخلف</button>
        </div>
    </main>
</body>
</html>

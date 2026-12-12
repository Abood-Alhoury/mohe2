<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') — @yield('title') | مجلس التعليم العالي</title>
    <link rel="icon" type="image/jpeg" href="/assets/logo.jpg">
    <link rel="stylesheet" href="/vendor/fonts/fonts.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'IBM Plex Sans Arabic', 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background: #f5f7fa;
            color: #0f172a;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .err-card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #18263d;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .err-brand {
            padding: 16px 24px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .err-brand img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            flex-shrink: 0;
        }
        .err-brand-title {
            font-size: 0.88rem;
            font-weight: 600;
            color: #0f172a;
            margin: 0 0 2px;
        }
        .err-brand-sub {
            font-size: 0.74rem;
            color: #64748b;
            margin: 0;
        }
        .err-body {
            padding: 32px 26px 28px;
            text-align: center;
        }
        .err-icon-wrap {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #18263d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
            margin-bottom: 14px;
        }
        .err-code {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 2px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .err-heading {
            font-size: 1.15rem;
            font-weight: 600;
            color: #0f172a;
            margin: 0 0 10px;
        }
        .err-desc {
            font-size: 0.86rem;
            color: #475569;
            line-height: 1.75;
            margin: 0 auto 24px;
            max-width: 420px;
        }
        .err-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            height: 38px;
            padding: 0 18px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .err-btn-primary {
            background: #18263d;
            border: 1px solid #18263d;
            color: #ffffff;
        }
        .err-btn-primary:hover {
            background: #0f1b2d;
            border-color: #0f1b2d;
        }
        .err-btn-secondary {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
        }
        .err-btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .err-foot {
            padding: 11px 20px;
            background: #fafbfc;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            font-size: 0.74rem;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="err-card">
        <div class="err-brand">
            <img src="/assets/logo.jpg" alt="مجلس التعليم العالي">
            <div>
                <div class="err-brand-title">الجمهورية العربية السورية — وزارة التعليم العالي والبحث العلمي</div>
                <div class="err-brand-sub">مجلس التعليم العالي | منظومة تعادل الشهادات والدرجات العلمية</div>
            </div>
        </div>

        <div class="err-body">
            <div class="err-icon-wrap">
                <i class="@yield('icon', 'fa-solid fa-circle-exclamation')"></i>
            </div>
            <div><span class="err-code">رمز الحالة: @yield('code')</span></div>
            <h1 class="err-heading">@yield('title')</h1>
            <p class="err-desc">@yield('message')</p>

            <div class="err-actions">
                @yield('actions')
                <button type="button" onclick="history.back()" class="err-btn err-btn-secondary">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>العودة للخلف</span>
                </button>
                <a href="/" class="err-btn err-btn-primary">
                    <i class="fa-solid fa-house"></i>
                    <span>الصفحة الرئيسية</span>
                </a>
            </div>
        </div>

        <div class="err-foot">
            في حال استمرار المشكلة يرجى التواصل مع الدعم الفني في أمانة سر مجلس التعليم العالي.
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl" data-mohe-theme="{{ \App\Models\SiteSetting::themeMode() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفعيل حساب الجامعة واستكمال البيانات - مجلس التعليم العالي</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo.jpg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        :root {
            --mohe-primary: #18263d;
            --mohe-primary-dark: #0f1b2d;
            --mohe-primary-soft: rgba(24, 38, 61, 0.06);
            --mohe-primary-ring: rgba(24, 38, 61, 0.10);
            --heritage-gold: #b8964c;
            --heritage-gold-light: #e5d8b8;
            --surface-bg: #f6f8fa;
            --surface-card: #ffffff;
            --border-hairline: #e5e9f0;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
        }

        :root[data-mohe-theme="green"] {
            --mohe-primary: #094239;
            --mohe-primary-dark: #042b25;
            --mohe-primary-soft: rgba(9, 66, 57, 0.06);
            --mohe-primary-ring: rgba(9, 66, 57, 0.10);
            --heritage-gold: #b9a779;
            --heritage-gold-light: #ebe3cf;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Tajawal', 'IBM Plex Sans Arabic', system-ui, -apple-system, sans-serif;
            font-weight: 400;
            background:
                radial-gradient(circle at 12% 10%, var(--mohe-primary-soft), transparent 42%),
                radial-gradient(circle at 88% 90%, rgba(184, 150, 76, 0.06), transparent 40%),
                var(--surface-bg);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Top Institutional Header */
        .onb-header {
            background: linear-gradient(135deg, var(--mohe-primary-dark) 0%, var(--mohe-primary) 100%);
            color: #ffffff;
            border-bottom: 2px solid var(--heritage-gold);
            padding: 11px 28px;
            box-shadow: 0 2px 14px rgba(15, 23, 42, 0.08);
        }

        .onb-brand-title {
            font-size: 0.94rem;
            font-weight: 500;
            letter-spacing: 0.1px;
            color: #ffffff;
            line-height: 1.35;
        }

        .onb-brand-sub {
            font-size: 0.76rem;
            font-weight: 400;
            color: var(--heritage-gold-light);
            opacity: 0.92;
        }

        .onb-uni-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.8rem;
            font-weight: 400;
        }

        .onb-logout-btn {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: rgba(255, 255, 255, 0.9);
            border-radius: 999px;
            padding: 6px 15px;
            font-size: 0.79rem;
            font-weight: 400;
            transition: all 0.2s ease;
        }

        .onb-logout-btn:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.45);
            color: #ffffff;
        }

        /* Main Card */
        .onb-shell {
            max-width: 780px;
            width: 100%;
            margin: 32px auto 44px auto;
            padding: 0 16px;
        }

        .onb-card {
            background: var(--surface-card);
            border: 1px solid var(--border-hairline);
            border-radius: 16px;
            box-shadow: 0 14px 40px -16px rgba(15, 23, 42, 0.10), 0 2px 6px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        .onb-hero {
            background: linear-gradient(135deg, var(--mohe-primary-dark) 0%, var(--mohe-primary) 100%);
            padding: 24px 30px;
            color: #ffffff;
            position: relative;
            border-bottom: 2px solid var(--heritage-gold);
        }

        .onb-hero-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(229, 216, 184, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            color: var(--heritage-gold-light);
            flex-shrink: 0;
        }

        .onb-hero h1 {
            font-size: 1.18rem;
            font-weight: 500;
            margin: 0 0 4px 0;
            color: #ffffff;
            letter-spacing: 0.1px;
        }

        .onb-hero p {
            font-size: 0.85rem;
            font-weight: 400;
            margin: 0;
            color: rgba(255, 255, 255, 0.82);
            line-height: 1.6;
        }

        .onb-body {
            padding: 28px 30px 26px 30px;
        }

        /* Clean Refined Sections */
        .onb-section {
            background: #ffffff;
            border: 1px solid var(--border-hairline);
            border-radius: 13px;
            padding: 22px 24px;
            margin-bottom: 20px;
            transition: border-color 0.2s ease;
        }

        .onb-section:focus-within {
            border-color: #cbd5e1;
        }

        .onb-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 13px;
            margin-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
        }

        .onb-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.96rem;
            font-weight: 500;
            color: var(--mohe-primary);
            margin: 0;
        }

        .onb-step-pill {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: var(--mohe-primary-soft);
            border: 1px solid rgba(15, 23, 42, 0.10);
            color: var(--mohe-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 500;
            flex-shrink: 0;
        }

        .onb-status-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 11px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 400;
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .onb-section-desc {
            font-size: 0.82rem;
            font-weight: 400;
            color: var(--text-secondary);
            margin: 0 0 18px 0;
            line-height: 1.65;
        }

        /* Refined Soft Inputs */
        .onb-label {
            display: block;
            font-size: 0.81rem;
            font-weight: 500;
            color: #334155;
            margin-bottom: 7px;
        }

        .onb-label .req {
            color: #be123c;
            margin-right: 2px;
        }

        .onb-label .opt {
            font-size: 0.74rem;
            font-weight: 400;
            color: var(--text-muted);
            margin-right: 4px;
        }

        .onb-field-wrap {
            position: relative;
        }

        .onb-field-icon {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.86rem;
            pointer-events: none;
            transition: color 0.18s ease;
        }

        .onb-input {
            width: 100%;
            height: 43px;
            padding: 9px 38px 9px 14px;
            border-radius: 10px;
            border: 1px solid #dce3ec;
            background: #fbfcfd;
            color: #0f172a;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 400;
            line-height: 1.4;
            outline: none;
            transition: all 0.18s ease;
        }

        .onb-input.has-toggle {
            padding-left: 42px;
        }

        .onb-input[dir="ltr"] {
            text-align: left;
            padding: 9px 14px 9px 38px;
        }

        .onb-field-wrap.is-ltr .onb-field-icon {
            right: auto;
            left: 13px;
        }

        .onb-input::placeholder {
            color: #9aa5b4;
            font-weight: 400;
            font-size: 0.84rem;
        }

        .onb-input:hover {
            border-color: #c4cedb;
            background: #ffffff;
        }

        .onb-input:focus {
            background: #ffffff;
            border-color: var(--mohe-primary);
            box-shadow: 0 0 0 3.5px var(--mohe-primary-ring);
        }

        .onb-field-wrap:focus-within .onb-field-icon {
            color: var(--mohe-primary);
        }

        .onb-eye-btn {
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .onb-eye-btn:hover {
            background: #f1f5f9;
            color: var(--mohe-primary);
        }

        .onb-hint {
            display: block;
            margin-top: 6px;
            font-size: 0.75rem;
            font-weight: 400;
            color: #64748b;
        }

        .onb-hint code {
            font-family: 'IBM Plex Sans Arabic', monospace;
            background: #f1f5f9;
            color: var(--mohe-primary);
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 0.74rem;
        }

        /* Live Password Micro-Checklist */
        .pass-hints {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 12px;
            font-size: 0.76rem;
            color: #64748b;
        }

        .pass-hint-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s ease;
        }

        .pass-hint-item.ok {
            color: #15803d;
        }

        /* Alert Error Box */
        .onb-alert-error {
            background: #fff5f5;
            border: 1px solid #fecdd3;
            border-right: 3px solid #be123c;
            border-radius: 10px;
            padding: 13px 16px;
            margin-bottom: 20px;
            color: #881337;
            font-size: 0.84rem;
        }

        /* Footer Bar */
        .onb-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }

        .onb-footer-note {
            font-size: 0.79rem;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .onb-submit-btn {
            background: var(--mohe-primary);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 11px 26px;
            font-family: inherit;
            font-size: 0.89rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.28);
            transition: all 0.2s ease;
        }

        .onb-submit-btn:hover {
            background: var(--mohe-primary-dark);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.34);
        }

        @media (max-width: 640px) {
            .onb-body { padding: 20px 18px; }
            .onb-section { padding: 18px 16px; }
            .onb-hero { padding: 20px 18px; }
        }
    </style>
</head>
<body>
    <header class="onb-header">
        <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('assets/syrian_eagle_gold.png') }}?v=20261210" alt="شعار الجمهورية العربية السورية" style="width: 42px; height: auto;">
                <div>
                    <div class="onb-brand-title">الجمهورية العربية السورية — مجلس التعليم العالي</div>
                    <div class="onb-brand-sub">بوابة الجامعات للتعادل الأكاديمي</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="onb-uni-pill">
                    <i class="fa-solid fa-building-columns" style="color: var(--heritage-gold-light); font-size: 0.78rem;"></i>
                    <span>{{ $user->university?->name ?? $user->name }}</span>
                </span>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="onb-logout-btn">
                        <i class="fa-solid fa-arrow-right-from-bracket ms-1"></i> تسجيل الخروج
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="onb-shell flex-grow-1">
        <div class="onb-card">
            <div class="onb-hero">
                <div class="d-flex align-items-center gap-3">
                    <div class="onb-hero-icon">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <h1>تفعيل حساب الجامعة وإعداد البيانات الرسمية</h1>
                        <p>
                            مرحباً بمندوب <span style="color: var(--heritage-gold-light); font-weight: 500;">{{ $user->university?->name ?? $user->name }}</span>، يرجى استكمال الإعدادات التالية لمرة واحدة لتفعيل الدخول الآمن إلى البوابة.
                        </p>
                    </div>
                </div>
            </div>

            <div class="onb-body">
                @if(isset($errors) && $errors->any())
                    <div class="onb-alert-error">
                        <div style="font-weight: 500; margin-bottom: 4px;">
                            <i class="fa-solid fa-circle-exclamation ms-1"></i>
                            يرجى مراجعة الحقول التالية قبل المتابعة:
                        </div>
                        <ul class="mb-0 pe-3" style="font-size: 0.81rem;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('university.onboarding.submit') }}" method="POST">
                    @csrf
                    @php $stepNo = 1; @endphp

                    {{-- القسم 1: تغيير كلمة المرور المؤقتة --}}
                    @if($needsPasswordChange)
                        <section class="onb-section">
                            <div class="onb-section-head">
                                <h2 class="onb-section-title">
                                    <span class="onb-step-pill">{{ $stepNo++ }}</span>
                                    <span>تغيير كلمة المرور المؤقتة <span style="color: #be123c;">*</span></span>
                                </h2>
                            </div>
                            <p class="onb-section-desc">
                                يرجى تعيين كلمة مرور قوية لا تقل عن 8 خانات وتتضمن أحرفاً كبيرة وصغيرة وأرقاماً ورمزاً خاصاً، ومختلفة عن كلمة المرور المؤقتة.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="onb-label" for="onbPass">كلمة المرور الجديدة <span class="req">*</span></label>
                                    <div class="onb-field-wrap">
                                        <i class="fa-solid fa-lock onb-field-icon"></i>
                                        <input type="password" name="password" id="onbPass" class="onb-input has-toggle" minlength="8" placeholder="مثال: Uni@2026" required autocomplete="new-password">
                                        <button type="button" class="onb-eye-btn" onclick="togglePassField('onbPass', this)" title="إظهار / إخفاء" aria-label="إظهار أو إخفاء كلمة المرور">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="onb-label" for="onbPassConf">تأكيد كلمة المرور الجديدة <span class="req">*</span></label>
                                    <div class="onb-field-wrap">
                                        <i class="fa-solid fa-shield-halved onb-field-icon"></i>
                                        <input type="password" name="password_confirmation" id="onbPassConf" class="onb-input has-toggle" minlength="8" placeholder="أعد كتابة كلمة المرور الجديدة" required autocomplete="new-password">
                                        <button type="button" class="onb-eye-btn" onclick="togglePassField('onbPassConf', this)" title="إظهار / إخفاء" aria-label="إظهار أو إخفاء تأكيد كلمة المرور">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="pass-hints">
                                <span class="pass-hint-item" id="hintLen"><i class="fa-regular fa-circle-check"></i> 8 خانات على الأقل</span>
                                <span class="pass-hint-item" id="hintUpper"><i class="fa-regular fa-circle-check"></i> حرف كبير (A-Z)</span>
                                <span class="pass-hint-item" id="hintLower"><i class="fa-regular fa-circle-check"></i> حرف صغير (a-z)</span>
                                <span class="pass-hint-item" id="hintNum"><i class="fa-regular fa-circle-check"></i> رقم (0-9)</span>
                                <span class="pass-hint-item" id="hintSym"><i class="fa-regular fa-circle-check"></i> رمز خاص (@#$!...)</span>
                                <span class="pass-hint-item" id="hintMatch"><i class="fa-regular fa-circle-check"></i> تطابق التأكيد</span>
                            </div>
                        </section>
                    @endif

                    {{-- القسم 2: ملف الجامعة وبيانات المندوب --}}
                    <section class="onb-section">
                        <div class="onb-section-head">
                            <h2 class="onb-section-title">
                                <span class="onb-step-pill">{{ $stepNo++ }}</span>
                                <span>
                                    ملف الجامعة وبيانات المندوب المخوّل
                                    @if($needsProfileCompletion)<span style="color: #be123c;">*</span>@endif
                                </span>
                            </h2>
                            @if(!$needsProfileCompletion)
                                <span class="onb-status-tag">
                                    <i class="fa-solid fa-check"></i> مكتمل مسبقاً — مراجعة سريعة
                                </span>
                            @endif
                        </div>

                        <p class="onb-section-desc">
                            تُستخدم هذه البيانات للتواصل الرسمي السريع من قِبل مديرية التعادل ومجلس التعليم العالي بخصوص معاملات جامعتكم.
                        </p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="onb-label" for="delegateName">
                                    اسم المندوب المخوّل لدى المجلس
                                    @if($needsProfileCompletion)<span class="req">*</span>@endif
                                </label>
                                <div class="onb-field-wrap">
                                    <i class="fa-regular fa-user onb-field-icon"></i>
                                    <input type="text" id="delegateName" name="delegate_name" class="onb-input" value="{{ old('delegate_name', $user->delegate_name) }}" placeholder="الاسم الثلاثي للمندوب" {{ $needsProfileCompletion ? 'required' : '' }}>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="onb-label" for="delegatePhone">
                                    رقم موبايل المندوب (واتساب)
                                    @if($needsProfileCompletion)<span class="req">*</span>@endif
                                </label>
                                <div class="onb-field-wrap is-ltr">
                                    <i class="fa-brands fa-whatsapp onb-field-icon"></i>
                                    <input type="text" id="delegatePhone" name="delegate_phone" class="onb-input" dir="ltr" value="{{ old('delegate_phone', $user->delegate_phone) }}" placeholder="09XXXXXXXX" maxlength="10" pattern="09[0-9]{8}" {{ $needsProfileCompletion ? 'required' : '' }}>
                                </div>
                                <span class="onb-hint">رقم سوري من 10 خانات يبدأ بـ <code>09</code></span>
                            </div>

                            <div class="col-md-6">
                                <label class="onb-label" for="contactEmail">
                                    البريد الإلكتروني الرسمي للجامعة
                                    @if($needsProfileCompletion)<span class="req">*</span>@endif
                                </label>
                                <div class="onb-field-wrap is-ltr">
                                    <i class="fa-regular fa-envelope onb-field-icon"></i>
                                    <input type="email" id="contactEmail" name="contact_email" class="onb-input" dir="ltr" value="{{ old('contact_email', $user->contact_email) }}" placeholder="info@university.edu.sy" {{ $needsProfileCompletion ? 'required' : '' }}>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="onb-label" for="landlinePhone">
                                    الهاتف الأرضي للجامعة <span class="opt">(اختياري)</span>
                                </label>
                                <div class="onb-field-wrap is-ltr">
                                    <i class="fa-solid fa-phone onb-field-icon"></i>
                                    <input type="text" id="landlinePhone" name="landline_phone" class="onb-input" dir="ltr" value="{{ old('landline_phone', $user->landline_phone) }}" placeholder="0112233445">
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="onb-label" for="universityAddress">
                                    عنوان الجامعة <span class="opt">(اختياري)</span>
                                </label>
                                <div class="onb-field-wrap">
                                    <i class="fa-solid fa-location-dot onb-field-icon"></i>
                                    <input type="text" id="universityAddress" name="university_address" class="onb-input" value="{{ old('university_address', $user->university_address) }}" placeholder="المحافظة — المنطقة — العنوان التفصيلي">
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="onb-footer">
                        <div class="onb-footer-note">
                            <i class="fa-solid fa-lock text-muted"></i>
                            <span>يمكن تعديل بيانات المندوب أو كلمة المرور لاحقاً من صفحة «ملف الجامعة والمندوب».</span>
                        </div>
                        <button type="submit" class="onb-submit-btn">
                            <i class="fa-regular fa-circle-check"></i>
                            <span>حفظ وتفعيل الحساب والدخول للبوابة</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function togglePassField(id, btn) {
            const inp = document.getElementById(id);
            const icon = btn.querySelector('i');
            if (!inp) return;
            const isPass = inp.type === 'password';
            inp.type = isPass ? 'text' : 'password';
            if (icon) {
                icon.classList.toggle('fa-eye', !isPass);
                icon.classList.toggle('fa-eye-slash', isPass);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const p1 = document.getElementById('onbPass');
            const p2 = document.getElementById('onbPassConf');
            if (!p1 || !p2) return;

            const setRule = (id, ok) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.toggle('ok', ok);
                const icon = el.querySelector('i');
                if (icon) {
                    icon.className = ok ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle-check';
                }
            };

            const syncHints = () => {
                const v = p1.value;
                setRule('hintLen', v.length >= 8);
                setRule('hintUpper', /[A-Z]/.test(v));
                setRule('hintLower', /[a-z]/.test(v));
                setRule('hintNum', /[0-9]/.test(v));
                setRule('hintSym', /[^A-Za-z0-9\s]/.test(v));
                setRule('hintMatch', v.length >= 8 && v === p2.value);
            };
            p1.addEventListener('input', syncHints);
            p2.addEventListener('input', syncHints);
        });
    </script>
</body>
</html>

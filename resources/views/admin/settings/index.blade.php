@extends('layouts.admin')

@section('title', 'إعدادات الموقع - إضافات وحسابات')

@section('content')
<div class="mohe-card">
    <div class="mohe-card-header bg-white border-bottom flex-wrap gap-3">
        <h5 class="mohe-card-title fw-bold mb-0" style="color: var(--mohe-primary);">
            <i class="fa-solid fa-sliders me-2" style="color: var(--heritage-gold);"></i> إعدادات المنصة وإدارة الحسابات
        </h5>

        {{-- مبدّل النظام اللوني العام للموقع (الأزرق الملكي ⇄ الأخضر الحكومي مع الذهبي والأبيض) --}}
        <form action="{{ route('admin.settings.update_theme') }}" method="POST" class="d-flex align-items-center gap-2 ms-auto">
            @csrf
            <span class="small fw-bold text-muted d-none d-md-inline">السمة اللونية المعتمدة للموقع:</span>
            <div class="btn-group btn-group-sm" role="group" aria-label="اختيار السمة اللونية">
                <button type="submit" name="site_color_theme" value="blue"
                        class="btn px-3 py-1.5 fw-bold {{ $themeMode === 'blue' ? 'btn-solid-navy' : 'btn-outline-secondary bg-white' }}"
                        style="min-height: 34px !important;">
                    <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background: #18263d; border: 1px solid #b8964c;"></span>
                    الأزرق الرسمي + الذهبي
                </button>
                <button type="submit" name="site_color_theme" value="green"
                        class="btn px-3 py-1.5 fw-bold"
                        style="min-height: 34px !important; {{ $themeMode === 'green' ? 'background: #094239; color: #ffffff; border-color: #094239;' : 'background: #ffffff; color: #094239; border: 1px solid #cbd5e1;' }}">
                    <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background: #094239; border: 1px solid #b9a779;"></span>
                    الأخضر الحكومي + الذهبي
                </button>
            </div>
        </form>
    </div>
    <div class="card-body p-4">

        <!-- System Design Navigation Tabs Container -->
        <div class="legacy-tab-bar mb-4">
            <a href="{{ route('admin.settings', ['tab' => 'officials']) }}" class="legacy-tab-btn {{ $activeTab == 'officials' ? 'active' : '' }}">
                <i class="fa-solid fa-stamp me-1"></i> المسؤولون والخطوط والقرارات
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'add_admin']) }}" class="legacy-tab-btn {{ $activeTab == 'add_admin' ? 'active' : '' }}">
                <i class="fa-solid fa-user-plus me-1"></i> إضافة مدير
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'add_university']) }}" class="legacy-tab-btn {{ $activeTab == 'add_university' ? 'active' : '' }}">
                <i class="fa-solid fa-building-columns me-1"></i> إضافة جامعة
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'uni_accounts']) }}" class="legacy-tab-btn {{ $activeTab == 'uni_accounts' ? 'active' : '' }}">
                <i class="fa-solid fa-users-gear me-1"></i> حساب الجامعات
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'add_country']) }}" class="legacy-tab-btn {{ $activeTab == 'add_country' ? 'active' : '' }}">
                <i class="fa-solid fa-globe me-1"></i> إضافة دول
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'add_level']) }}" class="legacy-tab-btn {{ $activeTab == 'add_level' ? 'active' : '' }}">
                <i class="fa-solid fa-award me-1"></i> إضافة مرتبة علمية
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'site_lock']) }}" class="legacy-tab-btn {{ $activeTab == 'site_lock' ? 'active' : '' }}">
                <i class="fa-solid fa-power-off me-1"></i> إغلاق الموقع
            </a>
        </div>

        <!-- TAB CONTENT 0: OFFICIALS, FONTS & DECISIONS SETTINGS -->
        @if($activeTab == 'officials')
        @push('styles')
            <link href="{{ \App\Models\SiteSetting::allDecisionGoogleFontsUrl() }}" rel="stylesheet">
        @endpush
        <div class="row justify-content-center">
            <div class="col-xl-11">
                <form action="{{ route('admin.settings.update_officials') }}" method="POST">
                    @csrf

                    <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                        <div class="card-header text-white fw-bold d-flex justify-content-between align-items-center" style="background-color: var(--imperial-navy) !important;">
                            <span><i class="fa-solid fa-user-tie me-2" style="color: var(--heritage-gold-light);"></i> أسماء وصفات المسؤولين في القرارات والأرشيف</span>
                            <small class="fw-normal opacity-75">تنعكس التعديلات مباشرة في قرارات التعادل والإنتاج العلمي والأرشيف والكتب الصادرة</small>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                {{-- 1. أمين مجلس التعليم العالي --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100 bg-light-subtle">
                                        <div class="fw-bold mb-2 d-flex align-items-center gap-2" style="color: var(--imperial-navy);">
                                            <i class="fa-solid fa-signature" style="color: var(--heritage-gold);"></i>
                                            <span>أمين مجلس التعليم العالي</span>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">الصفة الوظيفية</label>
                                            <input type="text" name="higher_ed_secretary_title" class="form-control form-control-sm"
                                                   value="{{ old('higher_ed_secretary_title', $officials['secretary_title']) }}" required>
                                        </div>
                                        <div>
                                            <label class="form-label small fw-bold mb-1">الاسم الكامل مع اللقب</label>
                                            <input type="text" name="higher_ed_secretary_name" class="form-control"
                                                   value="{{ old('higher_ed_secretary_name', $officials['secretary_name']) }}" placeholder="مثال: الدكتور علي الجاسم" required>
                                        </div>
                                    </div>
                                </div>

                                {{-- 2. رئيس / مدير التعادل في المجلس --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100 bg-light-subtle">
                                        <div class="fw-bold mb-2 d-flex align-items-center gap-2" style="color: var(--imperial-navy);">
                                            <i class="fa-solid fa-user-check" style="color: var(--heritage-gold);"></i>
                                            <span>رئيس / مدير التعادل في المجلس</span>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">الصفة الوظيفية (مثل: مدير التعادل أو رئيس التعادل)</label>
                                            <input type="text" name="equivalence_director_title" class="form-control form-control-sm"
                                                   value="{{ old('equivalence_director_title', $officials['director_title']) }}" required>
                                        </div>
                                        <div>
                                            <label class="form-label small fw-bold mb-1">الاسم الكامل مع اللقب</label>
                                            <input type="text" name="equivalence_director_name" class="form-control"
                                                   value="{{ old('equivalence_director_name', $officials['director_name']) }}" placeholder="مثال: المهندس عمار هلال" required>
                                        </div>
                                    </div>
                                </div>

                                {{-- 3. رئيس لجنة التعادل (لجنة التأهيل ومعادلة الدرجات العلمية) --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100 bg-light-subtle">
                                        <div class="fw-bold mb-2 d-flex align-items-center gap-2" style="color: var(--imperial-navy);">
                                            <i class="fa-solid fa-scale-balanced" style="color: var(--heritage-gold);"></i>
                                            <span>رئيس لجنة التعادل</span>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">الصفة الرئيسية (تظهر في الديباجة والتوقيع)</label>
                                            <input type="text" name="equivalence_committee_chair_title" class="form-control form-control-sm"
                                                   value="{{ old('equivalence_committee_chair_title', $officials['committee_chair_title']) }}" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">الصفة المرافقة تحت الاسم الوظيفي (اختياري)</label>
                                            <input type="text" name="equivalence_committee_chair_subtitle" class="form-control form-control-sm"
                                                   value="{{ old('equivalence_committee_chair_subtitle', $officials['committee_chair_subtitle']) }}"
                                                   placeholder="مثال: معاون وزير التعليم العالي والبحث العلمي">
                                        </div>
                                        <div>
                                            <label class="form-label small fw-bold mb-1">الاسم الكامل مع اللقب</label>
                                            <input type="text" name="equivalence_committee_chair_name" class="form-control"
                                                   value="{{ old('equivalence_committee_chair_name', $officials['committee_chair_name']) }}" placeholder="مثال: الدكتور عبد الحميد الخالد" required>
                                        </div>
                                    </div>
                                </div>

                                {{-- 4. وزير التعليم العالي والبحث العلمي --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100 bg-light-subtle">
                                        <div class="fw-bold mb-2 d-flex align-items-center gap-2" style="color: var(--imperial-navy);">
                                            <i class="fa-solid fa-landmark" style="color: var(--heritage-gold);"></i>
                                            <span>وزير التعليم العالي والبحث العلمي</span>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">الصفة الوظيفية</label>
                                            <input type="text" name="higher_ed_minister_title" class="form-control form-control-sm"
                                                   value="{{ old('higher_ed_minister_title', $officials['minister_title']) }}" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">اسم وزير التعليم العالي (اختياري)</label>
                                            <input type="text" name="higher_ed_minister_name" class="form-control"
                                                   value="{{ old('higher_ed_minister_name', $officials['minister_name']) }}" placeholder="أدخل اسم الوزير لإتاحته في تواقيع القرارات">
                                        </div>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" name="decision_include_minister_signature" id="chkIncludeMinisterSig" value="1"
                                                   {{ old('decision_include_minister_signature', $officials['show_minister_signature'] ? '1' : '0') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-bold" for="chkIncludeMinisterSig">
                                                إظهار خانة توقيع الوزير مفعّلة افتراضياً في قرارات التعادل (عند إدخال الاسم)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        {{-- قسم نوع الخط لتوليد القرارات --}}
                        <div class="col-lg-6">
                            <div class="card shadow-sm h-100" style="border-top: 3px solid var(--heritage-gold) !important;">
                                <div class="card-header text-white fw-bold" style="background-color: var(--imperial-navy) !important;">
                                    <i class="fa-solid fa-font me-2" style="color: var(--heritage-gold-light);"></i> نوع الخط لتوليد القرارات (Word / PDF / الطباعة)
                                </div>
                                <div class="card-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold" style="color: var(--imperial-navy);">اختر الخط الرسمي الافتراضي للقرارات:</label>
                                        <select name="decision_font_family" id="decisionFontSelect" class="form-select fw-bold">
                                            @foreach($decisionFonts as $fontKey => $fontCfg)
                                                <option value="{{ $fontKey }}"
                                                        data-css="{{ $fontCfg['css_stack'] }}"
                                                        {{ old('decision_font_family', $selectedFontKey) === $fontKey ? 'selected' : '' }}>
                                                    {{ $fontCfg['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="border rounded p-3 bg-white" style="border-color: #cbd5e1 !important;">
                                        <div class="small text-muted mb-2 border-bottom pb-1">
                                            <i class="fa-solid fa-eye me-1"></i> معاينة حية لنص القرار بالخط المختار:
                                        </div>
                                        <div id="decisionFontPreviewBox" style="font-family: {!! $selectedFont['css_stack'] !!}; color: #000000; line-height: 1.75; text-align: right; font-size: 16px;">
                                            <div class="fw-bold">الجمهورية العربية السورية — مجلس التعليم العالي</div>
                                            <div class="fw-bold text-decoration-underline my-1">يقرر ما يأتي:</div>
                                            <div>المادة ١- تُعدّ درجة الدكتوراه معادلة ومؤهلة للتعيين والتدريس في الجامعات السورية الخاصة.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- قسم الترويسة والتفاصيل الإضافية --}}
                        <div class="col-lg-6">
                            <div class="card shadow-sm h-100" style="border-top: 3px solid var(--heritage-gold) !important;">
                                <div class="card-header text-white fw-bold" style="background-color: var(--imperial-navy) !important;">
                                    <i class="fa-solid fa-building-flag me-2" style="color: var(--heritage-gold-light);"></i> تفاصيل الترويسة الرسمية والمكافآت
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-2 mb-3">
                                        <div class="col-sm-6">
                                            <label class="form-label small fw-bold mb-1">اسم الدولة (عربي)</label>
                                            <input type="text" name="decision_country_header_ar" class="form-control form-control-sm"
                                                   value="{{ old('decision_country_header_ar', $officials['country_header_ar']) }}" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label small fw-bold mb-1">اسم المجلس (عربي)</label>
                                            <input type="text" name="decision_council_header_ar" class="form-control form-control-sm"
                                                   value="{{ old('decision_council_header_ar', $officials['council_header_ar']) }}" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small fw-bold mb-1">تسمية اللجنة العليا</label>
                                            <input type="text" name="decision_committee_header_ar" class="form-control form-control-sm"
                                                   value="{{ old('decision_committee_header_ar', $officials['committee_header_ar']) }}" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label small fw-bold mb-1">Header (English Line 1)</label>
                                            <input type="text" name="decision_country_header_en" dir="ltr" class="form-control form-control-sm"
                                                   value="{{ old('decision_country_header_en', $officials['country_header_en']) }}" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label small fw-bold mb-1">Header (English Line 2)</label>
                                            <input type="text" name="decision_council_header_en" dir="ltr" class="form-control form-control-sm"
                                                   value="{{ old('decision_council_header_en', $officials['council_header_en']) }}" required>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-top">
                                        <label class="form-label small fw-bold mb-1" style="color: var(--imperial-navy);">قيمة مكافأة فحص الإنتاج العلمي الافتراضية (ل.س)</label>
                                        <input type="number" name="scientific_production_reward_amount" class="form-control" min="0" step="1000"
                                               value="{{ old('scientific_production_reward_amount', $rewardAmount) }}" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-gold-cta px-5 py-2 fw-bold">
                            <i class="fa-solid fa-floppy-disk me-2"></i> حفظ إعدادات المسؤولين والخطوط والقرارات
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const fontSelect = document.getElementById('decisionFontSelect');
                const previewBox = document.getElementById('decisionFontPreviewBox');
                if (fontSelect && previewBox) {
                    const syncPreviewFont = () => {
                        const opt = fontSelect.options[fontSelect.selectedIndex];
                        if (opt && opt.dataset.css) {
                            previewBox.style.fontFamily = opt.dataset.css;
                        }
                    };
                    fontSelect.addEventListener('change', syncPreviewFont);
                    syncPreviewFont();
                }
            });
        </script>

        <!-- TAB CONTENT 1: ADD ADMIN -->
        @elseif($activeTab == 'add_admin')
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold" style="background-color: var(--imperial-navy) !important;">
                        <i class="fa-solid fa-user-shield me-2" style="color: var(--heritage-gold-light);"></i> إضافة مدير نظام جديد (Admin)
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.store_admin') }}" method="POST">
                            @csrf
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم المدير :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="اسم المدير الكامل" required>
                                </div>
                            </div>
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم المستخدم / البريد :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="email" class="form-control" placeholder="اسم المستخدم أو الإيميل" required>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">كلمة المرور :</label>
                                <div class="col-sm-9">
                                    <input type="password" name="password" class="form-control" placeholder="كلمة المرور" required>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Admin Users Table -->
                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-table-list me-2" style="color: var(--heritage-gold);"></i> قائمة مدراء النظام المسجلين</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>اسم المدير</th>
                                <th>اسم المستخدم / البريد</th>
                                <th>تاريخ الإضافة</th>
                                <th style="width: 120px;" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($admins as $adm)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $adm->id }}</td>
                                <td class="fw-bold text-dark">{{ $adm->name }}</td>
                                <td style="color: var(--imperial-navy); font-weight: 600;">{{ $adm->email }}</td>
                                <td class="fs-7 text-muted">{{ $adm->created_at ? $adm->created_at->format('d/m/Y') : 'قديم' }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.settings.delete_user', $adm->id) }}" method="POST" onsubmit="return confirm('هل أنت تأكد من حذف حساب المدير هذا؟');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 2: ADD UNIVERSITY -->
        @elseif($activeTab == 'add_university')
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold" style="background-color: var(--imperial-navy) !important;">
                        <i class="fa-solid fa-building-columns me-2" style="color: var(--heritage-gold-light);"></i> إضافة جامعة جديدة إلى دليل الجامعات المعترف بها
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.store_university') }}" method="POST">
                            @csrf
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم الجامعة :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="اسم الجامعة الكامل" required>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">الدولة :</label>
                                <div class="col-sm-9">
                                    <select name="country_id" class="form-select">
                                        <option value="">-- اختر الدولة --</option>
                                        @foreach($countries as $cnt)
                                            <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-list me-2" style="color: var(--heritage-gold);"></i> دليل الجامعات المضافة</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>اسم الجامعة</th>
                                <th>الدولة</th>
                                <th style="width: 120px;" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($universities as $uni)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $uni->id }}</td>
                                <td class="fw-bold text-dark">{{ $uni->name }}</td>
                                <td>{{ $uni->country->name ?? 'سوريا' }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.settings.delete_university', $uni->id) }}" method="POST" onsubmit="return confirm('هل أنت تأكد من الحذف؟');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 3: UNIVERSITY ACCOUNTS (Add, Freeze, Yellow Card) -->
        @elseif($activeTab == 'uni_accounts')
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold" style="background-color: var(--imperial-navy) !important;">
                        <i class="fa-solid fa-users-gear me-2" style="color: var(--heritage-gold-light);"></i> إنشاء حساب جديد لجامعة سورية وتسليم بيانات الدخول
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.store_uni_account') }}" method="POST">
                            @csrf
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم الجامعة :</label>
                                <div class="col-sm-9">
                                    <select name="university_id" class="form-select" required>
                                        <option value="">-- اختر الجامعة --</option>
                                        @foreach($universities as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم المستخدم :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="مثل: uni_damascus" required>
                                </div>
                            </div>
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">البريد الإلكتروني :</label>
                                <div class="col-sm-9">
                                    <input type="email" name="email" class="form-control" placeholder="إيميل دخول الجامعة الرسمي" required>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">كلمة المرور :</label>
                                <div class="col-sm-9">
                                    <input type="password" name="password" class="form-control" placeholder="كلمة المرور" required>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-shield-halved me-2" style="color: var(--heritage-gold);"></i> إدارة حسابات الجامعات (تفعيل - تجميد - بطاقة صفراء)</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>اسم الجامعة</th>
                                <th>اسم المستخدم</th>
                                <th>الحالة والبطاقات</th>
                                <th style="width: 240px;" class="text-center">التحكم بالحساب (تفعيل/تجميد/صفراء)</th>
                                <th style="width: 90px;" class="text-center">حذف</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($universityAccounts as $uAcc)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $uAcc->id }}</td>
                                <td class="fw-bold text-dark">{{ $uAcc->university->name ?? $uAcc->name }}</td>
                                <td style="color: var(--imperial-navy); font-weight: 600;">{{ $uAcc->email }}</td>
                                <td>
                                    @if($uAcc->card_status == 'frozen')
                                        <span class="badge-status badge-rejected"><i class="fa-solid fa-snowflake me-1"></i> حساب مجمّد</span>
                                    @elseif($uAcc->card_status == 'yellow_card')
                                        <span class="badge-status badge-paper"><i class="fa-solid fa-triangle-exclamation me-1"></i> بطاقة صفراء</span>
                                    @else
                                        <span class="badge-status badge-approved"><i class="fa-solid fa-circle-check me-1"></i> نشط مفعل</span>
                                    @endif
                                </td>
                                <td>
                                    <form action="{{ route('admin.settings.update_uni_status', $uAcc->id) }}" method="POST" class="d-flex gap-1 justify-content-center">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="status" value="normal" class="btn btn-sm btn-outline-navy {{ $uAcc->card_status == 'normal' ? 'active' : '' }}" title="تفعيل نشط">
                                            تفعيل
                                        </button>
                                        <button type="submit" name="status" value="yellow_card" class="btn btn-sm btn-outline-gold {{ $uAcc->card_status == 'yellow_card' ? 'active' : '' }}" title="بطاقة صفراء">
                                            صفراء
                                        </button>
                                        <button type="submit" name="status" value="frozen" class="btn btn-sm btn-outline-danger {{ $uAcc->card_status == 'frozen' ? 'active' : '' }}" title="تجميد الحساب">
                                            تجميد
                                        </button>
                                    </form>
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('admin.settings.delete_user', $uAcc->id) }}" method="POST" onsubmit="return confirm('حذف حساب هذه الجامعة؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 4: ADD COUNTRY -->
        @elseif($activeTab == 'add_country')
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold" style="background-color: var(--imperial-navy) !important;">
                        <i class="fa-solid fa-globe me-2" style="color: var(--heritage-gold-light);"></i> إضافة دولة جديدة لدليل الدول المعترف بشهاداتها
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.store_country') }}" method="POST">
                            @csrf
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم الدولة :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="اسم الدولة باللغة العربية" required>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-flag me-2" style="color: var(--heritage-gold);"></i> دليل الدول المضافة</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>اسم الدولة</th>
                                <th style="width: 120px;" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($countries as $c)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $c->id }}</td>
                                <td class="fw-bold text-dark">{{ $c->name }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.settings.delete_country', $c->id) }}" method="POST" onsubmit="return confirm('هل أنت تأكد من الحذف؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 5: ADD EDUCATION LEVEL -->
        @elseif($activeTab == 'add_level')
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold" style="background-color: var(--imperial-navy) !important;">
                        <i class="fa-solid fa-award me-2" style="color: var(--heritage-gold-light);"></i> إضافة مرتبة علمية جديدة
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.store_level') }}" method="POST">
                            @csrf
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم المرتبة العلمية :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="مثل: دكتوراه فخرية / ماجستير تخصص" required>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-graduation-cap me-2" style="color: var(--heritage-gold);"></i> المراتب والدرجات العلمية المعرفة</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>اسم الدرجة / المرتبة العلمية</th>
                                <th style="width: 120px;" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($educationLevels as $lvl)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $lvl->id }}</td>
                                <td class="fw-bold text-dark">{{ $lvl->name }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.settings.delete_level', $lvl->id) }}" method="POST" onsubmit="return confirm('حذف هذه المرتبة العلمية؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 6: SITE LOCK / MAINTENANCE -->
        @elseif($activeTab == 'site_lock')
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold" style="background-color: var(--imperial-navy) !important;">
                        <i class="fa-solid fa-power-off me-2" style="color: var(--heritage-gold-light);"></i> التحكم بحالة تقديم الطلبات لجميع الجامعات (مغلق لجميع الجامعات)
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.toggle_site_lock') }}" method="POST">
                            @csrf
                            <div class="form-check form-switch mb-4 p-3.5 rounded border" style="background-color: #f8fafc; border-color: #e2e8f0 !important; border-right: 4px solid #991b1b !important;">
                                <input class="form-check-input ms-0 me-3" type="checkbox" name="site_locked" id="siteLockedCheck" value="1" {{ $siteLocked ? 'checked' : '' }} style="width: 3.2em; height: 1.6em; cursor: pointer;">
                                <label class="form-check-label fw-bold fs-6 mb-0" for="siteLockedCheck" style="cursor: pointer; color: #991b1b;">
                                    <i class="fa-solid fa-lock me-1"></i> إغلاق تقديم الطلبات الجديدة أمام جميع الجامعات
                                </label>
                                <div class="mt-2 text-muted fs-7">
                                    عند تفعيل هذا الخيار: تستطيع الجامعات تسجيل الدخول بحرية وتصفح بيانات ومطبوعات مرشحيها وإرسال المراسلات، ولكن يمنع تقديم أي معاملة تعادل جديدة كلياً.
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold" style="color: var(--imperial-navy);">التنبيه والرسالة التي تظهر للجامعات أثناء فترة الإغلاق :</label>
                                <textarea name="site_notice" class="form-control" rows="3" placeholder="أدخل سبب إغلاق التقديم أو التعليمات الموجهة للجامعات...">{{ $siteNotice }}</textarea>
                            </div>

                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-5 py-2 fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> حفظ إعدادات إغلاق التقديم</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card p-3.5 shadow-sm border-0 bg-light mb-4">
                    <h6 class="fw-bold mb-2" style="color: var(--mohe-primary);"><i class="fa-solid fa-circle-info me-1" style="color: #b8964c;"></i> توضيح الفروق بين حالات التحكم بالجامعات والموقع:</h6>
                    <ul class="mb-0 fs-7 text-dark ps-3">
                        <li class="mb-1.5"><strong><i class="fa-solid fa-snowflake me-1" style="color: #991b1b;"></i> تجميد حساب جامعة (من تبويب حسابات الجامعات):</strong> يمنع هذه الجامعة من تسجيل الدخول إلى النظام نهائياً (لا يستطيع تسجيل الدخول بنوب).</li>
                        <li class="mb-1.5"><strong><i class="fa-solid fa-triangle-exclamation me-1" style="color: #6e531b;"></i> بطاقة صفراء (من تبويب حسابات الجامعات):</strong> إنذار وتنبيه تحذيري يظهر داخل لوحة تحكم الجامعة مع إتاحة الدخول والعمل.</li>
                        <li class="mb-1.5"><strong><i class="fa-solid fa-lock me-1" style="color: var(--mohe-primary);"></i> مغلق لجميع الجامعات (من هذا التبويب):</strong> يتيح لجميع الجامعات تسجيل الدخول وتصفح المعلومات والمطبوعات والمراسلة، لكن يمنع تقديم أي طلب تعادل جديد كلياً.</li>
                    </ul>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection
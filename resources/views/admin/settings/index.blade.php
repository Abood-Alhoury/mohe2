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
            <a href="{{ route('admin.settings', ['tab' => 'transactions']) }}" class="legacy-tab-btn {{ $activeTab == 'transactions' ? 'active' : '' }}">
                <i class="fa-solid fa-list-check me-1"></i> إعدادات المعاملات
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'add_admin']) }}" class="legacy-tab-btn {{ $activeTab == 'add_admin' ? 'active' : '' }}">
                <i class="fa-solid fa-user-shield me-1"></i> موظفو المجلس والصلاحيات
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
            <a href="{{ route('admin.settings', ['tab' => 'ai_settings']) }}" class="legacy-tab-btn {{ $activeTab == 'ai_settings' ? 'active' : '' }}">
                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> الذكاء الاصطناعي (API Key)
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

        <!-- TAB CONTENT 1: ADD COUNCIL STAFF (ADMIN & SCIENTIFIC PRODUCTION OFFICER) -->
        @elseif($activeTab == 'add_admin')
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white font-bold d-flex justify-content-between align-items-center" style="background-color: var(--imperial-navy) !important;">
                        <span><i class="fa-solid fa-user-shield me-2" style="color: var(--heritage-gold-light);"></i> إضافة حساب موظف مجلس (مدير نظام / موظف إنتاج علمي)</span>
                        <a href="{{ route('admin.audit_logs.index') }}" class="btn btn-sm btn-outline-light py-1 px-2" style="font-size: 0.76rem;">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i> سجل العمليات والرقابة
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.settings.store_admin') }}" method="POST">
                            @csrf
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم الموظف / المدير :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="الاسم الكامل للموظف (يظهر في سجل العمليات)" required>
                                </div>
                            </div>
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم المستخدم / البريد :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="email" class="form-control" placeholder="مثال: sp_officer@mohe.gov.sy أو اسم مستخدم" required>
                                </div>
                            </div>
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">الصلاحية والدور :</label>
                                <div class="col-sm-9">
                                    <select name="role_name" class="form-select" required>
                                        <option value="admin">مدير النظام (Admin) — أعلى صلاحيات (كافة أقسام المنصة + سجل العمليات + الإعدادات)</option>
                                        <option value="scientific_production">موظف قسم الإنتاج العلمي — صلاحيات مقتصرة على قسم الإنتاج العلمي واللجان والمكافآت فقط</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">كلمة المرور :</label>
                                <div class="col-sm-9">
                                    <input type="password" name="password" class="form-control" placeholder="كلمة المرور (6 خانات على الأقل)" minlength="6" required>
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة الحساب</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Council Staff Accounts Table -->
                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-table-list me-2" style="color: var(--heritage-gold);"></i> قائمة حسابات الإدارة وموظفي المجلس</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>الاسم</th>
                                <th>اسم المستخدم / البريد</th>
                                <th>الصلاحية</th>
                                <th class="text-center">الحالة</th>
                                <th>تاريخ الإضافة</th>
                                <th style="width: 150px;" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($admins as $adm)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $adm->id }}</td>
                                <td class="fw-bold text-dark">{{ $adm->name }}</td>
                                <td style="color: var(--imperial-navy); font-weight: 500;">{{ $adm->email }}</td>
                                <td>
                                    @if($adm->isScientificProductionOfficer())
                                        <span class="badge bg-light text-dark border px-2 py-1" style="font-weight: 500;">
                                            <i class="fa-solid fa-flask me-1 text-muted"></i> موظف الإنتاج العلمي
                                        </span>
                                    @else
                                        <span class="badge px-2 py-1" style="background: var(--mohe-tint-bg); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border); font-weight: 500;">
                                            <i class="fa-solid fa-user-shield me-1"></i> مدير النظام (كامل)
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border px-2 py-1" style="font-weight: 500;">
                                        {{ $adm->is_active ? 'فعّال' : 'موقوف' }}
                                    </span>
                                </td>
                                <td class="fs-7 text-muted">{{ $adm->created_at ? $adm->created_at->format('d/m/Y') : 'قديم' }}</td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.audit_logs.index', ['user_id' => $adm->id]) }}"
                                       class="mohe-icon-btn"
                                       title="عرض سجل عمليات هذا الموظف"
                                       aria-label="سجل العمليات">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </a>
                                    @if((int) $adm->id !== (int) auth()->id())
                                        <form action="{{ route('admin.settings.toggle_staff_active', $adm->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="mohe-icon-btn" title="{{ $adm->is_active ? 'إيقاف الحساب' : 'تفعيل الحساب' }}" aria-label="تبديل حالة الحساب">
                                                <i class="fa-solid {{ $adm->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.settings.delete_user', $adm->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الحساب؟ (سيبقى سجل عملياته السابقة محفوظاً في سجل العمليات)');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endif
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
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">اسم الجامعة السورية :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" class="form-control" placeholder="اسم الجامعة الكامل" required>
                                </div>
                            </div>
                            <div class="mb-3 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">نوع الجامعة :</label>
                                <div class="col-sm-9">
                                    <select name="type" class="form-select" required>
                                        <option value="خاصة">خاصة</option>
                                        <option value="حكومية">حكومية</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-4 row align-items-center">
                                <label class="col-sm-3 col-form-label text-end fw-bold" style="color: var(--imperial-navy);">المحافظة (اختياري) :</label>
                                <div class="col-sm-9">
                                    <input type="text" name="governorate" class="form-control" placeholder="مثال: دمشق، حلب، ريف دمشق...">
                                </div>
                            </div>
                            <div class="text-center">
                                <button type="submit" class="btn btn-solid-navy px-4 py-2"><i class="fa-solid fa-plus me-1"></i> حفظ وإضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <h6 class="fw-bold mb-3" style="color: var(--imperial-navy);"><i class="fa-solid fa-list me-2" style="color: var(--heritage-gold);"></i> دليل الجامعات السورية المعتمدة ({{ $universities->count() }} جامعة)</h6>
                <div class="card shadow-sm border-0 overflow-hidden">
                    <table class="table mohe-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>اسم الجامعة</th>
                                <th style="width: 110px;" class="text-center">النوع</th>
                                <th>المحافظة</th>
                                <th style="width: 120px;" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($universities as $uni)
                            <tr>
                                <td class="fw-bold text-secondary">{{ $uni->id }}</td>
                                <td class="fw-bold text-dark">{{ $uni->name }}</td>
                                <td class="text-center">
                                    @if($uni->type === 'حكومية')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">حكومية</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-2 py-1">خاصة</span>
                                    @endif
                                </td>
                                <td>{{ $uni->governorate ?: '—' }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.settings.delete_university', $uni->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من الحذف؟');" class="d-inline">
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

        <!-- TAB CONTENT 3: UNIVERSITY ACCOUNTS & DELEGATES -->
        @elseif($activeTab == 'uni_accounts')
            @include('admin.settings.partials._uni_accounts_tab')

        <!-- TAB CONTENT: DYNAMIC TRANSACTION SETTINGS -->
        @elseif($activeTab == 'transactions')
            @include('admin.settings.partials._transactions_config_tab')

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

        <!-- TAB CONTENT: AI / GEMINI API KEY -->
        @elseif($activeTab == 'ai_settings')
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm mb-4" style="border-top: 3px solid var(--heritage-gold) !important;">
                    <div class="card-header text-white fw-bold d-flex align-items-center justify-content-between" style="background-color: var(--imperial-navy) !important;">
                        <span><i class="fa-solid fa-wand-magic-sparkles me-2" style="color: var(--heritage-gold-light);"></i> إدارة مفتاح Gemini API لترشيح المقيمين</span>
                        <span class="badge bg-white text-dark fw-semibold" style="font-size: 0.76rem;">
                            @if($geminiKeySource === 'settings')
                                مفعّل: مفتاح مخصص من إعدادات الموقع
                            @elseif($geminiKeySource === 'env')
                                مفعّل: المفتاح الافتراضي (.env)
                            @else
                                غير مضبوط
                            @endif
                        </span>
                    </div>
                    <div class="card-body p-4">
                        <div class="p-3 rounded border mb-4" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="small text-muted mb-1">المفتاح النشط حالياً في النظام:</div>
                                    @if($geminiKeyMasked !== '')
                                        <code class="fs-6 text-dark" dir="ltr">{{ $geminiKeyMasked }}</code>
                                    @else
                                        <span class="text-danger small fw-semibold">لا يوجد مفتاح Gemini API مضبوط حالياً</span>
                                    @endif
                                </div>
                                @if($geminiKeySource === 'settings')
                                    <form action="{{ route('admin.settings.update_gemini_key') }}" method="POST" class="m-0" onsubmit="return confirm('هل تريد حذف المفتاح المخصص والعودة إلى المفتاح الافتراضي في .env؟');">
                                        @csrf
                                        <input type="hidden" name="clear_custom_key" value="1">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <i class="fa-solid fa-rotate-left me-1"></i> العودة لمفتاح .env الافتراضي
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <form action="{{ route('admin.settings.update_gemini_key') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="geminiApiKeyInput" class="form-label fw-bold" style="color: var(--imperial-navy);">
                                    تعيين / تبديل مفتاح Gemini API الجديد :
                                </label>
                                <div class="input-group">
                                    <input type="password"
                                           name="gemini_api_key"
                                           id="geminiApiKeyInput"
                                           class="form-control font-monospace"
                                           dir="ltr"
                                           value="{{ old('gemini_api_key', $dbGeminiKey) }}"
                                           placeholder="AIzaSy..."
                                           autocomplete="off"
                                           required>
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            onclick="const inp = document.getElementById('geminiApiKeyInput'); const ic = this.querySelector('i'); if (inp.type === 'password') { inp.type = 'text'; ic.className = 'fa-regular fa-eye-slash'; } else { inp.type = 'password'; ic.className = 'fa-regular fa-eye'; }"
                                            title="إظهار / إخفاء المفتاح">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text text-muted mt-1">
                                    يمكنك تبديل المفتاح في أي وقت لاستخدام أي حساب Gemini مدفوع أو بديل مباشرةً دون تعديل ملفات السيرفر أو إعادة تشغيله.
                                </div>
                            </div>

                            <div class="text-center pt-2">
                                <button type="submit" class="btn btn-solid-navy px-5 py-2 fw-bold">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> حفظ وتفعيل مفتاح Gemini API
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB CONTENT 6: SITE LOCK / MAINTENANCE -->
        @elseif($activeTab == 'site_lock')
        @php
            $trimmedSiteNotice = trim((string) $siteNotice);
        @endphp
        <style>
            .sl-wrap {
                color: #1e293b;
            }
            .sl-status-bar {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-right: 3px solid {{ $siteLocked ? '#991b1b' : 'var(--mohe-primary)' }};
                border-radius: 10px;
                padding: 15px 20px;
                margin-bottom: 18px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
                transition: border-color 0.2s ease;
            }
            .sl-status-main {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .sl-status-icon {
                width: 38px;
                height: 38px;
                border-radius: 9px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                color: {{ $siteLocked ? '#991b1b' : 'var(--mohe-primary)' }};
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.95rem;
                flex-shrink: 0;
            }
            .sl-status-title {
                font-size: 0.96rem;
                font-weight: 600;
                color: #0f172a;
                margin: 0 0 2px;
            }
            .sl-status-sub {
                font-size: 0.78rem;
                font-weight: 400;
                color: #64748b;
                margin: 0;
            }
            .sl-state-badge {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 5px 12px;
                border-radius: 999px;
                font-size: 0.76rem;
                font-weight: 500;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
                color: #334155;
            }
            .sl-state-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: var(--mohe-primary);
            }
            .sl-state-badge.is-locked {
                background: #fef2f2;
                border-color: #fecaca;
                color: #991b1b;
            }
            .sl-state-badge.is-locked .sl-state-dot {
                background: #991b1b;
            }
            .sl-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                overflow: hidden;
            }
            .sl-card-head {
                background: #f8fafc;
                border-bottom: 1px solid #e2e8f0;
                padding: 13px 20px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
            }
            .sl-card-head h6 {
                margin: 0;
                font-size: 0.88rem;
                font-weight: 600;
                color: #0f172a;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .sl-card-body {
                padding: 20px;
            }
            .sl-toggle-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                padding: 15px 18px;
                border-radius: 9px;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
                transition: border-color 0.2s ease, background-color 0.2s ease;
                margin-bottom: 20px;
            }
            .sl-toggle-row.is-locked {
                background: #fffafa;
                border-color: #f3d0d0;
            }
            .sl-toggle-label {
                font-size: 0.88rem;
                font-weight: 600;
                color: #0f172a;
                margin: 0 0 3px;
                cursor: pointer;
                display: block;
            }
            .sl-toggle-desc {
                font-size: 0.78rem;
                color: #64748b;
                line-height: 1.6;
                margin: 0;
            }
            .sl-switch-wrap .form-check-input {
                width: 2.9rem;
                height: 1.5rem;
                margin: 0;
                cursor: pointer;
                border-color: #cbd5e1;
            }
            .sl-switch-wrap .form-check-input:checked {
                background-color: #991b1b;
                border-color: #991b1b;
            }
            .sl-field-label {
                font-size: 0.83rem;
                font-weight: 600;
                color: #1e293b;
                margin-bottom: 6px;
                display: block;
            }
            .sl-presets {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                margin-bottom: 10px;
            }
            .sl-preset-btn {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                color: #475569;
                border-radius: 6px;
                padding: 4px 10px;
                font-size: 0.74rem;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.15s ease;
            }
            .sl-preset-btn:hover {
                background: #ffffff;
                border-color: var(--mohe-primary);
                color: var(--mohe-primary);
            }
            .sl-textarea {
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                font-size: 0.85rem;
                line-height: 1.7;
                color: #0f172a;
                padding: 11px 14px;
                resize: vertical;
                text-align: right;
            }
            .sl-textarea:focus {
                border-color: var(--mohe-primary);
                box-shadow: 0 0 0 3px rgba(15, 42, 36, 0.08);
            }
            .sl-preview-box {
                margin-top: 14px;
                padding: 11px 14px;
                border-radius: 8px;
                background: #f8fafc;
                border: 1px dashed #cbd5e1;
                font-size: 0.79rem;
                color: #475569;
            }
            .sl-preview-title {
                font-size: 0.72rem;
                font-weight: 600;
                color: #64748b;
                margin-bottom: 4px;
                display: flex;
                align-items: center;
                gap: 5px;
            }
            .sl-card-foot {
                background: #fafbfc;
                border-top: 1px solid #e2e8f0;
                padding: 13px 20px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 10px;
            }
            .sl-save-btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                height: 38px;
                padding: 0 20px;
                border-radius: 8px;
                background: var(--mohe-primary);
                border: 1px solid var(--mohe-primary);
                color: #ffffff;
                font-size: 0.84rem;
                font-weight: 500;
                cursor: pointer;
                transition: background-color 0.15s ease;
            }
            .sl-save-btn:hover {
                background: var(--mohe-primary-dark);
                border-color: var(--mohe-primary-dark);
                color: #ffffff;
            }
            .sl-guide-item {
                display: flex;
                align-items: flex-start;
                gap: 11px;
                padding: 12px 0;
                border-bottom: 1px solid #f1f5f9;
            }
            .sl-guide-item:first-child {
                padding-top: 0;
            }
            .sl-guide-item:last-child {
                padding-bottom: 0;
                border-bottom: 0;
            }
            .sl-guide-icon {
                width: 32px;
                height: 32px;
                border-radius: 7px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                color: #475569;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.8rem;
                flex-shrink: 0;
                margin-top: 2px;
            }
            .sl-guide-title {
                font-size: 0.82rem;
                font-weight: 600;
                color: #0f172a;
                margin: 0 0 3px;
            }
            .sl-guide-text {
                font-size: 0.77rem;
                color: #64748b;
                line-height: 1.6;
                margin: 0;
            }
            .sl-impact-list {
                list-style: none;
                padding: 0;
                margin: 14px 0 0;
                border-top: 1px solid #f1f5f9;
                padding-top: 12px;
                display: flex;
                flex-direction: column;
                gap: 7px;
            }
            .sl-impact-list li {
                font-size: 0.77rem;
                color: #475569;
                display: flex;
                align-items: center;
                gap: 8px;
            }
        </style>

        <div class="sl-wrap">
            {{-- شريط الحالة المباشرة للنظام --}}
            <div class="sl-status-bar" id="slStatusBar">
                <div class="sl-status-main">
                    <div class="sl-status-icon" id="slStatusIcon">
                        <i class="fa-solid {{ $siteLocked ? 'fa-lock' : 'fa-lock-open' }}"></i>
                    </div>
                    <div>
                        <h6 class="sl-status-title" id="slStatusTitle">
                            {{ $siteLocked ? 'تقديم الطلبات الجديدة مغلق حالياً لجميع الجامعات' : 'بوابة تقديم الطلبات مفتوحة ومتاحة لجميع الجامعات' }}
                        </h6>
                        <p class="sl-status-sub" id="slStatusSub">
                            {{ $siteLocked ? 'لا يمكن للجامعات إرسال معاملات تعادل جديدة حالياً، مع بقاء التصفح والأرشيف والمراسلة متاحة.' : 'تستطيع كافة الجامعات المفعّلة رفع معاملات تعادل جديدة ومتابعة طلباتها بشكل اعتيادي.' }}
                        </p>
                    </div>
                </div>
                <span class="sl-state-badge {{ $siteLocked ? 'is-locked' : '' }}" id="slStateBadge">
                    <span class="sl-state-dot"></span>
                    <span id="slStateBadgeText">{{ $siteLocked ? 'الحالة: مغلق للتقديم' : 'الحالة: متاح للتقديم' }}</span>
                </span>
            </div>

            <div class="row g-3 align-items-start">
                {{-- اللوحة الرئيسية للتحكم والرسالة --}}
                <div class="col-lg-8">
                    <form action="{{ route('admin.settings.toggle_site_lock') }}" method="POST" class="sl-card">
                        @csrf
                        <div class="sl-card-head">
                            <h6>
                                <i class="fa-solid fa-power-off" style="color: var(--mohe-primary); font-size: 0.85rem;"></i>
                                <span>إعدادات إتاحة التقديم على مستوى البوابة</span>
                            </h6>
                            <span class="text-muted" style="font-size: 0.74rem;">يسري التعديل فوراً بعد الحفظ</span>
                        </div>

                        <div class="sl-card-body">
                            {{-- مفتاح تفعيل / إيقاف الإغلاق --}}
                            <div class="sl-toggle-row {{ $siteLocked ? 'is-locked' : '' }}" id="slToggleRow">
                                <div>
                                    <label class="sl-toggle-label" for="siteLockedCheck">
                                        إغلاق تقديم الطلبات الجديدة أمام جميع الجامعات
                                    </label>
                                    <p class="sl-toggle-desc">
                                        عند التفعيل، يتم إيقاف رفع أي معاملة تعادل جديدة مؤقتاً، مع استمرار إمكانية تسجيل الدخول وتصفح الأرشيف والمطبوعات والمراسلات.
                                    </p>
                                </div>
                                <div class="form-check form-switch sl-switch-wrap flex-shrink-0">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           name="site_locked"
                                           id="siteLockedCheck"
                                           value="1"
                                           {{ $siteLocked ? 'checked' : '' }}
                                           onchange="syncSiteLockUi()">
                                </div>
                            </div>

                            {{-- نص التنبيه الرسمي --}}
                            <div>
                                <label class="sl-field-label" for="siteNoticeTextarea">رسالة التنبيه الرسمية التي تظهر للجامعات أثناء فترة الإغلاق</label>

                                <div class="sl-presets">
                                    <span style="font-size: 0.73rem; color: #64748b;">صيغ جاهزة:</span>
                                    <button type="button" class="sl-preset-btn" onclick="applySiteNoticePreset('تقديم طلبات التعادل الجديدة مغلق مؤقتاً لإجراء أعمال الصيانة والتحديث الإداري، وسيتم إعادة الإتاحة فور الانتهاء.')">
                                        صيانة وتحديث
                                    </button>
                                    <button type="button" class="sl-preset-btn" onclick="applySiteNoticePreset('تقديم الطلبات الجديدة مغلق حالياً لحين صدور تعميم مجلس التعليم العالي بموعد الدورة القادمة. يمكنكم تصفح معاملاتكم السابقة والمراسلة كالمعتاد.')">
                                        إغلاق بين الدورات
                                    </button>
                                    <button type="button" class="sl-preset-btn" onclick="applySiteNoticePreset('تقديم طلبات التعادل مغلق مؤقتاً لأعمال الجرد والتدقيق المركزي في أمانة سر مجلس التعليم العالي.')">
                                        جرد وتدقيق مركزي
                                    </button>
                                </div>

                                <textarea name="site_notice"
                                          id="siteNoticeTextarea"
                                          class="form-control sl-textarea"
                                          rows="3"
                                          oninput="syncSiteNoticePreview()"
                                          placeholder="أدخل نص التنبيه الرسمي الموجه للجامعات الخاصة أثناء فترة إغلاق التقديم...">{{ $trimmedSiteNotice }}</textarea>

                                <div class="sl-preview-box">
                                    <div class="sl-preview-title">
                                        <i class="fa-regular fa-eye"></i>
                                        <span>معاينة النص الظاهر للجامعات:</span>
                                    </div>
                                    <div id="slNoticePreviewText">{{ $trimmedSiteNotice ?: 'لا يوجد نص تنبيه مخصص حالياً.' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="sl-card-foot">
                            <span style="font-size: 0.76rem; color: #64748b;">
                                <i class="fa-regular fa-circle-check me-1"></i>
                                لا يؤثر هذا الإعداد على صلاحيات لوحة الإدارة أو موظفي المجلس.
                            </span>
                            <button type="submit" class="sl-save-btn">
                                <i class="fa-regular fa-floppy-disk"></i>
                                <span>حفظ الإعدادات</span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- اللوحة الجانبية: دليل صلاحيات التحكم --}}
                <div class="col-lg-4">
                    <div class="sl-card">
                        <div class="sl-card-head">
                            <h6>
                                <i class="fa-regular fa-compass" style="color: #64748b; font-size: 0.85rem;"></i>
                                <span>آلية التحكم بصلاحيات الجامعات</span>
                            </h6>
                        </div>
                        <div class="sl-card-body">
                            <div class="sl-guide-item">
                                <div class="sl-guide-icon">
                                    <i class="fa-solid fa-lock"></i>
                                </div>
                                <div>
                                    <div class="sl-guide-title">إغلاق التقديم العام (هذه الشاشة)</div>
                                    <p class="sl-guide-text">
                                        يطبّق على جميع الجامعات دفعة واحدة؛ يوقف رفع الطلبات الجديدة مؤقتاً دون منع الدخول أو المتابعة.
                                    </p>
                                </div>
                            </div>

                            <div class="sl-guide-item">
                                <div class="sl-guide-icon">
                                    <i class="fa-solid fa-user-slash"></i>
                                </div>
                                <div>
                                    <div class="sl-guide-title">إيقاف حساب جامعة محددة</div>
                                    <p class="sl-guide-text">
                                        يُنفَّذ من تبويب
                                        <a href="{{ route('admin.settings', ['tab' => 'uni_accounts']) }}" class="text-decoration-none fw-medium" style="color: var(--mohe-primary);">حساب الجامعات</a>
                                        لمنع دخول جامعة بعينها نهائياً مع إظهار رسالة مراجعة المجلس.
                                    </p>
                                </div>
                            </div>

                            <ul class="sl-impact-list">
                                <li>
                                    <i class="fa-solid fa-check" style="color: var(--mohe-primary); font-size: 0.75rem;"></i>
                                    <span>الدخول وتصفح الأرشيف والمطبوعات: <strong>متاح</strong></span>
                                </li>
                                <li>
                                    <i class="fa-solid fa-check" style="color: var(--mohe-primary); font-size: 0.75rem;"></i>
                                    <span>المراسلة واستكمال المسودات السابقة: <strong>متاح</strong></span>
                                </li>
                                <li>
                                    <i class="fa-solid fa-xmark" style="color: #991b1b; font-size: 0.78rem;"></i>
                                    <span>تقديم طلبات تعادل جديدة عند الإغلاق: <strong>متوقف</strong></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function syncSiteLockUi() {
                const chk = document.getElementById('siteLockedCheck');
                const locked = Boolean(chk && chk.checked);
                const row = document.getElementById('slToggleRow');
                const bar = document.getElementById('slStatusBar');
                const badge = document.getElementById('slStateBadge');
                const badgeText = document.getElementById('slStateBadgeText');
                const title = document.getElementById('slStatusTitle');
                const sub = document.getElementById('slStatusSub');
                const icon = document.getElementById('slStatusIcon');

                if (row) row.classList.toggle('is-locked', locked);
                if (badge) badge.classList.toggle('is-locked', locked);
                if (bar) bar.style.borderRightColor = locked ? '#991b1b' : 'var(--mohe-primary)';
                if (icon) {
                    icon.style.color = locked ? '#991b1b' : 'var(--mohe-primary)';
                    icon.innerHTML = `<i class="fa-solid ${locked ? 'fa-lock' : 'fa-lock-open'}"></i>`;
                }
                if (badgeText) badgeText.textContent = locked ? 'الحالة: مغلق للتقديم (غير محفوظ بعد)' : 'الحالة: متاح للتقديم (غير محفوظ بعد)';
                if (title) title.textContent = locked ? 'سيتم إغلاق تقديم الطلبات الجديدة لجميع الجامعات' : 'سيتم إتاحة تقديم الطلبات الجديدة لجميع الجامعات';
                if (sub) sub.textContent = locked
                    ? 'لن تتمكن الجامعات من رفع معاملات تعادل جديدة، بينما يبقى التصفح والمراسلة والأرشيف متاحاً.'
                    : 'ستتمكن كافة الجامعات المفعّلة من تقديم معاملات تعادل جديدة بشكل اعتيادي.';
            }

            function applySiteNoticePreset(text) {
                const ta = document.getElementById('siteNoticeTextarea');
                if (ta) {
                    ta.value = text;
                    syncSiteNoticePreview();
                    ta.focus();
                }
            }

            function syncSiteNoticePreview() {
                const ta = document.getElementById('siteNoticeTextarea');
                const preview = document.getElementById('slNoticePreviewText');
                if (ta && preview) {
                    const val = ta.value.trim();
                    preview.textContent = val !== '' ? val : 'لا يوجد نص تنبيه مخصص حالياً.';
                }
            }
        </script>
        @endif

    </div>
</div>
@endsection
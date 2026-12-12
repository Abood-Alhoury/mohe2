@extends('layouts.university')

@section('title', 'بوابة الفحص والتوجيه الذكي — تقديم معاملة تعادل')

@push('styles')
<style>
    .ep-wrap {
        max-width: 1040px;
        margin: 0 auto;
        font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;
        color: #1e293b;
    }

    /* البطاقة الرئيسية الناعمة */
    .ep-surface {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 18px;
        overflow: hidden;
    }

    .ep-top-header {
        padding: 20px 26px 16px;
        border-bottom: 1px solid #eef2f6;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .ep-title {
        font-size: 1.18rem;
        font-weight: 500;
        color: var(--mohe-primary, #094239);
        margin: 0 0 4px;
        display: flex;
        align-items: center;
        gap: 9px;
        letter-spacing: -0.1px;
    }

    .ep-subtitle {
        font-size: 0.86rem;
        font-weight: 400;
        color: #64748b;
        margin: 0;
    }

    .ep-step-tag {
        font-size: 0.78rem;
        font-weight: 400;
        color: #64748b;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 4px 11px;
        border-radius: 6px;
        white-space: nowrap;
    }

    .ep-form-body {
        padding: 22px 26px 24px;
    }

    .ep-label {
        font-size: 0.84rem;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
        display: block;
    }

    .ep-req {
        color: #94a3b8;
        font-weight: 400;
    }

    .ep-input {
        height: 42px;
        border-radius: 8px;
        border: 1px solid #d5dde6;
        font-size: 0.9rem;
        font-weight: 400;
        color: #0f172a;
        background-color: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ep-input:focus {
        border-color: var(--mohe-primary, #094239);
        box-shadow: 0 0 0 3px rgba(9, 66, 57, 0.08);
    }

    .ep-hint {
        font-size: 0.75rem;
        font-weight: 400;
        color: #94a3b8;
        margin-top: 5px;
        min-height: 18px;
    }

    .ep-form-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding-top: 16px;
        margin-top: 6px;
        border-top: 1px solid #f1f5f9;
    }

    .ep-btn-primary {
        height: 41px;
        padding: 0 22px;
        border-radius: 8px;
        background: var(--mohe-primary, #094239);
        color: #ffffff !important;
        border: 1px solid var(--mohe-primary, #094239);
        font-size: 0.88rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none !important;
        transition: background-color 0.15s ease, opacity 0.15s ease;
        cursor: pointer;
    }

    .ep-btn-primary:hover {
        background: var(--mohe-primary-dark, #06302a);
        border-color: var(--mohe-primary-dark, #06302a);
        color: #ffffff !important;
    }

    .ep-btn-outline {
        height: 37px;
        padding: 0 15px;
        border-radius: 7px;
        background: #ffffff;
        color: #334155 !important;
        border: 1px solid #cbd5e1;
        font-size: 0.84rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none !important;
        transition: all 0.15s ease;
        cursor: pointer;
    }

    .ep-btn-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
    }

    .ep-btn-subtle-danger {
        height: 37px;
        padding: 0 15px;
        border-radius: 7px;
        background: #ffffff;
        color: #881337 !important;
        border: 1px solid #d6c2c7;
        font-size: 0.84rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none !important;
        transition: all 0.15s ease;
        cursor: pointer;
    }

    .ep-btn-subtle-danger:hover {
        background: #fdf7f8;
        border-color: #9f1239;
        color: #881337 !important;
    }

    /* تنبيه مطابقة الاسم الهادئ */
    .ep-notice-line {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-right: 3px solid #94a3b8;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.86rem;
        font-weight: 400;
        color: #334155;
    }

    .ep-notice-line.is-warn {
        border-right-color: #b45309;
    }

    .ep-notice-line.is-error {
        border-right-color: #991b1b;
    }

    /* بطاقة النتيجة الرسمية النظيفة (أبيض نقي مع خط جانبي رفيع) */
    .ep-result-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-right: 3px solid var(--mohe-primary, #094239);
        border-radius: 10px;
        padding: 20px 24px;
        margin-bottom: 18px;
    }

    .ep-result-card.is-neutral {
        border-right-color: #64748b;
    }

    .ep-result-card.is-muted-stop {
        border-right-color: #881337;
    }

    .ep-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 4px 11px;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 500;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #e2e8f0;
        margin-bottom: 12px;
    }

    .ep-status-chip .ep-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--mohe-primary, #094239);
        flex-shrink: 0;
    }

    .ep-status-chip.is-neutral .ep-dot {
        background: #64748b;
    }

    .ep-status-chip.is-stop .ep-dot {
        background: #881337;
    }

    .ep-result-lead {
        font-size: 0.92rem;
        font-weight: 400;
        color: #1e293b;
        line-height: 1.75;
        margin: 0;
    }

    .ep-result-lead strong {
        font-weight: 500;
        color: #0f172a;
    }

    .ep-meta-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 12px;
        margin: 14px 0 18px;
        padding: 14px 16px;
        background: #fafbfc;
        border: 1px solid #edf1f5;
        border-radius: 8px;
    }

    .ep-meta-label {
        display: block;
        font-size: 0.76rem;
        color: #64748b;
        margin-bottom: 2px;
    }

    .ep-meta-value {
        font-size: 0.9rem;
        font-weight: 500;
        color: #0f172a;
    }

    /* شبكة المسارات الخمسة للطلب الجديد */
    .ep-service-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }

    .ep-service-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        text-align: right;
        width: 100%;
        cursor: pointer;
    }

    .ep-service-card:hover {
        border-color: var(--mohe-primary, #094239);
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
    }

    .ep-service-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #f8fafc;
        color: var(--mohe-primary, #094239);
        border: 1px solid #e2e8f0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
    }

    .ep-service-fee {
        font-size: 0.75rem;
        font-weight: 400;
        color: #64748b;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 3px 8px;
        border-radius: 5px;
    }

    .ep-service-name {
        font-size: 0.95rem;
        font-weight: 500;
        color: #0f172a;
        margin: 0 0 3px;
    }

    .ep-service-desc {
        font-size: 0.82rem;
        font-weight: 400;
        color: #64748b;
        line-height: 1.6;
        margin: 0;
    }

    .ep-service-foot {
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.82rem;
        font-weight: 500;
        color: var(--mohe-primary, #094239);
    }

    /* أزرار الترقية الهادئة */
    .ep-upgrade-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 12px;
    }

    .ep-upgrade-tile {
        background: #ffffff;
        border: 1px solid #d5dde6;
        border-radius: 8px;
        padding: 14px 16px;
        text-decoration: none !important;
        color: #0f172a;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        transition: all 0.15s ease;
    }

    .ep-upgrade-tile:hover {
        background: var(--mohe-primary, #094239);
        border-color: var(--mohe-primary, #094239);
        color: #ffffff !important;
    }

    .ep-upgrade-tile:hover .ep-upgrade-sub,
    .ep-upgrade-tile:hover .ep-upgrade-arrow {
        color: rgba(255, 255, 255, 0.82) !important;
    }

    .ep-upgrade-title {
        font-size: 0.9rem;
        font-weight: 500;
        margin-bottom: 2px;
    }

    .ep-upgrade-sub {
        font-size: 0.77rem;
        font-weight: 400;
        color: #64748b;
    }

    .ep-upgrade-arrow {
        color: #94a3b8;
        font-size: 0.86rem;
    }

    .ep-actions-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }

    .ep-permission-row {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 13px 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
    }
</style>
@endpush

@section('content')
<div class="ep-wrap" dir="rtl">

    @if($errors->any())
        <div class="ep-notice-line is-error">
            <i class="fa-regular fa-circle-xmark" style="color: #991b1b; font-size: 1rem;"></i>
            <div>
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- بطاقة الفحص الموحّدة --}}
    <div class="ep-surface">
        <div class="ep-top-header">
            <div>
                <h1 class="ep-title">
                    <i class="fa-regular fa-id-card" style="opacity: 0.85;"></i>
                    <span>بوابة الفحص والتوجيه للمعاملات الأكاديمية</span>
                </h1>
                <p class="ep-subtitle">
                    يُفحَص سجل المرشح في أرشيف مجلس التعليم العالي أولاً لتحديد المسار النظامي المسموح (طلب جديد، ترقية، أو نقل مرشح).
                </p>
            </div>
            <span class="ep-step-tag">المرحلة الأولى — التحقق المسبق</span>
        </div>

        <div class="ep-form-body">
            <form method="POST" action="{{ route('university.apply.check') }}" id="eligibilityScreeningForm">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="epNationality" class="ep-label">
                            الجنسية <span class="ep-req">*</span>
                        </label>
                        <select name="nationality_id" id="epNationality" class="form-select ep-input" required>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ (int) ($formInput['nationality_id'] ?? $syriaId) === (int) $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="ep-hint">اختر جنسية المرشح كما في الوثائق.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="epIdNumber" class="ep-label" id="epIdLabel">
                            الرقم الوطني (11 خانة) <span class="ep-req">*</span>
                        </label>
                        <input type="text"
                               name="id_number"
                               id="epIdNumber"
                               value="{{ $formInput['id_number'] ?? '' }}"
                               class="form-control ep-input"
                               dir="ltr"
                               autocomplete="off"
                               placeholder="01012345678"
                               required>
                        <div class="ep-hint" id="epIdHint">للجنسية السورية: 11 رقماً بالضبط دون فراغات.</div>
                    </div>

                    <div class="col-md-5">
                        <label for="epFullName" class="ep-label">
                            الاسم الثلاثي للمرشح <span class="ep-req">*</span>
                        </label>
                        <input type="text"
                               name="full_name"
                               id="epFullName"
                               value="{{ $formInput['full_name'] ?? '' }}"
                               class="form-control ep-input"
                               placeholder="الاسم الأول، اسم الأب، والكنية"
                               required>
                        <div class="ep-hint">يُطابَق تلقائياً مع السجل المؤرشف في حال وجوده مسبقاً.</div>
                    </div>
                </div>

                <div class="ep-form-footer">
                    <button type="submit" class="ep-btn-primary">
                        <i class="fa-solid fa-magnifying-glass" style="font-size: 0.82rem;"></i>
                        <span>فحص حالة المرشح وتحديد المسار</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- نتيجة التوجيه الذكي --}}
    @if(!empty($result) && !empty($result['valid']))
        @php
            $outcome = $result['outcome'];
        @endphp

        {{-- تنبيه هادئ عند اختلاف الاسم عن السجل المؤرشف --}}
        @if(!empty($result['name_warning']))
            <div class="ep-notice-line is-warn">
                <i class="fa-solid fa-circle-info" style="color: #b45309; font-size: 0.95rem;"></i>
                <span>{{ $result['name_warning'] }}</span>
            </div>
        @endif

        {{-- الحالة 1: مرشح جديد مؤهل (5 مسارات طلب جديد + سماح منفصل) --}}
        @if($outcome === \App\Services\CandidateEligibilityService::OUTCOME_NEW_ALLOWED)
            <div class="ep-result-card">
                <div class="ep-status-chip">
                    <span class="ep-dot"></span>
                    <span>مؤهل لتقديم طلب تعادل جديد</span>
                </div>
                <p class="ep-result-lead">
                    المرشح <strong>{{ $result['entered_name'] }}</strong>
                    — الهوية المعتمدة: <strong dir="ltr" style="font-family: monospace;">{{ $result['national_id'] }}</strong>.
                    @if(!empty($result['had_cancelled_record']))
                        تم إلغاء الطلب السابق ويمكن التقديم مجدداً.
                    @endif
                    اختر نوع المعاملة المطلوبة أدناه (تُثبّت بيانات الهوية تلقائياً في الخطوة الأولى).
                </p>
            </div>

            <div class="ep-service-grid">
                @foreach($result['allowed_services'] as $sCode => $svc)
                    <form method="POST" action="{{ route('university.apply.start_new', $sCode) }}" class="m-0 d-flex">
                        @csrf
                        <button type="submit" class="ep-service-card">
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <div class="ep-service-icon">
                                        <i class="fa-solid {{ $svc['icon'] }}"></i>
                                    </div>
                                    <span class="ep-service-fee">{{ number_format($svc['fee_syp']) }} ل.س</span>
                                </div>
                                <h6 class="ep-service-name">{{ $svc['label'] }}</h6>
                                <p class="ep-service-desc">{{ $svc['desc'] }}</p>
                            </div>
                            <div class="ep-service-foot">
                                <span>فتح استمارة الطلب الجديد</span>
                                <i class="fa-solid fa-arrow-left" style="font-size: 0.78rem;"></i>
                            </div>
                        </button>
                    </form>
                @endforeach
            </div>

            <div class="ep-permission-row">
                <div style="font-size: 0.85rem; color: #475569;">
                    <i class="fa-solid fa-chalkboard-user me-1" style="color: #64748b;"></i>
                    لأعضاء الهيئة التدريسية في الجامعات الحكومية السورية التسع: <strong>معاملة السماح بالتدريس</strong>
                </div>
                <form method="POST" action="{{ route('university.apply.start_new', 'permission_request') }}" class="m-0">
                    @csrf
                    <button type="submit" class="ep-btn-outline">
                        <span>تقديم معاملة سماح بالتدريس</span>
                        <i class="fa-solid fa-arrow-left" style="font-size: 0.76rem;"></i>
                    </button>
                </form>
            </div>

        {{-- الحالة 2: مرشح ماجستير مؤرشف لدى نفس الجامعة -> ترقية فقط (بدون نقل) --}}
        @elseif($outcome === \App\Services\CandidateEligibilityService::OUTCOME_UPGRADE_ALLOWED)
            @php
                $archApp = $result['archived_app'];
                $prevDec = $result['previous_decision'];
                $rejLabels = $result['rejected_upgrade_labels'] ?? [];
            @endphp
            <div class="ep-result-card">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="ep-status-chip mb-0">
                        <span class="ep-dot"></span>
                        <span>معاملة ترقية مرشح</span>
                    </div>
                    <span style="font-size: 0.79rem; color: #64748b;">تُسحب البيانات المؤرشفة تلقائياً عند فتح الاستمارة</span>
                </div>

                <div class="ep-meta-strip">
                    <div>
                        <span class="ep-meta-label">الاسم المؤرشف</span>
                        <span class="ep-meta-value">{{ $result['archived_name'] }}</span>
                    </div>
                    <div>
                        <span class="ep-meta-label">الدرجة المعتمدة حالياً</span>
                        <span class="ep-meta-value" style="color: var(--mohe-primary, #094239);">{{ $result['archived_label'] }}</span>
                    </div>
                    <div>
                        <span class="ep-meta-label">رقم القرار السابق</span>
                        <span class="ep-meta-value" dir="ltr" style="font-family: monospace;">
                            {{ $prevDec?->decision_no ?: ($archApp?->application_no ?: 'مؤرشف') }}
                        </span>
                        @if($prevDec?->decision_date)
                            <span style="font-size: 0.78rem; color: #64748b; margin-right: 4px;">({{ \Carbon\Carbon::parse($prevDec->decision_date)->format('Y/m/d') }})</span>
                        @endif
                    </div>
                </div>

                @if(!empty($rejLabels))
                    <div class="ep-notice-line is-warn mb-3" style="font-size: 0.83rem;">
                        <i class="fa-solid fa-circle-info" style="color: #64748b;"></i>
                        <span>تم استبعاد خيار (<strong>{{ implode('، ', $rejLabels) }}</strong>) لوجود قرار عدم موافقة سابق عليه، بينما يبقى المرشح معتمداً على درجته الحالية ({{ $result['archived_label'] }}).</span>
                    </div>
                @endif

                <div style="font-size: 0.85rem; font-weight: 500; color: #334155; margin-bottom: 10px;">
                    مسارات الترقية المسموحة لهذا المرشح:
                </div>

                <div class="ep-upgrade-grid">
                    @foreach($result['allowed_services'] as $targetCode => $targetInfo)
                        <a href="{{ route('university.upgrades.create', ['candidate' => $result['candidate_id'], 'targetServiceCode' => $targetCode]) }}"
                           class="ep-upgrade-tile">
                            <div>
                                <div class="ep-upgrade-title">
                                    <i class="fa-solid fa-arrow-up me-1" style="font-size: 0.75rem; opacity: 0.75;"></i>
                                    ترقية إلى: {{ $targetInfo['label'] }}
                                </div>
                                <div class="ep-upgrade-sub">الرسم النظامي: {{ number_format($targetInfo['fee_syp']) }} ل.س</div>
                            </div>
                            <i class="fa-solid fa-arrow-left ep-upgrade-arrow"></i>
                        </a>
                    @endforeach
                </div>
            </div>

        {{-- الحالة 3: مرشح لدى نفس الجامعة بدون ترقيات متاحة (دكتوراه مؤرشفة أو استنفد الترقيات المرفوضة) --}}
        @elseif($outcome === \App\Services\CandidateEligibilityService::OUTCOME_BLOCKED_PHD)
            @php
                $archApp = $result['archived_app'];
                $prevDec = $result['previous_decision'];
                $allRej = !empty($result['all_upgrades_rejected']);
                $rejLabels = $result['rejected_upgrade_labels'] ?? [];
            @endphp
            <div class="ep-result-card is-neutral">
                <div class="ep-status-chip is-neutral">
                    <span class="ep-dot"></span>
                    <span>{{ $allRej ? 'لا توجد مسارات ترقية متاحة' : 'حاصل مسبقاً على أعلى درجة تعادل' }}</span>
                </div>
                <p class="ep-result-lead">
                    @if($allRej)
                        المرشح <strong>{{ $result['archived_name'] }}</strong> معتمد حالياً لدى جامعتكم بدرجة
                        <strong>{{ $result['archived_label'] }}</strong>، ولا تتوفر له حالياً مسارات ترقية إضافية لوجود قرارات عدم موافقة سابقة على ({{ implode('، ', $rejLabels) }}).
                    @else
                        المرشح <strong>{{ $result['archived_name'] }}</strong> حاصل مسبقاً على قرار تعادل
                        <strong>{{ $result['archived_label'] }}</strong> لدى جامعتكم، ولا يحق له الترقية أو إعادة التقديم.
                    @endif
                </p>
                <div style="font-size: 0.82rem; color: #64748b; margin-top: 8px;">
                    المرجع المؤرشف: <span dir="ltr" style="font-family: monospace; color: #334155;">{{ $prevDec?->decision_no ?: ($archApp?->application_no ?: '—') }}</span>
                </div>
            </div>

        {{-- الحالة 4: مرشح مؤرشف لدى جامعة أخرى -> خيار نقل بنفس الحالة + خيار ترقية مع نقل تلقائي --}}
        @elseif($outcome === \App\Services\CandidateEligibilityService::OUTCOME_TRANSFER_REQUIRED)
            @php
                $archApp = $result['archived_app'];
                $prevDec = $result['previous_decision'];
                $canUpgradeMove = !empty($result['can_upgrade_with_transfer']);
                $rejLabels = $result['rejected_upgrade_labels'] ?? [];
                $otherUniName = $archApp?->workUniversity?->name ?? 'جامعة أخرى';
            @endphp
            <div class="ep-result-card">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="ep-status-chip mb-0">
                        <span class="ep-dot"></span>
                        <span>{{ $canUpgradeMove ? 'نقل مرشح أو ترقية مع نقل تلقائي' : 'نقل مرشح بنفس الحالة المعتمدة' }}</span>
                    </div>
                    <span style="font-size: 0.79rem; color: #64748b;">يُنقل السجل تلقائياً إلى جامعتكم عند الموافقة دون الحاجة لأوراق إضافية</span>
                </div>

                <div class="ep-meta-strip">
                    <div>
                        <span class="ep-meta-label">الاسم المؤرشف</span>
                        <span class="ep-meta-value">{{ $result['archived_name'] }}</span>
                    </div>
                    <div>
                        <span class="ep-meta-label">الجامعة المسجّل بها حالياً</span>
                        <span class="ep-meta-value">{{ $otherUniName }}</span>
                    </div>
                    <div>
                        <span class="ep-meta-label">الدرجة المعتمدة حالياً</span>
                        <span class="ep-meta-value" style="color: var(--mohe-primary, #094239);">{{ $result['archived_label'] }}</span>
                    </div>
                    <div>
                        <span class="ep-meta-label">رقم القرار السابق</span>
                        <span class="ep-meta-value" dir="ltr" style="font-family: monospace;">
                            {{ $prevDec?->decision_no ?: ($archApp?->application_no ?: 'مؤرشف') }}
                        </span>
                    </div>
                </div>

                @if(!empty($rejLabels))
                    <div class="ep-notice-line is-warn mb-3" style="font-size: 0.83rem;">
                        <i class="fa-solid fa-circle-info" style="color: #64748b;"></i>
                        <span>تم استبعاد خيار الترقية إلى (<strong>{{ implode('، ', $rejLabels) }}</strong>) لوجود قرار عدم موافقة سابق عليه، بينما يظل المرشح معتمداً على درجته الحالية ({{ $result['archived_label'] }}).</span>
                    </div>
                @endif

                {{-- الخيار 1: نقل المرشح بنفس حالته المعتمدة --}}
                <div class="p-3 rounded-2 border bg-white mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3" style="border-color: #e2e8f0 !important;">
                    <div>
                        <div style="font-size: 0.9rem; font-weight: 500; color: #0f172a; margin-bottom: 2px;">
                            <i class="fa-solid fa-right-left me-1" style="font-size: 0.8rem; color: #64748b;"></i>
                            الخيار الأول: نقل المرشح بنفس الحالة المعتمدة ({{ $result['archived_label'] }})
                        </div>
                        <div style="font-size: 0.8rem; color: #64748b;">
                            نقل سجل المرشح من ({{ $otherUniName }}) إلى جامعتكم على نفس درجته الحالية دون تغيير الدرجة.
                        </div>
                    </div>
                    <a href="{{ route('university.transfers.create', ['candidate' => $result['candidate_id']]) }}" class="ep-btn-outline">
                        <i class="fa-solid fa-right-left" style="font-size: 0.78rem;"></i>
                        <span>تقديم معاملة نقل بنفس الحالة</span>
                    </a>
                </div>

                {{-- الخيار 2: ترقية المرشح مع نقل تلقائي للجامعة الجديدة (لحملة الماجستير المؤهلين) --}}
                @if($canUpgradeMove)
                    <div class="pt-2">
                        <div style="font-size: 0.88rem; font-weight: 500; color: #0f172a; margin-bottom: 4px;">
                            <i class="fa-solid fa-arrow-up me-1" style="font-size: 0.78rem; color: var(--mohe-primary, #094239);"></i>
                            الخيار الثاني: ترقية المرشح ونقله تلقائياً إلى جامعتكم
                        </div>
                        <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 12px;">
                            عند الموافقة وصدور القرار يُنقل سجل المرشح تلقائياً إلى جامعتكم بالدرجة الجديدة؛ وفي حال عدم الموافقة يبقى المرشح على حالته المعتمدة ({{ $result['archived_label'] }}) لدى ({{ $otherUniName }}).
                        </div>

                        <div class="ep-upgrade-grid">
                            @foreach($result['allowed_services'] as $targetCode => $targetInfo)
                                <a href="{{ route('university.upgrades.create', ['candidate' => $result['candidate_id'], 'targetServiceCode' => $targetCode]) }}"
                                   class="ep-upgrade-tile">
                                    <div>
                                        <div class="ep-upgrade-title">
                                            <i class="fa-solid fa-arrow-up me-1" style="font-size: 0.75rem; opacity: 0.75;"></i>
                                            ترقية ونقل إلى: {{ $targetInfo['label'] }}
                                        </div>
                                        <div class="ep-upgrade-sub">الرسم النظامي: {{ number_format($targetInfo['fee_syp']) }} ل.س</div>
                                    </div>
                                    <i class="fa-solid fa-arrow-left ep-upgrade-arrow"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

        {{-- الحالة 5: طلب قيد الإجراء أو رفض عدم حضور 3 مقابلات غير ملغى --}}
        @elseif($outcome === \App\Services\CandidateEligibilityService::OUTCOME_ACTIVE_OR_ABSENCE)
            @php
                $blk = $result['blocking_app'];
                $isAbsenceReject = !empty($result['is_absence_reject']);
            @endphp
            <div class="ep-result-card is-muted-stop">
                <div class="ep-status-chip is-stop">
                    <span class="ep-dot"></span>
                    <span>{{ $isAbsenceReject ? 'طلب مرفوض بسبب التغيّب عن 3 مقابلات' : 'يوجد طلب قائم قيد الإجراء' }}</span>
                </div>

                <p class="ep-result-lead">
                    @if($isAbsenceReject)
                        للمرشح طلب سابق رقم (<strong dir="ltr" style="font-family: monospace;">{{ $blk->application_no ?? '#' . $blk->id }}</strong>) مرفوض بسبب عدم حضور 3 مقابلات.
                    @else
                        للمرشح طلب قائم حالياً رقم (<strong dir="ltr" style="font-family: monospace;">{{ $blk->application_no ?? '#' . $blk->id }}</strong>) من نوع (<strong>{{ $blk->request_type }}</strong>) وبحالة (<strong>{{ $blk->status }}</strong>) لدى (<strong>{{ $blk->workUniversity?->name ?? 'جامعة مسجلة' }}</strong>). لا يمكن فتح طلب جديد بالتوازي مع وجود طلب قائم.
                    @endif
                </p>

                @if(!empty($result['can_cancel_blocking']))
                    <div class="ep-actions-bar">
                        <a href="{{ route('university.applications.show', $blk->id) }}" class="ep-btn-outline">
                            <i class="fa-regular fa-eye"></i>
                            <span>استعراض الطلب القائم</span>
                        </a>
                        <form method="POST"
                              action="{{ route('university.applications.destroy', $blk->id) }}"
                              class="m-0"
                              onsubmit="return confirm('هل أنت متأكد من حذف الطلب القائم رقم ({{ $blk->application_no ?? '#' . $blk->id }}) نهائياً من النظام؟\nسيُتاح للمرشح التقديم مجدداً كأنه أول مرة ومن أي جامعة.');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="from_portal" value="1">
                            <button type="submit" class="ep-btn-subtle-danger">
                                <i class="fa-regular fa-trash-can"></i>
                                <span>حذف الطلب القائم وإعادة الفحص</span>
                            </button>
                        </form>
                    </div>
                @elseif(!empty($result['belongs_to_this_uni']))
                    <div class="ep-actions-bar" style="margin-bottom: 10px;">
                        <a href="{{ route('university.applications.show', $blk->id) }}" class="ep-btn-outline">
                            <i class="fa-regular fa-eye"></i>
                            <span>استعراض الطلب القائم</span>
                        </a>
                    </div>
                    <div style="font-size: 0.82rem; color: #64748b; margin-top: 6px;">
                        هذا الطلب مؤرشف رسمياً (<strong>{{ $blk->status }}</strong>) ولا يمكن حذفه من بوابة الجامعة بعد الأرشفة.
                    </div>
                @else
                    <div style="font-size: 0.82rem; color: #64748b; margin-top: 10px;">
                        الطلب القائم يتبع لجامعة أخرى؛ لا يمكن التقديم قبل حذفه أو البت فيه.
                    </div>
                @endif
            </div>

        {{-- الحالة 6: مرفوض نهائياً --}}
        @elseif($outcome === \App\Services\CandidateEligibilityService::OUTCOME_PERMANENT_REJECTION)
            @php $blk = $result['blocking_app']; @endphp
            <div class="ep-result-card is-muted-stop">
                <div class="ep-status-chip is-stop">
                    <span class="ep-dot"></span>
                    <span>رفض نهائي — مغلق</span>
                </div>
                <p class="ep-result-lead">
                    هذا المرشح مرفوض نهائياً بموجب قرار سابق من مجلس التعليم العالي ولا يحق له التقديم مجدداً من أي جامعة.
                </p>
                @if($blk)
                    <div style="font-size: 0.82rem; color: #64748b; margin-top: 8px;">
                        المرجع: <span dir="ltr" style="font-family: monospace; color: #334155;">{{ $blk->application_no ?? '#' . $blk->id }}</span>
                        @if($blk->rejection_reason)
                            &nbsp;—&nbsp; السبب: {{ $blk->rejection_reason }}
                        @endif
                    </div>
                @endif
            </div>
        @endif
    @endif

</div>

@push('scripts')
<script>
(function () {
    const SYRIA_ID = {{ (int) $syriaId }};
    const natSelect = document.getElementById('epNationality');
    const idInput = document.getElementById('epIdNumber');
    const idLabel = document.getElementById('epIdLabel');
    const idHint = document.getElementById('epIdHint');

    function syncIdentityFieldMode() {
        if (!natSelect || !idInput) return;
        const isSyrian = Number(natSelect.value) === SYRIA_ID;

        if (isSyrian) {
            idLabel.innerHTML = 'الرقم الوطني (11 خانة) <span class="ep-req">*</span>';
            idInput.placeholder = '01012345678';
            idInput.maxLength = 11;
            idInput.setAttribute('inputmode', 'numeric');
            idHint.textContent = 'للجنسية السورية: 11 رقماً بالضبط دون فراغات.';
        } else {
            idLabel.innerHTML = 'رقم جواز السفر <span class="ep-req">*</span>';
            idInput.placeholder = 'N01234567';
            idInput.maxLength = 20;
            idInput.setAttribute('inputmode', 'text');
            idHint.textContent = 'لغير السوريين: أحرف إنجليزية وأرقام (تُزال الفراغات والشرطات تلقائياً).';
        }
    }

    if (natSelect && idInput) {
        natSelect.addEventListener('change', syncIdentityFieldMode);
        idInput.addEventListener('input', function () {
            const isSyrian = Number(natSelect.value) === SYRIA_ID;
            let val = this.value.replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
            if (isSyrian) {
                val = val.replace(/[^0-9]/g, '').slice(0, 11);
            } else {
                val = val.replace(/[\s\-_]+/g, '').replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 20);
            }
            this.value = val;
        });
        syncIdentityFieldMode();
    }
})();
</script>
@endpush
@endsection

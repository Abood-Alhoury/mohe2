@extends('layouts.university')

@section('title', 'معاملة ترقية مرشح — ' . $targetInfo['label'])

@push('styles')
<style>
    .upg-wrap {
        max-width: 1080px;
        margin: 0 auto;
        font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;
    }
    .upg-hero {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-right: 3px solid var(--mohe-primary, #094239);
        border-radius: 10px;
        padding: 18px 22px;
        margin-bottom: 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .upg-card {
        background: #ffffff;
        border: 1px solid #dfe5ec;
        border-radius: 11px;
        margin-bottom: 18px;
        overflow: hidden;
    }
    .upg-card-head {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .upg-card-title {
        font-size: 0.98rem;
        font-weight: 600;
        color: var(--mohe-primary, #0f1b2d);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .upg-card-body {
        padding: 20px;
    }
    .upg-kv {
        background: #fafbfc;
        border: 1px solid #e6ecf2;
        border-radius: 8px;
        padding: 10px 14px;
        height: 100%;
    }
    .upg-kv-lbl {
        font-size: 0.78rem;
        color: #64748b;
        display: block;
        margin-bottom: 2px;
    }
    .upg-kv-val {
        font-size: 0.9rem;
        font-weight: 500;
        color: #0f172a;
    }
    .upg-label {
        font-size: 0.86rem;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
    }
</style>
@endpush

@section('content')
<div class="upg-wrap" dir="rtl">

    {{-- ترويسة معاملة الترقية --}}
    <div class="upg-hero">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="px-2 py-1 rounded border" style="background: #f8fafc; color: var(--mohe-primary, #094239); border-color: #d5dde6 !important; font-size: 0.78rem; font-weight: 500;">
                    <i class="fa-solid {{ !empty($isUpgradeWithTransfer) ? 'fa-right-left' : 'fa-arrow-up' }} me-1" style="font-size: 0.7rem;"></i>
                    {{ !empty($isUpgradeWithTransfer) ? 'معاملة ترقية مع نقل تلقائي' : 'معاملة ترقية مرشح' }}
                </span>
                <span class="px-2 py-1 rounded border" style="background: #ffffff; color: #475569; border-color: #e2e8f0 !important; font-size: 0.78rem; font-weight: 400;">
                    من: {{ $previousInfo['label'] }}{{ !empty($isUpgradeWithTransfer) && !empty($previousUniversityName) ? ' (' . $previousUniversityName . ')' : '' }} ← إلى: {{ $targetInfo['label'] }}
                </span>
            </div>
            <h4 class="mb-0" style="font-size: 1.15rem; font-weight: 500; color: var(--mohe-primary, #094239);">
                {{ !empty($isUpgradeWithTransfer) ? 'استمارة ترقية ونقل المرشح:' : 'استمارة ترقية المرشح:' }} {{ $candidate->full_name }}
            </h4>
            @if(!empty($isUpgradeWithTransfer))
                <div class="mt-1" style="font-size: 0.8rem; color: #64748b;">
                    عند الموافقة وصدور القرار الرسمي يُنقل سجل المرشح تلقائياً إلى جامعتكم بالدرجة الجديدة (دون الحاجة لإرفاق أي وثيقة نقل إضافية)؛ وفي حال عدم الموافقة يبقى المرشح على حالته المعتمدة لدى ({{ $previousUniversityName ?: 'جامعته السابقة' }}).
                </div>
            @endif
        </div>
        <a href="{{ route('university.apply.portal') }}" class="btn btn-outline-secondary btn-sm px-3 py-2" style="font-weight: 500;">
            <i class="fa-solid fa-arrow-right me-1"></i> العودة لبوابة الفحص
        </a>
    </div>

    @if($errors->any())
        <div class="p-3 bg-white border rounded-3 mb-3" style="border-right: 3px solid #881337 !important;">
            <div class="mb-1" style="font-size: 0.88rem; font-weight: 500; color: #881337;"><i class="fa-regular fa-circle-xmark me-1"></i> يرجى استكمال الملاحظات التالية:</div>
            <ul class="mb-0 small text-secondary">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('university.upgrades.store', ['candidate' => $candidate->id, 'targetServiceCode' => $targetServiceCode]) }}"
          enctype="multipart/form-data">
        @csrf

        {{-- 1. ملخص البيانات المسحوبة تلقائياً من الأرشيف (للقراءة + تحديث بيانات التواصل فقط) --}}
        <div class="upg-card">
            <div class="upg-card-head">
                <h6 class="upg-card-title">
                    <i class="fa-solid fa-box-archive" style="color: var(--heritage-gold);"></i>
                    <span>أولاً: البيانات المسحوبة تلقائياً من الأرشيف (معتمدة مسبقاً)</span>
                </h6>
                <span class="small text-muted">رقم القرار السابق: <strong dir="ltr">{{ $prevDecision?->decision_no ?: ($archivedApp->application_no ?: '—') }}</strong></span>
            </div>
            <div class="upg-card-body">
                <div class="row g-2.5 mb-3">
                    <div class="col-md-4">
                        <div class="upg-kv">
                            <span class="upg-kv-lbl">الاسم الكامل</span>
                            <span class="upg-kv-val">{{ $candidate->full_name }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upg-kv">
                            <span class="upg-kv-lbl">الرقم الوطني / الجواز</span>
                            <span class="upg-kv-val" dir="ltr" style="font-family: monospace;">{{ $candidate->national_id }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="upg-kv">
                            <span class="upg-kv-lbl">الدرجة الحالية المعتمدة</span>
                            <span class="upg-kv-val" style="color: var(--mohe-primary);">{{ $previousInfo['label'] }}</span>
                        </div>
                    </div>
                    @if($hsEd)
                        <div class="col-md-4">
                            <div class="upg-kv">
                                <span class="upg-kv-lbl">الشهادة الثانوية</span>
                                <span class="upg-kv-val">{{ $hsEd->faculty ?: 'ثانوية عامة' }} — {{ $hsEd->grant_date ? \Carbon\Carbon::parse($hsEd->grant_date)->format('Y') : '—' }}</span>
                            </div>
                        </div>
                    @endif
                    @if($baEd)
                        <div class="col-md-4">
                            <div class="upg-kv">
                                <span class="upg-kv-lbl">الإجازة الجامعية</span>
                                <span class="upg-kv-val">{{ $baEd->university?->name ?? $baEd->university_other ?? '—' }} ({{ $baEd->faculty ?: '—' }})</span>
                            </div>
                        </div>
                    @endif
                    @if($masterEd)
                        <div class="col-md-4">
                            <div class="upg-kv">
                                <span class="upg-kv-lbl">درجة الماجستير المؤرشفة</span>
                                <span class="upg-kv-val">{{ $masterEd->university?->name ?? $masterEd->university_other ?? '—' }} — {{ $masterEd->general_specialization ?: $masterEd->faculty ?: '—' }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- الحقول الثلاثة المسموح بتحديثها فقط --}}
                <div class="pt-3 border-top">
                    <div class="small text-muted mb-2">يمكن تحديث بيانات التواصل والوظيفة الحالية للمرشح عند الحاجة:</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="upg-label">رقم الجوال (10 خانات سورية) <span class="text-danger">*</span></label>
                            <input type="text" name="mobile" class="form-control" dir="ltr" maxlength="10"
                                   value="{{ old('mobile', $candidate->mobile) }}" placeholder="09XXXXXXXX" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">الوظيفة الحالية للمرشح</label>
                            <input type="text" name="job_title" class="form-control"
                                   value="{{ old('job_title', $candidate->job_title) }}" placeholder="الوظيفة الحالية">
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">عنوان الإقامة الحالي <span class="text-danger">*</span></label>
                            <input type="text" name="address" class="form-control"
                                   value="{{ old('address', $candidate->address) }}" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. بيانات كتاب طلب الترقية الجديد الصادر عن الجامعة --}}
        <div class="upg-card">
            <div class="upg-card-head">
                <h6 class="upg-card-title">
                    <i class="fa-solid fa-envelope-open-text" style="color: var(--heritage-gold);"></i>
                    <span>ثانياً: بيانات كتاب طلب الترقية الجديد والكلية</span>
                </h6>
            </div>
            <div class="upg-card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="upg-label">رقم كتاب طلب الترقية <span class="text-danger">*</span></label>
                        <input type="text" name="req_no" class="form-control" value="{{ old('req_no') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="upg-label">تاريخ كتاب الترقية <span class="text-danger">*</span></label>
                        <input type="date" name="req_date" class="form-control" value="{{ old('req_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="upg-label">الكلية المطلوب التدريس فيها <span class="text-danger">*</span></label>
                        <input type="text" name="work_faculty" class="form-control" value="{{ old('work_faculty', $archivedApp->work_faculty) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="upg-label">القسم (اختياري)</label>
                        <input type="text" name="work_department" class="form-control" value="{{ old('work_department', $archivedApp->work_department) }}">
                    </div>
                </div>
            </div>
        </div>

        @if($isMasterTheoreticalUpgrade)
            {{-- =====================================================================
                 المسار أ: ترقية ماجستير تطبيقي -> ماجستير نظري (داخلي أو خارجي)
                 ===================================================================== --}}
            <div class="upg-card">
                <div class="upg-card-head">
                    <h6 class="upg-card-title">
                        <i class="fa-solid fa-briefcase" style="color: var(--heritage-gold);"></i>
                        <span>ثالثاً: سجل فترات الخبرة التدريسية (سنتين فأكثر داخل سوريا)</span>
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-dark border px-2.5 py-1" id="upgExpTotalBadge">إجمالي الخبرة: 0 يوم (0.0 سنة)</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="upgAddExpRow()">
                            <i class="fa-solid fa-plus me-1"></i> إضافة فترة خبرة
                        </button>
                    </div>
                </div>
                <div class="upg-card-body">
                    <div id="upgExpContainer" class="d-flex flex-column gap-3">
                        @php $oldExps = old('experiences', [[]]); @endphp
                        @foreach($oldExps as $idx => $oExp)
                            <div class="upg-exp-row border rounded p-3 bg-light">
                                <div class="row g-2.5 align-items-end">
                                    <div class="col-md-3">
                                        <label class="upg-label small">الجامعة السورية <span class="text-danger">*</span></label>
                                        <select name="experiences[{{ $idx }}][university_id]" class="form-select form-select-sm" required>
                                            <option value="">-- اختر الجامعة --</option>
                                            @foreach($syrianAllUnis as $su)
                                                <option value="{{ $su->id }}" {{ (int) ($oExp['university_id'] ?? 0) === (int) $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="upg-label small">الكلية <span class="text-danger">*</span></label>
                                        <input type="text" name="experiences[{{ $idx }}][faculty]" class="form-control form-control-sm" value="{{ $oExp['faculty'] ?? '' }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="upg-label small">القسم <span class="text-danger">*</span></label>
                                        <input type="text" name="experiences[{{ $idx }}][department]" class="form-control form-control-sm" value="{{ $oExp['department'] ?? '' }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="upg-label small">من تاريخ <span class="text-danger">*</span></label>
                                        <input type="date" name="experiences[{{ $idx }}][start_date]" class="form-control form-control-sm upg-exp-start" value="{{ $oExp['start_date'] ?? '' }}" max="{{ date('Y-m-d') }}" oninput="upgRecalcExp()" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="upg-label small">إلى تاريخ <span class="text-danger">*</span></label>
                                        <input type="date" name="experiences[{{ $idx }}][end_date]" class="form-control form-control-sm upg-exp-end" value="{{ $oExp['end_date'] ?? '' }}" max="{{ date('Y-m-d') }}" oninput="upgRecalcExp()" required>
                                    </div>
                                    <div class="col-md-1 text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="upgRemoveExpRow(this)" title="حذف الفترة">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- مرفقات الترقية إلى ماجستير نظري --}}
            <div class="upg-card">
                <div class="upg-card-head">
                    <h6 class="upg-card-title">
                        <i class="fa-solid fa-paperclip" style="color: var(--heritage-gold);"></i>
                        <span>رابعاً: مرفقات الترقية المطلوبة</span>
                    </h6>
                </div>
                <div class="upg-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="upg-label">صور العقود التدريسية المصدقة (سنتان فأكثر) <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_contracts" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">كشوفات الرواتب أو التحويلات البنكية المصدقة <span class="badge bg-light text-secondary border">5MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_salary_slips" data-max-mb="5" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">وثائق وشهادات الخبرة التدريسية <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_exp_cert" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">إيصال تسديد رسم الترقية (10,000 ل.س جديدة) <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_payment" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">كتاب الجامعة بطلب الترقية <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_uni_request" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">مرفقات أخرى (اختياري) <span class="badge bg-light text-secondary border">2MB</span></label>
                            <input type="file" name="file_other_attachments" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- =====================================================================
                 المسار ب: ترقية ماجستير -> دكتوراه (داخلية أو خارجية)
                 ===================================================================== --}}
            <div class="upg-card">
                <div class="upg-card-head">
                    <h6 class="upg-card-title">
                        <i class="fa-solid fa-user-graduate" style="color: var(--heritage-gold);"></i>
                        <span>ثالثاً: بيانات شهادة الدكتوراه ({{ $isExternalPhd ? 'خارجية غير سورية' : 'سورية حكومية' }})</span>
                    </h6>
                </div>
                <div class="upg-card-body">
                    <div class="row g-3">
                        @if($isExternalPhd)
                            <div class="col-md-4">
                                <label class="upg-label">بلد الحصول على الدكتوراه <span class="text-danger">*</span></label>
                                <select name="phd_country_id" class="form-select" required>
                                    <option value="">-- اختر الدولة --</option>
                                    @foreach($foreignCountries as $fc)
                                        <option value="{{ $fc->id }}" {{ (int) old('phd_country_id') === (int) $fc->id ? 'selected' : '' }}>{{ $fc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="upg-label">الجامعة المانحة للدكتوراه <span class="text-danger">*</span></label>
                                <input type="text" name="phd_university_other" class="form-control" value="{{ old('phd_university_other') }}" required>
                            </div>
                        @else
                            <div class="col-md-4">
                                <label class="upg-label">الجامعة السورية الحكومية المانحة <span class="text-danger">*</span></label>
                                <select name="phd_university_id" class="form-select" required>
                                    <option value="">-- اختر الجامعة الحكومية --</option>
                                    @foreach($syrianPublicUnis as $pu)
                                        <option value="{{ $pu->id }}" {{ (int) old('phd_university_id') === (int) $pu->id ? 'selected' : '' }}>{{ $pu->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-4">
                            <label class="upg-label">الكلية <span class="text-danger">*</span></label>
                            <input type="text" name="phd_faculty" class="form-control" value="{{ old('phd_faculty') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">القسم <span class="text-danger">*</span></label>
                            <input type="text" name="phd_department" class="form-control" value="{{ old('phd_department') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">الاختصاص العام <span class="text-danger">*</span></label>
                            <input type="text" name="phd_general_specialization" class="form-control" value="{{ old('phd_general_specialization') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">الاختصاص الدقيق (اختياري)</label>
                            <input type="text" name="phd_specialization" class="form-control" value="{{ old('phd_specialization') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">التقدير <span class="text-danger">*</span></label>
                            <select name="phd_rank" class="form-select" required>
                                @foreach(['مرتبة الشرف', 'امتياز', 'جيد جداً', 'جيد', 'مقبول'] as $rk)
                                    <option value="{{ $rk }}" {{ old('phd_rank') === $rk ? 'selected' : '' }}>{{ $rk }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">تاريخ التسجيل بالدكتوراه <span class="text-danger">*</span></label>
                            <input type="date" name="phd_registration_date" class="form-control" value="{{ old('phd_registration_date') }}" max="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">تاريخ المناقشة <span class="text-danger">*</span></label>
                            <input type="date" name="phd_defense_date" class="form-control" value="{{ old('phd_defense_date') }}" max="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">تاريخ منح الدرجة <span class="text-danger">*</span></label>
                            <input type="date" name="phd_grant_date" class="form-control" value="{{ old('phd_grant_date') }}" max="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="upg-label">اسم الأستاذ المشرف <span class="text-danger">*</span></label>
                            <input type="text" name="phd_supervisor" class="form-control" value="{{ old('phd_supervisor') }}" required>
                        </div>
                        @if($isExternalPhd)
                            <div class="col-md-4">
                                <label class="upg-label">نظام الدراسة</label>
                                <select name="phd_study_system" class="form-select">
                                    <option value="">-- اختر --</option>
                                    @foreach(['انتظام وحضور', 'ساعات معتمدة', 'بحث وأطروحة فقط', 'فصلي / سنوي'] as $ss)
                                        <option value="{{ $ss }}" {{ old('phd_study_system') === $ss ? 'selected' : '' }}>{{ $ss }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="upg-label">لغة الدراسة</label>
                                <input type="text" name="phd_study_language" class="form-control" value="{{ old('phd_study_language') }}">
                            </div>
                        @endif
                        <div class="col-12">
                            <label class="upg-label">عنوان أطروحة الدكتوراه بالتفصيل <span class="text-danger">*</span></label>
                            <textarea name="phd_thesis_title" class="form-control" rows="2" required>{{ old('phd_thesis_title') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            @if($isExternalPhd)
                {{-- خطوة الإقامة للدكتوراه الخارجية فقط --}}
                <div class="upg-card">
                    <div class="upg-card-head">
                        <h6 class="upg-card-title">
                            <i class="fa-solid fa-passport" style="color: var(--heritage-gold);"></i>
                            <span>رابعاً: سجل الإقامة في بلد الدراسة (للدكتوراه الخارجية)</span>
                        </h6>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" name="is_residence_exempt" id="upgResExempt" value="1" {{ old('is_residence_exempt') ? 'checked' : '' }} onchange="upgToggleResidence()">
                            <label class="form-check-label small" for="upgResExempt">تخصص نظري معفى من شرط الإقامة</label>
                        </div>
                    </div>
                    <div class="upg-card-body" id="upgResBody">
                        <div class="d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="upgAddResRow()">
                                <i class="fa-solid fa-plus me-1"></i> إضافة فترة إقامة
                            </button>
                        </div>
                        <div id="upgResContainer" class="d-flex flex-column gap-2">
                            <div class="upg-res-row border rounded p-2.5 bg-light">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-3">
                                        <label class="upg-label small">تاريخ الدخول <span class="text-danger">*</span></label>
                                        <input type="date" name="residences[0][entry_date]" class="form-control form-control-sm upg-res-req" max="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="upg-label small">تاريخ الخروج <span class="text-danger">*</span></label>
                                        <input type="date" name="residences[0][exit_date]" class="form-control form-control-sm upg-res-req" max="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="upg-label small">منفذ الدخول / المطار</label>
                                        <input type="text" name="residences[0][entry_airport]" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="upg-label small">رقم الصفحة بالجواز</label>
                                        <input type="text" name="residences[0][page_number]" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-1 text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="upgRemoveResRow(this)">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- مرفقات الترقية إلى دكتوراه --}}
            <div class="upg-card">
                <div class="upg-card-head">
                    <h6 class="upg-card-title">
                        <i class="fa-solid fa-paperclip" style="color: var(--heritage-gold);"></i>
                        <span>{{ $isExternalPhd ? 'خامساً' : 'رابعاً' }}: مرفقات الدكتوراه المطلوبة للترقية</span>
                    </h6>
                </div>
                <div class="upg-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="upg-label">صورة شهادة الدكتوراه <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_cert" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">قرارات مجلس الجامعة (التسجيل والمناقشة والمنح) <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_council_decisions" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">ملخص أطروحة الدكتوراه (PDF) <span class="badge bg-light text-secondary border">5MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_thesis_summary" data-max-mb="5" class="form-control" accept=".pdf" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">أطروحة الدكتوراه كاملة (PDF) <span class="badge bg-light text-secondary border">10MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_full_thesis" data-max-mb="10" class="form-control" accept=".pdf" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة) <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_fees_receipt" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">كتاب الجامعة بطلب الترقية <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_uni_request" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        @if($isExternalPhd)
                            <div class="col-md-6 upg-res-file-wrap">
                                <label class="upg-label">جواز السفر مع صفحات الأختام <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                                <input type="file" name="file_passport" data-max-mb="2" class="form-control upg-res-req" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                            <div class="col-md-6 upg-res-file-wrap">
                                <label class="upg-label">بيان حركة من الهجرة والجوازات <span class="badge bg-light text-secondary border">2MB</span> <span class="text-danger">*</span></label>
                                <input type="file" name="file_immigration_movement" data-max-mb="2" class="form-control upg-res-req" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                        @endif
                        <div class="col-md-6">
                            <label class="upg-label">كشف علامات الدكتوراه (اختياري) <span class="badge bg-light text-secondary border">2MB</span></label>
                            <input type="file" name="file_phd_transcript" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <div class="col-md-6">
                            <label class="upg-label">مرفقات أخرى (اختياري) <span class="badge bg-light text-secondary border">2MB</span></label>
                            <input type="file" name="file_other_attachments" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- شريط الإرسال النهائي --}}
        <div class="mohe-wiz-nav-bar p-3 bg-white border rounded-3 mb-4 mt-0">
            <a href="{{ route('university.apply.portal') }}" class="btn mohe-wiz-btn mohe-wiz-btn-secondary">إلغاء</a>
            <button type="submit" class="btn mohe-wiz-btn mohe-wiz-btn-submit">
                <span>إرسال الطلب</span>
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </div>
    </form>

</div>

@push('scripts')
<script>
    let upgExpIdx = 10;
    let upgResIdx = 1;
    const SYRIAN_UNIS_OPTIONS = `@foreach($syrianAllUnis as $su)<option value="{{ $su->id }}">{{ e($su->name) }}</option>@endforeach`;

    function upgRecalcExp() {
        let totalDays = 0;
        document.querySelectorAll('.upg-exp-row').forEach(row => {
            const s = row.querySelector('.upg-exp-start')?.value;
            const e = row.querySelector('.upg-exp-end')?.value;
            if (s && e) {
                const diff = Math.round((new Date(e) - new Date(s)) / (1000 * 60 * 60 * 24));
                if (diff > 0) totalDays += diff;
            }
        });
        const badge = document.getElementById('upgExpTotalBadge');
        if (badge) {
            const yrs = (totalDays / 365).toFixed(1);
            badge.textContent = `إجمالي الخبرة: ${totalDays} يوم (${yrs} سنة)`;
            badge.className = totalDays >= 730
                ? 'badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1'
                : 'badge bg-light text-dark border px-2.5 py-1';
        }
    }

    function upgAddExpRow() {
        const wrap = document.getElementById('upgExpContainer');
        if (!wrap) return;
        const idx = ++upgExpIdx;
        const div = document.createElement('div');
        div.className = 'upg-exp-row border rounded p-3 bg-light';
        div.innerHTML = `
            <div class="row g-2.5 align-items-end">
                <div class="col-md-3">
                    <label class="upg-label small">الجامعة السورية <span class="text-danger">*</span></label>
                    <select name="experiences[${idx}][university_id]" class="form-select form-select-sm" required>
                        <option value="">-- اختر الجامعة --</option>${SYRIAN_UNIS_OPTIONS}
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="upg-label small">الكلية <span class="text-danger">*</span></label>
                    <input type="text" name="experiences[${idx}][faculty]" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="upg-label small">القسم <span class="text-danger">*</span></label>
                    <input type="text" name="experiences[${idx}][department]" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="upg-label small">من تاريخ <span class="text-danger">*</span></label>
                    <input type="date" name="experiences[${idx}][start_date]" class="form-control form-control-sm upg-exp-start" max="{{ date('Y-m-d') }}" oninput="upgRecalcExp()" required>
                </div>
                <div class="col-md-2">
                    <label class="upg-label small">إلى تاريخ <span class="text-danger">*</span></label>
                    <input type="date" name="experiences[${idx}][end_date]" class="form-control form-control-sm upg-exp-end" max="{{ date('Y-m-d') }}" oninput="upgRecalcExp()" required>
                </div>
                <div class="col-md-1 text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="upgRemoveExpRow(this)"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            </div>`;
        wrap.appendChild(div);
    }

    function upgRemoveExpRow(btn) {
        const rows = document.querySelectorAll('.upg-exp-row');
        if (rows.length <= 1) return;
        btn.closest('.upg-exp-row')?.remove();
        upgRecalcExp();
    }

    function upgToggleResidence() {
        const exempt = Boolean(document.getElementById('upgResExempt')?.checked);
        const body = document.getElementById('upgResBody');
        if (body) body.style.display = exempt ? 'none' : '';
        document.querySelectorAll('.upg-res-file-wrap').forEach(el => { el.style.display = exempt ? 'none' : ''; });
        document.querySelectorAll('.upg-res-req').forEach(inp => { inp.required = !exempt; });
    }

    function upgAddResRow() {
        const wrap = document.getElementById('upgResContainer');
        if (!wrap) return;
        const idx = ++upgResIdx;
        const div = document.createElement('div');
        div.className = 'upg-res-row border rounded p-2.5 bg-light';
        div.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="upg-label small">تاريخ الدخول <span class="text-danger">*</span></label>
                    <input type="date" name="residences[${idx}][entry_date]" class="form-control form-control-sm upg-res-req" max="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="upg-label small">تاريخ الخروج <span class="text-danger">*</span></label>
                    <input type="date" name="residences[${idx}][exit_date]" class="form-control form-control-sm upg-res-req" max="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="upg-label small">منفذ الدخول / المطار</label>
                    <input type="text" name="residences[${idx}][entry_airport]" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="upg-label small">رقم الصفحة بالجواز</label>
                    <input type="text" name="residences[${idx}][page_number]" class="form-control form-control-sm">
                </div>
                <div class="col-md-1 text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="upgRemoveResRow(this)"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            </div>`;
        wrap.appendChild(div);
    }

    function upgRemoveResRow(btn) {
        const rows = document.querySelectorAll('.upg-res-row');
        if (rows.length <= 1) return;
        btn.closest('.upg-res-row')?.remove();
    }

    document.addEventListener('DOMContentLoaded', function () {
        upgRecalcExp();
        upgToggleResidence();
    });
</script>
@endpush
@endsection

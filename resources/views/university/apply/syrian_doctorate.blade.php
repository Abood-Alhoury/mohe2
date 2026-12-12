@extends(!empty($isAdminEdit) ? 'layouts.admin' : 'layouts.university')

@section('title', 'تقديم طلب تعادل دكتوراه سورية')

@section('content')
@php
    $candidate = $draft ? $draft->candidate : null;
    $hsEd = $draft ? $draft->educations->first(function($e) { return $e->education_level_id == 4; }) : null;
    $baEd = $draft ? $draft->educations->first(function($e) { return $e->education_level_id == 1; }) : null;
    $maEd = $draft ? $draft->educations->first(function($e) { return $e->education_level_id == 2; }) : null;
    $phdEd = $draft ? $draft->educations->first(function($e) { return $e->education_level_id == 3; }) : null;

    $existingFiles = [];
    if ($draft) {
        // خريطة الربط المعيارية الموحدة بين جدول lookup_attachment_types وحقول الواجهة
        $typeToKeyMap = [
            \App\Models\LookupAttachmentType::ID_OR_PASSPORT           => 'file_national_id',
            \App\Models\LookupAttachmentType::HIGH_SCHOOL_CERT         => 'file_hs_cert',
            \App\Models\LookupAttachmentType::BACHELOR_CERT            => 'file_ba_cert',
            \App\Models\LookupAttachmentType::MASTER_CERT              => 'file_ma_cert',
            \App\Models\LookupAttachmentType::MASTER_EQUIVALENCE       => 'ma_decision_file',
            \App\Models\LookupAttachmentType::PHD_CERT                 => 'file_phd_cert',
            \App\Models\LookupAttachmentType::PHD_COUNCIL_DECISIONS    => 'file_phd_council_decisions',
            \App\Models\LookupAttachmentType::PHD_THESIS_SUMMARY       => 'file_thesis_summary',
            \App\Models\LookupAttachmentType::PHD_FULL_THESIS          => 'file_phd_full_thesis',
            \App\Models\LookupAttachmentType::PHD_TRANSCRIPT           => 'file_phd_transcript',
            \App\Models\LookupAttachmentType::PHD_FEE_RECEIPT          => 'file_fees_receipt',
            \App\Models\LookupAttachmentType::CANDIDATE_CV             => 'file_cv',
            \App\Models\LookupAttachmentType::UNIVERSITY_REQUEST       => 'file_uni_request',
            \App\Models\LookupAttachmentType::ICDL_CERT                => 'file_icdl',
            \App\Models\LookupAttachmentType::ENGLISH_CERT             => 'file_english_test',
            \App\Models\LookupAttachmentType::NATIONAL_LIBRARY_RECEIPT => 'file_library_receipt',
            \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS        => 'file_other_attachments',
        ];

        foreach ($draft->educations as $ed) {
            foreach ($ed->attachments as $att) {
                $tId = (int) ($att->attachment_type_id ?? 0);
                $path = $att->file_path;
                if (!$path) continue;

                $existingFiles[$tId] = $path;

                if (isset($typeToKeyMap[$tId])) {
                    $existingFiles[$typeToKeyMap[$tId]] = $path;
                }

                if ($tId === \App\Models\LookupAttachmentType::MASTER_EQUIVALENCE) {
                    $existingFiles['file_ma_decision'] = $path;
                }
                if ($tId === \App\Models\LookupAttachmentType::ID_OR_PASSPORT) {
                    $existingFiles['national_id'] = $path;
                }
            }
        }
    }

    $hasMaEquivalence = old(
        'has_ma_equivalence',
        ($maEd && ($maEd->notes || !empty($existingFiles['ma_decision_file'] ?? $existingFiles['file_ma_decision'] ?? null))) ? '1' : '0'
    ) == '1';

    $isAwaitingDocs = empty($isAdminEdit) && $draft && (
        $draft->status_id == 3 || 
        in_array($draft->status, ['بانتظار الوثائق', 'بانتظار استكمال الوثائق', 'بانتظار تصحيح الوثائق', 'بانتظار الوثائق الناقصة'])
    );
    $canSaveDraft = empty($isAdminEdit) && (!$draft || ($draft->status_id == 1 || $draft->status === 'مسودة'));
@endphp

<style>
    .text-danger, span.text-danger {
        color: #dc3545 !important;
        font-weight: bold;
    }
</style>

@if(!empty($isAdminEdit))
    @include('university.apply.partials._admin_edit_banner', ['wizardTitle' => 'دكتوراه سورية'])
@else
<!-- PAGE TITLE & BREADCRUMB -->
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('university.dashboard') }}">لوحة التحكم</a></li>
                <li class="breadcrumb-item"><a href="{{ route('university.apply.options') }}">نوع المعاملة</a></li>
                <li class="breadcrumb-item active text-muted" aria-current="page">دكتوراه سورية</li>
            </ol>
        </nav>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h3 class="headline-md text-prestigious mb-1" style="font-size: 1.5rem;">
                    <i class="fa-solid fa-user-graduate me-2" style="color: var(--heritage-gold);"></i> معاملة تعادل درجة دكتوراه سورية
                </h3>
                <p class="body-md text-muted mb-0">الرجاء إدخال البيانات المطلوبة بدقة والتنقل بين الخطوات لرفع المستندات وإرسال الطلب لمجلس التعليم العالي.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($canSaveDraft)
                <button type="button" class="btn btn-outline-warning px-3 py-2 fw-bold shadow-2xs d-inline-flex align-items-center gap-1.5" onclick="triggerSaveDraft()" title="حفظ البيانات المدخلة كمسودة للعودة إليها لاحقاً برقم الطلب">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>حفظ كمسودة ومتابعة لاحقاً</span>
                </button>
                @endif
                @if($draft)
                    @if($isAwaitingDocs)
                        <span class="badge bg-warning text-dark px-3 py-2 border border-warning fs-7 fw-bold">
                            <i class="fa-solid fa-file-circle-exclamation me-1"></i> بانتظار استكمال الوثائق: #{{ $draft->application_no }}
                        </span>
                    @else
                        <span class="badge px-3 py-2 border fs-7 fw-bold" style="background-color: #FAF6EE; color: #8A651E; border-color: #D9C394 !important;">
                            <i class="fa-solid fa-file-pen me-1"></i> تعديل مسودة طلب: #{{ $draft->application_no }}
                        </span>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endif

<!-- WIZARD MAIN CONTAINER -->
<div class="card border-0 shadow-sm" style="border-radius: 8px; border-top: 3px solid var(--heritage-gold) !important; border: 1px solid var(--outline-variant) !important; background-color: #ffffff;">
    <div class="card-body p-4 p-md-5">

        @if($isAwaitingDocs)
            <div class="alert alert-warning border-warning shadow-sm d-flex align-items-center gap-3 mb-4 p-3 rounded" style="background-color: #fff8e1; border-right: 4px solid #f59e0b !important;">
                <i class="fa-solid fa-file-circle-exclamation fs-3 text-warning"></i>
                <div>
                    <div class="fw-bold fs-6 text-dark">معاملة معادة لاستكمال وتصحيح الوثائق (طلب رقم: #{{ $draft->application_no }})</div>
                    <div class="small text-muted">حالة المعاملة الحالية هي "بانتظار الوثائق". يرجى استكمال المرفقات والبيانات المطلوبة ثم الضغط على زر الإرسال. لا يمكن حفظ هذا الطلب كمسودة لأنه مسجل ومقدم رسمياً.</div>
                </div>
            </div>
        @endif
        
        @if ($errors->any())
            <div class="alert alert-danger mb-4 shadow-sm border-0 rounded" style="border-right: 4px solid #ba1a1a !important;">
                <h6 class="fw-bold mb-2 text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> يرجى تصحيح الملاحظات التالية لإرسال الطلب:</h6>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li class="fs-7">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- WIZARD PROGRESS STEPPERS (7 STEPS TOTAL) -->
        <div class="wizard-steps-container mb-5">
            <div class="wizard-steps">
                <div class="wizard-step active" data-step="1" id="step-node-1">
                    <div class="wizard-icon"><i class="fa-solid fa-user"></i></div>
                    <div class="wizard-label">1. المعلومات الشخصية</div>
                </div>
                <div class="wizard-step" data-step="2" id="step-node-2">
                    <div class="wizard-icon"><i class="fa-solid fa-school"></i></div>
                    <div class="wizard-label">2. الشهادة الثانوية</div>
                </div>
                <div class="wizard-step" data-step="3" id="step-node-3">
                    <div class="wizard-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <div class="wizard-label">3. الإجازة الجامعية</div>
                </div>
                <div class="wizard-step" data-step="4" id="step-node-4">
                    <div class="wizard-icon"><i class="fa-solid fa-building-columns"></i></div>
                    <div class="wizard-label">4. درجة الماجستير</div>
                </div>
                <div class="wizard-step" data-step="5" id="step-node-5">
                    <div class="wizard-icon"><i class="fa-solid fa-award"></i></div>
                    <div class="wizard-label">5. الدكتوراه السورية</div>
                </div>
                <div class="wizard-step" data-step="6" id="step-node-6">
                    <div class="wizard-icon"><i class="fa-solid fa-paperclip"></i></div>
                    <div class="wizard-label">6. المرفقات المطلوبة</div>
                </div>
                <div class="wizard-step" data-step="7" id="step-node-7">
                    <div class="wizard-icon"><i class="fa-solid fa-print"></i></div>
                    <div class="wizard-label">7. المراجعة والإرسال</div>
                </div>
            </div>
        </div>

        <!-- Form Tag -->
        <form action="{{ !empty($isAdminEdit) ? $adminSubmitRoute : route('university.apply.syrian_doctorate.submit') }}" method="POST" enctype="multipart/form-data" id="wizard-form" novalidate>
            @csrf
            <input type="hidden" name="draft_id" value="{{ optional($draft)->id }}">
            <input type="hidden" name="action" id="form-action-input" value="submit_final">
            <input type="hidden" name="is_draft" id="form-is-draft-input" value="0">

            <!-- ================= STEP 1: PERSONAL INFO & UNIVERSITY REQUEST ================= -->
            <div class="form-section active" id="step-1">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-user fs-5" style="color: var(--heritage-gold);"></i> الخطوة 1: المعلومات الشخصية وبيانات كتاب طلب التقييم الصادر عن الجامعة
                </h5>
                
                <input type="hidden" name="equivalence_frequency" value="تعادل للمرة الأولى">
                <input type="hidden" name="has_previous_degree" value="0">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">اسم المرشح <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" id="input-fullName" class="form-control academic-input" placeholder="الاسم والنسبة" value="{{ old('full_name', optional(optional($draft)->candidate)->full_name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">اسم الأب <span class="text-danger">*</span></label>
                        <input type="text" name="father_name" id="input-fatherName" class="form-control academic-input" placeholder="اسم الأب" value="{{ old('father_name', optional(optional($draft)->candidate)->father_name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">اسم الأم <span class="text-danger">*</span></label>
                        <input type="text" name="mother_name" id="input-motherName" class="form-control academic-input" placeholder="اسم الأم" value="{{ old('mother_name', optional(optional($draft)->candidate)->mother_name) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الجنسية <span class="text-danger">*</span></label>
                        <select name="nationality_id" id="input-nationality" class="form-select academic-input" onchange="updateSyrianStatus(this)" required>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ old('nationality_id', optional(optional($draft)->candidate)->nationality_id ?? $syriaId) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="is_syrian" id="input-isSyrian" value="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الرقم الوطني أو رقم جواز السفر <span class="text-danger">*</span></label>
                        @php
                            $draftNatId = optional(optional($draft)->candidate)->national_id;
                            if ($draftNatId && str_starts_with($draftNatId, 'TMP-')) {
                                $draftNatId = '';
                            }
                        @endphp
                        <input type="text" name="national_id" id="input-nationalId" class="form-control academic-input" placeholder="الرقم الوطني (11 رقماً) أو رقم جواز السفر" maxlength="20" minlength="5" pattern="[A-Za-z0-9\-]{5,20}" oninput="this.value = this.value.replace(/[^A-Za-z0-9\-]/g, ''); this.setCustomValidity('');" value="{{ old('national_id', $draftNatId) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">تاريخ الميلاد <span class="text-danger">*</span></label>
                        <input type="date" name="dob" id="input-dob" class="form-control academic-input" value="{{ old('dob', optional(optional($draft)->candidate)->dob) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الوظيفة الحالية للمرشح <span class="text-danger">*</span></label>
                        <input type="text" name="job_title" id="input-jobTitle" class="form-control academic-input" placeholder="مثال: دكتور، باحث، أستاذ محاضر" value="{{ old('job_title', optional(optional($draft)->candidate)->job_title) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الجنس <span class="text-danger">*</span></label>
                        <select name="gender" id="input-gender" class="form-select academic-input" required>
                            <option value="ذكر" {{ old('gender', optional(optional($draft)->candidate)->gender) == 'ذكر' ? 'selected' : '' }}>ذكر</option>
                            <option value="أنثى" {{ old('gender', optional(optional($draft)->candidate)->gender) == 'أنثى' ? 'selected' : '' }}>أنثى</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">البريد الإلكتروني <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="input-email" class="form-control academic-input" placeholder="name@example.com" value="{{ old('email', optional(optional($draft)->candidate)->email ?: (empty($isAdminEdit) ? (Auth::user()?->university?->email ?? Auth::user()?->email) : '')) }}" oninput="this.setCustomValidity('')" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">الهاتف المحمول <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" id="input-mobile" class="form-control academic-input" placeholder="09xxxxxxxx" maxlength="10" pattern="[0-9]{10}" value="{{ old('mobile', optional(optional($draft)->candidate)->mobile) }}" oninput="this.setCustomValidity(''); this.value = this.value.replace(/[^0-9]/g, '')" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">الهاتف الأرضي</label>
                        <input type="text" name="phone" id="input-phone" class="form-control academic-input" placeholder="011xxxxxxx" maxlength="10" pattern="[0-9]{10}" value="{{ old('phone', optional(optional($draft)->candidate)->phone) }}" oninput="this.setCustomValidity(''); this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>

                    <div class="col-12">
                        <label class="form-label label-sm fw-bold">عنوان الإقامة الحالي بالتفصيل <span class="text-danger">*</span></label>
                        <textarea name="address" id="input-address" class="form-control academic-input" rows="2" placeholder="المحافظة - المدينة - الشارع - البناء" required>{{ old('address', optional(optional($draft)->candidate)->address) }}</textarea>
                    </div>

                    <!-- UNIVERSITY EVALUATION REQUEST LETTER DETAILS -->
                    <div class="col-12 mt-4">
                        <div class="card p-3.5 shadow-sm border-0" style="background-color: var(--surface-container-low); border-right: 4px solid var(--heritage-gold) !important; border-radius: 4px;">
                            <h6 class="fw-bold mb-3" style="color: var(--primary-container);">
                                <i class="fa-solid fa-file-signature me-1.5" style="color: var(--heritage-gold);"></i> بيانات كتاب طلب التقييم الصادر عن الجامعة
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label label-sm fw-bold">رقم كتاب طلب التقييم الصادر عن الجامعة <span class="text-danger">*</span></label>
                                    <input type="text" name="req_no" id="input-reqNo" class="form-control academic-input" placeholder="مثال: 123/ص" value="{{ old('req_no', optional($draft)->new_uni_request_no) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label label-sm fw-bold">تاريخ كتاب طلب التقييم <span class="text-danger">*</span></label>
                                    <input type="date" name="req_date" id="input-reqDate" class="form-control academic-input" value="{{ old('req_date', optional($draft)->new_uni_request_date) }}" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= STEP 2: HIGH SCHOOL INFO ================= -->
            <div class="form-section" id="step-2" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-graduation-cap fs-5" style="color: var(--heritage-gold);"></i> الخطوة 2: معلومات البكالوريا (الشهادة الثانوية)
                </h5>
                
                @php
                    $standardHsTypes = ['علمي', 'أدبي', 'شرعي', 'صناعي', 'تجاري'];
                    $savedHsTypeRaw = old('hs_type', optional($hsEd)->section_name);
                    $isHsOther = ($savedHsTypeRaw === 'other') || (!empty($savedHsTypeRaw) && !in_array($savedHsTypeRaw, $standardHsTypes));
                    $savedHsTypeOther = old('hs_type_other', (!empty($savedHsTypeRaw) && !in_array($savedHsTypeRaw, array_merge($standardHsTypes, ['other']))) ? $savedHsTypeRaw : '');
                @endphp

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الدولة المانحة للبكالوريا <span class="text-danger">*</span></label>
                        <select name="hs_country_id" id="input-hsCountry" class="form-select academic-input" required>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ old('hs_country_id', optional($hsEd)->country_id ?? $syriaId) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">نوع الشهادة <span class="text-danger">*</span></label>
                        <select name="hs_type" id="input-hsType" class="form-select academic-input" onchange="toggleHsTypeOther()" required>
                            @foreach($standardHsTypes as $hst)
                                <option value="{{ $hst }}" {{ (!$isHsOther && $savedHsTypeRaw == $hst) ? 'selected' : '' }}>{{ $hst }}</option>
                            @endforeach
                            <option value="other" {{ $isHsOther ? 'selected' : '' }}>أخرى (تحديد نوع الشهادة يدوياً)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">عام البكالوريا <span class="text-danger">*</span></label>
                        <input type="number" name="hs_grant_date" id="input-hsDate" class="form-control academic-input" min="1950" max="{{ date('Y') }}" placeholder="مثال: 2010" value="{{ old('hs_grant_date', optional($hsEd)->grant_date ? (strlen($hsEd->grant_date) > 4 ? substr($hsEd->grant_date, 0, 4) : $hsEd->grant_date) : '') }}" required>
                    </div>
                    <div class="col-md-12" id="hs_type_other_div" style="display: {{ $isHsOther ? 'block' : 'none' }};">
                        <label class="form-label label-sm fw-bold">تحديد نوع شهادة البكالوريا <span class="text-danger">*</span></label>
                        <input type="text" name="hs_type_other" id="input-hsTypeOther" class="form-control academic-input" placeholder="مثال: بكالوريا دولية / فرع فنون / مهني / شهادة معادلة أخرى..." value="{{ $savedHsTypeOther }}" {{ $isHsOther ? 'required' : '' }}>
                    </div>
                </div>
            </div>

            <!-- ================= STEP 3: BACHELOR'S DEGREE ================= -->
            <div class="form-section" id="step-3" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-building-columns fs-5" style="color: var(--heritage-gold);"></i> الخطوة 3: معلومات الإجازة الجامعية الأولى
                </h5>
                
                @php
                    $savedBaCountryId = old('ba_country_id', optional($baEd)->country_id ?? $syriaId);
                    $savedBaUniId = old('ba_university_id', optional($baEd)->university_id);
                    $savedBaUniOther = old('ba_university_text', optional($baEd)->university_other ?: (optional(optional($baEd)->university)->name ?? (optional($baEd)->university_name ?? '')));
                    $isBaOtherSelected = ($savedBaUniId === 'other') || ($savedBaCountryId == $syriaId && empty($savedBaUniId) && !empty($savedBaUniOther));
                    if ($isBaOtherSelected) {
                        $savedBaUniId = 'other';
                    }
                @endphp

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">1. الدولة المانحة للإجازة الجامعية <span class="text-danger">*</span></label>
                        <select name="ba_country_id" id="input-baCountry" class="form-select academic-input" onchange="updateBaUniversityInputs()" required>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ $savedBaCountryId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6" id="ba-uni-select-container">
                        <label class="form-label label-sm fw-bold">2. الجامعة المانحة للإجازة (سوريا) <span class="text-danger">*</span></label>
                        <select name="ba_university_id" id="input-baUniId" class="form-select academic-input" onchange="updateBaUniversityInputs()">
                            @include('university.apply.partials._syrian_university_optgroups', [
                                'selectedId' => $savedBaUniId,
                                'isOther' => $isBaOtherSelected,
                                'publicUnis' => $syrianPublicUnis,
                                'privateUnis' => $syrianPrivateUnis,
                                'institutes' => $syrianInstitutes,
                                'fallbackUni' => optional($baEd)->university,
                            ])
                        </select>
                    </div>

                    <div class="col-md-6" id="ba-uni-text-container" style="display: none;">
                        <label class="form-label label-sm fw-bold">2. اسم الجامعة المانحة للإجازة <span class="text-danger">*</span></label>
                        <input type="text" name="ba_university_text" id="input-baUniText" class="form-control academic-input" placeholder="مثال: الجامعة الأردنية / جامعة القاهرة" value="{{ $savedBaUniOther }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">3. اسم الكلية <span class="text-danger">*</span></label>
                        <input type="text" name="ba_faculty" id="input-baFaculty" class="form-control academic-input" placeholder="مثال: كلية الهندسة المعلوماتية" value="{{ old('ba_faculty', optional($baEd)->faculty) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">4. القسم <span class="text-danger">*</span></label>
                        <input type="text" name="ba_department" id="input-baDept" class="form-control academic-input" placeholder="مثال: قسم هندسة البرمجيات" value="{{ old('ba_department', optional($baEd)->department ?: optional($baEd)->exact_specialization) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">5. الاختصاص <span class="text-muted fw-normal fs-8">(اختياري)</span></label>
                        <input type="text" name="ba_general_specialization" id="input-baGenSpec" class="form-control academic-input" placeholder="مثال: الهندسة المعلوماتية (اختياري)" value="{{ old('ba_general_specialization', optional($baEd)->general_specialization) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">6. تاريخ الحصول على الدرجة <span class="text-danger">*</span></label>
                        <input type="date" name="ba_grant_date" id="input-baGrantDate" class="form-control academic-input" value="{{ old('ba_grant_date', optional($baEd)->grant_date) }}" oninput="this.setCustomValidity('')" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">7. التقدير <span class="text-muted fw-normal fs-8">(اختياري)</span></label>
                        @php $oldBaRank = old('ba_rank', optional($baEd)->rank); @endphp
                        <select name="ba_rank" id="input-baRank" class="form-select academic-input">
                            <option value="">-- غير محدد --</option>
                            <option value="ممتاز" {{ ($oldBaRank == 'ممتاز' || $oldBaRank == 'امتياز') ? 'selected' : '' }}>ممتاز</option>
                            <option value="جيد جداً" {{ $oldBaRank == 'جيد جداً' ? 'selected' : '' }}>جيد جداً</option>
                            <option value="جيد" {{ $oldBaRank == 'جيد' ? 'selected' : '' }}>جيد</option>
                            <option value="مقبول" {{ $oldBaRank == 'مقبول' ? 'selected' : '' }}>مقبول</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ================= STEP 4: MASTER'S DEGREE ================= -->
            <div class="form-section" id="step-4" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-graduation-cap fs-5" style="color: var(--heritage-gold);"></i> الخطوة 4: معلومات درجة الماجستير
                </h5>
                
                @php
                    $savedMaCountryId = old('ma_country_id', optional($maEd)->country_id ?? $syriaId);
                    $savedMaUniId = old('ma_university_id', optional($maEd)->university_id);
                    $savedMaUniOther = old('ma_university_other', optional($maEd)->university_other ?: (optional(optional($maEd)->university)->name ?? ''));
                    $isMaOtherSelected = ($savedMaUniId === 'other') || ($savedMaCountryId == $syriaId && empty($savedMaUniId) && !empty($savedMaUniOther));
                    if ($isMaOtherSelected) {
                        $savedMaUniId = 'other';
                    }
                @endphp

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">1. الدولة المانحة للماجستير <span class="text-danger">*</span></label>
                        <select name="ma_country_id" id="input-maCountry" class="form-select academic-input" onchange="updateMaUniversityInputs()" required>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ $savedMaCountryId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-6" id="ma-uni-select-container">
                        <label class="form-label label-sm fw-bold">2. الجامعة المانحة للماجستير (سوريا) <span class="text-danger">*</span></label>
                        <select name="ma_university_id" id="input-maUniId" class="form-select academic-input" onchange="updateMaUniversityInputs()">
                            @include('university.apply.partials._syrian_university_optgroups', [
                                'selectedId' => $savedMaUniId,
                                'isOther' => $isMaOtherSelected,
                                'publicUnis' => $syrianPublicUnis,
                                'privateUnis' => $syrianPrivateUnis,
                                'showOther' => false,
                                'fallbackUni' => optional($maEd)->university,
                            ])
                        </select>
                    </div>

                    <div class="col-md-6" id="ma-uni-text-container" style="display: none;">
                        <label class="form-label label-sm fw-bold">2. اسم الجامعة المانحة للماجستير <span class="text-danger">*</span></label>
                        <input type="text" name="ma_university_other" id="input-maUniOther" class="form-control academic-input" placeholder="أدخل اسم الجامعة الكامل (مثال: الجامعة الأردنية)" value="{{ $savedMaUniOther }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">3. القسم <span class="text-danger">*</span></label>
                        <input type="text" name="ma_department" id="input-maDept" class="form-control academic-input" placeholder="مثال: قسم هندسة البرمجيات" value="{{ old('ma_department', optional($maEd)->department) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">4. الاختصاص العام <span class="text-danger">*</span></label>
                        <input type="text" name="ma_general_specialization" id="input-maGenSpec" class="form-control academic-input" placeholder="مثال: الهندسة المعلوماتية" value="{{ old('ma_general_specialization', optional($maEd)->general_specialization) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">5. الاختصاص الدقيق <span class="text-danger">*</span></label>
                        <input type="text" name="ma_specialization" id="input-maSpec" class="form-control academic-input" placeholder="مثال: الذكاء الصنعي وأمن المعلومات" value="{{ old('ma_specialization', optional($maEd)->exact_specialization ?: optional($maEd)->section_name) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">6. تاريخ الحصول على الدرجة <span class="text-danger">*</span></label>
                        <input type="date" name="ma_grant_date" id="input-maGrantDate" class="form-control academic-input" value="{{ old('ma_grant_date', optional($maEd)->grant_date) }}" required>
                    </div>

                    <!-- Checkbox: هل تمت معادلة درجة الماجستير من قبل -->
                    <div class="col-12 mt-4">
                        <div class="card p-3 border shadow-sm" style="background-color: #f8fafc; border-color: #e2e8f0 !important; border-right: 4px solid var(--heritage-gold) !important; border-radius: 6px;">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="check-hasMaEquivalence" name="has_ma_equivalence" value="1" {{ $hasMaEquivalence ? 'checked' : '' }} onchange="toggleMaEquivalenceSection(this)" style="cursor: pointer;">
                                <label class="form-check-label fw-bold text-dark mb-0 label-md" for="check-hasMaEquivalence" style="cursor: pointer;">
                                    هل تمت معادلة درجة الماجستير من قبل؟
                                </label>
                            </div>

                            <div id="ma-equivalence-section" style="display: {{ $hasMaEquivalence ? 'block' : 'none' }};">
                                <p class="label-sm text-muted mt-2 mb-3">عند تفعيل هذا الخيار، يرجى إدخال رقم وتاريخ قرار معادلة الماجستير، وسيصبح مرفق <strong>صورة عن قرار معادلة الماجستير</strong> إجبارياً في الخطوة السادسة.</p>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label label-sm fw-bold">رقم قرار المعادلة <span class="text-danger">*</span></label>
                                        <input type="text" name="ma_decision_no" id="input-maDecisionNo" class="form-control academic-input" placeholder="أدخل رقم قرار المعادلة" value="{{ old('ma_decision_no', $maEd && $maEd->notes ? trim(preg_replace('/.*رقم قرار معادلة شهادة الماجستير:\s*([^\|]+).*/u', '$1', $maEd->notes)) : '') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label label-sm fw-bold">تاريخ قرار المعادلة <span class="text-danger">*</span></label>
                                        <input type="date" name="ma_decision_date" id="input-maDecisionDate" class="form-control academic-input" value="{{ old('ma_decision_date', $maEd && $maEd->notes && str_contains($maEd->notes, 'تاريخ القرار:') ? trim(preg_replace('/.*تاريخ القرار:\s*([0-9\-]+).*/u', '$1', $maEd->notes)) : '') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= STEP 5: SYRIAN DOCTORATE DEGREE ================= -->
            <div class="form-section" id="step-5" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-award fs-5" style="color: var(--heritage-gold);"></i> الخطوة 5: بيانات شهادة الدكتوراه السورية (المؤهل المراد تعادله)
                </h5>
                
                <div class="row g-3">
                    <!-- السطر الأول (3 أعمدة): 1- الجامعة الحكومية السورية المانحة * / 2- التقدير * / 3- الكلية * -->
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">1. الجامعة السورية الحكومية المانحة للدكتوراه <span class="text-danger">*</span></label>
                        <select name="phd_university_id" id="input-phdUniId" class="form-select academic-input" required>
                            <option value="">-- اختر الجامعة الحكومية السورية (9 جامعات) --</option>
                            @foreach($phdUniversities as $uni)
                                <option value="{{ $uni->id }}" {{ old('phd_university_id', optional($phdEd)->university_id) == $uni->id ? 'selected' : '' }}>{{ $uni->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">2. التقدير / المرتبة <span class="text-danger">*</span></label>
                        @php $oldPhdRank = old('phd_rank', optional($phdEd)->rank); @endphp
                        <select name="phd_rank" id="input-phdRank" class="form-select academic-input" required>
                            <option value="شرف" {{ $oldPhdRank == 'شرف' ? 'selected' : '' }}>شرف</option>
                            <option value="امتياز" {{ $oldPhdRank == 'امتياز' ? 'selected' : '' }}>امتياز</option>
                            <option value="جيد جداً" {{ $oldPhdRank == 'جيد جداً' ? 'selected' : '' }}>جيد جداً</option>
                            <option value="جيد" {{ $oldPhdRank == 'جيد' ? 'selected' : '' }}>جيد</option>
                            <option value="مقبول" {{ $oldPhdRank == 'مقبول' ? 'selected' : '' }}>مقبول</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">3. الكلية <span class="text-danger">*</span></label>
                        <input type="text" name="phd_faculty" id="input-phdFaculty" class="form-control academic-input" placeholder="مثال: كلية الهندسة الميكانيكية والكهربائية" value="{{ old('phd_faculty', optional($phdEd)->faculty ?: optional($phdEd)->general_specialization) }}" required>
                    </div>

                    <!-- السطر الثاني (3 أعمدة): 4- القسم (إجباري) / 5- الاختصاص العام (إجباري) / 6- الاختصاص الدقيق (اختياري) -->
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">4. القسم <span class="text-danger">*</span></label>
                        <input type="text" name="phd_department" id="input-phdDept" class="form-control academic-input" placeholder="مثال: قسم هندسة الحواسيب والأتمتة" value="{{ old('phd_department', optional($phdEd)->department ?: optional($phdEd)->exact_specialization) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">5. الاختصاص العام <span class="text-danger">*</span></label>
                        <input type="text" name="phd_general_specialization" id="input-phdGenSpec" class="form-control academic-input" placeholder="مثال: هندسة التحكم والأتمتة" value="{{ old('phd_general_specialization', optional($phdEd)->general_specialization) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">6. الاختصاص الدقيق <span class="text-muted fw-normal fs-8">(اختياري)</span></label>
                        <input type="text" name="phd_specialization" id="input-phdSpec" class="form-control academic-input" placeholder="مثال: معالجة الإشارات والرؤية الحاسوبية" value="{{ old('phd_specialization', optional($phdEd)->exact_specialization ?: optional($phdEd)->section_name) }}">
                    </div>

                    <!-- السطر الثالث (3 أعمدة): تواريخ التسجيل / المناقشة / المنح -->
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">تاريخ التسجيل بالدكتوراه <span class="text-danger">*</span></label>
                        <input type="date" name="phd_registration_date" id="input-phdRegDate" class="form-control academic-input" value="{{ old('phd_registration_date', optional($phdEd)->registration_date) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">تاريخ المناقشة <span class="text-danger">*</span></label>
                        <input type="date" name="phd_defense_date" id="input-phdDefenseDate" class="form-control academic-input" value="{{ old('phd_defense_date', optional($phdEd)->defense_date) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">تاريخ منح الدرجة <span class="text-danger">*</span></label>
                        <input type="date" name="phd_grant_date" id="input-phdGrantDate" class="form-control academic-input" value="{{ old('phd_grant_date', optional($phdEd)->grant_date) }}" required>
                    </div>

                    <!-- السطر الرابع (عمودان متساويان): اسم المشرف / عنوان الأطروحة -->
                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">اسم الأستاذ المشرف على الدكتوراه <span class="text-danger">*</span></label>
                        <input type="text" name="phd_supervisor" id="input-phdSupervisor" class="form-control academic-input" placeholder="اسم المشرف الرئيسي ولقبه العلمي" value="{{ old('phd_supervisor', optional($phdEd)->supervisor_name ?: optional($phdEd)->supervisor) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">عنوان أطروحة الدكتوراه <span class="text-danger">*</span></label>
                        <input type="text" name="phd_thesis_title" id="input-phdThesisTitle" class="form-control academic-input" placeholder="عنوان الأطروحة باللغة العربية كاملاً" value="{{ old('phd_thesis_title', optional($phdEd)->thesis_title) }}" required>
                    </div>
                </div>
            </div>

            <!-- ================= STEP 6: ATTACHMENTS UPLOAD ================= -->
            <div class="form-section" id="step-6" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-paperclip fs-5" style="color: var(--heritage-gold);"></i> الخطوة 6: المرفقات والمستندات الثبوتية المطلوبة (الدكتوراه السورية) - PDF فقط (حتى 5MB لملخص الأطروحة، 10MB للأطروحة الكاملة، و2MB لباقي الملفات)
                </h5>

                <div class="row g-3">
                    <!-- 1. صورة عن الهوية الشخصية أو جواز السفر -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">1. صورة عن الهوية الشخصية أو جواز السفر <span class="text-danger">*</span></label>
                            <input type="file" name="file_national_id" id="input-fileNationalId" class="form-control academic-input" accept=".pdf">
                            @if(!empty($existingFiles['file_national_id']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_national_id']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 2. نسخة مصدقة عن الشهادة الثانوية -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">2. نسخة مصدقة عن الشهادة الثانوية <span class="text-danger">*</span></label>
                            <input type="file" name="file_hs_cert" id="input-fileHsCert" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_hs_cert']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_hs_cert']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 3. مصدقة الإجازة الجامعية الأولى -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">3. مصدقة الإجازة الجامعية الأولى <span class="text-danger">*</span></label>
                            <input type="file" name="file_ba_cert" id="input-fileBaCert" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_ba_cert']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_ba_cert']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 4. نسخة مصدقة عن شهادة الماجستير -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">4. نسخة مصدقة عن شهادة الماجستير <span class="text-danger">*</span></label>
                            <input type="file" name="file_ma_cert" id="input-fileMaCert" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_ma_cert']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_ma_cert']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- شرطي: صورة عن قرار معادلة شهادة الماجستير (عند تفعيل checkbox المعادلة) -->
                    <div class="col-md-6" id="att-ma-decision-file-container" style="display: {{ $hasMaEquivalence ? 'block' : 'none' }};">
                        <div class="border rounded p-3 bg-light h-100 border-warning">
                            <label class="form-label label-sm fw-bold">صورة عن قرار معادلة شهادة الماجستير <span class="text-danger">*</span></label>
                            <input type="file" name="ma_decision_file" id="input-fileMaDecision" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['ma_decision_file']) || isset($existingFiles['file_ma_decision']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . ($existingFiles['ma_decision_file'] ?? $existingFiles['file_ma_decision'])) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 5. صورة عن شهادة الدكتوراه -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">5. صورة عن شهادة الدكتوراه <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_cert" id="input-filePhdCert" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_phd_cert']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_phd_cert']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 6. صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">6. صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_council_decisions" id="input-filePhdCouncilDecisions" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_phd_council_decisions']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_phd_council_decisions']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 7. ملخص أطروحة الدكتوراه (إلزامي - حتى 5MB) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100" style="border-color: rgba(184, 150, 76, 0.55) !important;">
                            <label class="form-label label-sm fw-bold">7. ملخص أطروحة الدكتوراه <span class="badge bg-light text-primary border ms-1 fs-9">حتى 5MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_thesis_summary" id="input-fileThesisSummary" data-max-mb="5" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_thesis_summary']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_thesis_summary']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 8. أطروحة الدكتوراه كاملة (إلزامي - حتى 10MB) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100" style="border-color: rgba(184, 150, 76, 0.55) !important;">
                            <label class="form-label label-sm fw-bold">8. أطروحة الدكتوراه كاملة <span class="badge bg-light text-primary border ms-1 fs-9">حتى 10MB</span> <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_full_thesis" id="input-filePhdFullThesis" data-max-mb="10" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_phd_full_thesis']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_phd_full_thesis']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 9. إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">9. إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة) <span class="text-danger">*</span></label>
                            <input type="file" name="file_fees_receipt" id="input-fileFeesReceipt" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_fees_receipt']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_fees_receipt']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 10. السيرة الذاتية للمرشح -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">10. السيرة الذاتية للمرشح <span class="text-danger">*</span></label>
                            <input type="file" name="file_cv" id="input-fileCv" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_cv']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_cv']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 11. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">11. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة) <span class="text-danger">*</span></label>
                            <input type="file" name="file_uni_request" id="input-fileUniRequest" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_uni_request']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_uni_request']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 12. شهادة ICDL (اختياري) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">12. شهادة ICDL <span class="text-muted fs-8 fw-normal">(اختياري - مطلوبة في حال كانت الدراسة خارجة عن علوم الحاسب)</span></label>
                            <input type="file" name="file_icdl" id="input-fileIcdl" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_icdl']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_icdl']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 13. شهادة اللغة الإنكليزية (اختياري) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">13. شهادة اللغة الإنكليزية <span class="text-muted fs-8 fw-normal">(اختياري - مطلوبة في حال كانت الدراسة غير الأدب الإنكليزي)</span></label>
                            <input type="file" name="file_english_test" id="input-fileEnglishTest" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_english_test']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_english_test']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 14. إيصال المكتبة الوطنية لاستلام الرسالة (اختياري) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">14. إيصال المكتبة الوطنية لاستلام الرسالة <span class="text-muted fs-8 fw-normal">(اختياري)</span></label>
                            <input type="file" name="file_library_receipt" id="input-fileLibraryReceipt" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_library_receipt']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_library_receipt']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 15. كشف علامات الدكتوراه (اختياري - حتى 2MB) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">15. كشف علامات الدكتوراه <span class="text-muted fs-8 fw-normal">(اختياري - حتى 2MB)</span></label>
                            <input type="file" name="file_phd_transcript" id="input-filePhdTranscript" data-max-mb="2" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_phd_transcript']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_phd_transcript']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 16. مرفقات أخرى (اختياري) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">16. مرفقات أخرى <span class="text-muted fs-8 fw-normal">(اختياري)</span></label>
                            <input type="file" name="file_other_attachments" id="input-fileOtherAttachments" class="form-control academic-input" accept=".pdf">
                            @if(isset($existingFiles['file_other_attachments']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_other_attachments']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- ================= STEP 7: REVIEW & SUBMIT ================= -->
            <div class="form-section" id="step-7" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-print fs-5" style="color: var(--heritage-gold);"></i> الخطوة 7: مراجعة البيانات المدخلة وتأكيد الإرسال
                </h5>
                
                <p class="label-md text-muted mb-4">يرجى مراجعة كافة البيانات المدخلة قبل النقر على زر إنهاء الإرسال. يمكنك التعديل والرجوع لأي خطوة سابقة.</p>

                <div class="card p-4 shadow-sm border-0" style="border-top: 3px solid var(--heritage-gold) !important; border-radius: 4px; border: 1px solid var(--outline-variant) !important; background-color: #ffffff;">
                    <div class="text-center pb-3 mb-4 border-bottom" style="border-bottom-color: var(--outline-variant) !important;">
                        <h4 class="fw-bold mb-1" style="color: var(--primary-container);">تقرير طلب تقويم وتعادل الشهادات العلمية للمرشح</h4>
                        <div class="text-muted fw-bold label-sm">مجلس التعليم العالي - الجمهورية العربية السورية</div>
                    </div>
                    
                    <div class="row g-4 text-dark text-start" dir="rtl" style="text-align: right;">
                        <!-- Group 1: Personal Details -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-user me-1" style="color: var(--heritage-gold);"></i> 1. البيانات الشخصية للمرشح:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(1)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><strong>الاسم والكنية:</strong> <span id="preview-fullName"></span></div>
                                <div class="col-md-6"><strong>اسم الأب:</strong> <span id="preview-fatherName"></span></div>
                                <div class="col-md-6"><strong>اسم الأم:</strong> <span id="preview-motherName"></span></div>
                                <div class="col-md-6"><strong>الرقم الوطني/جواز السفر:</strong> <span id="preview-nationalId"></span></div>
                                <div class="col-md-6"><strong>تاريخ الميلاد:</strong> <span id="preview-dob"></span></div>
                                <div class="col-md-6"><strong>الوظيفة الحالية:</strong> <span id="preview-jobTitle"></span></div>
                                <div class="col-md-6"><strong>الجنس:</strong> <span id="preview-gender"></span></div>
                                <div class="col-md-6"><strong>البريد الإلكتروني:</strong> <span id="preview-email"></span></div>
                                <div class="col-md-6"><strong>الجوال:</strong> <span id="preview-mobile"></span></div>
                                <div class="col-md-6"><strong>العنوان بالتفصيل:</strong> <span id="preview-address"></span></div>
                            </div>
                        </div>

                        <!-- Group 2: High School -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-graduation-cap me-1" style="color: var(--heritage-gold);"></i> 2. معلومات البكالوريا (الشهادة الثانوية):</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(2)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4"><strong>الدولة المانحة للبكالوريا:</strong> <span id="preview-hsCountry"></span></div>
                                <div class="col-md-4"><strong>نوع الشهادة:</strong> <span id="preview-hsType"></span></div>
                                <div class="col-md-4"><strong>عام البكالوريا:</strong> <span id="preview-hsDate"></span></div>
                            </div>
                        </div>

                        <!-- Group 3: Bachelor's -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-building-columns me-1" style="color: var(--heritage-gold);"></i> 3. معلومات الإجازة الجامعية الأولى:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(3)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><strong>1. الدولة المانحة:</strong> <span id="preview-baCountry">---</span></div>
                                <div class="col-md-6"><strong>2. اسم الجامعة:</strong> <span id="preview-baUni">---</span></div>
                                <div class="col-md-4"><strong>3. اسم الكلية:</strong> <span id="preview-baFaculty">---</span></div>
                                <div class="col-md-4"><strong>4. القسم:</strong> <span id="preview-baDept">---</span></div>
                                <div class="col-md-4"><strong>5. الاختصاص:</strong> <span id="preview-baGenSpec">---</span></div>
                                <div class="col-md-6"><strong>6. تاريخ الحصول على الدرجة:</strong> <span id="preview-baGrantDate">---</span></div>
                                <div class="col-md-6"><strong>7. التقدير:</strong> <span id="preview-baRank">---</span></div>
                            </div>
                        </div>

                        <!-- Group 4: Master's -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-graduation-cap me-1" style="color: var(--heritage-gold);"></i> 4. معلومات درجة الماجستير:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(4)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><strong>1. الدولة المانحة للماجستير:</strong> <span id="preview-maCountry">---</span></div>
                                <div class="col-md-6"><strong>2. الجامعة المانحة:</strong> <span id="preview-maUni">---</span></div>
                                <div class="col-md-4"><strong>3. القسم:</strong> <span id="preview-maDept">---</span></div>
                                <div class="col-md-4"><strong>4. الاختصاص العام:</strong> <span id="preview-maGenSpec">---</span></div>
                                <div class="col-md-4"><strong>5. الاختصاص الدقيق:</strong> <span id="preview-maSpec">---</span></div>
                                <div class="col-md-6"><strong>6. تاريخ الحصول على الدرجة:</strong> <span id="preview-maGrantDate">---</span></div>
                                <div class="col-md-6" id="preview-maDecisionContainer" style="display: none;"><strong>معادلة الماجستير السابقة:</strong> <span id="preview-maDecisionNo">---</span></div>
                            </div>
                        </div>

                        <!-- Group 5: Syrian Doctorate -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-award me-1" style="color: var(--heritage-gold);"></i> 5. بيانات درجة الدكتوراه السورية (المؤهل المراد تعادله):</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(5)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4"><strong>1. الجامعة السورية المانحة:</strong> <span id="preview-phdUni"></span></div>
                                <div class="col-md-4"><strong>2. التقدير:</strong> <span id="preview-phdRank"></span></div>
                                <div class="col-md-4"><strong>3. الكلية:</strong> <span id="preview-phdFaculty"></span></div>
                                <div class="col-md-4"><strong>4. القسم:</strong> <span id="preview-phdDept"></span></div>
                                <div class="col-md-4"><strong>5. الاختصاص العام:</strong> <span id="preview-phdGenSpec"></span></div>
                                <div class="col-md-4"><strong>6. الاختصاص الدقيق:</strong> <span id="preview-phdSpec"></span></div>
                                <div class="col-md-6"><strong>المشرف العلمي:</strong> <span id="preview-phdSupervisor"></span></div>
                                <div class="col-md-6"><strong>تواريخ التسجيل / المناقشة / المنح:</strong> 
                                    <span id="preview-phdRegDate"></span> / <span id="preview-phdDefDate"></span> / <span id="preview-phdGrantDate"></span>
                                </div>
                                <div class="col-12"><strong>عنوان أطروحة الدكتوراه:</strong> <strong class="text-primary" id="preview-phdThesisTitle"></strong></div>
                            </div>
                        </div>

                        <!-- Group 6: University Evaluation Request -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-file-signature me-1" style="color: var(--heritage-gold);"></i> 6. كتاب طلب التقويم الصادر عن الجامعة:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(1)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><strong>رقم كتاب الجامعة:</strong> <span id="preview-reqNo"></span></div>
                                <div class="col-md-6"><strong>تاريخ كتاب الجامعة:</strong> <span id="preview-reqDate"></span></div>
                            </div>
                        </div>

                        <!-- Group 7: Uploaded Documents Summary -->
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-folder-open me-1" style="color: var(--heritage-gold);"></i> 7. الوثائق والمرفقات المرفوعة:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(6)" title="تعديل المرفقات" aria-label="تعديل المرفقات"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2" id="preview-attachmentsList">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Final check warning confirmation -->
                <div class="mohe-declaration-box">
                    <label class="mohe-declaration-label" for="chkConfirm">
                        <input class="form-check-input mohe-declaration-checkbox" type="checkbox" id="chkConfirm" required>
                        <span>نصادق نحن في إدارة الجامعة على صحة كافة البيانات والوثائق المرفقة أعلاه، ونتحمل المسؤولية القانونية كاملة عن أي معلومات مغلوطة.</span>
                    </label>
                </div>
            </div>

            <!-- ================= BUTTONS NAVIGATION ================= -->
            <div class="mohe-wiz-nav-bar">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn mohe-wiz-btn mohe-wiz-btn-secondary" id="btn-prev" onclick="prevStep()" style="display: none;">
                        <i class="fa-solid fa-arrow-right"></i> السابق
                    </button>
                    <div id="spacer-prev"></div>

                    @if($canSaveDraft)
                    <button type="button" class="btn mohe-wiz-btn mohe-wiz-btn-ghost" id="btn-draft" onclick="triggerSaveDraft()" title="حفظ البيانات المعبأة كمسودة للعودة إليها لاحقاً">
                        <i class="fa-regular fa-floppy-disk"></i> حفظ كمسودة
                    </button>
                    @endif
                    @if(!empty($isAdminEdit))
                        @include('university.apply.partials._admin_edit_footer_btn')
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn mohe-wiz-btn mohe-wiz-btn-ghost" id="btn-quick-review" onclick="quickReturnToReview()" style="display: none;" title="العودة مباشرة لخطوة المراجعة والإرسال">
                        <i class="fa-solid fa-clipboard-check"></i> العودة للمراجعة
                    </button>

                    <button type="button" class="btn mohe-wiz-btn mohe-wiz-btn-primary" id="btn-next" onclick="nextStep()">
                        التالي <i class="fa-solid fa-arrow-left"></i>
                    </button>

                    <button type="submit" formnovalidate name="action" value="submit_final" class="btn mohe-wiz-btn mohe-wiz-btn-submit" id="btn-submit" style="display: none;">
                        @if(!empty($isAdminEdit))
                            حفظ التعديلات <i class="fa-solid fa-check"></i>
                        @elseif($isAwaitingDocs)
                            إعادة إرسال الطلب <i class="fa-solid fa-paper-plane"></i>
                        @else
                            إرسال الطلب <i class="fa-solid fa-paper-plane"></i>
                        @endif
                    </button>
                </div>
            </div>
            @include('university.apply.partials._dynamic_tx_config', ['txTrackKey' => 'syrian_doctorate'])
        </form>

    </div>
</div>

<!-- JAVASCRIPT LOGIC -->
<script>
    const IS_ADMIN_EDIT = @json(!empty($isAdminEdit));
    let currentStep = 1;
    const totalSteps = 7;
    const syriaCountryId = "{{ $syriaId }}";
    const todayStr = new Date().toISOString().split('T')[0];

    function updateSyrianStatus(selectElem) {
        const isSyrian = (selectElem.value == syriaCountryId);
        document.getElementById('input-isSyrian').value = isSyrian ? 1 : 0;
    }

    function toggleHsTypeOther() {
        const hsType = document.getElementById('input-hsType');
        const otherDiv = document.getElementById('hs_type_other_div');
        const otherInput = document.getElementById('input-hsTypeOther');
        if (!hsType || !otherDiv || !otherInput) return;

        const isOther = (hsType.value === 'other');
        otherDiv.style.display = isOther ? 'block' : 'none';
        otherInput.required = isOther;
    }

    function syncCountryUniversityFields(countryId, selectDivId, textDivId, uniSelectId, uniTextId) {
        const country = document.getElementById(countryId);
        const selectContainer = document.getElementById(selectDivId);
        const textContainer = document.getElementById(textDivId);
        const uniId = document.getElementById(uniSelectId);
        const uniText = document.getElementById(uniTextId);

        const isSyria = country ? (country.value == syriaCountryId) : true;
        const isOther = !isSyria || (uniId && uniId.value === 'other');

        if (selectContainer) selectContainer.style.display = isSyria ? 'block' : 'none';
        if (textContainer) textContainer.style.display = isOther ? 'block' : 'none';
        if (uniId) uniId.required = isSyria;
        if (uniText) uniText.required = isOther;
    }

    function updateBaUniversityInputs() {
        syncCountryUniversityFields('input-baCountry', 'ba-uni-select-container', 'ba-uni-text-container', 'input-baUniId', 'input-baUniText');
    }

    function updateMaUniversityInputs() {
        syncCountryUniversityFields('input-maCountry', 'ma-uni-select-container', 'ma-uni-text-container', 'input-maUniId', 'input-maUniOther');
    }

    function toggleMaEquivalenceSection(checkElem) {
        const isChecked = !!(checkElem && checkElem.checked);
        const eqSection = document.getElementById('ma-equivalence-section');
        const attContainer = document.getElementById('att-ma-decision-file-container');
        const decNo = document.getElementById('input-maDecisionNo');
        const decDate = document.getElementById('input-maDecisionDate');

        if (eqSection) eqSection.style.display = isChecked ? 'block' : 'none';
        if (attContainer) attContainer.style.display = isChecked ? 'block' : 'none';
        if (decNo) decNo.required = isChecked;
        if (decDate) decDate.required = isChecked;
    }

    let hasVisitedReview = {{ optional($draft)->id ? 'true' : 'false' }};

    function showStep(step) {
        currentStep = step;
        document.querySelectorAll('.form-section').forEach(sec => {
            sec.style.display = 'none';
            sec.classList.remove('active');
        });
        const currentSection = document.getElementById(`step-${step}`);
        if (currentSection) {
            currentSection.style.display = 'block';
            currentSection.classList.add('active');
        }

        // Update step badges
        document.querySelectorAll('.wizard-step').forEach((s, idx) => {
            const stepNum = parseInt(s.getAttribute('data-step')) || (idx + 1);
            if (stepNum < step) {
                s.className = 'wizard-step completed';
            } else if (stepNum === step) {
                s.className = 'wizard-step active';
            } else {
                s.className = 'wizard-step';
            }
        });

        // Controls
        const btnPrev = document.getElementById('btn-prev');
        const spacerPrev = document.getElementById('spacer-prev');
        const btnNext = document.getElementById('btn-next');
        const btnSubmit = document.getElementById('btn-submit');
        const btnQuickReview = document.getElementById('btn-quick-review');

        if (btnPrev) btnPrev.style.display = (step === 1) ? 'none' : 'inline-block';
        if (spacerPrev) spacerPrev.style.display = (step === 1) ? 'block' : 'none';
        if (btnNext) btnNext.style.display = (step === totalSteps) ? 'none' : 'inline-block';
        if (btnSubmit) btnSubmit.style.display = (step === totalSteps) ? 'inline-block' : 'none';

        if (step === 7) {
            hasVisitedReview = true;
            if (btnQuickReview) btnQuickReview.style.display = 'none';
            try {
                populateReview();
            } catch (err) {
                console.error('Error populating review:', err);
            }
        } else {
            if (btnQuickReview) {
                btnQuickReview.style.display = hasVisitedReview ? 'inline-block' : 'none';
            }
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function quickReturnToReview() {
        goToStep(totalSteps);
    }

    function validateCountryUniversityStep(countryId, uniSelectId, uniTextId, selectMsg, textMsg) {
        const country = document.getElementById(countryId);
        const uniId = document.getElementById(uniSelectId);
        const uniText = document.getElementById(uniTextId);
        const isSyria = country ? (country.value == syriaCountryId) : true;
        const isOther = !isSyria || (uniId && uniId.value === 'other');

        if (isSyria && uniId && !uniId.value) {
            uniId.setCustomValidity(selectMsg);
            uniId.reportValidity();
            uniId.focus();
            return false;
        } else if (uniId) {
            uniId.setCustomValidity('');
        }

        if (isOther && uniText && !uniText.value.trim()) {
            uniText.setCustomValidity(textMsg);
            uniText.reportValidity();
            uniText.focus();
            return false;
        } else if (uniText) {
            uniText.setCustomValidity('');
        }

        return true;
    }

    function getUniversityPreviewText(countryId, uniSelectId, uniTextId) {
        const country = document.getElementById(countryId);
        const uniSelect = document.getElementById(uniSelectId);
        const uniText = document.getElementById(uniTextId);
        const isSyria = country ? (country.value == syriaCountryId) : true;

        if (isSyria && uniSelect && uniSelect.value !== 'other') {
            return uniSelect.options[uniSelect.selectedIndex] ? uniSelect.options[uniSelect.selectedIndex].text : '-';
        }
        return (uniText && uniText.value) ? uniText.value : '-';
    }

    function validateStep(step) {
        if (IS_ADMIN_EDIT) return true;
        const currentSection = document.getElementById(`step-${step}`);
        if (!currentSection) return true;

        const inputs = currentSection.querySelectorAll('input[required], select[required], textarea[required]');
        for (let inp of inputs) {
            if (inp.offsetParent !== null && !inp.checkValidity()) {
                inp.reportValidity();
                return false;
            }
        }

        if (step === 1) {
            // Step 1 validation
            const nationalIdInput = document.getElementById('input-nationalId');
            if (nationalIdInput) {
                const nationalIdVal = nationalIdInput.value.trim();
                if (!/^[A-Za-z0-9\-]{5,20}$/.test(nationalIdVal)) {
                    nationalIdInput.setCustomValidity('يرجى إدخال الرقم الوطني (11 رقماً) أو رقم جواز السفر (أحرف إنكليزية وأرقام دون مسافات، من 5 إلى 20 خانة).');
                    nationalIdInput.reportValidity();
                    nationalIdInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    nationalIdInput.focus();
                    return false;
                } else {
                    nationalIdInput.setCustomValidity('');
                }
            }

            const mobileInput = document.getElementById('input-mobile');
            const phoneInput = document.getElementById('input-phone');
            const emailInput = document.getElementById('input-email');

            if (mobileInput) {
                const mobileVal = mobileInput.value.trim();
                if (!/^[0-9]{10}$/.test(mobileVal)) {
                    mobileInput.setCustomValidity('رقم الهاتف المحمول يجب أن يكون مكوناً من 10 أرقام (مثال: 0991168727).');
                    mobileInput.reportValidity();
                    mobileInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    mobileInput.focus();
                    return false;
                } else {
                    mobileInput.setCustomValidity('');
                }
            }

            if (phoneInput && phoneInput.value.trim() !== '') {
                const phoneVal = phoneInput.value.trim();
                if (!/^[0-9]{10}$/.test(phoneVal)) {
                    phoneInput.setCustomValidity('رقم الهاتف الأرضي يجب أن يكون مكوناً من 10 أرقام (مثال: 0113414768).');
                    phoneInput.reportValidity();
                    phoneInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    phoneInput.focus();
                    return false;
                } else {
                    phoneInput.setCustomValidity('');
                }
            }

            if (emailInput) {
                const emailVal = emailInput.value.trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailVal)) {
                    emailInput.setCustomValidity('يرجى إدخال عنوان بريد إلكتروني صحيح.');
                    emailInput.reportValidity();
                    emailInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    emailInput.focus();
                    return false;
                } else {
                    emailInput.setCustomValidity('');
                }
            }
        } else if (step === 2) {
            // Step 2: البكالوريا (الدولة، النوع + أخرى، العام)
            const hsType = document.getElementById('input-hsType');
            const hsTypeOther = document.getElementById('input-hsTypeOther');
            if (hsType && hsType.value === 'other' && hsTypeOther && !hsTypeOther.value.trim()) {
                hsTypeOther.setCustomValidity('يرجى تحديد نوع شهادة البكالوريا.');
                hsTypeOther.reportValidity();
                hsTypeOther.focus();
                return false;
            } else if (hsTypeOther) {
                hsTypeOther.setCustomValidity('');
            }
            return true;
        } else if (step === 3) {
            // Step 3: الإجازة الجامعية الأولى
            if (!validateCountryUniversityStep('input-baCountry', 'input-baUniId', 'input-baUniText', 'يرجى اختيار الجامعة المانحة للإجازة.', 'يرجى إدخال اسم الجامعة المانحة للإجازة.')) {
                return false;
            }

            const grantDate = document.getElementById('input-baGrantDate');
            if (grantDate && grantDate.value && todayStr && grantDate.value > todayStr) {
                grantDate.setCustomValidity('تاريخ الحصول على الإجازة يجب أن يكون قبل أو يساوي اليوم الحالي.');
                grantDate.reportValidity();
                grantDate.focus();
                return false;
            } else if (grantDate) {
                grantDate.setCustomValidity('');
            }
        } else if (step === 4) {
            // Step 4: الماجستير + التحقق الشرطي من قرار المعادلة
            if (!validateCountryUniversityStep('input-maCountry', 'input-maUniId', 'input-maUniOther', 'يرجى اختيار الجامعة المانحة للماجستير.', 'يرجى إدخال اسم الجامعة المانحة للماجستير.')) {
                return false;
            }

            const grantDate = document.getElementById('input-maGrantDate');
            if (grantDate && grantDate.value && todayStr && grantDate.value > todayStr) {
                grantDate.setCustomValidity('تاريخ الحصول على الماجستير يجب أن يكون قبل أو يساوي اليوم الحالي.');
                grantDate.reportValidity();
                grantDate.focus();
                return false;
            } else if (grantDate) {
                grantDate.setCustomValidity('');
            }

            const chkMaEq = document.getElementById('check-hasMaEquivalence');
            if (chkMaEq && chkMaEq.checked) {
                const decNo = document.getElementById('input-maDecisionNo');
                const decDate = document.getElementById('input-maDecisionDate');
                if (decNo && !decNo.value.trim()) {
                    decNo.setCustomValidity('يرجى إدخال رقم قرار معادلة الماجستير.');
                    decNo.reportValidity();
                    decNo.focus();
                    return false;
                } else if (decNo) {
                    decNo.setCustomValidity('');
                }
                if (decDate && !decDate.value) {
                    decDate.setCustomValidity('يرجى إدخال تاريخ قرار معادلة الماجستير.');
                    decDate.reportValidity();
                    decDate.focus();
                    return false;
                } else if (decDate) {
                    decDate.setCustomValidity('');
                }
            }
        } else if (step === 5) {
            // Step 5: الدكتوراه السورية
            const regDate = document.getElementById('input-phdRegDate');
            const defDate = document.getElementById('input-phdDefenseDate');
            const grantDate = document.getElementById('input-phdGrantDate');
            if (regDate && defDate && defDate.value <= regDate.value) {
                defDate.setCustomValidity('تاريخ المناقشة للدكتوراه يجب أن يكون بعد تاريخ التسجيل.');
                defDate.reportValidity();
                defDate.focus();
                return false;
            } else if (defDate) {
                defDate.setCustomValidity('');
            }
            if (defDate && grantDate && grantDate.value <= defDate.value) {
                grantDate.setCustomValidity('تاريخ الحصول على الدرجة يجب أن يكون بعد تاريخ المناقشة.');
                grantDate.reportValidity();
                grantDate.focus();
                return false;
            } else if (grantDate && grantDate.value && todayStr && grantDate.value > todayStr) {
                grantDate.setCustomValidity('تاريخ الحصول على الدرجة يجب أن يكون قبل أو يساوي اليوم الحالي.');
                grantDate.reportValidity();
                grantDate.focus();
                return false;
            } else if (grantDate) {
                grantDate.setCustomValidity('');
            }
        } else if (step === 6) {
            // Step 6: المرفقات المعيارية الموحدة للدكتوراه السورية
            const requiredAttachments = [
                { id: 'input-fileNationalId', name: '1. صورة عن الهوية الشخصية أو جواز السفر' },
                { id: 'input-fileHsCert', name: '2. نسخة مصدقة عن الشهادة الثانوية' },
                { id: 'input-fileBaCert', name: '3. مصدقة الإجازة الجامعية الأولى' },
                { id: 'input-fileMaCert', name: '4. نسخة مصدقة عن شهادة الماجستير' },
                { id: 'input-filePhdCert', name: '5. صورة عن شهادة الدكتوراه' },
                { id: 'input-filePhdCouncilDecisions', name: '6. صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه' },
                { id: 'input-fileThesisSummary', name: '7. ملخص أطروحة الدكتوراه (حتى 5MB)' },
                { id: 'input-filePhdFullThesis', name: '8. أطروحة الدكتوراه كاملة (حتى 10MB)' },
                { id: 'input-fileFeesReceipt', name: '9. إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة)' },
                { id: 'input-fileCv', name: '10. السيرة الذاتية للمرشح' },
                { id: 'input-fileUniRequest', name: '11. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة)' }
            ];

            const chkMaEq = document.getElementById('check-hasMaEquivalence');
            if (chkMaEq && chkMaEq.checked) {
                requiredAttachments.splice(4, 0, { id: 'input-fileMaDecision', name: 'صورة عن قرار معادلة شهادة الماجستير' });
            }

            for (const att of requiredAttachments) {
                const inputEl = document.getElementById(att.id);
                if (inputEl) {
                    const hasFile = inputEl.files && inputEl.files.length > 0;
                    const parentContainer = inputEl.closest('.col-md-6, .col-12');
                    const isAlreadyUploaded = parentContainer && (
                        parentContainer.querySelector('.badge.bg-success-subtle') !== null ||
                        parentContainer.querySelector('a[href*="storage"]') !== null
                    );

                    if (!hasFile && !isAlreadyUploaded) {
                        inputEl.setCustomValidity(`يرجى رفع ملف (${att.name}) بصيغة PDF للمتابعة.`);
                        inputEl.reportValidity();
                        inputEl.focus();
                        return false;
                    } else {
                        inputEl.setCustomValidity('');
                    }
                }
            }
        }

        return true;
    }

    function nextStep() {
        if (validateStep(currentStep)) {
            if (currentStep < totalSteps) {
                currentStep++;
                showStep(currentStep);
            }
        }
    }

    function prevStep() {
        if (currentStep > 1) {
            currentStep--;
            showStep(currentStep);
        }
    }

    function goToStep(targetStep) {
        if (targetStep < 1 || targetStep > totalSteps) return;
        if (targetStep < currentStep) {
            showStep(targetStep);
        } else {
            for (let s = currentStep; s < targetStep; s++) {
                if (!validateStep(s)) {
                    showStep(s);
                    return;
                }
            }
            showStep(targetStep);
        }
    }
    window.goToStep = goToStep;
    window.showStep = showStep;

    function triggerSaveDraft() {
        const form = document.getElementById('wizard-form');
        if (!form) return;

        form.querySelectorAll('input, select, textarea').forEach(function(el) {
            el.removeAttribute('required');
            el.setCustomValidity('');
        });

        const actionInput = document.getElementById('form-action-input');
        if (actionInput) actionInput.value = 'save_draft';

        const isDraftInput = document.getElementById('form-is-draft-input');
        if (isDraftInput) isDraftInput.value = '1';

        form.submit();
    }

    function formatDateDisplay(val) {
        if (!val || val === '-') return '-';
        const match = String(val).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (match) {
            return `${match[3]}/${match[2]}/${match[1]}`;
        }
        return val;
    }

    function populateReview() {
        const getVal = id => {
            const el = document.getElementById(id);
            if (!el) return '-';
            if (el.tagName === 'SELECT') {
                return el.options[el.selectedIndex] ? el.options[el.selectedIndex].text : '-';
            }
            return el.value || '-';
        };

        // Group 1
        document.getElementById('preview-fullName').textContent = getVal('input-fullName');
        document.getElementById('preview-fatherName').textContent = getVal('input-fatherName');
        document.getElementById('preview-motherName').textContent = getVal('input-motherName');
        document.getElementById('preview-nationalId').textContent = getVal('input-nationalId');
        document.getElementById('preview-dob').textContent = formatDateDisplay(getVal('input-dob'));
        document.getElementById('preview-jobTitle').textContent = getVal('input-jobTitle');
        document.getElementById('preview-gender').textContent = getVal('input-gender');
        document.getElementById('preview-email').textContent = getVal('input-email');
        document.getElementById('preview-mobile').textContent = getVal('input-mobile');
        document.getElementById('preview-address').textContent = getVal('input-address');

        // Group 2
        const hsCountry = document.getElementById('input-hsCountry');
        const hsTypeEl = document.getElementById('input-hsType');
        document.getElementById('preview-hsCountry').textContent = hsCountry ? (hsCountry.options[hsCountry.selectedIndex] ? hsCountry.options[hsCountry.selectedIndex].text : '-') : '-';
        document.getElementById('preview-hsType').textContent = (hsTypeEl && hsTypeEl.value === 'other') ? getVal('input-hsTypeOther') : getVal('input-hsType');
        document.getElementById('preview-hsDate').textContent = getVal('input-hsDate');

        // Group 3
        const baCountry = document.getElementById('input-baCountry');
        document.getElementById('preview-baCountry').textContent = baCountry ? (baCountry.options[baCountry.selectedIndex] ? baCountry.options[baCountry.selectedIndex].text : '-') : '-';
        document.getElementById('preview-baUni').textContent = getUniversityPreviewText('input-baCountry', 'input-baUniId', 'input-baUniText');
        document.getElementById('preview-baFaculty').textContent = getVal('input-baFaculty');
        document.getElementById('preview-baDept').textContent = getVal('input-baDept');
        document.getElementById('preview-baGenSpec').textContent = getVal('input-baGenSpec');
        document.getElementById('preview-baRank').textContent = getVal('input-baRank') || '-';
        document.getElementById('preview-baGrantDate').textContent = formatDateDisplay(getVal('input-baGrantDate'));

        // Group 4
        const maCountry = document.getElementById('input-maCountry');
        document.getElementById('preview-maCountry').textContent = maCountry ? (maCountry.options[maCountry.selectedIndex] ? maCountry.options[maCountry.selectedIndex].text : '-') : '-';
        document.getElementById('preview-maUni').textContent = getUniversityPreviewText('input-maCountry', 'input-maUniId', 'input-maUniOther');
        document.getElementById('preview-maDept').textContent = getVal('input-maDept');
        document.getElementById('preview-maGenSpec').textContent = getVal('input-maGenSpec');
        document.getElementById('preview-maSpec').textContent = getVal('input-maSpec');
        document.getElementById('preview-maGrantDate').textContent = formatDateDisplay(getVal('input-maGrantDate'));

        const chkMaEq = document.getElementById('check-hasMaEquivalence');
        const maDecContainer = document.getElementById('preview-maDecisionContainer');
        if (chkMaEq && chkMaEq.checked) {
            if (maDecContainer) maDecContainer.style.display = 'block';
            document.getElementById('preview-maDecisionNo').textContent = `رقم: ${getVal('input-maDecisionNo')} (تاريخ: ${formatDateDisplay(getVal('input-maDecisionDate'))})`;
        } else {
            if (maDecContainer) maDecContainer.style.display = 'none';
        }

        // Group 5: Syrian Doctorate
        const phdUni = document.getElementById('input-phdUniId');
        document.getElementById('preview-phdUni').textContent = phdUni ? (phdUni.options[phdUni.selectedIndex] ? phdUni.options[phdUni.selectedIndex].text : '-') : '-';
        document.getElementById('preview-phdRank').textContent = getVal('input-phdRank');
        document.getElementById('preview-phdFaculty').textContent = getVal('input-phdFaculty');
        document.getElementById('preview-phdDept').textContent = getVal('input-phdDept');
        document.getElementById('preview-phdGenSpec').textContent = getVal('input-phdGenSpec');
        document.getElementById('preview-phdSpec').textContent = getVal('input-phdSpec');
        document.getElementById('preview-phdSupervisor').textContent = getVal('input-phdSupervisor');
        document.getElementById('preview-phdRegDate').textContent = formatDateDisplay(getVal('input-phdRegDate'));
        document.getElementById('preview-phdDefDate').textContent = formatDateDisplay(getVal('input-phdDefenseDate'));
        document.getElementById('preview-phdGrantDate').textContent = formatDateDisplay(getVal('input-phdGrantDate'));
        document.getElementById('preview-phdThesisTitle').textContent = getVal('input-phdThesisTitle');

        // Group 6
        document.getElementById('preview-reqNo').textContent = getVal('input-reqNo');
        document.getElementById('preview-reqDate').textContent = formatDateDisplay(getVal('input-reqDate'));

        // Group 7: Attachments (الترتيب المعياري الموحد)
        const maEqRequired = !!(chkMaEq && chkMaEq.checked);
        const allAttachments = [
            { id: 'input-fileNationalId', name: '1. صورة عن الهوية الشخصية أو جواز السفر', req: true },
            { id: 'input-fileHsCert', name: '2. نسخة مصدقة عن الشهادة الثانوية', req: true },
            { id: 'input-fileBaCert', name: '3. مصدقة الإجازة الجامعية الأولى', req: true },
            { id: 'input-fileMaCert', name: '4. نسخة مصدقة عن شهادة الماجستير', req: true },
            ...(maEqRequired ? [{ id: 'input-fileMaDecision', name: 'صورة عن قرار معادلة شهادة الماجستير', req: true }] : []),
            { id: 'input-filePhdCert', name: '5. صورة عن شهادة الدكتوراه', req: true },
            { id: 'input-filePhdCouncilDecisions', name: '6. صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه', req: true },
            { id: 'input-fileThesisSummary', name: '7. ملخص أطروحة الدكتوراه (حتى 5MB)', req: true },
            { id: 'input-filePhdFullThesis', name: '8. أطروحة الدكتوراه كاملة (حتى 10MB)', req: true },
            { id: 'input-fileFeesReceipt', name: '9. إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة)', req: true },
            { id: 'input-fileCv', name: '10. السيرة الذاتية للمرشح', req: true },
            { id: 'input-fileUniRequest', name: '11. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة)', req: true },
            { id: 'input-fileIcdl', name: '12. شهادة ICDL', req: false },
            { id: 'input-fileEnglishTest', name: '13. شهادة اللغة الإنكليزية', req: false },
            { id: 'input-fileLibraryReceipt', name: '14. إيصال المكتبة الوطنية لاستلام الرسالة', req: false },
            { id: 'input-filePhdTranscript', name: '15. كشف علامات الدكتوراه', req: false },
            { id: 'input-fileOtherAttachments', name: '16. مرفقات أخرى', req: false }
        ];

        const listContainer = document.getElementById('preview-attachmentsList');
        if (listContainer) {
            listContainer.innerHTML = '';
            allAttachments.forEach(att => {
                const inputEl = document.getElementById(att.id);
                if (!inputEl) return;
                const hasFile = inputEl.files && inputEl.files.length > 0;
                const parentContainer = inputEl.closest('.col-md-6, .col-12');
                const isAlreadyUploaded = parentContainer && (
                    parentContainer.querySelector('.badge.bg-success-subtle') !== null ||
                    parentContainer.querySelector('a[href*="storage"]') !== null
                );
                
                const esc = (v) => String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                let statusHtml = '';
                if (hasFile) {
                    statusHtml = `<span class="badge bg-success-subtle text-success border border-success"><i class="fa-solid fa-check me-1"></i> جاهز للرفع: ${esc(inputEl.files[0].name)}</span>`;
                } else if (isAlreadyUploaded) {
                    const existingPdfLink = parentContainer ? parentContainer.querySelector('a[href*="storage"]') : null;
                    statusHtml = `<div class="d-inline-flex align-items-center gap-1"><span class="mohe-att-ok-icon" title="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>${existingPdfLink ? `<a href="${esc(existingPdfLink.getAttribute('href'))}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>` : ''}</div>`;
                } else if (att.req) {
                    statusHtml = `<span class="badge bg-danger-subtle text-danger border border-danger"><i class="fa-solid fa-xmark me-1"></i> لم يتم الإرفاق (مطلوب)</span>`;
                } else {
                    statusHtml = `<span class="badge bg-secondary-subtle text-muted border"><i class="fa-solid fa-minus me-1"></i> غير مرفق (اختياري)</span>`;
                }

                const col = document.createElement('div');
                col.className = 'col-md-6 d-flex justify-content-between align-items-center p-2 border-bottom';
                col.innerHTML = `<span><strong>${esc(att.name)}:</strong></span> ${statusHtml}`;
                listContainer.appendChild(col);
            });
        }
    }

    // Init on DOM ready
    document.addEventListener('DOMContentLoaded', () => {
        toggleHsTypeOther();
        updateBaUniversityInputs();
        updateMaUniversityInputs();

        const chkMaEq = document.getElementById('check-hasMaEquivalence');
        if (chkMaEq) toggleMaEquivalenceSection(chkMaEq);

        @php
            $initialStep = 1;
            if ($errors->any()) {
                $firstErrorKey = $errors->keys()[0] ?? '';
                if (str_starts_with($firstErrorKey, 'file_') || str_ends_with($firstErrorKey, '_file')) {
                    $initialStep = 6;
                } elseif (str_starts_with($firstErrorKey, 'hs_')) {
                    $initialStep = 2;
                } elseif (str_starts_with($firstErrorKey, 'ba_')) {
                    $initialStep = 3;
                } elseif (str_starts_with($firstErrorKey, 'ma_') || str_starts_with($firstErrorKey, 'has_ma_')) {
                    $initialStep = 4;
                } elseif (str_starts_with($firstErrorKey, 'phd_')) {
                    $initialStep = 5;
                }
            } elseif (request()->filled('step')) {
                $initialStep = (int)request('step');
            }
        @endphp

        const initialStep = {{ $initialStep }};
        showStep(initialStep);

        // Make stepper circles clickable
        document.querySelectorAll('.wizard-step').forEach((el, idx) => {
            el.style.cursor = 'pointer';
            el.addEventListener('click', function() {
                const targetStep = parseInt(this.getAttribute('data-step')) || (idx + 1);
                if (targetStep) {
                    goToStep(targetStep);
                }
            });
        });

        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function() {
                this.setCustomValidity('');
            });
        });

        const form = document.getElementById('wizard-form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const actionInput = document.getElementById('form-action-input');
                const isDraftInput = document.getElementById('form-is-draft-input');
                const submitter = e.submitter;
                if (IS_ADMIN_EDIT ||
                    (actionInput && actionInput.value === 'save_draft') ||
                    (isDraftInput && isDraftInput.value === '1') ||
                    (submitter && (submitter.value === 'save_draft' || submitter.value === 'admin_save'))) {
                    form.querySelectorAll('input, select, textarea').forEach(el => el.removeAttribute('required'));
                    return true;
                }

                const chkConfirm = document.getElementById('chkConfirm');
                if (chkConfirm && !chkConfirm.checked) {
                    e.preventDefault();
                    goToStep(7);
                    chkConfirm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    chkConfirm.focus();
                    chkConfirm.setCustomValidity('يرجى المصادقة على الإقرار بصحة البيانات للمتابعة.');
                    chkConfirm.reportValidity();
                    return false;
                } else if (chkConfirm) {
                    chkConfirm.setCustomValidity('');
                }

                // Remove required from all inputs to ensure smooth submission
                form.querySelectorAll('input, select, textarea').forEach(el => el.removeAttribute('required'));
                return true;
            });
        }
    });
</script>

@endsection
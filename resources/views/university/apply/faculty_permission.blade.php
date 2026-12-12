@extends(!empty($isAdminEdit) ? 'layouts.admin' : 'layouts.university')

@section('title', 'معاملة السماح بالتدريس - أعضاء الهيئة التدريسية')

@section('content')

@php
    $candidate = $draft ? $draft->candidate : null;
    $govEd = $govEdu ?? ($draft ? $draft->educations->first(function($e) { 
        return $e->thesis_title === 'عضو هيئة تدريسية في جامعة حكومية' || (optional($e->level)->name && str_contains(optional($e->level)->name, 'حكومية')); 
    }) : null);
    $phdEd = $phdEdu ?? ($draft ? ($draft->educations->first(function($e) use ($govEd) { 
        return $e->thesis_title === 'شهادة الدكتوراه' || ($e->education_level_id == 3 && $e->id !== optional($govEd)->id); 
    }) ?? $draft->educations->where('education_level_id', 3)->first() ?? $draft->educations->first()) : null);
    $phdEdu = $phdEd;
    $maEd = $draft ? $draft->educations->first(function($e) { 
        return $e->thesis_title === 'شهادة الماجستير' || ((optional($e->level)->name && str_contains(optional($e->level)->name, 'ماجستير')) || $e->education_level_id == 2); 
    }) : null;

    $existingFiles = [];
    if ($draft) {
        $typeToKeyMap = [
            \App\Models\LookupAttachmentType::ID_OR_PASSPORT                   => 'file_id_card',
            \App\Models\LookupAttachmentType::PHD_CERT                         => 'file_phd_cert',
            \App\Models\LookupAttachmentType::MASTER_CERT                      => 'file_ma_cert',
            \App\Models\LookupAttachmentType::GOV_UNIVERSITY_SERVICE_STATEMENT => 'file_service_statement',
            \App\Models\LookupAttachmentType::FACULTY_PERMISSION_FEE_RECEIPT   => 'file_payment',
            \App\Models\LookupAttachmentType::UNIVERSITY_REQUEST               => 'file_uni_request',
            \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS                => 'file_other_attachments',
        ];
        foreach ($draft->educations as $ed) {
            foreach ($ed->attachments as $att) {
                $tId = (int) ($att->attachment_type_id ?? 0);
                if (isset($typeToKeyMap[$tId])) {
                    $existingFiles[$typeToKeyMap[$tId]] = $att->file_path;
                }
            }
        }
    }

    $isAwaitingDocs = empty($isAdminEdit) && $draft && (
        $draft->status_id == 3 || 
        in_array($draft->status, ['بانتظار الوثائق', 'بانتظار استكمال الوثائق', 'بانتظار تصحيح الوثائق', 'بانتظار الوثائق الناقصة'])
    );
    $canSaveDraft = empty($isAdminEdit) && (!$draft || ($draft->status_id == 1 || $draft->status === 'مسودة'));
@endphp

@if(!empty($isAdminEdit))
    @include('university.apply.partials._admin_edit_banner', ['wizardTitle' => 'السماح بالتدريس (أعضاء الهيئة التدريسية)'])
@else
<!-- PAGE TITLE & BREADCRUMB -->
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('university.dashboard') }}">لوحة التحكم</a></li>
                <li class="breadcrumb-item"><a href="{{ route('university.apply.options') }}">نوع المعاملة</a></li>
                <li class="breadcrumb-item active text-muted" aria-current="page">معاملة السماح بالتدريس</li>
            </ol>
        </nav>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h3 class="headline-md text-prestigious mb-1" style="font-size: 1.5rem;">
                    <i class="fa-solid fa-chalkboard-user me-2" style="color: var(--heritage-gold);"></i> معاملة السماح بالتدريس (أعضاء الهيئة التدريسية)
                </h3>
                <p class="body-md text-muted mb-0">معاملة مخصصة حصراً للسادة أعضاء الهيئة التدريسية القائمين على رأس عملهم في الجامعات الحكومية السورية لطلب السماح بالتدريس في الجامعات الخاصة.</p>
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

        <!-- WIZARD PROGRESS STEPPERS (5 STEPS TOTAL) -->
        <div class="wizard-steps-container mb-5">
            <div class="wizard-steps">
                <div class="wizard-step active" data-step="1" id="step-node-1">
                    <div class="wizard-icon"><i class="fa-solid fa-user"></i></div>
                    <div class="wizard-label">1. المعلومات الشخصية</div>
                </div>
                <div class="wizard-step" data-step="2" id="step-node-2">
                    <div class="wizard-icon"><i class="fa-solid fa-building-columns"></i></div>
                    <div class="wizard-label">2. الجامعة الحكومية</div>
                </div>
                <div class="wizard-step" data-step="3" id="step-node-3">
                    <div class="wizard-icon"><i class="fa-solid fa-award"></i></div>
                    <div class="wizard-label">3. الشهادات العلمية</div>
                </div>
                <div class="wizard-step" data-step="4" id="step-node-4">
                    <div class="wizard-icon"><i class="fa-solid fa-paperclip"></i></div>
                    <div class="wizard-label">4. المرفقات المطلوبة</div>
                </div>
                <div class="wizard-step" data-step="5" id="step-node-5">
                    <div class="wizard-icon"><i class="fa-solid fa-print"></i></div>
                    <div class="wizard-label">5. المراجعة والإرسال</div>
                </div>
            </div>
        </div>

        <!-- Form Tag -->
        <form action="{{ !empty($isAdminEdit) ? $adminSubmitRoute : route('university.apply.faculty_permission.submit') }}" method="POST" enctype="multipart/form-data" id="wizard-form" novalidate>
            @csrf
            <input type="hidden" name="draft_id" value="{{ optional($draft)->id }}">
            <input type="hidden" name="action" id="form-action-input" value="submit_final">
            <input type="hidden" name="is_draft" id="form-is-draft-input" value="0">

            {{-- =========================================================================
                 STEP 1: PERSONAL DETAILS & UNIVERSITY EVALUATION REQUEST
            ========================================================================= --}}
            <div class="form-section active" id="step-1">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-user fs-5" style="color: var(--heritage-gold);"></i> الخطوة 1: المعلومات الشخصية وبيانات كتاب طلب التقييم الصادر عن الجامعة
                </h5>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">اسم المرشح </label><span class="text-danger"> *</span>
                        <input type="text" name="full_name" id="input-fullName" class="form-control academic-input" placeholder="الاسم والنسبة" value="{{ old('full_name', optional($candidate)->full_name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">اسم الأب </label><span class="text-danger"> *</span>
                        <input type="text" name="father_name" id="input-fatherName" class="form-control academic-input" placeholder="اسم الأب" value="{{ old('father_name', optional($candidate)->father_name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">اسم الأم </label><span class="text-danger"> *</span>
                        <input type="text" name="mother_name" id="input-motherName" class="form-control academic-input" placeholder="اسم الأم" value="{{ old('mother_name', optional($candidate)->mother_name) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الجنسية </label><span class="text-danger"> *</span>
                        <select name="nationality_id" id="input-nationality" class="form-select academic-input" required>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ old('nationality_id', optional($candidate)->nationality_id ?? 1) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="is_syrian" id="input-isSyrian" value="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الرقم الوطني أو رقم جواز السفر </label><span class="text-danger"> *</span>
                        @php
                            $draftNatId = optional($candidate)->national_id;
                            if ($draftNatId && str_starts_with($draftNatId, 'TMP-')) {
                                $draftNatId = '';
                            }
                        @endphp
                        <input type="text" name="national_id" id="input-nationalId" class="form-control academic-input" placeholder="الرقم الوطني (11 رقماً) أو رقم جواز السفر" value="{{ old('national_id', $draftNatId) }}" maxlength="20" minlength="5" pattern="[A-Za-z0-9\-]{5,20}" oninput="this.value = this.value.replace(/[^A-Za-z0-9\-]/g, ''); this.setCustomValidity('');" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">تاريخ الميلاد </label><span class="text-danger"> *</span>
                        <input type="date" name="dob" id="input-dob" class="form-control academic-input" value="{{ old('dob', optional($candidate)->dob ? \Carbon\Carbon::parse($candidate->dob)->format('Y-m-d') : '') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الجنس </label><span class="text-danger"> *</span>
                        <select name="gender" id="input-gender" class="form-select academic-input" required>
                            <option value="ذكر" {{ old('gender', optional($candidate)->gender) == 'ذكر' ? 'selected' : '' }}>ذكر</option>
                            <option value="أنثى" {{ old('gender', optional($candidate)->gender) == 'أنثى' ? 'selected' : '' }}>أنثى</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الهاتف المحمول </label><span class="text-danger"> *</span>
                        <input type="text" name="mobile" id="input-mobile" class="form-control academic-input" inputmode="numeric" placeholder="09xxxxxxxx (10 أرقام فقط)" minlength="10" maxlength="10" pattern="[0-9]{10}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10); this.setCustomValidity('');" value="{{ old('mobile', optional($candidate)->mobile) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label label-sm fw-bold">الهاتف الأرضي <span class="text-muted fw-normal fs-8">(اختياري - أرقام فقط)</span></label>
                        <input type="text" name="phone" id="input-phone" class="form-control academic-input" inputmode="numeric" placeholder="011xxxxxxx" maxlength="20" pattern="[0-9]+" oninput="this.value = this.value.replace(/[^0-9]/g, ''); this.setCustomValidity('');" value="{{ old('phone', optional($candidate)->phone) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">البريد الإلكتروني </label><span class="text-danger"> *</span>
                        <input type="email" name="email" id="input-email" class="form-control academic-input" placeholder="name@example.com" value="{{ old('email', optional($candidate)->email ?: (empty($isAdminEdit) ? (Auth::user()?->email ?? '') : '')) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">عنوان الإقامة الحالي بالتفصيل </label><span class="text-danger"> *</span>
                        <input type="text" name="address" id="input-address" class="form-control academic-input" placeholder="المحافظة - المدينة - الشارع - البناء" value="{{ old('address', optional($candidate)->address) }}" required>
                    </div>

                    <!-- UNIVERSITY EVALUATION REQUEST LETTER DETAILS -->
                    <div class="col-12 mt-4">
                        <div class="card p-3.5 shadow-sm border-0" style="background-color: var(--surface-container-low); border-right: 4px solid var(--heritage-gold) !important; border-radius: 4px;">
                            <h6 class="fw-bold mb-3" style="color: var(--primary-container);">
                                <i class="fa-solid fa-file-signature me-1.5" style="color: var(--heritage-gold);"></i> بيانات كتاب طلب التقييم الصادر عن الجامعة
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label label-sm fw-bold">رقم كتاب طلب التقييم الصادر عن الجامعة </label><span class="text-danger"> *</span>
                                    <input type="text" name="req_no" id="input-reqNo" class="form-control academic-input" placeholder="أدخل رقم كتاب الجامعة" value="{{ old('req_no', optional($draft)->new_uni_request_no) }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label label-sm fw-bold">تاريخ كتاب طلب التقييم الصادر عن الجامعة </label><span class="text-danger"> *</span>
                                    <input type="date" name="req_date" id="input-reqDate" class="form-control academic-input" value="{{ old('req_date', optional($draft)->new_uni_request_date ? \Carbon\Carbon::parse($draft->new_uni_request_date)->format('Y-m-d') : '') }}" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
                 STEP 2: PUBLIC UNIVERSITY EMPLOYMENT & ACADEMIC RANK
            ========================================================================= --}}
            <div class="form-section" id="step-2" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-building-columns fs-5" style="color: var(--heritage-gold);"></i> الخطوة 2: بيانات التعيين والصفة في الجامعة الحكومية السورية
                </h5>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">الجامعة الحكومية السورية التابع لها </label><span class="text-danger"> *</span>
                        @php
                            $selectedGovUniId = old('gov_university_id', optional($govEd)->university_id);
                            $selectedGovUniName = optional(optional($govEd)->university)->name ?? '';
                        @endphp
                        <select name="gov_university_id" id="input-govUniId" class="form-select academic-input" data-saved-val="{{ $selectedGovUniId }}" required>
                            <option value="">-- اختر الجامعة الحكومية السورية --</option>
                            @foreach($govUniversities as $gu)
                                <option value="{{ $gu->id }}" {{ ($selectedGovUniId == $gu->id || (!empty($selectedGovUniName) && $selectedGovUniName == $gu->name)) ? 'selected' : '' }}>{{ $gu->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">الرتبة / الصفة الأكاديمية بالجامعة الحكومية </label><span class="text-danger"> *</span>
                        <select name="academic_rank" id="input-academicRank" class="form-select academic-input" required>
                            <option value="">-- اختر الرتبة الأكاديمية --</option>
                            <option value="مدرس" {{ old('academic_rank', optional($govEd)->rank) == 'مدرس' ? 'selected' : '' }}>مدرس</option>
                            <option value="أستاذ مساعد" {{ old('academic_rank', optional($govEd)->rank) == 'أستاذ مساعد' ? 'selected' : '' }}>أستاذ مساعد</option>
                            <option value="أستاذ" {{ old('academic_rank', optional($govEd)->rank) == 'أستاذ' ? 'selected' : '' }}>أستاذ</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">الكلية التابع لها بالجامعة الحكومية </label><span class="text-danger"> *</span>
                        <input type="text" name="gov_faculty" id="input-govFaculty" class="form-control academic-input" placeholder="مثال: كلية التربية / كلية الاقتصاد" value="{{ old('gov_faculty', optional($govEd)->faculty ?: optional($govEd)->general_specialization) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label label-sm fw-bold">القسم التابع له بالجامعة الحكومية </label><span class="text-danger"> *</span>
                        <input type="text" name="gov_department" id="input-govDept" class="form-control academic-input" placeholder="مثال: قسم أصول التربية / قسم إدارة الأعمال" value="{{ old('gov_department', optional($govEd)->department ?: optional($govEd)->exact_specialization) }}" required>
                    </div>

                    <div class="col-12 mt-3">
                        <div class="alert alert-warning py-2.5 px-3 border-0 rounded d-flex align-items-center gap-2 mb-0" style="background-color: #FFFBEB; color: #B45309; font-size: 0.88rem;">
                            <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                            <span><strong>ملاحظة هامة:</strong> عضو الهيئة التدريسية يجب أن يكون مدرساً في إحدى الجامعات الحكومية السورية التسع المعتمدة، وأن تطابق بيانات الكلية والقسم بيان الوضع أو البطاقة الذاتية الصادرة عن الجامعة الحكومية.</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
                 STEP 3: SCIENTIFIC DEGREES (DOCTORATE ONLY — MASTER CERT ONLY IN STEP 4)
            ========================================================================= --}}
            <div class="form-section" id="step-3" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-graduation-cap fs-5" style="color: var(--heritage-gold);"></i> الخطوة 3: الشهادات العلمية (بيانات شهادة الدكتوراه)
                </h5>

                <!-- Primary Qualification: PhD Degree -->
                <div class="card p-3.5 mb-3 shadow-sm border-0" style="background-color: var(--surface-container-low); border-right: 4px solid var(--heritage-gold) !important; border-radius: 4px;">
                    <h6 class="fw-bold mb-3" style="color: var(--primary-container);">
                        <i class="fa-solid fa-certificate me-1.5" style="color: var(--heritage-gold);"></i> بيانات شهادة الدكتوراه
                    </h6>
                    @php
                        $savedPhdCountryId = (int) old('phd_country_id', optional($phdEd)->country_id ?? ($syriaId ?? 1));
                        $isPhdSyriaInitial = ($savedPhdCountryId === (int) ($syriaId ?? 1));
                        $savedPhdUniId = old('phd_university_id', $phdEdu->university_id ?? ($phdEd->university_id ?? ''));
                        $savedPhdUniOther = old('phd_university_other', $phdEdu->university_other ?? ($phdEd->university_other ?? ''));
                        $savedPhdUniName = optional(optional($phdEdu ?? $phdEd)->university)->name ?? '';
                    @endphp
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label label-sm fw-bold">الدولة المانحة لشهادة الدكتوراه </label><span class="text-danger"> *</span>
                            <select name="phd_country_id" id="input-phdCountryId" class="form-select academic-input" onchange="syncPhdUniversityByCountry()" required>
                                @foreach($countries as $c)
                                    <option value="{{ $c->id }}" {{ $savedPhdCountryId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6" id="phd_uni_select_div" style="display: {{ $isPhdSyriaInitial ? 'block' : 'none' }};">
                            <label class="form-label label-sm fw-bold">الجامعة المانحة لشهادة الدكتوراه (الجامعات الحكومية السورية التسع) </label><span class="text-danger"> *</span>
                            <select name="phd_university_id" id="input-phdUniId" class="form-select academic-input" data-saved-val="{{ $savedPhdUniId }}" {{ $isPhdSyriaInitial ? 'required' : '' }}>
                                <option value="">-- اختر الجامعة الحكومية السورية --</option>
                                @foreach($govUniversities as $uni)
                                    <option value="{{ $uni->id }}" {{ ($savedPhdUniId == $uni->id || (!empty($savedPhdUniName) && $savedPhdUniName == $uni->name)) ? 'selected' : '' }}>
                                        {{ $uni->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6" id="phd_uni_other_div" style="display: {{ !$isPhdSyriaInitial ? 'block' : 'none' }};">
                            <label class="form-label label-sm fw-bold">الجامعة المانحة لشهادة الدكتوراه </label><span class="text-danger"> *</span>
                            <input type="text" name="phd_university_other" id="input-phdUniOther" class="form-control academic-input" placeholder="أدخل اسم الجامعة المانحة خارج سوريا" value="{{ $savedPhdUniOther }}" {{ !$isPhdSyriaInitial ? 'required' : '' }}>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label label-sm fw-bold">الكلية المانحة للدكتوراه </label><span class="text-danger"> *</span>
                            <input type="text" name="phd_faculty" id="input-phdFaculty" class="form-control academic-input" placeholder="مثال: كلية الهندسة المعلوماتية" value="{{ old('phd_faculty', optional($phdEd)->faculty) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label label-sm fw-bold">القسم المانح للدكتوراه </label><span class="text-danger"> *</span>
                            <input type="text" name="phd_department" id="input-phdDept" class="form-control academic-input" placeholder="مثال: قسم هندسة البرمجيات ونظم المعلومات" value="{{ old('phd_department', optional($phdEd)->department) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label label-sm fw-bold">الاختصاص العام </label><span class="text-danger"> *</span>
                            <input type="text" name="phd_general_specialization" id="input-phdGenSpec" class="form-control academic-input" placeholder="مثال: الهندسة المعلوماتية" value="{{ old('phd_general_specialization', optional($phdEd)->general_specialization) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label label-sm fw-bold">الاختصاص الدقيق </label><span class="text-danger"> *</span>
                            <input type="text" name="phd_specialization" id="input-phdSpec" class="form-control academic-input" placeholder="مثال: هندسة البرمجيات والنظم الذكية" value="{{ old('phd_specialization', optional($phdEd)->exact_specialization ?: optional($phdEd)->section_name) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label label-sm fw-bold">تاريخ / سنة منح شهادة الدكتوراه </label><span class="text-danger"> *</span>
                            <input type="date" name="phd_grant_date" id="input-phdGrantDate" class="form-control academic-input" max="{{ date('Y-m-d') }}" value="{{ old('phd_grant_date', optional($phdEd)->grant_date ? \Carbon\Carbon::parse($phdEd->grant_date)->format('Y-m-d') : '') }}" required>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info py-2.5 px-3 border-0 rounded d-flex align-items-center gap-2 mb-0" style="background-color: #f0f9ff; color: #0c4a6e; font-size: 0.88rem;">
                    <i class="fa-solid fa-circle-info fs-5"></i>
                    <span><strong>ملاحظة:</strong> في معاملة السماح بالتدريس يُكتفى بإرفاق <strong>صورة عن شهادة الماجستير</strong> ضمن المرفقات المطلوبة في الخطوة الرابعة دون الحاجة لإدخال تفاصيلها هنا.</span>
                </div>
            </div>

            {{-- =========================================================================
                 STEP 4: REQUIRED ATTACHMENTS (OFFICIAL CHECKLIST — 6 REQUIRED + 1 OPTIONAL)
            ========================================================================= --}}
            <div class="form-section" id="step-4" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-paperclip fs-5" style="color: var(--heritage-gold);"></i> الخطوة 4: المرفقات والمستندات الثبوتية المطلوبة (السماح بالتدريس) - PDF فقط (2 ميغا بحد أقصى للملف)
                </h5>

                <div class="row g-3">
                    <!-- 1. صورة عن الهوية الشخصية أو جواز السفر -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">1. صورة عن الهوية الشخصية أو جواز السفر <span class="text-danger">*</span></label>
                            <input type="file" name="file_id_card" id="input-fileIdCard" data-max-mb="2" class="form-control academic-input" accept=".pdf" {{ empty($existingFiles['file_id_card']) ? 'required' : '' }}>
                            @if(!empty($existingFiles['file_id_card']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_id_card']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 2. صورة عن شهادة الدكتوراه -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">2. صورة عن شهادة الدكتوراه <span class="text-danger">*</span></label>
                            <input type="file" name="file_phd_cert" id="input-filePhdCert" data-max-mb="2" class="form-control academic-input" accept=".pdf" {{ empty($existingFiles['file_phd_cert']) ? 'required' : '' }}>
                            @if(!empty($existingFiles['file_phd_cert']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_phd_cert']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 3. صورة عن شهادة الماجستير (مطلوب) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">3. صورة عن شهادة الماجستير <span class="text-danger">*</span></label>
                            <input type="file" name="file_ma_cert" id="input-fileMaCert" data-max-mb="2" class="form-control academic-input" accept=".pdf" {{ empty($existingFiles['file_ma_cert']) ? 'required' : '' }}>
                            @if(!empty($existingFiles['file_ma_cert']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_ma_cert']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 4. بيان وضع أو بطاقة ذاتية من الجامعة الحكومية -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">4. بيان وضع أو بطاقة ذاتية من الجامعة الحكومية <span class="text-danger">*</span></label>
                            <input type="file" name="file_service_statement" id="input-fileServiceStatement" data-max-mb="2" class="form-control academic-input" accept=".pdf" {{ empty($existingFiles['file_service_statement']) ? 'required' : '' }}>
                            @if(!empty($existingFiles['file_service_statement']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_service_statement']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 5. إيصال تسديد رسم السماح بالتدريس (20,000 ل.س جديدة) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">5. إيصال تسديد رسم السماح بالتدريس (20,000 ل.س جديدة) <span class="text-danger">*</span></label>
                            <input type="file" name="file_payment" id="input-filePayment" data-max-mb="2" class="form-control academic-input" accept=".pdf" {{ empty($existingFiles['file_payment']) ? 'required' : '' }}>
                            @if(!empty($existingFiles['file_payment']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_payment']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 6. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">6. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة) <span class="text-danger">*</span></label>
                            <input type="file" name="file_uni_request" id="input-fileUniRequest" data-max-mb="2" class="form-control academic-input" accept=".pdf" {{ empty($existingFiles['file_uni_request']) ? 'required' : '' }}>
                            @if(!empty($existingFiles['file_uni_request']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_uni_request']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 7. مرفقات أخرى (اختياري) -->
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold">7. مرفقات أخرى <span class="text-muted fs-8 fw-normal">(اختياري)</span></label>
                            <input type="file" name="file_other_attachments" id="input-fileOtherAttachments" data-max-mb="2" class="form-control academic-input" accept=".pdf">
                            @if(!empty($existingFiles['file_other_attachments']))
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً"><i class="fa-solid fa-circle-check"></i></span>
                                    <a href="{{ asset('storage/' . $existingFiles['file_other_attachments']) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي"><i class="fa-regular fa-file-pdf"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
                 STEP 5: REVIEW & FINAL SUBMISSION
            ========================================================================= --}}
            <div class="form-section" id="step-5" style="display: none;">
                <h5 class="fw-bold border-bottom pb-2 mb-4 d-flex align-items-center gap-2" style="color: var(--primary-container); border-bottom-color: var(--outline-variant) !important;">
                    <i class="fa-solid fa-clipboard-check fs-5" style="color: var(--heritage-gold);"></i> الخطوة 5: مراجعة وتدقيق بيانات الطلب قبل الإرسال النهائي
                </h5>
                
                <p class="label-md text-muted mb-4">يرجى مراجعة كافة البيانات المدخلة قبل النقر على زر إنهاء الإرسال. يمكنك التعديل والرجوع لأي خطوة سابقة.</p>

                <div class="card p-4 shadow-sm border-0 mb-4" style="border-top: 3px solid var(--heritage-gold) !important; border-radius: 4px; border: 1px solid var(--outline-variant) !important; background-color: #ffffff;">
                    <div class="text-center pb-3 mb-4 border-bottom" style="border-bottom-color: var(--outline-variant) !important;">
                        <h4 class="fw-bold mb-1" style="color: var(--primary-container);">تقرير طلب سماح بالتدريس لعضو هيئة تدريسية</h4>
                        <div class="text-muted fw-bold label-sm">مجلس التعليم العالي - وزارة التعليم العالي والبحث العلمي</div>
                    </div>

                    <div class="row g-4">
                        
                        <!-- Group 1: Personal Info -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-user me-1" style="color: var(--heritage-gold);"></i> 1. البيانات الشخصية لعضو الهيئة التدريسية:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(1)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4"><strong>اسم المرشح:</strong> <span id="preview-fullName">---</span></div>
                                <div class="col-md-4"><strong>اسم الأب:</strong> <span id="preview-fatherName">---</span></div>
                                <div class="col-md-4"><strong>اسم الأم:</strong> <span id="preview-motherName">---</span></div>
                                <div class="col-md-4"><strong>الجنسية:</strong> <span id="preview-nationality">---</span></div>
                                <div class="col-md-4"><strong>الرقم الوطني / جواز السفر:</strong> <span id="preview-nationalId">---</span></div>
                                <div class="col-md-4"><strong>تاريخ الميلاد:</strong> <span id="preview-dob">---</span></div>
                                <div class="col-md-4"><strong>الجنس:</strong> <span id="preview-gender">---</span></div>
                                <div class="col-md-4"><strong>رقم الموبايل:</strong> <span id="preview-mobile">---</span></div>
                                <div class="col-md-4"><strong>الهاتف الأرضي:</strong> <span id="preview-phone">---</span></div>
                                <div class="col-md-6"><strong>البريد الإلكتروني:</strong> <span id="preview-email">---</span></div>
                                <div class="col-md-6"><strong>مكان الإقامة والعنوان:</strong> <span id="preview-address">---</span></div>
                            </div>
                        </div>

                        <!-- Group 2: University Evaluation Request -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-file-signature me-1" style="color: var(--heritage-gold);"></i> 2. كتاب طلب التقييم الصادر عن الجامعة الخاصة:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(1)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><strong>رقم كتاب الجامعة:</strong> <span id="preview-reqNo">---</span></div>
                                <div class="col-md-6"><strong>تاريخ كتاب الجامعة:</strong> <span id="preview-reqDate">---</span></div>
                            </div>
                        </div>

                        <!-- Group 3: Public University Info -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-building-columns me-1" style="color: var(--heritage-gold);"></i> 3. بيانات الجامعة الحكومية والصفة الوظيفية:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(2)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><strong>الجامعة الحكومية:</strong> <span id="preview-govUni">---</span></div>
                                <div class="col-md-6"><strong>الرتبة الأكاديمية:</strong> <span id="preview-academicRank">---</span></div>
                                <div class="col-md-6"><strong>الكلية:</strong> <span id="preview-govFaculty">---</span></div>
                                <div class="col-md-6"><strong>القسم / الاختصاص:</strong> <span id="preview-govDept">---</span></div>
                            </div>
                        </div>

                        <!-- Group 4: Scientific Degrees -->
                        <div class="col-12 border-bottom pb-3" style="border-bottom-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-graduation-cap me-1" style="color: var(--heritage-gold);"></i> 4. الشهادات والمؤهلات العلمية:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(3)" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="card p-3 border-0" style="background-color: #ffffff;">
                                <strong class="mb-2 d-block text-primary"><i class="fa-solid fa-certificate me-1"></i> درجة الدكتوراه:</strong>
                                <div class="row g-2">
                                    <div class="col-md-4"><strong>الدولة المانحة:</strong> <span id="preview-phdCountry">---</span></div>
                                    <div class="col-md-4"><strong>الجامعة المانحة:</strong> <span id="preview-phdUni">---</span></div>
                                    <div class="col-md-4"><strong>تاريخ / سنة المنح:</strong> <span id="preview-phdGrantDate">---</span></div>
                                    <div class="col-md-4"><strong>الكلية المانحة:</strong> <span id="preview-phdFaculty">---</span></div>
                                    <div class="col-md-4"><strong>القسم:</strong> <span id="preview-phdDept">---</span></div>
                                    <div class="col-md-4"><strong>الاختصاص العام:</strong> <span id="preview-phdGenSpec">---</span></div>
                                    <div class="col-md-4"><strong>الاختصاص الدقيق:</strong> <span id="preview-phdSpec">---</span></div>
                                </div>
                            </div>
                        </div>

                        <!-- Group 5: Uploaded Documents Summary -->
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0" style="color: var(--primary-container);"><i class="fa-solid fa-folder-open me-1" style="color: var(--heritage-gold);"></i> 5. الوثائق والمستندات المرفقة:</h6>
                                <button type="button" class="mohe-icon-btn" onclick="goToStep(4)" title="تعديل المرفقات" aria-label="تعديل المرفقات"><i class="fa-solid fa-pen" style="font-size: 0.74rem;"></i></button>
                            </div>
                            <div class="row g-2" id="preview-attachmentsList">
                                <!-- يتم إدراجه تلقائياً عبر JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Final check warning confirmation -->
                <div class="mohe-declaration-box">
                    <label class="mohe-declaration-label" for="chkConfirm">
                        <input class="form-check-input mohe-declaration-checkbox" type="checkbox" id="chkConfirm" required>
                        <span>نصادق نحن في إدارة الجامعة على صحة كافة البيانات والوثائق المرفقة أعلاه، وأن المرشح عضو هيئة تدريسية قائم على رأس عمله في الجامعة الحكومية المذكورة.</span>
                    </label>
                </div>
            </div>

            {{-- =========================================================================
                 BUTTONS NAVIGATION FOOTER
            ========================================================================= --}}
            <div class="mohe-wiz-nav-bar">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn mohe-wiz-btn mohe-wiz-btn-secondary" id="btn-prev" onclick="changeStep(-1)" style="display: none;">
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

                    <button type="button" class="btn mohe-wiz-btn mohe-wiz-btn-primary" id="btn-next" onclick="changeStep(1)">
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

            @include('university.apply.partials._dynamic_tx_config', ['txTrackKey' => 'faculty_permission'])
        </form>
    </div>
</div>

<script>
    const IS_ADMIN_EDIT = @json(!empty($isAdminEdit));
    let currentStep = 1;
    const totalSteps = 5;
    let hasVisitedReview = {{ optional($draft)->id ? 'true' : 'false' }};

    function showStep(step) {
        currentStep = step;

        for (let i = 1; i <= totalSteps; i++) {
            const section = document.getElementById('step-' + i);
            if (section) {
                if (i === step) {
                    section.style.display = 'block';
                    section.classList.add('active');
                } else {
                    section.style.display = 'none';
                    section.classList.remove('active');
                }
            }
        }

        // Update step indicators
        const stepEls = document.querySelectorAll('.wizard-step');
        stepEls.forEach(el => {
            const stepNum = parseInt(el.getAttribute('data-step'));
            if (stepNum < step) {
                el.className = 'wizard-step completed';
            } else if (stepNum === step) {
                el.className = 'wizard-step active';
            } else {
                el.className = 'wizard-step';
            }
        });

        // Toggle buttons
        const btnPrev = document.getElementById('btn-prev');
        const spacerPrev = document.getElementById('spacer-prev');
        const btnNext = document.getElementById('btn-next');
        const btnSubmit = document.getElementById('btn-submit');
        const btnQuickReview = document.getElementById('btn-quick-review');

        if (step > 1) {
            btnPrev.style.display = 'inline-block';
            if (spacerPrev) spacerPrev.style.display = 'none';
        } else {
            btnPrev.style.display = 'none';
            if (spacerPrev) spacerPrev.style.display = 'block';
        }

        if (step === totalSteps) {
            hasVisitedReview = true;
            btnNext.style.display = 'none';
            btnSubmit.style.display = 'inline-block';
            if (btnQuickReview) btnQuickReview.style.display = 'none';
            try {
                populateReview();
            } catch (err) {
                console.error('Error populating review:', err);
            }
        } else {
            btnNext.style.display = 'inline-block';
            btnSubmit.style.display = 'none';
            if (btnQuickReview) {
                btnQuickReview.style.display = hasVisitedReview ? 'inline-block' : 'none';
            }
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function quickReturnToReview() {
        if (validateCurrentStep(currentStep)) {
            showStep(totalSteps);
        }
    }

    function changeStep(delta) {
        const newStep = currentStep + delta;
        if (delta > 0) {
            if (!validateCurrentStep(currentStep)) {
                return;
            }
        }
        if (newStep >= 1 && newStep <= totalSteps) {
            showStep(newStep);
        }
    }

    function goToStep(targetStep) {
        if (targetStep < 1 || targetStep > totalSteps) return;
        if (targetStep < currentStep) {
            showStep(targetStep);
        } else {
            for (let s = currentStep; s < targetStep; s++) {
                if (!validateCurrentStep(s)) {
                    showStep(s);
                    return;
                }
            }
            showStep(targetStep);
        }
    }
    window.goToStep = goToStep;
    window.showStep = showStep;

    function validateCurrentStep(step) {
        if (IS_ADMIN_EDIT) return true;
        const section = document.getElementById('step-' + step);
        if (!section) return true;

        const inputs = section.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;
        let firstInvalid = null;

        inputs.forEach(input => {
            // Check if file input has existing uploaded badge
            if (input.type === 'file') {
                const parentDiv = input.closest('.border.rounded') || input.closest('.col-md-6') || input.closest('.col-12') || input.parentElement;
                if (parentDiv && parentDiv.querySelector('.badge.bg-success-subtle')) {
                    input.setCustomValidity('');
                    return;
                }
            }

            if (!input.checkValidity()) {
                isValid = false;
                if (!firstInvalid) firstInvalid = input;
            }
        });

        if (!isValid && firstInvalid) {
            firstInvalid.reportValidity();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalid.focus();
            return false;
        }

        return true;
    }

    const SYRIA_COUNTRY_ID = {{ (int) ($syriaId ?? 1) }};

    function syncPhdUniversityByCountry() {
        const countrySelect = document.getElementById('input-phdCountryId');
        const selectDiv = document.getElementById('phd_uni_select_div');
        const otherDiv = document.getElementById('phd_uni_other_div');
        const uniSelect = document.getElementById('input-phdUniId');
        const uniOther = document.getElementById('input-phdUniOther');
        if (!countrySelect || !selectDiv || !otherDiv || !uniSelect || !uniOther) return;

        const isSyria = parseInt(countrySelect.value, 10) === SYRIA_COUNTRY_ID;
        if (isSyria) {
            selectDiv.style.display = 'block';
            otherDiv.style.display = 'none';
            uniSelect.required = true;
            uniSelect.disabled = false;
            uniOther.required = false;
            uniOther.setCustomValidity('');
        } else {
            selectDiv.style.display = 'none';
            otherDiv.style.display = 'block';
            uniSelect.required = false;
            uniSelect.setCustomValidity('');
            uniOther.required = true;
            uniOther.disabled = false;
        }
    }

    function populateReview() {
        const form = document.getElementById('wizard-form');
        
        // Step 1: Personal & Uni Request
        document.getElementById('preview-fullName').textContent = form.full_name.value || '---';
        document.getElementById('preview-fatherName').textContent = form.father_name.value || '---';
        document.getElementById('preview-motherName').textContent = form.mother_name.value || '---';
        const natSelect = form.nationality_id;
        document.getElementById('preview-nationality').textContent = natSelect.options[natSelect.selectedIndex]?.text || '---';
        document.getElementById('preview-nationalId').textContent = form.national_id.value || '---';
        document.getElementById('preview-dob').textContent = form.dob.value || '---';
        document.getElementById('preview-gender').textContent = form.gender.value || '---';
        document.getElementById('preview-mobile').textContent = form.mobile.value || '---';
        document.getElementById('preview-phone').textContent = form.phone.value || '---';
        document.getElementById('preview-email').textContent = form.email.value || '---';
        document.getElementById('preview-address').textContent = form.address.value || '---';

        document.getElementById('preview-reqNo').textContent = form.req_no.value || '---';
        document.getElementById('preview-reqDate').textContent = form.req_date.value || '---';

        // Step 2: Gov Uni
        const govUniSelect = form.gov_university_id;
        document.getElementById('preview-govUni').textContent = govUniSelect.options[govUniSelect.selectedIndex]?.text || '---';
        document.getElementById('preview-academicRank').textContent = form.academic_rank.value || '---';
        document.getElementById('preview-govFaculty').textContent = form.gov_faculty.value || '---';
        document.getElementById('preview-govDept').textContent = form.gov_department.value || '---';

        // Step 3: PhD Only
        const phdCountrySelect = form.phd_country_id;
        const isPhdSyria = phdCountrySelect && parseInt(phdCountrySelect.value, 10) === SYRIA_COUNTRY_ID;
        if (phdCountrySelect && document.getElementById('preview-phdCountry')) {
            document.getElementById('preview-phdCountry').textContent = phdCountrySelect.options[phdCountrySelect.selectedIndex]?.text || '---';
        }
        const phdUniSelect = form.phd_university_id;
        const phdUniText = isPhdSyria
            ? (phdUniSelect.options[phdUniSelect.selectedIndex]?.text || '---')
            : (form.phd_university_other.value || '---');
        document.getElementById('preview-phdUni').textContent = phdUniText || '---';
        document.getElementById('preview-phdGrantDate').textContent = form.phd_grant_date.value || '---';
        document.getElementById('preview-phdFaculty').textContent = form.phd_faculty.value || '---';
        document.getElementById('preview-phdDept').textContent = form.phd_department.value || '---';
        if (document.getElementById('preview-phdGenSpec')) {
            document.getElementById('preview-phdGenSpec').textContent = form.phd_general_specialization.value || '---';
        }
        document.getElementById('preview-phdSpec').textContent = form.phd_specialization.value || '---';

        // Step 4: Attachments preview (6 مطلوبة شاملة صورة الماجستير + 1 اختياري)
        const allAttachments = [
            { id: 'input-fileIdCard', name: '1. صورة عن الهوية الشخصية أو جواز السفر', req: true },
            { id: 'input-filePhdCert', name: '2. صورة عن شهادة الدكتوراه', req: true },
            { id: 'input-fileMaCert', name: '3. صورة عن شهادة الماجستير', req: true },
            { id: 'input-fileServiceStatement', name: '4. بيان وضع أو بطاقة ذاتية من الجامعة الحكومية', req: true },
            { id: 'input-filePayment', name: '5. إيصال تسديد رسم السماح بالتدريس (20,000 ل.س جديدة)', req: true },
            { id: 'input-fileUniRequest', name: '6. طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة)', req: true },
            { id: 'input-fileOtherAttachments', name: '7. مرفقات أخرى', req: false }
        ];

        const listContainer = document.getElementById('preview-attachmentsList');
        if (listContainer) {
            listContainer.innerHTML = '';
            allAttachments.forEach(att => {
                const inputEl = document.getElementById(att.id);
                if (!inputEl) return;
                const hasFile = inputEl.files && inputEl.files.length > 0;
                const parentContainer = inputEl.closest('.col-md-6, .col-12') || inputEl.parentElement;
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

    function triggerSaveDraft() {
        const form = document.getElementById('wizard-form');
        if (!form) return;

        // 1. Remove all required constraints and clear validity
        form.querySelectorAll('input, select, textarea').forEach(function(el) {
            el.removeAttribute('required');
            el.setCustomValidity('');
        });

        // 2. Set action and is_draft hidden fields
        const actionInput = document.getElementById('form-action-input');
        if (actionInput) actionInput.value = 'save_draft';

        const isDraftInput = document.getElementById('form-is-draft-input');
        if (isDraftInput) isDraftInput.value = '1';

        // 3. Submit form directly
        form.submit();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const phdSelect = document.getElementById('input-phdUniId');
        if (phdSelect && phdSelect.dataset.savedVal && !phdSelect.value) {
            phdSelect.value = phdSelect.dataset.savedVal;
        }
        const govSelect = document.getElementById('input-govUniId');
        if (govSelect && govSelect.dataset.savedVal && !govSelect.value) {
            govSelect.value = govSelect.dataset.savedVal;
        }
        showStep(1);
        syncPhdUniversityByCountry();

        // Client-side PDF size validation (2MB max)
        document.querySelectorAll('input[type="file"]').forEach(function(input) {
            input.addEventListener('change', function() {
                const maxMb = parseFloat(this.dataset.maxMb || '2');
                if (this.files && this.files[0] && this.files[0].size > maxMb * 1024 * 1024) {
                    alert('حجم الملف المرفق يجب ألا يتجاوز ' + maxMb + ' ميغابايت.');
                    this.value = '';
                }
            });
        });

        // Remove required attribute from any file inputs with existing uploaded badges
        document.querySelectorAll('input[type="file"]').forEach(function(input) {
            const parentDiv = input.closest('.border.rounded') || input.closest('.col-md-6') || input.parentElement;
            if (parentDiv && parentDiv.querySelector('.badge.bg-success-subtle')) {
                input.removeAttribute('required');
            }
        });

        const stepEls = document.querySelectorAll('.wizard-step');
        stepEls.forEach(el => {
            el.addEventListener('click', function() {
                const targetStep = parseInt(this.getAttribute('data-step'));
                if (targetStep < currentStep) {
                    goToStep(targetStep);
                } else if (targetStep > currentStep) {
                    if (validateCurrentStep(currentStep)) {
                        goToStep(targetStep);
                    }
                }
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

                // On final submit: remove required from files that have uploaded badges
                document.querySelectorAll('input[type="file"]').forEach(function(input) {
                    const parentDiv = input.closest('.border.rounded') || input.closest('.col-md-6') || input.parentElement;
                    if (parentDiv && parentDiv.querySelector('.badge.bg-success-subtle')) {
                        input.removeAttribute('required');
                    }
                });

                // Check final step confirmation
                const chkConfirm = document.getElementById('chkConfirm');
                if (chkConfirm && !chkConfirm.checked) {
                    e.preventDefault();
                    goToStep(5);
                    chkConfirm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    chkConfirm.focus();
                    chkConfirm.setCustomValidity('يرجى المصادقة على الإقرار بصحة البيانات للمتابعة.');
                    chkConfirm.reportValidity();
                    return false;
                } else if (chkConfirm) {
                    chkConfirm.setCustomValidity('');
                }

                // Remove required from all inputs to ensure smooth and guaranteed submission
                form.querySelectorAll('input, select, textarea').forEach(el => el.removeAttribute('required'));
                return true;
            });
        }
    });
</script>
@endsection

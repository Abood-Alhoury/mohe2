{{-- تبويب إدارة حسابات وملفات الجامعات والمندوبين (تصميم رسمي هادئ مع التصفية والأيقونات — بدون إحصائيات ولا بطاقات صفراء/حمراء) --}}
<style>
    .uni-tab-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .uni-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
    }
    .uni-tab-pill-done {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: var(--mohe-primary, #0f1b2d);
    }
    .uni-tab-pill-pending {
        background: #fafaf9;
        border-color: #d6d3d1;
        color: #57534e;
    }
    .uni-tab-pill-stopped {
        background: #fef2f2;
        border-color: #e5b4b4;
        color: #881337;
    }
    .uni-wa-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 9px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #1e293b;
        font-size: 0.78rem;
        font-weight: 700;
        font-family: monospace;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .uni-wa-link:hover {
        background: var(--mohe-primary, #0f1b2d);
        border-color: var(--mohe-primary, #0f1b2d);
        color: #ffffff;
    }
    .uni-act-btn {
        width: 32px;
        height: 32px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        cursor: pointer;
        transition: all 0.15s ease;
        padding: 0;
    }
    .uni-act-btn:hover {
        background: var(--mohe-primary, #0f1b2d);
        border-color: var(--mohe-primary, #0f1b2d);
        color: #ffffff;
    }
    .uni-act-btn-stop:hover {
        background: #881337;
        border-color: #881337;
        color: #ffffff;
    }
    .cred-box {
        background: #f8fafc;
        border: 1.5px dashed var(--mohe-primary, #0f1b2d);
        border-radius: 10px;
        padding: 14px 16px;
    }
    .cred-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 7px 0;
        border-bottom: 1px solid #e2e8f0;
        gap: 10px;
    }
    .cred-row:last-child {
        border-bottom: none;
    }
    .cred-val {
        font-family: 'Courier New', monospace;
        font-weight: 800;
        font-size: 0.92rem;
        color: #0f172a;
        background: #ffffff;
        padding: 3px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        direction: ltr;
    }
    .cred-pass {
        background: #f1f5f9;
        border-color: var(--mohe-primary, #0f1b2d);
        color: #0f172a;
        font-size: 1.05rem;
        letter-spacing: 1px;
    }
</style>

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-right: 4px solid #881337 !important;">
        <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> يرجى التحقق من المدخلات التالية:</div>
        <ul class="mb-0 small">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $initialUniAccountsData = $universityAccounts->map(function ($u) {
        return [
            'id'                   => $u->id,
            'university_id'        => $u->university_id,
            'university_name'      => $u->university?->name ?? 'غير مربوطة بدليل الجامعات',
            'university_address'   => $u->university_address ?? '',
            'name'                 => $u->name,
            'email'                => $u->email,
            'delegate_name'        => $u->delegate_name ?? '',
            'delegate_phone'       => $u->delegate_phone ?? '',
            'whatsapp_url'         => $u->whatsapp_url ?? '',
            'contact_email'        => $u->contact_email ?? '',
            'landline_phone'       => $u->landline_phone ?? '',
            'is_completed'         => $u->isProfileCompleted(),
            'must_change_password' => (bool) $u->must_change_password,
            'profile_completed_at' => optional($u->profile_completed_at)->format('Y/m/d H:i') ?? '',
            'is_active'            => (bool) $u->is_active,
            'update_url'           => route('admin.universities.update', $u->id),
            'reset_url'            => route('admin.universities.reset_password', $u->id),
            'toggle_url'           => route('admin.universities.toggle_active', $u->id),
            'delete_url'           => route('admin.settings.delete_user', $u->id),
        ];
    })->values();
    $hasActiveUniFilters = !empty($uniSearch) || !empty($uniProfileStatus) || !empty($uniAccountStatus);
@endphp

{{-- شريط التصفية والبحث اللحظي JSON + زر إنشاء حساب جديد (بدون بطاقات إحصائيات) --}}
<div class="uni-tab-toolbar">
    <form id="uniAccountsFilterForm" method="GET" action="{{ route('admin.settings') }}" class="row g-2 align-items-center">
        <input type="hidden" name="tab" value="uni_accounts">

        <div class="col-lg-4 col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-secondary-subtle">
                    <i id="uniSearchIcon" class="fa-solid fa-magnifying-glass text-muted"></i>
                    <i id="uniSearchSpinner" class="fa-solid fa-circle-notch fa-spin text-muted d-none"></i>
                </span>
                <input type="text"
                       id="uniLiveSearchInput"
                       name="uni_search"
                       class="form-control border-secondary-subtle"
                       value="{{ $uniSearch ?? '' }}"
                       autocomplete="off"
                       placeholder="بحث لحظي بالجامعة، اسم المستخدم، المندوب، الموبايل أو الإيميل...">
            </div>
        </div>

        <div class="col-lg-2 col-md-3 col-6">
            <select id="uniProfileStatusFilter" name="profile_status" class="form-select form-select-sm border-secondary-subtle fw-semibold">
                <option value="">حالة الملف: الكل</option>
                <option value="completed" {{ ($uniProfileStatus ?? '') === 'completed' ? 'selected' : '' }}>مكتمل</option>
                <option value="pending" {{ ($uniProfileStatus ?? '') === 'pending' ? 'selected' : '' }}>بانتظار التفعيل</option>
            </select>
        </div>

        <div class="col-lg-2 col-md-2 col-6">
            <select id="uniAccountStatusFilter" name="account_status" class="form-select form-select-sm border-secondary-subtle fw-semibold">
                <option value="">حالة الحساب: الكل</option>
                <option value="active" {{ ($uniAccountStatus ?? '') === 'active' ? 'selected' : '' }}>فعّال</option>
                <option value="inactive" {{ ($uniAccountStatus ?? '') === 'inactive' ? 'selected' : '' }}>موقوف</option>
            </select>
        </div>

        <div class="col-lg-4 col-md-2 d-flex align-items-center justify-content-end gap-2">
            <button type="submit" class="uni-act-btn" title="تحديث النتائج" aria-label="تحديث النتائج">
                <i class="fa-solid fa-filter"></i>
            </button>
            <button type="button"
                    id="uniClearFiltersBtn"
                    class="uni-act-btn {{ $hasActiveUniFilters ? '' : 'd-none' }}"
                    title="إلغاء التصفية"
                    aria-label="إلغاء التصفية">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
            <button type="button" class="btn btn-solid-navy btn-sm fw-bold px-3 py-1.5 d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#createUniversityAccountModal">
                <i class="fa-solid fa-plus"></i>
                <span>حساب جامعة جديد</span>
            </button>
        </div>
    </form>
</div>

{{-- جدول حسابات الجامعات والمندوبين الرسمي --}}
<div class="card shadow-sm border-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table mohe-table align-middle mb-0">
            <thead>
                <tr>
                    <th>الجامعة</th>
                    <th>اسم المستخدم / الدخول</th>
                    <th>المندوب المخوّل</th>
                    <th>موبايل المندوب</th>
                    <th>إيميل التواصل الرسمي</th>
                    <th class="text-center">حالة الملف</th>
                    <th class="text-center">حالة الحساب</th>
                    <th class="text-center" style="width: 170px;">الإجراءات</th>
                </tr>
            </thead>
            <tbody id="uniAccountsTbody">
                @forelse($universityAccounts as $uAcc)
                    @php
                        $isCompleted = $uAcc->isProfileCompleted();
                        $waUrl = $uAcc->whatsapp_url;
                    @endphp
                    <tr>
                        <td>
                            <strong class="text-dark">{{ $uAcc->university?->name ?? 'غير مربوطة بدليل الجامعات' }}</strong>
                            @if($uAcc->university_address)
                                <span class="d-block text-muted" style="font-size: 0.74rem;">
                                    <i class="fa-solid fa-location-dot me-1"></i>{{ $uAcc->university_address }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <strong style="font-family: monospace; color: var(--imperial-navy);">{{ $uAcc->name }}</strong>
                            <span class="d-block text-muted" style="font-size: 0.75rem; font-family: monospace;">{{ $uAcc->email }}</span>
                        </td>
                        <td>
                            @if($uAcc->delegate_name)
                                <span class="fw-semibold text-dark">{{ $uAcc->delegate_name }}</span>
                                @if($uAcc->landline_phone)
                                    <span class="d-block text-muted" style="font-size: 0.73rem;">أرضي: <span dir="ltr">{{ $uAcc->landline_phone }}</span></span>
                                @endif
                            @else
                                <span class="text-muted small">لم يُسجّل بعد</span>
                            @endif
                        </td>
                        <td>
                            @if($uAcc->delegate_phone && $waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="uni-wa-link" title="فتح محادثة واتساب مباشرة مع المندوب">
                                    <i class="fa-brands fa-whatsapp"></i>
                                    <span dir="ltr">{{ $uAcc->delegate_phone }}</span>
                                </a>
                            @elseif($uAcc->delegate_phone)
                                <span dir="ltr" style="font-family: monospace;">{{ $uAcc->delegate_phone }}</span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($uAcc->contact_email)
                                <a href="mailto:{{ $uAcc->contact_email }}" class="text-decoration-none text-dark fw-semibold" style="font-size: 0.82rem;" dir="ltr">{{ $uAcc->contact_email }}</a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($isCompleted)
                                <span class="uni-tab-pill uni-tab-pill-done" title="تاريخ التفعيل: {{ optional($uAcc->profile_completed_at)->format('Y/m/d H:i') }}">
                                    <i class="fa-solid fa-circle-check"></i> مكتمل
                                </span>
                            @else
                                <span class="uni-tab-pill uni-tab-pill-pending" title="{{ $uAcc->must_change_password ? 'يلزم تغيير كلمة المرور المؤقتة' : 'يلزم استكمال بيانات المندوب' }}">
                                    <i class="fa-regular fa-clock"></i> بانتظار التفعيل
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($uAcc->is_active)
                                <span class="uni-tab-pill uni-tab-pill-done">
                                    <i class="fa-solid fa-check"></i> فعّال
                                </span>
                            @else
                                <span class="uni-tab-pill uni-tab-pill-stopped">
                                    <i class="fa-solid fa-ban"></i> موقوف
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex align-items-center gap-1">
                                {{-- إعادة تعيين كلمة المرور --}}
                                <form action="{{ route('admin.universities.reset_password', $uAcc->id) }}" method="POST" class="d-inline uni-confirm-form" data-confirm-msg="إعادة تعيين كلمة المرور لحساب ({{ $uAcc->university?->name ?? $uAcc->name }}) وتوليد كلمة مرور مؤقتة جديدة دون مسح بيانات المندوب؟">
                                    @csrf
                                    <button type="submit" class="uni-act-btn" title="إعادة تعيين كلمة المرور (توليد كلمة مؤقتة)" aria-label="إعادة تعيين كلمة المرور">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                </form>

                                {{-- تعديل بيانات الجامعة والمندوب --}}
                                <button type="button" class="uni-act-btn" onclick="openEditUniModal({{ $uAcc->id }})" title="تعديل بيانات الجامعة والمندوب" aria-label="تعديل">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                {{-- إيقاف / تفعيل الحساب فقط --}}
                                <form action="{{ route('admin.universities.toggle_active', $uAcc->id) }}" method="POST" class="d-inline uni-confirm-form" data-confirm-msg="{{ $uAcc->is_active ? 'هل تريد إيقاف حساب هذه الجامعة ومنعها من تسجيل الدخول؟' : 'هل تريد إعادة تفعيل حساب هذه الجامعة؟' }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="uni-act-btn {{ $uAcc->is_active ? 'uni-act-btn-stop' : '' }}" title="{{ $uAcc->is_active ? 'إيقاف الحساب' : 'تفعيل الحساب' }}" aria-label="{{ $uAcc->is_active ? 'إيقاف الحساب' : 'تفعيل الحساب' }}">
                                        <i class="fa-solid {{ $uAcc->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                    </button>
                                </form>

                                {{-- حذف الحساب --}}
                                <form action="{{ route('admin.settings.delete_user', $uAcc->id) }}" method="POST" class="d-inline uni-confirm-form" data-confirm-msg="هل أنت متأكد من حذف حساب هذه الجامعة نهائياً؟">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="uni-act-btn uni-act-btn-stop" title="حذف الحساب" aria-label="حذف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-building-columns fs-3 mb-2 d-block opacity-50"></i>
                            لا توجد حسابات جامعات مطابقة للبحث حالياً.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- =========================================================================
     MODAL 1: CREATE NEW UNIVERSITY ACCOUNT (AUTO TEMP PASSWORD)
     ========================================================================= --}}
<div class="modal fade" id="createUniversityAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-top: 4px solid var(--imperial-navy) !important; border-radius: 12px;">
            <form action="{{ route('admin.universities.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h6 class="modal-title fw-bold" style="color: var(--imperial-navy);">
                        <i class="fa-solid fa-building-user me-1.5"></i>
                        إنشاء حساب جامعة جديد
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 text-start">
                    <div class="p-2.5 px-3 rounded border bg-light small text-dark mb-3">
                        <i class="fa-solid fa-key me-1 text-muted"></i>
                        يولّد النظام تلقائياً <strong>كلمة مرور مؤقتة</strong> جاهزة للنسخ للمندوب، ويُلزمه بتغييرها وتعبئة بيانات التواصل عند أول تسجيل دخول.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">اختيار الجامعة من الدليل المعتمد :</label>
                            <select name="university_id" class="form-select fw-semibold">
                                <option value="">-- اختر الجامعة --</option>
                                <optgroup label="الجامعات الخاصة السورية ({{ $privateUniversities->count() }})">
                                    @foreach($privateUniversities as $uni)
                                        <option value="{{ $uni->id }}" {{ old('university_id') == $uni->id ? 'selected' : '' }}>{{ $uni->name }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="الجامعات الحكومية السورية ({{ $publicUniversities->count() }})">
                                    @foreach($publicUniversities as $uni)
                                        <option value="{{ $uni->id }}" {{ old('university_id') == $uni->id ? 'selected' : '' }}>{{ $uni->name }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">أو اسم جامعة جديدة (اختياري) :</label>
                            <input type="text" name="custom_university_name" class="form-control" value="{{ old('custom_university_name') }}" placeholder="في حال عدم وجودها بالقائمة">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-dark">اسم المستخدم أو بريد الدخول <span class="text-danger">*</span> :</label>
                            <input type="text" name="login_username" class="form-control fw-bold" dir="ltr" value="{{ old('login_username') }}" placeholder="مثال: uni_qalamoun أو qalamoun@uni.edu.sy" required>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">اسم المندوب (اختياري):</label>
                            <input type="text" name="delegate_name" class="form-control form-control-sm" value="{{ old('delegate_name') }}" placeholder="الاسم الثلاثي">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">موبايل المندوب (اختياري):</label>
                            <input type="text" name="delegate_phone" class="form-control form-control-sm" dir="ltr" value="{{ old('delegate_phone') }}" placeholder="09XXXXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">إيميل التواصل (اختياري):</label>
                            <input type="email" name="contact_email" class="form-control form-control-sm" dir="ltr" value="{{ old('contact_email') }}" placeholder="info@uni.edu.sy">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-solid-navy btn-sm px-4 fw-bold">
                        <i class="fa-solid fa-key me-1"></i> إنشاء الحساب وتوليد كلمة المرور
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL 2: REUSABLE DYNAMIC EDIT UNIVERSITY ACCOUNT & DELEGATE MODAL
     ========================================================================= --}}
<div class="modal fade" id="editUniAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-top: 4px solid var(--imperial-navy) !important; border-radius: 12px;">
            <form id="editUniAccountForm" action="#" method="POST">
                @csrf
                @method('PUT')

                <div class="modal-header bg-light">
                    <h6 class="modal-title fw-bold" style="color: var(--imperial-navy);">
                        <i class="fa-solid fa-pen-to-square me-1.5"></i>
                        <span>تعديل بيانات الحساب والمندوب:</span>
                        <span id="editUniModalTitleName"></span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">الجامعة المرتبطة <span class="text-danger">*</span> :</label>
                            <select id="editUniUniversityId" name="university_id" class="form-select fw-semibold" required>
                                <optgroup label="الجامعات الخاصة السورية">
                                    @foreach($privateUniversities as $uni)
                                        <option value="{{ $uni->id }}">{{ $uni->name }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="الجامعات الحكومية السورية">
                                    @foreach($publicUniversities as $uni)
                                        <option value="{{ $uni->id }}">{{ $uni->name }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">حالة الحساب :</label>
                            <select id="editUniIsActive" name="is_active" class="form-select fw-semibold">
                                <option value="1">فعّال (يسمح بالدخول)</option>
                                <option value="0">موقوف (يمنع الدخول)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">اسم المستخدم <span class="text-danger">*</span> :</label>
                            <input type="text" id="editUniName" name="name" class="form-control fw-semibold" dir="ltr" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">بريد تسجيل الدخول <span class="text-danger">*</span> :</label>
                            <input type="email" id="editUniEmail" name="email" class="form-control fw-semibold" dir="ltr" required>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">اسم المندوب المخوّل :</label>
                            <input type="text" id="editUniDelegateName" name="delegate_name" class="form-control" placeholder="الاسم الثلاثي للمندوب">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">موبايل المندوب (واتساب — 10 خانات) :</label>
                            <input type="text" id="editUniDelegatePhone" name="delegate_phone" class="form-control" dir="ltr" placeholder="09XXXXXXXX" maxlength="10">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">البريد الإلكتروني الرسمي للتواصل :</label>
                            <input type="email" id="editUniContactEmail" name="contact_email" class="form-control" dir="ltr" placeholder="info@uni.edu.sy">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">الهاتف الأرضي للجامعة (اختياري) :</label>
                            <input type="text" id="editUniLandlinePhone" name="landline_phone" class="form-control" dir="ltr" placeholder="011-XXXXXXX">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-dark">عنوان الجامعة (اختياري) :</label>
                            <input type="text" id="editUniAddress" name="university_address" class="form-control" placeholder="المحافظة — العنوان التفصيلي">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-solid-navy btn-sm px-4 fw-bold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> حفظ التعديلات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- محرك البحث والتصفية اللحظي JSON لقائمة حسابات الجامعات --}}
<script>
(function () {
    const SEARCH_URL = @json(route('admin.universities.search_json'));
    const CSRF_TOKEN = @json(csrf_token());
    const INITIAL_ITEMS = @json($initialUniAccountsData);

    const accountsMap = new Map();
    const indexItems = (items) => {
        (items || []).forEach((item) => accountsMap.set(Number(item.id), item));
    };
    indexItems(INITIAL_ITEMS);

    const escHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    window.openEditUniModal = function (id) {
        const item = accountsMap.get(Number(id));
        const modalEl = document.getElementById('editUniAccountModal');
        if (!item || !modalEl) return;

        const form = document.getElementById('editUniAccountForm');
        form.action = item.update_url || '#';

        document.getElementById('editUniModalTitleName').textContent = item.university_name || item.name || '';
        document.getElementById('editUniUniversityId').value = item.university_id ? String(item.university_id) : '';
        document.getElementById('editUniIsActive').value = item.is_active ? '1' : '0';
        document.getElementById('editUniName').value = item.name || '';
        document.getElementById('editUniEmail').value = item.email || '';
        document.getElementById('editUniDelegateName').value = item.delegate_name || '';
        document.getElementById('editUniDelegatePhone').value = item.delegate_phone || '';
        document.getElementById('editUniContactEmail').value = item.contact_email || '';
        document.getElementById('editUniLandlinePhone').value = item.landline_phone || '';
        document.getElementById('editUniAddress').value = item.university_address || '';

        if (typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('uniAccountsFilterForm');
        const searchInput = document.getElementById('uniLiveSearchInput');
        const profileSelect = document.getElementById('uniProfileStatusFilter');
        const accountSelect = document.getElementById('uniAccountStatusFilter');
        const clearBtn = document.getElementById('uniClearFiltersBtn');
        const tbody = document.getElementById('uniAccountsTbody');
        const searchIcon = document.getElementById('uniSearchIcon');
        const searchSpinner = document.getElementById('uniSearchSpinner');

        if (!form || !searchInput || !tbody) return;

        let debounceTimer = null;
        let activeController = null;

        // تأكيد موحّد لعمليات إعادة التعيين والإيقاف والحذف (يعمل للصفوف الأولية وصفوف JSON)
        tbody.addEventListener('submit', function (e) {
            const targetForm = e.target.closest('form.uni-confirm-form');
            if (!targetForm) return;
            const msg = targetForm.dataset.confirmMsg || 'هل أنت متأكد من تنفيذ هذا الإجراء؟';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });

        const setLoading = (isLoading) => {
            if (searchIcon) searchIcon.classList.toggle('d-none', isLoading);
            if (searchSpinner) searchSpinner.classList.toggle('d-none', !isLoading);
        };

        const syncClearBtnAndUrl = (q, profileStatus, accountStatus) => {
            const hasFilters = Boolean(q || profileStatus || accountStatus);
            if (clearBtn) clearBtn.classList.toggle('d-none', !hasFilters);

            if (window.history && typeof window.history.replaceState === 'function') {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', 'uni_accounts');
                if (q) url.searchParams.set('uni_search', q); else url.searchParams.delete('uni_search');
                if (profileStatus) url.searchParams.set('profile_status', profileStatus); else url.searchParams.delete('profile_status');
                if (accountStatus) url.searchParams.set('account_status', accountStatus); else url.searchParams.delete('account_status');
                window.history.replaceState({}, '', url.toString());
            }
        };

        const renderRows = (items) => {
            if (!Array.isArray(items) || items.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-building-columns fs-3 mb-2 d-block opacity-50"></i>
                            لا توجد حسابات جامعات مطابقة للبحث حالياً.
                        </td>
                    </tr>`;
                return;
            }

            tbody.innerHTML = items.map((u) => {
                const uniTitle = escHtml(u.university_name || 'غير مربوطة بدليل الجامعات');
                const addressHtml = u.university_address
                    ? `<span class="d-block text-muted" style="font-size: 0.74rem;"><i class="fa-solid fa-location-dot me-1"></i>${escHtml(u.university_address)}</span>`
                    : '';

                const delegateHtml = u.delegate_name
                    ? `<span class="fw-semibold text-dark">${escHtml(u.delegate_name)}</span>` +
                      (u.landline_phone
                          ? `<span class="d-block text-muted" style="font-size: 0.73rem;">أرضي: <span dir="ltr">${escHtml(u.landline_phone)}</span></span>`
                          : '')
                    : `<span class="text-muted small">لم يُسجّل بعد</span>`;

                let phoneHtml = `<span class="text-muted small">—</span>`;
                if (u.delegate_phone && u.whatsapp_url) {
                    phoneHtml = `<a href="${escHtml(u.whatsapp_url)}" target="_blank" rel="noopener" class="uni-wa-link" title="فتح محادثة واتساب مباشرة مع المندوب"><i class="fa-brands fa-whatsapp"></i><span dir="ltr">${escHtml(u.delegate_phone)}</span></a>`;
                } else if (u.delegate_phone) {
                    phoneHtml = `<span dir="ltr" style="font-family: monospace;">${escHtml(u.delegate_phone)}</span>`;
                }

                const contactEmailHtml = u.contact_email
                    ? `<a href="mailto:${escHtml(u.contact_email)}" class="text-decoration-none text-dark fw-semibold" style="font-size: 0.82rem;" dir="ltr">${escHtml(u.contact_email)}</a>`
                    : `<span class="text-muted small">—</span>`;

                const profileBadgeHtml = u.is_completed
                    ? `<span class="uni-tab-pill uni-tab-pill-done" title="تاريخ التفعيل: ${escHtml(u.profile_completed_at)}"><i class="fa-solid fa-circle-check"></i> مكتمل</span>`
                    : `<span class="uni-tab-pill uni-tab-pill-pending" title="${u.must_change_password ? 'يلزم تغيير كلمة المرور المؤقتة' : 'يلزم استكمال بيانات المندوب'}"><i class="fa-regular fa-clock"></i> بانتظار التفعيل</span>`;

                const accountBadgeHtml = u.is_active
                    ? `<span class="uni-tab-pill uni-tab-pill-done"><i class="fa-solid fa-check"></i> فعّال</span>`
                    : `<span class="uni-tab-pill uni-tab-pill-stopped"><i class="fa-solid fa-ban"></i> موقوف</span>`;

                const resetConfirm = escHtml(`إعادة تعيين كلمة المرور لحساب (${u.university_name || u.name}) وتوليد كلمة مرور مؤقتة جديدة دون مسح بيانات المندوب؟`);
                const toggleConfirm = escHtml(u.is_active
                    ? 'هل تريد إيقاف حساب هذه الجامعة ومنعها من تسجيل الدخول؟'
                    : 'هل تريد إعادة تفعيل حساب هذه الجامعة؟');
                const toggleTitle = u.is_active ? 'إيقاف الحساب' : 'تفعيل الحساب';
                const toggleBtnClass = u.is_active ? 'uni-act-btn uni-act-btn-stop' : 'uni-act-btn';
                const toggleIcon = u.is_active ? 'fa-user-slash' : 'fa-user-check';

                return `
                    <tr>
                        <td>
                            <strong class="text-dark">${uniTitle}</strong>
                            ${addressHtml}
                        </td>
                        <td>
                            <strong style="font-family: monospace; color: var(--imperial-navy);">${escHtml(u.name)}</strong>
                            <span class="d-block text-muted" style="font-size: 0.75rem; font-family: monospace;">${escHtml(u.email)}</span>
                        </td>
                        <td>${delegateHtml}</td>
                        <td>${phoneHtml}</td>
                        <td>${contactEmailHtml}</td>
                        <td class="text-center">${profileBadgeHtml}</td>
                        <td class="text-center">${accountBadgeHtml}</td>
                        <td class="text-center">
                            <div class="d-inline-flex align-items-center gap-1">
                                <form action="${escHtml(u.reset_url)}" method="POST" class="d-inline uni-confirm-form" data-confirm-msg="${resetConfirm}">
                                    <input type="hidden" name="_token" value="${escHtml(CSRF_TOKEN)}">
                                    <button type="submit" class="uni-act-btn" title="إعادة تعيين كلمة المرور (توليد كلمة مؤقتة)" aria-label="إعادة تعيين كلمة المرور">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                </form>

                                <button type="button" class="uni-act-btn" onclick="openEditUniModal(${Number(u.id)})" title="تعديل بيانات الجامعة والمندوب" aria-label="تعديل">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                <form action="${escHtml(u.toggle_url)}" method="POST" class="d-inline uni-confirm-form" data-confirm-msg="${toggleConfirm}">
                                    <input type="hidden" name="_token" value="${escHtml(CSRF_TOKEN)}">
                                    <input type="hidden" name="_method" value="PATCH">
                                    <button type="submit" class="${toggleBtnClass}" title="${toggleTitle}" aria-label="${toggleTitle}">
                                        <i class="fa-solid ${toggleIcon}"></i>
                                    </button>
                                </form>

                                <form action="${escHtml(u.delete_url)}" method="POST" class="d-inline uni-confirm-form" data-confirm-msg="هل أنت متأكد من حذف حساب هذه الجامعة نهائياً؟">
                                    <input type="hidden" name="_token" value="${escHtml(CSRF_TOKEN)}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="uni-act-btn uni-act-btn-stop" title="حذف الحساب" aria-label="حذف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        };

        const runLiveSearch = async () => {
            const q = searchInput.value.trim();
            const profileStatus = profileSelect ? profileSelect.value : '';
            const accountStatus = accountSelect ? accountSelect.value : '';

            syncClearBtnAndUrl(q, profileStatus, accountStatus);

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();
            setLoading(true);

            try {
                const params = new URLSearchParams();
                if (q) params.set('q', q);
                if (profileStatus) params.set('profile_status', profileStatus);
                if (accountStatus) params.set('account_status', accountStatus);

                const res = await fetch(`${SEARCH_URL}?${params.toString()}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: activeController.signal,
                });

                if (!res.ok) throw new Error('HTTP ' + res.status);
                const payload = await res.json();
                const items = Array.isArray(payload.items) ? payload.items : [];
                indexItems(items);
                renderRows(items);
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted small">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            تعذّر تحميل النتائج اللحظية، يرجى المحاولة مجدداً.
                        </td>
                    </tr>`;
            } finally {
                setLoading(false);
            }
        };

        const scheduleSearch = () => {
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runLiveSearch, 120);
        };

        searchInput.addEventListener('input', scheduleSearch);
        searchInput.addEventListener('search', runLiveSearch);

        if (profileSelect) profileSelect.addEventListener('change', runLiveSearch);
        if (accountSelect) accountSelect.addEventListener('change', runLiveSearch);

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (debounceTimer) clearTimeout(debounceTimer);
            runLiveSearch();
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                if (profileSelect) profileSelect.value = '';
                if (accountSelect) accountSelect.value = '';
                if (debounceTimer) clearTimeout(debounceTimer);
                runLiveSearch();
                searchInput.focus();
            });
        }
    });
})();
</script>

{{-- =========================================================================
     MODAL 3: ONE-TIME CREDENTIALS COPY MODAL (CREATED / PASSWORD RESET)
     ========================================================================= --}}
@if(session('credentials_modal'))
@php $cred = session('credentials_modal'); @endphp
<div class="modal fade" id="credentialsReadyModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-top: 4px solid var(--imperial-navy) !important; border-radius: 12px;">
            <div class="modal-header bg-light">
                <h6 class="modal-title fw-bold" style="color: var(--imperial-navy);">
                    <i class="fa-solid fa-key me-1.5"></i>
                    {{ ($cred['mode'] ?? '') === 'reset' ? 'تمت إعادة تعيين كلمة المرور المؤقتة' : 'بيانات الدخول المؤقتة لحساب الجامعة' }}
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4 text-start">
                <div class="p-2.5 px-3 rounded border bg-light small text-dark mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    تظهر كلمة المرور المؤقتة هذه المرة فقط وتُحفظ مشفّرة بالكامل. انسخها الآن وأرسلها لمندوب الجامعة.
                </div>

                <div class="cred-box mb-3">
                    <div class="cred-row">
                        <span class="fw-bold small text-muted">الجامعة:</span>
                        <span class="fw-bold text-dark">{{ $cred['university_name'] }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="fw-bold small text-muted">رابط البوابة:</span>
                        <span class="cred-val">{{ $cred['portal_url'] }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="fw-bold small text-muted">اسم المستخدم:</span>
                        <span class="cred-val">{{ $cred['username'] }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="fw-bold small text-muted">بريد الدخول:</span>
                        <span class="cred-val">{{ $cred['email'] }}</span>
                    </div>
                    <div class="cred-row">
                        <span class="fw-bold small text-muted">كلمة المرور المؤقتة:</span>
                        <span class="cred-val cred-pass">{{ $cred['temp_password'] }}</span>
                    </div>
                </div>

                <textarea id="copyCredentialsText" class="d-none">السلام عليكم،
بيانات الدخول إلى بوابة الجامعات للتعادل الأكاديمي - مجلس التعليم العالي:
• الجامعة: {{ $cred['university_name'] }}
• رابط البوابة: {{ $cred['portal_url'] }}
• اسم المستخدم: {{ $cred['username'] }}
• البريد الإلكتروني للدخول: {{ $cred['email'] }}
• كلمة المرور المؤقتة: {{ $cred['temp_password'] }}

ملاحظة: سيطلب النظام تغيير كلمة المرور المؤقتة واستكمال بيانات المندوب والتواصل عند أول تسجيل دخول.</textarea>

                <button type="button" id="btnCopyCredentials" onclick="copyUniversityCredentials()" class="btn btn-solid-navy w-100 fw-bold py-2 shadow-sm">
                    <i class="fa-solid fa-copy me-1.5"></i> 📋 نسخ بيانات الدخول للمندوب
                </button>
            </div>

            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm fw-bold px-4" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<script>
    function copyUniversityCredentials() {
        const text = document.getElementById('copyCredentialsText')?.value || '';
        const btn = document.getElementById('btnCopyCredentials');
        if (!text) return;

        const markCopied = () => {
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-check me-1.5"></i> تم نسخ بيانات الدخول بنجاح';
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(markCopied).catch(() => fallbackCopy(text, markCopied));
        } else {
            fallbackCopy(text, markCopied);
        }
    }

    function fallbackCopy(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        cb();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('credentialsReadyModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    });
</script>
@endif

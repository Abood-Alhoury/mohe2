@extends('layouts.university')

@section('title', 'تقديم معاملة نقل مرشح — مجلس التعليم العالي')

@section('content')
<div style="max-width: 960px; margin: 0 auto; font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;" dir="rtl">

    <div class="p-4 bg-white rounded-3 border mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2"
         style="border-color: #e2e8f0 !important; border-right: 3px solid var(--mohe-primary, #094239) !important;">
        <div>
            <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded border mb-2"
                  style="background: #f8fafc; color: #334155; border-color: #d5dde6 !important; font-size: 0.78rem; font-weight: 500;">
                <i class="fa-solid fa-right-left" style="font-size: 0.7rem;"></i>
                <span>معاملة نقل مرشح</span>
            </span>
            <h4 class="mb-1" style="font-size: 1.15rem; font-weight: 500; color: var(--mohe-primary, #094239);">
                نقل المرشح: {{ $candidate->full_name }}
            </h4>
            <p class="small text-secondary mb-0" style="font-weight: 400;">
                يُنقَل المرشح بنفس حالته الأكاديمية المؤرشفة (<strong>{{ $archivedInfo['label'] }}</strong>) من
                (<strong>{{ $archivedApp->workUniversity?->name ?? 'الجامعة السابقة' }}</strong>) إلى جامعتكم.
            </p>
        </div>
        <a href="{{ route('university.apply.portal') }}" class="btn btn-outline-secondary btn-sm px-3" style="font-weight: 500;">
            <i class="fa-solid fa-arrow-right me-1"></i> العودة لبوابة الفحص
        </a>
    </div>

    @if($errors->any())
        <div class="p-3 bg-white border rounded-3 mb-3" style="border-right: 3px solid #881337 !important;">
            <ul class="mb-0 small text-secondary">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border mb-4" style="border-color: #e2e8f0 !important; border-radius: 10px; overflow: hidden;">
        <div class="card-header bg-light" style="font-size: 0.9rem; font-weight: 500; color: var(--mohe-primary, #094239); border-bottom-color: #e2e8f0;">
            بيانات المرشح المؤرشفة
        </div>
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-md-4"><span class="text-muted d-block">الاسم الكامل</span><span style="font-weight: 500; color: #0f172a;">{{ $candidate->full_name }}</span></div>
                <div class="col-md-4"><span class="text-muted d-block">الرقم الوطني / الجواز</span><span dir="ltr" style="font-family: monospace; font-weight: 500; color: #0f172a;">{{ $candidate->national_id }}</span></div>
                <div class="col-md-4"><span class="text-muted d-block">القرار السابق</span><span dir="ltr" style="font-family: monospace; font-weight: 500; color: #0f172a;">{{ $prevDecision?->decision_no ?: ($archivedApp->application_no ?: '—') }}</span></div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('university.transfers.store', ['candidate' => $candidate->id]) }}" enctype="multipart/form-data">
        @csrf
        <div class="card border mb-4" style="border-color: #e2e8f0 !important; border-radius: 10px; overflow: hidden;">
            <div class="card-header bg-light" style="font-size: 0.9rem; font-weight: 500; color: var(--mohe-primary, #094239); border-bottom-color: #e2e8f0;">
                بيانات كتاب طلب النقل والمرفقات
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">رقم كتاب طلب النقل الصادر عن الجامعة <span class="text-muted">*</span></label>
                        <input type="text" name="req_no" class="form-control" value="{{ old('req_no') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">تاريخ كتاب طلب النقل <span class="text-muted">*</span></label>
                        <input type="date" name="req_date" class="form-control" value="{{ old('req_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">الكلية المطلوب التدريس فيها <span class="text-muted">*</span></label>
                        <input type="text" name="work_faculty" class="form-control" value="{{ old('work_faculty') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">القسم (اختياري)</label>
                        <input type="text" name="work_department" class="form-control" value="{{ old('work_department') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">رقم جوال المرشح <span class="text-muted">*</span></label>
                        <input type="text" name="mobile" class="form-control" dir="ltr" maxlength="10" value="{{ old('mobile', $candidate->mobile) }}" placeholder="09XXXXXXXX" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">عنوان الإقامة الحالي <span class="text-muted">*</span></label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $candidate->address) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">كتاب الجامعة بطلب النقل (PDF) <span class="text-muted">*</span></label>
                        <input type="file" name="file_uni_request" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small" style="font-weight: 500; color: #334155;">مرفقات إضافية (اختياري)</label>
                        <input type="file" name="file_other_attachments" data-max-mb="2" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light d-flex justify-content-between" style="border-top-color: #e2e8f0;">
                <a href="{{ route('university.apply.portal') }}" class="btn btn-outline-secondary">إلغاء</a>
                <button type="submit" class="btn px-4" style="background: var(--mohe-primary, #094239); color: #ffffff; font-weight: 500;">
                    <i class="fa-solid fa-paper-plane me-1"></i> إرسال معاملة نقل المرشح
                </button>
            </div>
        </div>
    </form>

</div>
@endsection

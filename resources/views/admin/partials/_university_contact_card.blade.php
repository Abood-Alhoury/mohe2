@php
    $contactApp = $application ?? ($draft ?? null);
    $uniAccount = $contactApp
        ? \App\Models\User::findUniversityDelegateAccount($contactApp->work_university_id ?? null, $contactApp->user_id ?? null)
        : null;
    $uniName = $contactApp?->workUniversity?->name
        ?? $uniAccount?->university?->name
        ?? 'غير محددة';
    $delegateName = $uniAccount?->delegate_name;
    $delegatePhone = $uniAccount?->delegate_phone;
    $waUrl = $uniAccount?->whatsapp_url;
    $contactEmail = $uniAccount?->contact_email ?: $uniAccount?->email;
    $landlinePhone = $uniAccount?->landline_phone;
@endphp

@if($contactApp)
<div class="card border-0 mb-3 no-print" style="border-radius: 10px; border: 1px solid #dfe5ec !important; border-right: 3px solid #64748b !important; background: #ffffff; box-shadow: 0 1px 6px rgba(15, 23, 42, 0.025);">
    <div class="card-body py-3 px-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5 pb-2 border-bottom" style="border-color: #eef2f6 !important;">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-regular fa-address-book" style="color: var(--mohe-primary, #0f1b2d); font-size: 0.95rem;"></i>
                <span style="font-size: 0.94rem; font-weight: 500; color: var(--mohe-primary, #0f1b2d);">بيانات التواصل مع الجامعة</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($uniAccount && $uniAccount->isProfileCompleted())
                    <span class="px-2.5 py-0.5 rounded-1" style="background: #f8fafc; color: var(--mohe-primary, #0f1b2d); border: 1px solid #cbd5e1; font-size: 0.78rem; font-weight: 500;">ملف المندوب مكتمل</span>
                @elseif($uniAccount)
                    <span class="px-2.5 py-0.5 rounded-1" style="background: #f8fafc; color: #526071; border: 1px solid #d8e0e8; font-size: 0.78rem; font-weight: 500;">بانتظار استكمال ملف المندوب</span>
                @endif
                <a href="{{ route('admin.settings', ['tab' => 'uni_accounts', 'uni_search' => $uniName]) }}" class="text-decoration-none" style="color: var(--mohe-primary, #0f1b2d); font-size: 0.82rem; font-weight: 500;" title="إدارة حساب الجامعة والمندوب">
                    <i class="fa-solid fa-up-right-from-square me-1" style="font-size: 0.74rem;"></i>إدارة الحساب
                </a>
            </div>
        </div>

        <div class="row g-3 align-items-center" style="font-size: 0.9rem;">
            <div class="col-md-3 col-6">
                <span class="text-muted d-block mb-0.5" style="font-size: 0.78rem; font-weight: 400;">الجامعة</span>
                <span class="text-dark" style="font-weight: 500;">{{ $uniName }}</span>
            </div>

            <div class="col-md-3 col-6">
                <span class="text-muted d-block mb-0.5" style="font-size: 0.78rem; font-weight: 400;">اسم المندوب المخوّل</span>
                @if($delegateName)
                    <span class="text-dark" style="font-weight: 500;">{{ $delegateName }}</span>
                @else
                    <span class="text-muted">غير مسجّل بعد</span>
                @endif
            </div>

            <div class="col-md-3 col-6">
                <span class="text-muted d-block mb-0.5" style="font-size: 0.78rem; font-weight: 400;">موبايل المندوب (واتساب)</span>
                @if($delegatePhone && $waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="d-inline-flex align-items-center gap-1.5 text-decoration-none px-2.5 py-0.5 rounded-2" style="background: #f8fafc; color: #1e293b; border: 1px solid #cbd5e1; font-family: monospace; font-size: 0.86rem; font-weight: 500;" title="فتح محادثة واتساب مباشرة مع المندوب">
                        <i class="fa-brands fa-whatsapp" style="color: var(--mohe-primary, #0f1b2d);"></i>
                        <span dir="ltr">{{ $delegatePhone }}</span>
                    </a>
                @elseif($delegatePhone)
                    <span dir="ltr" style="font-family: monospace; font-weight: 500;">{{ $delegatePhone }}</span>
                @else
                    <span class="text-muted">غير مسجّل</span>
                @endif
            </div>

            <div class="col-md-3 col-6">
                <span class="text-muted d-block mb-0.5" style="font-size: 0.78rem; font-weight: 400;">البريد الإلكتروني الرسمي</span>
                @if($contactEmail)
                    <a href="mailto:{{ $contactEmail }}" class="text-decoration-none d-inline-block text-truncate" style="max-width: 100%; color: var(--mohe-primary, #0f1b2d); font-size: 0.88rem; font-weight: 500;" dir="ltr">{{ $contactEmail }}</a>
                @else
                    <span class="text-muted">—</span>
                @endif
                @if($landlinePhone)
                    <span class="d-block text-muted" style="font-size: 0.78rem;">أرضي: <span dir="ltr">{{ $landlinePhone }}</span></span>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

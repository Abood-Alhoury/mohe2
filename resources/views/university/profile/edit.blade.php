@extends('layouts.university')

@section('title', 'ملف الجامعة والمندوب - بوابة الجامعات للتعادل الأكاديمي')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<style>
    .uni-prof-shell {
        max-width: 1040px;
        font-family: 'Tajawal', 'IBM Plex Sans Arabic', system-ui, sans-serif;
        font-weight: 400;
    }
    .uni-prof-hero {
        background: #ffffff;
        border: 1px solid #e5e9f0;
        border-right: 3.5px solid var(--heritage-gold);
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 22px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .uni-prof-hero-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: var(--mohe-tint-bg);
        border: 1px solid var(--mohe-tint-border);
        color: var(--mohe-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .uni-prof-card {
        background: #ffffff;
        border: 1px solid #e5e9f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        height: 100%;
    }
    .uni-prof-card-head {
        padding: 16px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.95rem;
        font-weight: 500;
        color: var(--mohe-primary);
    }
    .uni-prof-card-body {
        padding: 22px 24px;
    }
    .prof-label {
        display: block;
        font-size: 0.81rem;
        font-weight: 500;
        color: #334155;
        margin-bottom: 6px;
    }
    .prof-label .opt {
        font-size: 0.74rem;
        font-weight: 400;
        color: #94a3b8;
        margin-right: 4px;
    }
    .prof-input {
        width: 100%;
        height: 42px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #dce3ec;
        background: #fbfcfd;
        color: #0f172a;
        font-family: inherit;
        font-size: 0.88rem;
        font-weight: 400;
        outline: none;
        transition: all 0.18s ease;
    }
    .prof-input:focus {
        background: #ffffff;
        border-color: var(--mohe-primary);
        box-shadow: 0 0 0 3px rgba(9, 66, 57, 0.08);
    }
    .prof-input[readonly] {
        background: #f8fafc;
        color: #475569;
        border-color: #e2e8f0;
    }
    .prof-btn-primary {
        background: var(--mohe-primary);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 10px 24px;
        font-size: 0.88rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .prof-btn-primary:hover {
        background: var(--mohe-primary-dark);
        color: #ffffff;
    }
    .prof-btn-outline {
        background: #ffffff;
        color: var(--mohe-primary);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 20px;
        font-size: 0.87rem;
        font-weight: 500;
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .prof-btn-outline:hover {
        background: var(--mohe-primary);
        border-color: var(--mohe-primary);
        color: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 uni-prof-shell" dir="rtl">

    {{-- Header --}}
    <div class="uni-prof-hero">
        <div class="d-flex align-items-center gap-3">
            <div class="uni-prof-hero-icon">
                <i class="fa-regular fa-id-card"></i>
            </div>
            <div>
                <h2 class="mb-1" style="font-size: 1.12rem; font-weight: 500; color: var(--mohe-primary);">ملف الجامعة والمندوب المخوّل</h2>
                <p class="mb-0" style="font-size: 0.83rem; color: #64748b;">
                    تحديث بيانات المندوب المعتمد ووسائل التواصل الرسمية مع مجلس التعليم العالي وإدارة كلمة مرور الحساب.
                </p>
            </div>
        </div>
        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 13px; border-radius: 999px; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; font-size: 0.78rem; font-weight: 400;">
            <i class="fa-solid fa-check"></i> الحساب مفعّل ومكتمل
        </span>
    </div>

    @if(isset($errors) && $errors->any())
        <div class="alert border-0 mb-4" style="background: #fff5f5; color: #881337; border-right: 3px solid #be123c !important; border-radius: 10px; font-size: 0.84rem;">
            <div style="font-weight: 500; margin-bottom: 4px;"><i class="fa-solid fa-circle-exclamation ms-1"></i> يرجى التحقق من المدخلات التالية:</div>
            <ul class="mb-0 pe-3" style="font-size: 0.81rem;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        {{-- Card 1: Delegate & University Contact Profile --}}
        <div class="col-lg-7">
            <div class="uni-prof-card">
                <div class="uni-prof-card-head">
                    <i class="fa-solid fa-building-user" style="color: var(--heritage-gold);"></i>
                    <span>بيانات الجامعة والمندوب المخوّل</span>
                </div>
                <div class="uni-prof-card-body">
                    <form action="{{ route('university.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="prof-label">الجامعة المعتمدة</label>
                                <input type="text" class="prof-input" value="{{ $user->university?->name ?? '---' }}" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="prof-label">اسم المستخدم للدخول</label>
                                <input type="text" class="prof-input" dir="ltr" value="{{ $user->name }}" readonly>
                            </div>

                            <div class="col-12"><hr class="my-1" style="border-color: #f1f5f9;"></div>

                            <div class="col-md-6">
                                <label class="prof-label">اسم المندوب المخوّل لدى المجلس <span style="color: #be123c;">*</span></label>
                                <input type="text" name="delegate_name" class="prof-input" value="{{ old('delegate_name', $user->delegate_name) }}" placeholder="الاسم الثلاثي للمندوب" required>
                            </div>

                            <div class="col-md-6">
                                <label class="prof-label">رقم موبايل المندوب (واتساب) <span style="color: #be123c;">*</span></label>
                                <input type="text" name="delegate_phone" class="prof-input" dir="ltr" value="{{ old('delegate_phone', $user->delegate_phone) }}" placeholder="09XXXXXXXX" maxlength="10" pattern="09[0-9]{8}" required>
                                <small class="d-block mt-1" style="font-size: 0.74rem; color: #64748b;">رقم سوري من 10 خانات يبدأ بـ 09</small>
                            </div>

                            <div class="col-md-6">
                                <label class="prof-label">البريد الإلكتروني الرسمي للجامعة <span style="color: #be123c;">*</span></label>
                                <input type="email" name="contact_email" class="prof-input" dir="ltr" value="{{ old('contact_email', $user->contact_email) }}" placeholder="info@university.edu.sy" required>
                            </div>

                            <div class="col-md-6">
                                <label class="prof-label">الهاتف الأرضي للجامعة <span class="opt">(اختياري)</span></label>
                                <input type="text" name="landline_phone" class="prof-input" dir="ltr" value="{{ old('landline_phone', $user->landline_phone) }}" placeholder="0112233445">
                            </div>

                            <div class="col-12">
                                <label class="prof-label">عنوان الجامعة <span class="opt">(اختياري)</span></label>
                                <input type="text" name="university_address" class="prof-input" value="{{ old('university_address', $user->university_address) }}" placeholder="المحافظة — العنوان التفصيلي">
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="prof-btn-primary">
                                <i class="fa-regular fa-floppy-disk"></i>
                                <span>حفظ بيانات الملف</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Card 2: Change Password --}}
        <div class="col-lg-5">
            <div class="uni-prof-card">
                <div class="uni-prof-card-head">
                    <i class="fa-solid fa-key" style="color: var(--heritage-gold);"></i>
                    <span>تغيير كلمة مرور الحساب</span>
                </div>
                <div class="uni-prof-card-body">
                    <form action="{{ route('university.profile.password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="prof-label">كلمة المرور الحالية <span style="color: #be123c;">*</span></label>
                            <input type="password" name="current_password" class="prof-input" placeholder="أدخل كلمة المرور الحالية" required autocomplete="current-password">
                        </div>

                        <div class="mb-3">
                            <label class="prof-label">كلمة المرور الجديدة <span style="color: #be123c;">*</span></label>
                            <input type="password" id="profPassNew" name="password" class="prof-input" minlength="8" placeholder="8 خانات (كبير + صغير + رقم + رمز)" required autocomplete="new-password">
                        </div>

                        <div class="mb-3">
                            <label class="prof-label">تأكيد كلمة المرور الجديدة <span style="color: #be123c;">*</span></label>
                            <input type="password" id="profPassConf" name="password_confirmation" class="prof-input" minlength="8" placeholder="أعد كتابة كلمة المرور الجديدة" required autocomplete="new-password">
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-4" style="font-size: 0.74rem; color: #64748b;">
                            <span id="pRuleLen"><i class="fa-regular fa-circle-check"></i> 8 خانات+</span>
                            <span id="pRuleUpper"><i class="fa-regular fa-circle-check"></i> حرف كبير</span>
                            <span id="pRuleLower"><i class="fa-regular fa-circle-check"></i> حرف صغير</span>
                            <span id="pRuleNum"><i class="fa-regular fa-circle-check"></i> رقم</span>
                            <span id="pRuleSym"><i class="fa-regular fa-circle-check"></i> رمز خاص</span>
                            <span id="pRuleMatch"><i class="fa-regular fa-circle-check"></i> مطابقة</span>
                        </div>

                        <button type="submit" class="prof-btn-outline">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>تحديث كلمة المرور</span>
                        </button>
                    </form>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const p1 = document.getElementById('profPassNew');
                            const p2 = document.getElementById('profPassConf');
                            if (!p1 || !p2) return;
                            const toggle = (id, ok) => {
                                const el = document.getElementById(id);
                                if (!el) return;
                                el.style.color = ok ? '#15803d' : '#64748b';
                                const ic = el.querySelector('i');
                                if (ic) ic.className = ok ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle-check';
                            };
                            const run = () => {
                                const v = p1.value;
                                toggle('pRuleLen', v.length >= 8);
                                toggle('pRuleUpper', /[A-Z]/.test(v));
                                toggle('pRuleLower', /[a-z]/.test(v));
                                toggle('pRuleNum', /[0-9]/.test(v));
                                toggle('pRuleSym', /[^A-Za-z0-9\s]/.test(v));
                                toggle('pRuleMatch', v.length >= 8 && v === p2.value);
                            };
                            p1.addEventListener('input', run);
                            p2.addEventListener('input', run);
                        });
                    </script>

                    @if($user->profile_completed_at)
                        <div class="mt-4 pt-3 border-top" style="font-size: 0.78rem; color: #64748b; border-color: #f1f5f9 !important;">
                            <i class="fa-regular fa-clock ms-1"></i>
                            تاريخ تفعيل الملف: <span dir="ltr">{{ $user->profile_completed_at->format('Y/m/d H:i') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

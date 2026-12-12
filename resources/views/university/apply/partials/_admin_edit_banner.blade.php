<style>
    .admin-edit-banner-wrap {
        font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;
    }
    .admin-edit-breadcrumb {
        font-size: 0.9rem;
        font-weight: 400;
        margin-bottom: 12px;
    }
    .admin-edit-breadcrumb a {
        color: #475569;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .admin-edit-breadcrumb a:hover {
        color: var(--mohe-primary, #0f1b2d);
    }
    .admin-edit-card {
        background: #ffffff;
        border: 1px solid #dfe5ec;
        border-right: 3px solid var(--mohe-primary, #0f1b2d);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        overflow: hidden;
        margin-bottom: 16px;
    }
    .admin-edit-top {
        padding: 18px 22px 14px;
    }
    .admin-edit-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }
    .admin-edit-title {
        font-size: 1.32rem;
        font-weight: 500;
        color: var(--mohe-primary, #0f1b2d);
        margin: 0;
        letter-spacing: -0.1px;
        display: inline-flex;
        align-items: center;
        gap: 9px;
    }
    .admin-edit-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 6px;
        font-size: 0.84rem;
        font-weight: 500;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #d8e0e8;
        white-space: nowrap;
    }
    .admin-edit-pill-code {
        font-family: ui-monospace, 'Cascadia Mono', monospace;
        letter-spacing: 0.2px;
        color: var(--mohe-primary, #0f1b2d);
    }
    .admin-edit-desc {
        font-size: 0.92rem;
        font-weight: 400;
        color: #526071;
        line-height: 1.65;
        margin: 0;
    }
    .admin-edit-controls {
        padding: 14px 22px;
        background: #fafbfc;
        border-top: 1px solid #ebeff4;
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 14px;
    }
    .admin-edit-uni-group {
        display: flex;
        flex-direction: column;
        gap: 5px;
        min-width: 280px;
        flex: 0 1 360px;
    }
    .admin-edit-uni-label {
        font-size: 0.86rem;
        font-weight: 500;
        color: #334155;
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .admin-edit-uni-select {
        height: 40px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #0f172a;
        font-size: 0.94rem;
        font-weight: 400;
        padding: 0 12px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .admin-edit-uni-select:focus {
        border-color: var(--mohe-primary, #0f1b2d);
        box-shadow: 0 0 0 3px var(--mohe-tint-bg-strong, rgba(15, 27, 45, 0.08));
    }
    .admin-edit-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .admin-edit-btn {
        height: 40px;
        padding: 0 18px;
        border-radius: 8px;
        font-size: 0.92rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none !important;
        transition: all 0.16s ease;
        white-space: nowrap;
        cursor: pointer;
    }
    .admin-edit-btn-back {
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .admin-edit-btn-back:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .admin-edit-btn-save {
        background: var(--mohe-primary, #0f1b2d);
        color: #ffffff !important;
        border: 1px solid var(--mohe-primary, #0f1b2d);
    }
    .admin-edit-btn-save:hover {
        background: var(--mohe-primary-dark, #091524);
        border-color: var(--mohe-primary-dark, #091524);
        color: #ffffff !important;
    }
</style>

<div class="row mb-3 admin-edit-banner-wrap">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb admin-edit-breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">لوحة الإدارة</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.applications.index') }}">سجلات وطلبات المعادلة</a></li>
                <li class="breadcrumb-item active text-muted" aria-current="page">تعديل الطلب ({{ $wizardTitle ?? $draft->request_type }})</li>
            </ol>
        </nav>

        <div class="admin-edit-card">
            <div class="admin-edit-top">
                <div class="admin-edit-title-row">
                    <h3 class="admin-edit-title">
                        <i class="fa-regular fa-pen-to-square" style="font-size: 1.1rem; opacity: 0.85;"></i>
                        <span>تعديل إداري عبر خطوات الطلب: {{ $wizardTitle ?? ($draft->request_type ?? '') }}</span>
                    </h3>
                    <span class="admin-edit-pill admin-edit-pill-code">
                        #{{ $draft->application_no ?? $draft->id }}
                    </span>
                    @if(method_exists($draft, 'isUpgrade') && $draft->isUpgrade())
                        @php $isUpgMove = method_exists($draft, 'isUpgradeWithTransfer') && $draft->isUpgradeWithTransfer(); @endphp
                        <span class="admin-edit-pill" style="background: #f8fafc; color: var(--mohe-primary, #094239); border-color: #cbd5e1;">
                            <i class="fa-solid {{ $isUpgMove ? 'fa-right-left' : 'fa-arrow-up' }}" style="font-size: 0.74rem;"></i>
                            <span>
                                {{ $isUpgMove ? 'معاملة ترقية + نقل تلقائي' : 'معاملة ترقية' }}
                                @if($draft->previousServiceLabel())
                                    — من: {{ $draft->previousServiceLabel() }}{{ $isUpgMove && $draft->parentApplication?->workUniversity ? (' (' . $draft->parentApplication->workUniversity->name . ')') : '' }} &larr; إلى: {{ $draft->request_type }}
                                @endif
                            </span>
                        </span>
                    @elseif(method_exists($draft, 'isTransfer') && $draft->isTransfer())
                        <span class="admin-edit-pill" style="background: #fffbeb; color: #92400e; border-color: #fde68a;">
                            <i class="fa-solid fa-right-left" style="font-size: 0.74rem;"></i>
                            <span>
                                معاملة نقل مرشح
                                @if($draft->parentApplication && $draft->parentApplication->workUniversity)
                                    — من: {{ $draft->parentApplication->workUniversity->name }}
                                @endif
                            </span>
                        </span>
                    @endif
                    <span class="admin-edit-pill">
                        <i class="fa-solid fa-lock" style="font-size: 0.74rem; color: #64748b;"></i>
                        <span>الحالة الحالية ثابتة: {{ $draft->status }}</span>
                    </span>
                </div>
                <p class="admin-edit-desc">
                    يمكنك التنقل بحرية بين أي خطوة لتعديل البيانات أو استبدال المرفقات في مواقعها مباشرة؛ سيبقى الطلب بنفس حالته الحالية والمرفقات التي لا تستبدلها تبقى محفوظة.
                </p>
            </div>

            <div class="admin-edit-controls">
                <div class="admin-edit-uni-group">
                    <label for="adminEditWorkUniSelect" class="admin-edit-uni-label">
                        <i class="fa-solid fa-building-columns" style="font-size: 0.82rem; color: #64748b;"></i>
                        <span>الجامعة الطالبة للتقويم</span>
                    </label>
                    <select id="adminEditWorkUniSelect" name="work_university_id" form="wizard-form" class="form-select admin-edit-uni-select">
                        @foreach($universities as $uni)
                            @if((isset($syriaId) && $uni->country_id == $syriaId) || $uni->id == $draft->work_university_id)
                                <option value="{{ $uni->id }}" {{ old('work_university_id', $draft->work_university_id) == $uni->id ? 'selected' : '' }}>
                                    {{ $uni->name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="admin-edit-actions">
                    <a href="{{ route('admin.applications.index') }}" class="admin-edit-btn admin-edit-btn-back">
                        <i class="fa-solid fa-arrow-right"></i>
                        <span>عودة للطلبات</span>
                    </a>
                    <button type="submit" form="wizard-form" formnovalidate name="action" value="admin_save" class="admin-edit-btn admin-edit-btn-save">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span>حفظ التعديلات الآن</span>
                    </button>
                    <form action="{{ route('admin.applications.destroy', $draft->id) }}"
                          method="POST"
                          class="d-inline m-0"
                          onsubmit="return confirm('تنبيه: هل أنت متأكد من الحذف النهائي للطلب رقم ({{ $draft->application_no ?? '#' . $draft->id }}) للمرشح ({{ addslashes(optional($draft->candidate)->full_name ?? 'المرشح') }}) من النظام بالكامل؟\nسيتمكن المرشح بعد الحذف من التقديم مجدداً كأنه أول مرة ومن أي جامعة.');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="redirect_to" value="applications">
                        <button type="submit" class="admin-edit-btn" style="background: #ffffff; color: #991b1b; border: 1px solid #fecaca;" title="حذف الطلب نهائياً من النظام (بأي حالة)">
                            <i class="fa-regular fa-trash-can"></i>
                            <span>حذف نهائي</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

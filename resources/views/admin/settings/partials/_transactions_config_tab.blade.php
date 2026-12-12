{{-- تبويب إعدادات المعاملات الست الديناميكية (الحقول، الحقول النصية الإضافية، أحجام المرفقات، واعتماد الذكاء الاصطناعي) --}}
@php
    $txMeta = $txConfig['meta'];
    $supportsAi = !empty($txMeta['supports_ai']);
    $stepsMap = $txMeta['steps'] ?? [];
    $fieldsByStep = collect($txConfig['fields'])->groupBy('step');
@endphp

<style>
    .tx-cfg-wrap {
        font-family: 'IBM Plex Sans Arabic', 'Tajawal', sans-serif;
    }

    .tx-track-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 8px;
        margin-bottom: 18px;
    }

    .tx-track-pill {
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 10px 14px;
        border-radius: 9px;
        border: 1px solid #dbe2ea;
        background: #ffffff;
        color: #334155;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }

    .tx-track-pill:hover {
        border-color: var(--mohe-primary, #0f1b2d);
        background: #f8fafc;
        color: var(--mohe-primary, #0f1b2d);
    }

    .tx-track-pill.active {
        background: var(--mohe-primary, #0f1b2d);
        border-color: var(--mohe-primary, #0f1b2d);
        color: #ffffff !important;
    }

    .tx-track-pill-title {
        font-size: 0.9rem;
        font-weight: 500;
        line-height: 1.35;
    }

    .tx-track-pill-sub {
        font-size: 0.75rem;
        font-weight: 400;
        opacity: 0.78;
    }

    .tx-cfg-card {
        background: #ffffff;
        border: 1px solid #dfe5ec;
        border-radius: 10px;
        margin-bottom: 18px;
        overflow: hidden;
    }

    .tx-cfg-card-head {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .tx-cfg-card-title {
        font-size: 0.98rem;
        font-weight: 500;
        color: var(--mohe-primary, #0f1b2d);
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .tx-cfg-card-hint {
        font-size: 0.82rem;
        font-weight: 400;
        color: #64748b;
    }

    .tx-cfg-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }

    .tx-cfg-table th {
        background: #fafbfc;
        color: #475569;
        font-size: 0.82rem;
        font-weight: 500;
        padding: 9px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .tx-cfg-table td {
        padding: 9px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
        font-weight: 400;
    }

    .tx-cfg-table tr:last-child td {
        border-bottom: none;
    }

    .tx-cfg-table tr.is-row-disabled td {
        opacity: 0.55;
    }

    .tx-mb-input {
        width: 78px;
        height: 33px;
        text-align: center;
        font-size: 0.88rem;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        padding: 2px 6px;
        direction: ltr;
    }

    .tx-mb-input:focus {
        border-color: var(--mohe-primary, #0f1b2d);
        outline: none;
        box-shadow: 0 0 0 3px var(--mohe-tint-bg-strong);
    }

    .tx-step-summary {
        padding: 11px 18px;
        background: #fafbfc;
        border-bottom: 1px solid #eef2f6;
        cursor: pointer;
        list-style: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.92rem;
        font-weight: 500;
        color: #1e293b;
    }

    .tx-step-summary::-webkit-details-marker {
        display: none;
    }

    .tx-step-details[open] .tx-step-chevron {
        transform: rotate(180deg);
    }

    .tx-step-chevron {
        transition: transform 0.16s ease;
        color: #64748b;
        font-size: 0.8rem;
    }

    .tx-add-btn {
        height: 34px;
        padding: 0 13px;
        border-radius: 7px;
        font-size: 0.84rem;
        font-weight: 500;
        border: 1px solid var(--mohe-primary, #0f1b2d);
        background: #ffffff;
        color: var(--mohe-primary, #0f1b2d);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .tx-add-btn:hover {
        background: var(--mohe-primary, #0f1b2d);
        color: #ffffff;
    }

    .tx-del-btn {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .tx-del-btn:hover {
        background: #881337;
        border-color: #881337;
        color: #ffffff;
    }

    .tx-ai-check-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        font-size: 0.8rem;
        font-weight: 500;
        color: #334155;
        cursor: pointer;
        user-select: none;
    }

    .tx-ai-check-label:has(input:checked) {
        background: var(--mohe-tint-bg-strong);
        border-color: var(--mohe-primary, #0f1b2d);
        color: var(--mohe-primary, #0f1b2d);
    }

    .tx-save-bar {
        background: #fafbfc;
        border: 1px solid #dfe5ec;
        border-radius: 10px;
        padding: 14px 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
</style>

<div class="tx-cfg-wrap">

    {{-- شريط اختيار المعاملة من بين المعاملات الست --}}
    <div class="tx-track-grid">
        @foreach($txTracks as $tKey => $tInfo)
            <a href="{{ route('admin.settings', ['tab' => 'transactions', 'track' => $tKey]) }}"
               class="tx-track-pill {{ $selectedTxTrack === $tKey ? 'active' : '' }}">
                <span class="tx-track-pill-title">{{ $tInfo['short_label'] }}</span>
                <span class="tx-track-pill-sub">
                    الرسم: {{ number_format($tInfo['fee_syp']) }} ل.س
                    @if(!empty($tInfo['supports_ai']))
                        • ذكاء اصطناعي
                    @endif
                </span>
            </a>
        @endforeach
    </div>

    {{-- نموذج حفظ إعدادات المعاملة المختارة --}}
    <form method="POST" action="{{ route('admin.settings.transactions.update', $selectedTxTrack) }}" id="txConfigForm">
        @csrf

        {{-- 1. الحقول النصية الإضافية (إضافة / حذف حقل نصي بسهولة) --}}
        <div class="tx-cfg-card">
            <div class="tx-cfg-card-head">
                <div>
                    <h6 class="tx-cfg-card-title">
                        <i class="fa-solid fa-pen-to-square" style="font-size: 0.9rem; opacity: 0.8;"></i>
                        <span>حقول إضافية مخصّصة — {{ $txMeta['label'] }}</span>
                    </h6>
                    <div class="tx-cfg-card-hint mt-0.5">أضف أي حقل نصي جديد أو احذفه وسيظهر تلقائياً في نموذج الجامعة ومذكرة العرض.</div>
                </div>
                <button type="button" class="tx-add-btn" onclick="txAddCustomFieldRow()">
                    <i class="fa-solid fa-plus"></i>
                    <span>إضافة حقل نصي</span>
                </button>
            </div>

            <div class="table-responsive">
                <table class="tx-cfg-table">
                    <thead>
                        <tr>
                            <th>اسم الحقل</th>
                            <th style="width: 240px;">المرحلة التي يظهر فيها</th>
                            <th style="width: 150px;">النوع</th>
                            <th style="width: 110px;" class="text-center">إجباري</th>
                            <th style="width: 70px;" class="text-center">حذف</th>
                        </tr>
                    </thead>
                    <tbody id="txCustomFieldsTbody">
                        @forelse($txConfig['custom_fields'] as $idx => $cf)
                            <tr class="tx-custom-field-row">
                                <td>
                                    <input type="hidden" name="custom_fields[{{ $idx }}][key]" value="{{ $cf['key'] }}">
                                    <input type="text" name="custom_fields[{{ $idx }}][label]" class="form-control form-control-sm" value="{{ $cf['label'] }}" placeholder="مثال: رقم القيد النقابي" required>
                                </td>
                                <td>
                                    <select name="custom_fields[{{ $idx }}][step]" class="form-select form-select-sm">
                                        @foreach($stepsMap as $stNum => $stLabel)
                                            <option value="{{ $stNum }}" {{ (int) $cf['step'] === (int) $stNum ? 'selected' : '' }}>{{ $stLabel }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="custom_fields[{{ $idx }}][type]" class="form-select form-select-sm">
                                        @foreach($customFieldTypes as $ftKey => $ftLbl)
                                            <option value="{{ $ftKey }}" {{ $cf['type'] === $ftKey ? 'selected' : '' }}>{{ $ftLbl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                        <input class="form-check-input" type="checkbox" name="custom_fields[{{ $idx }}][required]" value="1" {{ !empty($cf['required']) ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="tx-del-btn" onclick="txRemoveRow(this, 'txCustomFieldsTbody', 'txCustomFieldsEmpty')" title="حذف الحقل">
                                        <i class="fa-solid fa-trash-can" style="font-size: 0.78rem;"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr id="txCustomFieldsEmpty">
                                <td colspan="5" class="text-center text-muted py-3" style="font-size: 0.85rem;">
                                    لا توجد حقول إضافية مخصّصة حالياً — اضغط «إضافة حقل نصي» لإضافة حقل جديد لهذه المعاملة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 2. إعدادات المرفقات وأحجامها (MB) + اعتماد الذكاء الاصطناعي للدكتوراه --}}
        <div class="tx-cfg-card">
            <div class="tx-cfg-card-head">
                <div>
                    <h6 class="tx-cfg-card-title">
                        <i class="fa-solid fa-paperclip" style="font-size: 0.9rem; opacity: 0.8;"></i>
                        <span>المرفقات وأحجامها المسموحة (بالميغابايت)</span>
                    </h6>
                    <div class="tx-cfg-card-hint mt-0.5">
                        اضبط الحد الأقصى للحجم وحالة الإلزام لكل مرفق.
                        @if($supportsAi)
                            وحدّد المرفقات التي يعتمد عليها الذكاء الاصطناعي عند توليد لجنة الإنتاج العلمي.
                        @endif
                    </div>
                </div>
                <button type="button" class="tx-add-btn" onclick="txAddCustomAttachmentRow()">
                    <i class="fa-solid fa-plus"></i>
                    <span>إضافة مرفق جديد</span>
                </button>
            </div>

            <div class="table-responsive">
                <table class="tx-cfg-table">
                    <thead>
                        <tr>
                            <th>اسم المرفق</th>
                            <th style="width: 145px;" class="text-center">الحد الأقصى (MB)</th>
                            <th style="width: 95px;" class="text-center">ظاهر</th>
                            <th style="width: 95px;" class="text-center">إجباري</th>
                            @if($supportsAi)
                                <th style="width: 195px;" class="text-center">اعتماد الذكاء الاصطناعي</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($txConfig['attachments'] as $att)
                            <tr class="{{ empty($att['enabled']) ? 'is-row-disabled' : '' }}">
                                <td>{{ $att['label'] }}</td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <input type="number"
                                               name="attachments[{{ $att['name'] }}][max_size_mb]"
                                               value="{{ $att['max_size_mb'] }}"
                                               min="1"
                                               max="50"
                                               class="tx-mb-input"
                                               required>
                                        <span class="text-muted" style="font-size: 0.78rem;">MB</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                        <input class="form-check-input tx-enable-toggle"
                                               type="checkbox"
                                               name="attachments[{{ $att['name'] }}][enabled]"
                                               value="1"
                                               {{ !empty($att['enabled']) ? 'checked' : '' }}
                                               onchange="txSyncRowEnabled(this)">
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                        <input class="form-check-input tx-req-toggle"
                                               type="checkbox"
                                               name="attachments[{{ $att['name'] }}][required]"
                                               value="1"
                                               {{ !empty($att['required']) ? 'checked' : '' }}
                                               {{ empty($att['enabled']) ? 'disabled' : '' }}>
                                    </div>
                                </td>
                                @if($supportsAi)
                                    <td class="text-center">
                                        @if(!empty($att['ai_eligible']))
                                            <label class="tx-ai-check-label">
                                                <input type="checkbox"
                                                       class="form-check-input m-0 tx-ai-toggle"
                                                       name="attachments[{{ $att['name'] }}][use_for_ai]"
                                                       value="1"
                                                       {{ !empty($att['use_for_ai']) ? 'checked' : '' }}
                                                       {{ empty($att['enabled']) ? 'disabled' : '' }}>
                                                <span>يعتمد عليه AI</span>
                                            </label>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- جدول المرفقات الإضافية المخصّصة --}}
            <div class="border-top bg-light px-3 py-2 d-flex align-items-center justify-content-between">
                <span style="font-size: 0.84rem; font-weight: 500; color: #334155;">مرفقات إضافية مخصّصة لهذه المعاملة</span>
            </div>
            <div class="table-responsive">
                <table class="tx-cfg-table">
                    <tbody id="txCustomAttachmentsTbody">
                        @forelse($txConfig['custom_attachments'] as $cIdx => $ca)
                            <tr class="tx-custom-att-row">
                                <td>
                                    <input type="hidden" name="custom_attachments[{{ $cIdx }}][key]" value="{{ $ca['key'] }}">
                                    <input type="text" name="custom_attachments[{{ $cIdx }}][label]" class="form-control form-control-sm" value="{{ $ca['label'] }}" placeholder="اسم المرفق الإضافي" required>
                                </td>
                                <td style="width: 145px;" class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <input type="number" name="custom_attachments[{{ $cIdx }}][max_size_mb]" value="{{ $ca['max_size_mb'] }}" min="1" max="50" class="tx-mb-input" required>
                                        <span class="text-muted" style="font-size: 0.78rem;">MB</span>
                                    </div>
                                </td>
                                <td style="width: 110px;" class="text-center">
                                    <label class="d-inline-flex align-items-center gap-1.5 small mb-0">
                                        <input class="form-check-input m-0" type="checkbox" name="custom_attachments[{{ $cIdx }}][required]" value="1" {{ !empty($ca['required']) ? 'checked' : '' }}>
                                        <span>إجباري</span>
                                    </label>
                                </td>
                                @if($supportsAi)
                                    <td style="width: 165px;" class="text-center">
                                        <label class="tx-ai-check-label">
                                            <input type="checkbox" class="form-check-input m-0" name="custom_attachments[{{ $cIdx }}][use_for_ai]" value="1" {{ !empty($ca['use_for_ai']) ? 'checked' : '' }}>
                                            <span>يعتمد عليه AI</span>
                                        </label>
                                    </td>
                                @endif
                                <td style="width: 65px;" class="text-center">
                                    <button type="button" class="tx-del-btn" onclick="txRemoveRow(this, 'txCustomAttachmentsTbody', 'txCustomAttsEmpty')" title="حذف المرفق">
                                        <i class="fa-solid fa-trash-can" style="font-size: 0.78rem;"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr id="txCustomAttsEmpty">
                                <td colspan="{{ $supportsAi ? 5 : 4 }}" class="text-center text-muted py-3" style="font-size: 0.84rem;">
                                    لا توجد مرفقات إضافية مخصّصة حالياً.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 3. إعدادات الحقول الأساسية للمعاملة (مجمّعة حسب المراحل بشكل هادئ ومبسّط) --}}
        <div class="tx-cfg-card">
            <div class="tx-cfg-card-head">
                <div>
                    <h6 class="tx-cfg-card-title">
                        <i class="fa-solid fa-sliders" style="font-size: 0.9rem; opacity: 0.8;"></i>
                        <span>ضبط الحقول الأساسية حسب المراحل (إجباري / اختياري / إخفاء)</span>
                    </h6>
                    <div class="tx-cfg-card-hint mt-0.5">اضغط على أي مرحلة لتعديل إلزامية حقولها أو إخفائها.</div>
                </div>
            </div>

            @foreach($stepsMap as $stNum => $stTitle)
                @php $stepFields = $fieldsByStep->get($stNum, collect()); @endphp
                <details class="tx-step-details" {{ $loop->first ? 'open' : '' }}>
                    <summary class="tx-step-summary">
                        <span>{{ $stTitle }} <span class="text-muted ms-1" style="font-size: 0.8rem; font-weight: 400;">({{ $stepFields->count() }} حقل)</span></span>
                        <i class="fa-solid fa-chevron-down tx-step-chevron"></i>
                    </summary>

                    <div class="table-responsive">
                        <table class="tx-cfg-table">
                            <thead>
                                <tr>
                                    <th>اسم الحقل</th>
                                    <th style="width: 110px;" class="text-center">ظاهر</th>
                                    <th style="width: 110px;" class="text-center">إجباري</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stepFields as $fld)
                                    <tr class="{{ empty($fld['enabled']) ? 'is-row-disabled' : '' }}">
                                        <td>
                                            <span>{{ $fld['label'] }}</span>
                                            @if(!empty($fld['note']))
                                                <span class="text-muted ms-1" style="font-size: 0.78rem;">({{ $fld['note'] }})</span>
                                            @endif
                                            @if(!empty($fld['locked']))
                                                <span class="badge bg-light text-muted border ms-1" style="font-size: 0.7rem; font-weight: 400;">حقل أساسي</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if(!empty($fld['locked']))
                                                <input type="hidden" name="fields[{{ $fld['name'] }}][enabled]" value="1">
                                                <i class="fa-solid fa-lock text-muted" style="font-size: 0.8rem;" title="حقل جوهري مطلوب لتعريف المرشح"></i>
                                            @else
                                                <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                                    <input class="form-check-input tx-enable-toggle"
                                                           type="checkbox"
                                                           name="fields[{{ $fld['name'] }}][enabled]"
                                                           value="1"
                                                           {{ !empty($fld['enabled']) ? 'checked' : '' }}
                                                           onchange="txSyncRowEnabled(this)">
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if(!empty($fld['locked']))
                                                <input type="hidden" name="fields[{{ $fld['name'] }}][required]" value="1">
                                                <span class="text-muted" style="font-size: 0.8rem;">إجباري</span>
                                            @else
                                                <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                                                    <input class="form-check-input tx-req-toggle"
                                                           type="checkbox"
                                                           name="fields[{{ $fld['name'] }}][required]"
                                                           value="1"
                                                           {{ !empty($fld['required']) ? 'checked' : '' }}
                                                           {{ empty($fld['enabled']) ? 'disabled' : '' }}>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endforeach
        </div>

        {{-- شريط الحفظ والاستعادة --}}
        <div class="tx-save-bar">
            <button type="button"
                    class="btn btn-outline-secondary btn-sm px-3 py-2"
                    style="font-weight: 500;"
                    onclick="if(confirm('استعادة الإعدادات الافتراضية المعتمدة لمعاملة ({{ $txMeta['label'] }})؟')) { document.getElementById('txResetConfigForm').submit(); }">
                <i class="fa-solid fa-rotate-left me-1"></i> استعادة الإعدادات الافتراضية
            </button>

            <button type="submit" class="btn btn-solid-navy px-4 py-2" style="font-weight: 500; font-size: 0.92rem;">
                <i class="fa-regular fa-floppy-disk me-1.5"></i> حفظ إعدادات المعاملة
            </button>
        </div>
    </form>

    <form id="txResetConfigForm" method="POST" action="{{ route('admin.settings.transactions.reset', $selectedTxTrack) }}" class="d-none">
        @csrf
    </form>
</div>

<script>
(function () {
    const STEPS_MAP = @json($stepsMap);
    const FIELD_TYPES = @json($customFieldTypes);
    const SUPPORTS_AI = @json($supportsAi);
    let customFieldIdx = {{ count($txConfig['custom_fields']) + 10 }};
    let customAttIdx = {{ count($txConfig['custom_attachments']) + 10 }};

    window.txSyncRowEnabled = function (toggleEl) {
        const row = toggleEl.closest('tr');
        if (!row) return;
        const on = toggleEl.checked;
        row.classList.toggle('is-row-disabled', !on);

        const req = row.querySelector('.tx-req-toggle');
        if (req) {
            if (!on) req.checked = false;
            req.disabled = !on;
        }
        const ai = row.querySelector('.tx-ai-toggle');
        if (ai) {
            if (!on) ai.checked = false;
            ai.disabled = !on;
        }
    };

    window.txRemoveRow = function (btn, tbodyId, emptyId) {
        const row = btn.closest('tr');
        if (row) row.remove();
        const tbody = document.getElementById(tbodyId);
        if (tbody && tbody.querySelectorAll('tr').length === 0) {
            const tr = document.createElement('tr');
            tr.id = emptyId;
            const colspan = tbodyId === 'txCustomFieldsTbody' ? 5 : (SUPPORTS_AI ? 5 : 4);
            tr.innerHTML = `<td colspan="${colspan}" class="text-center text-muted py-3" style="font-size: 0.84rem;">لا توجد عناصر مخصّصة حالياً.</td>`;
            tbody.appendChild(tr);
        }
    };

    window.txAddCustomFieldRow = function () {
        const tbody = document.getElementById('txCustomFieldsTbody');
        if (!tbody) return;
        const emptyRow = document.getElementById('txCustomFieldsEmpty');
        if (emptyRow) emptyRow.remove();

        const idx = ++customFieldIdx;
        const stepOptions = Object.entries(STEPS_MAP)
            .map(([num, lbl]) => `<option value="${num}">${lbl}</option>`)
            .join('');
        const typeOptions = Object.entries(FIELD_TYPES)
            .map(([k, lbl]) => `<option value="${k}">${lbl}</option>`)
            .join('');

        const tr = document.createElement('tr');
        tr.className = 'tx-custom-field-row';
        tr.innerHTML = `
            <td>
                <input type="hidden" name="custom_fields[${idx}][key]" value="">
                <input type="text" name="custom_fields[${idx}][label]" class="form-control form-control-sm" placeholder="اكتب اسم الحقل الجديد..." required>
            </td>
            <td>
                <select name="custom_fields[${idx}][step]" class="form-select form-select-sm">${stepOptions}</select>
            </td>
            <td>
                <select name="custom_fields[${idx}][type]" class="form-select form-select-sm">${typeOptions}</select>
            </td>
            <td class="text-center">
                <div class="form-check form-switch d-inline-flex justify-content-center m-0">
                    <input class="form-check-input" type="checkbox" name="custom_fields[${idx}][required]" value="1">
                </div>
            </td>
            <td class="text-center">
                <button type="button" class="tx-del-btn" onclick="txRemoveRow(this, 'txCustomFieldsTbody', 'txCustomFieldsEmpty')" title="حذف الحقل">
                    <i class="fa-solid fa-trash-can" style="font-size: 0.78rem;"></i>
                </button>
            </td>`;
        tbody.appendChild(tr);
        tr.querySelector('input[type="text"]')?.focus();
    };

    window.txAddCustomAttachmentRow = function () {
        const tbody = document.getElementById('txCustomAttachmentsTbody');
        if (!tbody) return;
        const emptyRow = document.getElementById('txCustomAttsEmpty');
        if (emptyRow) emptyRow.remove();

        const idx = ++customAttIdx;
        const aiCell = SUPPORTS_AI ? `
            <td style="width: 165px;" class="text-center">
                <label class="tx-ai-check-label">
                    <input type="checkbox" class="form-check-input m-0" name="custom_attachments[${idx}][use_for_ai]" value="1">
                    <span>يعتمد عليه AI</span>
                </label>
            </td>` : '';

        const tr = document.createElement('tr');
        tr.className = 'tx-custom-att-row';
        tr.innerHTML = `
            <td>
                <input type="hidden" name="custom_attachments[${idx}][key]" value="">
                <input type="text" name="custom_attachments[${idx}][label]" class="form-control form-control-sm" placeholder="اكتب اسم المرفق الجديد..." required>
            </td>
            <td style="width: 145px;" class="text-center">
                <div class="d-inline-flex align-items-center gap-1.5">
                    <input type="number" name="custom_attachments[${idx}][max_size_mb]" value="2" min="1" max="50" class="tx-mb-input" required>
                    <span class="text-muted" style="font-size: 0.78rem;">MB</span>
                </div>
            </td>
            <td style="width: 110px;" class="text-center">
                <label class="d-inline-flex align-items-center gap-1.5 small mb-0">
                    <input class="form-check-input m-0" type="checkbox" name="custom_attachments[${idx}][required]" value="1">
                    <span>إجباري</span>
                </label>
            </td>
            ${aiCell}
            <td style="width: 65px;" class="text-center">
                <button type="button" class="tx-del-btn" onclick="txRemoveRow(this, 'txCustomAttachmentsTbody', 'txCustomAttsEmpty')" title="حذف المرفق">
                    <i class="fa-solid fa-trash-can" style="font-size: 0.78rem;"></i>
                </button>
            </td>`;
        tbody.appendChild(tr);
        tr.querySelector('input[type="text"]')?.focus();
    };
})();
</script>

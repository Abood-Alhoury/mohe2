{{-- محرك تطبيق الإعدادات الديناميكية للمعاملة (الحقول الأساسية + الحقول النصية المخصّصة + المرفقات وأحجامها) --}}
@php
    $dynTrackKey = $txTrackKey ?? 'syrian_masters_applied';
    $dynConfig = \App\Services\TransactionFormConfigService::getConfig($dynTrackKey);
    $dynExistingCustomFields = (isset($draft) && is_array($draft->custom_fields_data)) ? $draft->custom_fields_data : [];

    $dynExistingCustomFiles = [];
    if (isset($draft) && $draft && $draft->relationLoaded('educations')) {
        foreach ($draft->educations->flatMap->attachments as $attRow) {
            if ((int) $attRow->attachment_type_id === \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS && trim((string) $attRow->notes) !== '') {
                $dynExistingCustomFiles[trim((string) $attRow->notes)] = $attRow->file_path;
            }
        }
    } elseif (isset($draft) && $draft) {
        $draft->loadMissing('educations.attachments');
        foreach ($draft->educations->flatMap->attachments as $attRow) {
            if ((int) $attRow->attachment_type_id === \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS && trim((string) $attRow->notes) !== '') {
                $dynExistingCustomFiles[trim((string) $attRow->notes)] = $attRow->file_path;
            }
        }
    }
    $dynIsAdminEdit = !empty($isAdminEdit);
    $dynHasExistingDraft = isset($draft) && $draft !== null;
    $dynScreenedCandidate = (!$dynIsAdminEdit && !$dynHasExistingDraft && !empty($screenedCandidate) && is_array($screenedCandidate))
        ? $screenedCandidate
        : null;
@endphp

{{-- قوالب الحقول النصية الإضافية (تُحقن تلقائياً داخل المرحلة المحددة من إعدادات الموقع) --}}
@if(!empty($dynConfig['custom_fields']))
    <div id="txCustomFieldsStaging" class="d-none">
        @foreach(collect($dynConfig['custom_fields'])->groupBy('step') as $stepNum => $stepCustomFields)
            <div class="tx-injected-fields-block mt-4 pt-3 border-top" data-tx-target-step="{{ $stepNum }}">
                <h6 class="mb-3 d-flex align-items-center gap-2" style="color: var(--mohe-primary, #0f1b2d); font-size: 0.94rem; font-weight: 600;">
                    <i class="fa-solid fa-plus-circle" style="font-size: 0.85rem; opacity: 0.8;"></i>
                    <span>بيانات إضافية مطلوبة للمعاملة</span>
                </h6>
                <div class="row g-3">
                    @foreach($stepCustomFields as $cf)
                        @php
                            $cfKey = $cf['key'];
                            $savedEntry = $dynExistingCustomFields[$cfKey] ?? null;
                            $savedVal = is_array($savedEntry) ? ($savedEntry['value'] ?? '') : (is_string($savedEntry) ? $savedEntry : '');
                            $val = old('custom_fields.' . $cfKey, $savedVal);
                            $isReq = !empty($cf['required']) && !$dynIsAdminEdit;
                        @endphp
                        <div class="{{ $cf['type'] === 'textarea' ? 'col-12' : 'col-md-6' }}">
                            <label class="form-label label-sm fw-bold" for="tx_cf_{{ $cfKey }}">
                                {{ $cf['label'] }}
                                @if(!empty($cf['required']))
                                    <span class="text-danger">*</span>
                                @endif
                            </label>
                            @if($cf['type'] === 'textarea')
                                <textarea name="custom_fields[{{ $cfKey }}]"
                                          id="tx_cf_{{ $cfKey }}"
                                          rows="2"
                                          class="form-control academic-input tx-custom-field-input"
                                          data-tx-label="{{ $cf['label'] }}"
                                          placeholder="{{ $cf['placeholder'] ?: $cf['label'] }}"
                                          {{ $isReq ? 'required' : '' }}>{{ $val }}</textarea>
                            @else
                                <input type="{{ $cf['type'] }}"
                                       name="custom_fields[{{ $cfKey }}]"
                                       id="tx_cf_{{ $cfKey }}"
                                       value="{{ $val }}"
                                       class="form-control academic-input tx-custom-field-input"
                                       data-tx-label="{{ $cf['label'] }}"
                                       placeholder="{{ $cf['placeholder'] ?: $cf['label'] }}"
                                       {{ $isReq ? 'required' : '' }}>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- قوالب المرفقات الإضافية المخصّصة (تُحقن تلقائياً داخل خطوة المرفقات) --}}
@if(!empty($dynConfig['custom_attachments']))
    <div id="txCustomAttachmentsStaging" class="d-none">
        <div class="tx-injected-atts-block mt-4 pt-3 border-top" data-tx-target-step="{{ $dynConfig['meta']['attachment_step'] }}">
            <h6 class="mb-3 d-flex align-items-center gap-2" style="color: var(--mohe-primary, #0f1b2d); font-size: 0.94rem; font-weight: 600;">
                <i class="fa-solid fa-paperclip" style="font-size: 0.85rem; opacity: 0.8;"></i>
                <span>مرفقات إضافية مطلوبة للمعاملة</span>
            </h6>
            <div class="row g-3">
                @foreach($dynConfig['custom_attachments'] as $ca)
                    @php
                        $existingPath = $dynExistingCustomFiles[trim($ca['label'])] ?? null;
                        $isReq = !empty($ca['required']) && !$existingPath && !$dynIsAdminEdit;
                    @endphp
                    <div class="col-md-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <label class="form-label label-sm fw-bold" for="tx_ca_{{ $ca['key'] }}">
                                {{ $ca['label'] }}
                                <span class="badge bg-light text-primary border ms-1 fs-9">حتى {{ $ca['max_size_mb'] }}MB</span>
                                @if(!empty($ca['required']))
                                    <span class="text-danger">*</span>
                                @endif
                            </label>
                            <input type="file"
                                   name="custom_file_{{ $ca['key'] }}"
                                   id="tx_ca_{{ $ca['key'] }}"
                                   data-max-mb="{{ $ca['max_size_mb'] }}"
                                   class="form-control academic-input"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   {{ $isReq ? 'required' : '' }}>
                            @if($existingPath)
                                <div class="mohe-att-status-bar">
                                    <span class="badge bg-success-subtle mohe-att-ok-icon" title="مرفوع سابقاً" aria-label="مرفوع سابقاً">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </span>
                                    <a href="{{ asset('storage/' . $existingPath) }}" target="_blank" class="mohe-att-pdf-btn" title="استعراض الـ PDF الحالي" aria-label="استعراض الـ PDF الحالي">
                                        <i class="fa-regular fa-file-pdf"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

<script>
(function () {
    const TX_CFG = @json($dynConfig);
    const IS_ADMIN_EDIT_TX = @json($dynIsAdminEdit);
    const SCREENED_CANDIDATE = @json($dynScreenedCandidate);
    const PORTAL_RETURN_URL = @json(route('university.apply.portal'));

    function findFieldContainer(el) {
        if (!el) return null;
        return el.closest('[class*="col-md-"], [class*="col-lg-"], [class*="col-sm-"], .col-12, .col-6, .field-group') || el.parentElement;
    }

    function syncLabelAsterisk(container, isRequired) {
        if (!container) return;
        const label = container.querySelector('label');
        if (!label) return;

        // التقاط جميع نجوم الإلزامية سواء داخل <label> أو كعناصر مجاورة له داخل نفس الحقل لمنع تكرار (**)
        const insideStars = Array.from(label.querySelectorAll('span.text-danger'))
            .filter(s => s.textContent.trim() === '*');
        const starHost = label.parentElement || container;
        const siblingStars = Array.from(starHost.children)
            .filter(el => el.tagName === 'SPAN' && el.classList.contains('text-danger') && el.textContent.trim() === '*');
        const allStars = insideStars.concat(siblingStars);

        if (isRequired) {
            if (allStars.length === 0) {
                if (!label.textContent.includes('*')) {
                    const sp = document.createElement('span');
                    sp.className = 'text-danger ms-1 tx-dyn-star';
                    sp.textContent = '*';
                    label.appendChild(sp);
                }
            } else {
                allStars.forEach((s, idx) => {
                    s.style.display = idx === 0 ? '' : 'none';
                });
            }
        } else {
            allStars.forEach(s => {
                s.style.display = 'none';
            });
        }
    }

    function insertBeforeNavButtons(stepSection, blockEl) {
        if (!stepSection || !blockEl) return;
        const navFooter = stepSection.querySelector('.d-flex.justify-content-between.mt-4, .d-flex.justify-content-between.mt-5, .d-flex.justify-content-end.mt-4, .wizard-actions');
        if (navFooter && navFooter.parentElement === stepSection) {
            stepSection.insertBefore(blockEl, navFooter);
        } else {
            stepSection.appendChild(blockEl);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('wizard-form') || document.querySelector('form[enctype="multipart/form-data"]');
        if (!form) return;

        // 0. تعبئة وقفل بيانات الهوية المفحوصة تلقائياً في المرحلة الأولى (منع التلاعب بعد بوابة الفحص)
        if (SCREENED_CANDIDATE && !IS_ADMIN_EDIT_TX) {
            const step1 = document.getElementById('step-1');
            const natSelect = form.querySelector('select[name="nationality_id"]');
            const idInput = form.querySelector('input[name="national_id"]');
            const nameInput = form.querySelector('input[name="full_name"]');

            if (step1 && !document.getElementById('screenedIdentityBanner')) {
                const banner = document.createElement('div');
                banner.id = 'screenedIdentityBanner';
                banner.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 px-3 py-2 rounded-2 border';
                banner.style.cssText = 'background:#f8fafc; border-color:#cbd5e1 !important; font-size:0.86rem; color:#334155;';
                const escText = (s) => String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                banner.innerHTML = `
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-success"></i>
                        <span>تم التحقق من أهلية المرشح عبر بوابة الفحص الذكي — الهوية المعتمدة: <strong class="font-monospace">${escText(SCREENED_CANDIDATE.national_id)}</strong></span>
                    </div>
                    <a href="${PORTAL_RETURN_URL}" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size:0.8rem;">
                        <i class="fa-solid fa-rotate-right me-1"></i> تغيير المرشح / العودة لبوابة الفحص
                    </a>
                `;
                step1.insertBefore(banner, step1.firstChild);
            }

            if (natSelect && SCREENED_CANDIDATE.nationality_id) {
                natSelect.value = String(SCREENED_CANDIDATE.nationality_id);
                natSelect.dispatchEvent(new Event('change', { bubbles: true }));
                natSelect.style.pointerEvents = 'none';
                natSelect.style.backgroundColor = '#f1f5f9';
                natSelect.style.color = '#334155';
                natSelect.setAttribute('tabindex', '-1');
                natSelect.setAttribute('aria-readonly', 'true');
                natSelect.addEventListener('keydown', function (e) { e.preventDefault(); });
                natSelect.addEventListener('mousedown', function (e) { e.preventDefault(); });
            }

            if (idInput && SCREENED_CANDIDATE.national_id) {
                idInput.value = String(SCREENED_CANDIDATE.national_id);
                idInput.readOnly = true;
                idInput.style.backgroundColor = '#f1f5f9';
                idInput.style.color = '#334155';
                idInput.style.cursor = 'not-allowed';
                const idBox = findFieldContainer(idInput);
                if (idBox && !idBox.querySelector('.screened-lock-hint')) {
                    const hint = document.createElement('div');
                    hint.className = 'screened-lock-hint mt-1';
                    hint.style.cssText = 'font-size:0.78rem; color:#166534;';
                    hint.innerHTML = '<i class="fa-solid fa-lock me-1"></i> الرقم المفحوص ومثبّت تلقائياً من بوابة الفحص';
                    idBox.appendChild(hint);
                }
            }

            if (nameInput && SCREENED_CANDIDATE.full_name && !(nameInput.value || '').trim()) {
                nameInput.value = String(SCREENED_CANDIDATE.full_name);
            }
        }

        // 1. حقن الحقول النصية الإضافية في المراحل المحددة
        const fieldsStaging = document.getElementById('txCustomFieldsStaging');
        if (fieldsStaging) {
            fieldsStaging.querySelectorAll('[data-tx-target-step]').forEach(function (block) {
                const stepNum = block.getAttribute('data-tx-target-step');
                const stepSection = document.getElementById('step-' + stepNum);
                if (stepSection) {
                    insertBeforeNavButtons(stepSection, block);
                }
            });
            fieldsStaging.remove();
        }

        // 2. حقن المرفقات الإضافية في خطوة المرفقات
        const attsStaging = document.getElementById('txCustomAttachmentsStaging');
        if (attsStaging) {
            attsStaging.querySelectorAll('[data-tx-target-step]').forEach(function (block) {
                const stepNum = block.getAttribute('data-tx-target-step');
                const stepSection = document.getElementById('step-' + stepNum);
                if (stepSection) {
                    insertBeforeNavButtons(stepSection, block);
                }
            });
            attsStaging.remove();
        }

        // 3. تطبيق إعدادات الحقول الأساسية (إظهار / إخفاء / إجباري / اختياري)
        (TX_CFG.fields || []).forEach(function (fld) {
            const inputs = form.querySelectorAll(`[name="${CSS.escape(fld.name)}"]`);
            if (!inputs.length) return;

            inputs.forEach(function (inp) {
                if (inp.type === 'hidden') return;
                const box = findFieldContainer(inp);

                if (!fld.enabled) {
                    inp.required = false;
                    inp.removeAttribute('required');
                    inp.dataset.txDisabled = '1';
                    if (box) {
                        box.style.display = 'none';
                        box.dataset.txHidden = '1';
                    }
                    return;
                }

                // نحافظ على المنطق الشرطي للحقول المخفية ديناميكياً (مثل قرار معادلة الثانوية للسوريين)
                const isConditionallyHidden = box && window.getComputedStyle(box).display === 'none' && box.dataset.txHidden !== '1';
                if (!IS_ADMIN_EDIT_TX) {
                    if (fld.required && !isConditionallyHidden) {
                        inp.required = true;
                        inp.setAttribute('required', 'required');
                    } else if (!fld.required) {
                        inp.required = false;
                        inp.removeAttribute('required');
                    }
                }
                syncLabelAsterisk(box, Boolean(fld.required));
            });
        });

        // 4. تطبيق إعدادات المرفقات الأساسية (الحجم بالميغا، الإظهار، الإلزامية)
        (TX_CFG.attachments || []).forEach(function (att) {
            const inp = form.querySelector(`input[type="file"][name="${CSS.escape(att.name)}"]`);
            if (!inp) return;
            const box = findFieldContainer(inp);

            inp.dataset.maxMb = String(att.max_size_mb || 2);

            // تحديث نص الحد الأقصى للحجم في البطاقة
            if (box) {
                const label = box.querySelector('label');
                if (label) {
                    label.querySelectorAll('.badge, small, span').forEach(function (el) {
                        if (/(\d+\s*MB|ميغا)/i.test(el.textContent)) {
                            el.textContent = el.textContent.replace(/\d+(\s*MB|\s*ميغا)/gi, `${att.max_size_mb}$1`);
                        }
                    });
                }
            }

            if (!att.enabled) {
                inp.required = false;
                inp.removeAttribute('required');
                if (box) {
                    box.style.display = 'none';
                    box.dataset.txHidden = '1';
                }
                return;
            }

            const hasExistingFile = Boolean(box && (
                box.querySelector('.mohe-att-ok-icon, .badge.bg-success-subtle') ||
                box.querySelector('a[href*="/storage/"], a[href*="attachments"]')
            ));
            const isConditionallyHidden = box && window.getComputedStyle(box).display === 'none' && box.dataset.txHidden !== '1';

            if (!IS_ADMIN_EDIT_TX) {
                if (att.required && !hasExistingFile && !isConditionallyHidden) {
                    inp.required = true;
                    inp.setAttribute('required', 'required');
                } else if (!att.required) {
                    inp.required = false;
                    inp.removeAttribute('required');
                }
            }
            syncLabelAsterisk(box, Boolean(att.required));
        });

        // 5. عرض ملخص الحقول النصية الإضافية تلقائياً داخل خطوة المراجعة قبل الإرسال
        if ((TX_CFG.custom_fields || []).length > 0 && TX_CFG.meta && TX_CFG.meta.review_step) {
            const reviewSection = document.getElementById('step-' + TX_CFG.meta.review_step);
            if (reviewSection) {
                const summaryBox = document.createElement('div');
                summaryBox.id = 'txCustomFieldsReviewSummary';
                summaryBox.className = 'card border mb-3 d-none';
                summaryBox.innerHTML = `
                    <div class="card-header bg-light py-2 fw-bold" style="font-size: 0.88rem; color: var(--mohe-primary, #0f1b2d);">
                        <i class="fa-solid fa-list-ul me-1"></i> البيانات الإضافية المخصّصة
                    </div>
                    <div class="card-body py-2 px-3">
                        <div class="row g-2" id="txCustomFieldsReviewRows"></div>
                    </div>`;
                insertBeforeNavButtons(reviewSection, summaryBox);

                const refreshReviewSummary = () => {
                    const rowsWrap = document.getElementById('txCustomFieldsReviewRows');
                    if (!rowsWrap) return;
                    const inputs = form.querySelectorAll('.tx-custom-field-input');
                    let html = '';
                    inputs.forEach((inp) => {
                        const lbl = inp.dataset.txLabel || '';
                        const val = (inp.value || '').trim() || '—';
                        const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        html += `<div class="col-md-6 small"><span class="text-muted">${esc(lbl)}:</span> <strong class="text-dark">${esc(val)}</strong></div>`;
                    });
                    rowsWrap.innerHTML = html;
                    summaryBox.classList.toggle('d-none', html === '');
                };

                refreshReviewSummary();
                form.addEventListener('input', function (e) {
                    if (e.target.classList && e.target.classList.contains('tx-custom-field-input')) {
                        refreshReviewSummary();
                    }
                });
                form.addEventListener('change', function (e) {
                    if (e.target.classList && e.target.classList.contains('tx-custom-field-input')) {
                        refreshReviewSummary();
                    }
                });
            }
        }
    });
})();
</script>

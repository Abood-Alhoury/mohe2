    <!-- DATA TABLE -->
    <div class="table-responsive">
        <table class="table-academic">
            <thead>
                <tr>
                    <th style="width: 135px;" class="text-center">معرفات الطلب</th>
                    <th>نوع الطلب</th>
                    <th>الجامعة</th>
                    <th>اسم المرشح</th>
                    <th>الكلية</th>
                    <th>المؤهل العلمي</th>
                    <th class="text-center" style="width: 140px;">وضع الطلب</th>
                    <th class="text-center" style="width: 100px;">القرارات</th>
                    <th class="text-center" style="width: 130px;">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $app)
                @php
                    // Requirement 2: المؤهل العلمي هو آخر مؤهل أدخله المستخدم في طلبه
                    $lastEducation = $app->educations->last();
                    $isForbiddenStatus = in_array($app->status, ['بانتظار الوثائق', 'مرفوض', 'معلق']);
                    
                    $reqType = $app->request_type ?? '';
                    $isForMaster = str_contains($reqType, 'خارجي') || str_contains($reqType, 'غير سوري');
                    $isFacultyPermission = !$isForMaster && (str_contains($reqType, 'سماح') || str_contains($reqType, 'هيئة تدريسية'));
                    $isApplied = str_contains($reqType, 'تطبيقي');
                    $requiresScientificProduction = $app->requiresScientificProduction();
                    $isForeignAppliedMaster = $isForMaster && !$requiresScientificProduction && $isApplied;
                    $requiresEligibility = $app->requiresEligibility();
                    $isSingleDecisionType = !$requiresEligibility;

                    $isTransferApp = method_exists($app, 'isTransfer') && $app->isTransfer();

                    if ($isTransferApp) {
                        // معاملة نقل مرشح: مسار إداري مبسّط (موافقة / عدم موافقة / بانتظار الوثائق) دون لجان أو مقابلات
                        $rowStatuses = ['تحت التدقيق الأولي', 'بانتظار الوثائق', 'موافقة', 'مرفوض'];
                    } elseif ($isForeignAppliedMaster) {
                        // الماجستير التطبيقي الخارجي: يتيح الإحالة إلى اللجنة العامة (دون مقابلة أو أهلية)
                        $rowStatuses = ['تحت التدقيق الأولي', 'بانتظار الوثائق', 'لجنة عامة', 'بانتظار إصدار القرار', 'مرفوض'];
                    } elseif ($isSingleDecisionType) {
                        $rowStatuses = ['تحت التدقيق الأولي', 'بانتظار الوثائق', 'بانتظار إصدار القرار', 'مرفوض'];
                    } elseif ($requiresScientificProduction) {
                        // معاملات الدكتوراه (الداخلية والخارجية حصراً): تمر بلجنة الإنتاج العلمي
                        $rowStatuses = ['تحت التدقيق الأولي', 'بانتظار الوثائق', 'لجنة عامة', 'بانتظار لجنة إنتاج علمي', 'بانتظار المقابلة', 'بانتظار إصدار القرار', 'مرفوض'];
                    } else {
                        // معاملات الماجستير النظري (الداخلي والخارجي): لا تمر بلجنة الإنتاج العلمي
                        $rowStatuses = ['تحت التدقيق الأولي', 'بانتظار الوثائق', 'لجنة عامة', 'بانتظار المقابلة', 'بانتظار إصدار القرار', 'مرفوض'];
                    }
                @endphp
                <tr>
                    <!-- 1. معرفات الطلب والمرشح (بطاقة مدمجة مختصرة الارتفاع) -->
                    <td class="text-center align-middle py-1 px-1">
                        @php
                            $candidateTotalCount = optional($app->candidate)->applications ? optional($app->candidate)->applications->whereNotIn('status', ['مسودة', 'ملغى'])->count() : 1;
                        @endphp
                        <div class="d-flex flex-column gap-1 align-items-center justify-content-center p-1 rounded shadow-2xs mx-auto" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; max-width: 140px;">
                            <!-- Top Horizontal Row: Candidate ID - Total Applications Count - App ID -->
                            <div class="d-flex align-items-center justify-content-between w-100 gap-1">
                                <span class="badge rounded-1" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.68rem; font-weight: 600; padding: 2px 4px;" title="معرّف المرشح: {{ $app->candidate_id ?? optional($app->candidate)->id }}">
                                    <i class="fa-solid fa-user me-0.5" style="color: #64748b;"></i> {{ $app->candidate_id ?? optional($app->candidate)->id }}
                                </span>
                                <span class="badge rounded-1" style="background-color: #f8fafc; color: var(--mohe-primary); border: 1px solid #cbd5e1; font-size: 0.68rem; font-weight: 700; padding: 2px 4px;" title="إجمالي طلبات المرشح: {{ $candidateTotalCount }}">
                                    <i class="fa-solid fa-layer-group me-0.5"></i> {{ $candidateTotalCount }}
                                </span>
                                <span class="badge rounded-1" style="background-color: #f7f3ea; color: #6e531b; border: 1px solid #dfd1b1; font-size: 0.70rem; font-weight: 700; padding: 2px 4px;" title="معرّف الطلب في النظام (Application ID)">
                                    #{{ $app->id }}
                                </span>
                            </div>

                            <!-- Application Official Code -->
                            <div class="fw-bold font-monospace text-center w-100 rounded py-0.5 px-1" style="background-color: #f8fafc; color: var(--mohe-primary); border: 1px solid #cbd5e1; font-size: 0.78rem; letter-spacing: 0.2px;" title="رقم المعاملة / الطلب الرسمي">
                                {{ $app->application_no ?? ('TR-' . $app->id) }}
                            </div>
                        </div>
                    </td>

                    <!-- 2. Request Type -->
                    <td>
                        <div class="d-flex flex-column align-items-start gap-1">
                            <span class="badge-academic-tag" style="white-space: nowrap;">{{ $app->request_type ?? 'تعادل جديد' }}</span>
                            @if($app->isUpgrade())
                                @php $isUpgMove = method_exists($app, 'isUpgradeWithTransfer') && $app->isUpgradeWithTransfer(); @endphp
                                <span class="d-inline-flex align-items-center gap-1 rounded px-2 py-0.5" style="background: #f8fafc; color: var(--mohe-primary, #094239); border: 1px solid #cbd5e1; font-size: 0.72rem; font-weight: 500; white-space: nowrap;">
                                    <i class="fa-solid {{ $isUpgMove ? 'fa-right-left' : 'fa-arrow-up' }}" style="font-size: 0.65rem;"></i>
                                    <span>{{ $isUpgMove ? 'ترقية + نقل' : 'ترقية' }}</span>
                                </span>
                                @if($app->previousServiceLabel())
                                    <span style="font-size: 0.72rem; color: #64748b; line-height: 1.35;">
                                        من: {{ $app->previousServiceLabel() }}{{ $isUpgMove && $app->parentApplication?->workUniversity ? (' (' . $app->parentApplication->workUniversity->name . ')') : '' }} &larr; إلى: {{ $app->request_type }}
                                    </span>
                                @endif
                            @elseif($app->isTransfer())
                                <span class="d-inline-flex align-items-center gap-1 rounded px-2 py-0.5" style="background: #fffbeb; color: #92400e; border: 1px solid #fde68a; font-size: 0.72rem; font-weight: 500; white-space: nowrap;">
                                    <i class="fa-solid fa-right-left" style="font-size: 0.65rem;"></i>
                                    <span>نقل مرشح</span>
                                </span>
                            @endif
                        </div>
                    </td>

                    <!-- 3. University -->
                    <td class="fw-bold" style="color: var(--imperial-navy); font-size: 0.84rem;">{{ $app->workUniversity->name ?? 'غير محددة' }}</td>

                    <!-- 4. Candidate Name (Guaranteed Single Line) -->
                    <td style="white-space: nowrap;">
                        <span class="fw-bold text-dark" style="font-size: 0.84rem; white-space: nowrap;">{{ $app->candidate->full_name ?? 'غ/م' }}</span>
                    </td>

                    <!-- 5. Faculty / Branch -->
                    <td style="font-size: 0.82rem;">{{ $app->work_faculty ?? 'إدارة جامعة' }}</td>

                    <!-- 6. Degree Level -->
                    <td class="text-secondary fw-semibold" style="font-size: 0.82rem;">{{ optional(optional($lastEducation)->level)->name ?? 'إجازة جامعية' }}</td>

                    <!-- 7. Application Status (Active In-Progress Applications Only) -->
                    <td class="text-center align-middle">
                        <!-- Quick Status Update Form -->
                        <form action="{{ route('admin.applications.update_status', $app->id) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <select name="status"
                                    onchange="if(this.value==='موافقة' && !confirm('هل أنت متأكد من الموافقة على نقل المرشح إلى ({{ addslashes($app->workUniversity->name ?? 'الجامعة الجديدة') }}) وأرشفته في سجلها؟')) { this.value='{{ $app->status }}'; return false; } if({{ $isTransferApp ? 'true' : 'false' }} && this.value==='مرفوض' && !confirm('هل أنت متأكد من عدم الموافقة على طلب النقل؟ سيبقى المرشح في أرشيف جامعته السابقة.')) { this.value='{{ $app->status }}'; return false; } this.form.submit();"
                                    class="form-select form-select-sm fw-bold text-center"
                                    style="font-size: 0.80rem; min-width: 140px; border-color: {{ $app->status === 'مرفوض' ? '#fecaca' : 'var(--outline-variant)' }}; {{ $app->status === 'مرفوض' ? 'color: #991b1b; background-color: #fef2f2;' : '' }}">
                                @if($isTransferApp && !in_array($app->status, $rowStatuses, true))
                                    <option value="" selected disabled>{{ $app->status }}</option>
                                @endif
                                @foreach($rowStatuses as $st)
                                    <option value="{{ $st }}" {{ $app->status == $st ? 'selected' : '' }}>
                                        @if($st === 'مرفوض')
                                            عدم موافقة (مرفوض)
                                        @elseif($st === 'موافقة')
                                            موافقة على النقل (أرشفة)
                                        @else
                                            {{ $st }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </td>

                    <!-- 8. Decision Attachment & Decision Generation (PURE ICONS ONLY) -->
                    <td class="text-center align-middle">
                        @if($isTransferApp)
                            {{-- معاملة النقل: قرار مباشر بسيط (موافقة فورية وأرشفة / عدم موافقة) دون صفحة إصدار القرارات --}}
                            <div class="d-flex align-items-center justify-content-center gap-2 mx-auto">
                                <form action="{{ route('admin.applications.update_status', $app->id) }}" method="POST" class="m-0"
                                      onsubmit="return confirm('تأكيد الموافقة على نقل المرشح ({{ addslashes($app->candidate->full_name ?? '') }}) إلى ({{ addslashes($app->workUniversity->name ?? '') }}) وأرشفته رسمياً في سجلها؟');">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="موافقة">
                                    <button type="submit" class="mohe-icon-btn mohe-icon-navy" title="موافقة على النقل وأرشفة المرشح في الجامعة الجديدة" aria-label="موافقة على النقل">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.applications.update_status', $app->id) }}" method="POST" class="m-0"
                                      onsubmit="return confirm('تأكيد عدم الموافقة على طلب نقل المرشح ({{ addslashes($app->candidate->full_name ?? '') }})؟ سيبقى المرشح في أرشيف جامعته السابقة.');">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="مرفوض">
                                    <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="عدم موافقة على النقل" aria-label="عدم موافقة على النقل">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </div>
                        @else
                        @php
                            // توليد القرار متاح حصراً للمعاملات التي حالتها (بانتظار إصدار القرار)
                            $canGenerateDecision = in_array($app->status, ['بانتظار إصدار القرار', 'بانتظار صدور القرار'], true);
                            $canGenerateEquivalenceNonSingle = $requiresEligibility && $canGenerateDecision;
                            $canGenerateEligibility = $requiresEligibility && $canGenerateDecision;
                            $canAttachDecision = in_array($app->status, ['بانتظار إصدار القرار', 'بانتظار صدور القرار']);

                            // Calculate appropriate decision page route based on application type
                            $isForMaster = str_contains($reqType, 'خارجي') || str_contains($reqType, 'غير سوري');
                            $isForApplied = $isForMaster && (str_contains($reqType, 'تطبيقي') || !str_contains($reqType, 'نظري'));
                            $isForTheo = $isForMaster && !$isForApplied;
                            $isDoc = !$isForMaster && (str_contains($reqType, 'دكتوراه') || str_contains($reqType, 'دكتورة'));
                            $isFac = !$isForMaster && !$isDoc && (str_contains($reqType, 'سماح') || str_contains($reqType, 'هيئة تدريسية') || str_contains($reqType, 'بحوث') || str_contains($reqType, 'باحث'));
                            $isAppMaster = !$isForMaster && !$isDoc && !$isFac && str_contains($reqType, 'تطبيقي');

                            if ($isForApplied) {
                                $targetDecisionUrl = route('admin.foreign_master_applied_decisions.index', ['app_id' => $app->id]);
                            } elseif ($isForTheo) {
                                $targetDecisionUrl = route('admin.theoretical_decisions.index', ['app_id' => $app->id]);
                            } elseif ($isFac) {
                                $targetDecisionUrl = route('admin.faculty_decisions.index', ['app_id' => $app->id]);
                            } elseif ($isDoc) {
                                $targetDecisionUrl = route('admin.doctorate_decisions.index', ['app_id' => $app->id]);
                            } elseif ($isAppMaster) {
                                $targetDecisionUrl = route('admin.applied_decisions.index', ['app_id' => $app->id]);
                            } else {
                                $targetDecisionUrl = route('admin.decisions.index', ['app_id' => $app->id]);
                            }
                        @endphp
                        <div class="d-flex align-items-center justify-content-center gap-2 mx-auto">
                            @if($app->status === 'مرفوض')
                                <a href="{{ route('admin.rejected_decisions.index', ['app_id' => $app->id]) }}"
                                   class="mohe-icon-btn mohe-icon-navy"
                                   title="إرفاق وإصدار كتاب عدم الموافقة الموقّع"
                                   aria-label="إرفاق كتاب عدم الموافقة">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </a>
                                <a href="{{ route('admin.reports.generate_decision', ['id' => $app->id]) }}"
                                   target="_blank"
                                   class="mohe-icon-btn mohe-icon-danger"
                                   title="توليد / تحميل Word كتاب عدم الموافقة"
                                   aria-label="توليد كتاب عدم الموافقة">
                                    <i class="fa-solid fa-file-circle-xmark"></i>
                                </a>
                            @else
                                @if($canAttachDecision)
                                    <a href="{{ $targetDecisionUrl }}" 
                                       class="mohe-icon-btn mohe-icon-navy" 
                                       title="إرفاق القرار (الانتقال لصفحة إرفاق القرارات المناسبة)"
                                       aria-label="إرفاق القرار">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                    </a>
                                @endif

                                @if($isFacultyPermission)
                                    @if($canGenerateDecision)
                                        <a href="{{ route('admin.reports.generate_decision', ['id' => $app->id, 'type' => 'equivalence']) }}" class="mohe-icon-btn mohe-icon-gold" title="توليد قرار السماح بالتدريس" aria-label="توليد قرار السماح بالتدريس">
                                            <i class="fa-solid fa-chalkboard-user"></i>
                                        </a>
                                    @else
                                        <button type="button" class="mohe-icon-btn opacity-50" disabled title="توليد قرار السماح متاح بحالة (بانتظار إصدار القرار)" aria-label="غير متاح">
                                            <i class="fa-solid fa-chalkboard-user"></i>
                                        </button>
                                    @endif
                                @elseif($isApplied)
                                    @if($canGenerateDecision)
                                        <a href="{{ route('admin.reports.generate_decision', ['id' => $app->id, 'type' => 'equivalence']) }}" class="mohe-icon-btn mohe-icon-gold" title="توليد قرار تكليف ماجستير تطبيقي" aria-label="توليد قرار ماجستير تطبيقي">
                                            <i class="fa-solid fa-briefcase"></i>
                                        </a>
                                    @else
                                        <button type="button" class="mohe-icon-btn opacity-50" disabled title="توليد قرار التكليف متاح بحالة (بانتظار إصدار القرار)" aria-label="غير متاح">
                                            <i class="fa-solid fa-briefcase"></i>
                                        </button>
                                    @endif
                                @else
                                    @if($canGenerateEquivalenceNonSingle)
                                        <a href="{{ route('admin.reports.generate_decision', ['id' => $app->id, 'type' => 'equivalence']) }}" class="mohe-icon-btn mohe-icon-gold" title="توليد قرار التعادل والأهلية الموحد (ورقة واحدة)" aria-label="توليد القرار الموحد">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </a>
                                    @else
                                        <button type="button" class="mohe-icon-btn opacity-50" disabled title="توليد القرار متاح بحالة (بانتظار إصدار القرار)" aria-label="غير متاح">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </button>
                                    @endif
                                @endif
                            @endif
                        </div>
                        @endif
                    </td>

                    <!-- 9. Actions Column (Combined 3 Official Icons) -->
                    <td class="text-center align-middle">
                        <div class="d-flex align-items-center justify-content-center gap-2 mx-auto">
                            <!-- Messages -->
                            <button type="button" class="mohe-icon-btn position-relative" data-bs-toggle="modal" data-bs-target="#messageModal{{ $app->id }}" title="محادثات ورسائل هذا الطلب" aria-label="الرسائل">
                                <i class="fa-solid fa-comments"></i>
                                @if($app->messages->count() > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="font-size: 0.62rem; padding: 2px 4px; background: var(--mohe-primary); color: #ffffff; border: 1.5px solid #ffffff;">
                                        {{ $app->messages->count() }}
                                    </span>
                                @endif
                            </button>

                            <!-- Edit -->
                            <a href="{{ route('admin.applications.edit', $app->id) }}" class="mohe-icon-btn mohe-icon-gold" title="تعديل بيانات وملفات الطلب" aria-label="تعديل">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>

                            <!-- Select / Mozhakkara -->
                            <a href="{{ route('admin.reports.show', $app->id) }}" target="_blank" class="mohe-icon-btn mohe-icon-navy" title="فتح مذكرة العرض الرسمية (PDF / طباعة)" aria-label="عرض المذكرة">
                                <i class="fa-solid fa-file-invoice"></i>
                            </a>

                            <!-- Permanent Delete (Admin allowed in ANY status) -->
                            <form action="{{ route('admin.applications.destroy', $app->id) }}"
                                  method="POST"
                                  class="d-inline m-0"
                                  onsubmit="return confirm('تنبيه: هل أنت متأكد من الحذف النهائي للطلب رقم ({{ $app->application_no ?? '#' . $app->id }}) للمرشح ({{ addslashes(optional($app->candidate)->full_name ?? 'المرشح') }}) من النظام بالكامل؟\nسيُحذف الطلب وكافة مرفقاته وقراراته وسجلاته، وسيتمكن المرشح من التقديم مجدداً كأنه أول مرة ومن أي جامعة.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="mohe-icon-btn mohe-icon-danger" title="حذف الطلب نهائياً من النظام (بأي حالة)" aria-label="حذف الطلب نهائياً">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">لا توجد طلبات معادلة تطابق الخيارات المحددة.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($applications->hasPages())
    <div class="card-footer bg-white py-3 border-top">
        {{ $applications->withQueryString()->links() }}
    </div>
    @endif
</div>

<!-- MODALS CONTAINER (PLACED OUTSIDE TABLE TO PREVENT FLICKERING/BLINKING BUG) -->
@foreach($applications as $app)

    <!-- Modal: WhatsApp-Style Official Chat Modal -->
    <div class="modal fade" id="messageModal{{ $app->id }}" tabindex="-1" aria-labelledby="messageModalLabel{{ $app->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered wa-modal-dialog">
            <div class="modal-content wa-modal-content">
                <!-- Sleek Top Chat Header -->
                <div class="wa-modal-header">
                    <div class="wa-modal-peer">
                        <div class="wa-modal-avatar">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                        <div class="min-w-0">
                            <h6 class="wa-modal-peer-name" id="messageModalLabel{{ $app->id }}">
                                {{ optional($app->candidate)->full_name ?? 'محادثة الطلب' }}
                            </h6>
                            <div class="wa-modal-peer-sub">
                                <span>{{ optional($app->workUniversity)->name ?? 'الجامعة' }}</span>
                                <span>•</span>
                                <span dir="ltr" style="font-family: monospace;">{{ $app->application_no ?? ('#' . $app->id) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="wa-modal-hdr-actions">
                        <a href="{{ route('admin.messages.index', ['application_id' => $app->id]) }}"
                           class="wa-modal-hdr-icon"
                           title="فتح في مركز المراسلات الكامل"
                           aria-label="فتح المحادثة الكاملة">
                            <i class="fa-solid fa-up-right-from-square"></i>
                        </a>
                        <button type="button" class="wa-modal-hdr-icon" data-bs-dismiss="modal" title="إغلاق" aria-label="إغلاق">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- WhatsApp-Style Soft Messages Canvas -->
                <div class="wa-modal-canvas messages-chat-box">
                    @forelse($app->messages as $msg)
                        @php
                            $isOutgoing = ($msg->sender_id == (Auth::id() ?? 1)
                                        || (optional($msg->sender)->user_type ?? '') == 'admin'
                                        || (optional($msg->sender)->role ?? '') == 'admin'
                                        || (optional($msg->sender)->role_id == 1));
                        @endphp
                        <div class="wa-msg-row {{ $isOutgoing ? 'outgoing' : 'incoming' }}">
                            <div class="wa-msg-bubble {{ $isOutgoing ? 'outgoing' : 'incoming' }}">
                                <div class="wa-msg-sender">
                                    @if($isOutgoing)
                                        <i class="fa-solid fa-shield-halved" style="font-size: 0.68rem;"></i>
                                        <span>مدير التعادل</span>
                                    @else
                                        <i class="fa-solid fa-building-columns" style="font-size: 0.68rem;"></i>
                                        <span>{{ optional($app->workUniversity)->name ?? ($msg->sender->name ?? 'الجامعة') }}</span>
                                    @endif
                                </div>

                                <p class="wa-msg-body">{{ $msg->message }}</p>

                                <div class="wa-msg-meta">
                                    <span dir="ltr">{{ $msg->created_at ? $msg->created_at->format('d/m H:i') : '' }}</span>
                                    @if($isOutgoing)
                                        <i class="fa-solid fa-check-double wa-msg-tick" title="{{ $msg->is_read ? 'تمت القراءة' : 'تم التسليم' }}"></i>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="wa-modal-empty">
                            <i class="fa-regular fa-comments fs-3 d-block mb-2 opacity-50"></i>
                            لا توجد رسائل سابقة لهذا الطلب.
                        </div>
                    @endforelse
                </div>

                <!-- Compact Icon-Driven Composer Dock -->
                @if($app->isArchived())
                    <div class="wa-modal-locked">
                        <i class="fa-solid fa-lock"></i>
                        <span>المعاملة مؤرشفة (للاطلاع فقط)</span>
                    </div>
                @else
                    <div class="wa-modal-composer">
                        <form action="{{ route('admin.applications.send_message', $app->id) }}" method="POST" class="wa-modal-form">
                            @csrf
                            <textarea name="message"
                                      class="wa-modal-input"
                                      rows="1"
                                      placeholder="اكتب رسالة للجامعة..."
                                      required></textarea>
                            <button type="submit" class="wa-modal-send-btn" title="إرسال الرسالة" aria-label="إرسال">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

@endforeach


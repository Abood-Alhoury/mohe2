<table class="modern-table" id="dashboard-table">
    <thead>
        <tr>
            <th>رقم الطلب</th>
            <th>اسم المرشح (الطالب)</th>
            <th>نوع التعادل</th>
            <th>القسم المرشح له</th>
            <th>حالة الطلب الحالية</th>
            <th>تاريخ التقديم</th>
            <th style="text-align: center;">الإجراءات والخدمات</th>
        </tr>
    </thead>
    <tbody>
        @forelse($recentApplications as $app)
            @php
                $reqType = (string)$app->request_type;
                $reqTypeId = (int)$app->request_type_id;
                $isDoc = $reqTypeId === 3 || $reqTypeId === 7 || str_contains($reqType, 'دكتور') || str_contains($reqType, 'دكتورة');
                $isMasterTheo = $reqTypeId === 2 || $reqTypeId === 6 || (str_contains($reqType, 'ماجستير') && str_contains($reqType, 'نظري'));
                $isMasterApp = $reqTypeId === 1 || $reqTypeId === 5 || (str_contains($reqType, 'ماجستير') && str_contains($reqType, 'تطبيقي'));
                $isFac = $reqTypeId === 4 || str_contains($reqType, 'سماح') || str_contains($reqType, 'تدريس');
            @endphp
            <tr>
                <td style="font-family: monospace; font-weight: 800; color: #475569;">
                    {{ $app->application_no ?? ('#' . $app->id) }}
                </td>
                <td>
                    <strong style="font-size: 0.95rem; color: var(--secondary-navy);">{{ optional($app->candidate)->full_name ?? 'غ/م' }}</strong>
                    <span style="display: block; font-size: 0.75rem; color: #94a3b8; font-family: monospace;">{{ optional($app->candidate)->national_id ?? optional($app->candidate)->id_number ?? '—' }}</span>
                </td>
                <td>
                    @if($isDoc)
                        <span class="pill-degree" style="background: var(--mohe-tint-bg); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border);"><i class="fa-solid fa-graduation-cap"></i> {{ $app->request_type ?? 'دكتوراه داخلي' }}</span>
                    @elseif($isMasterTheo)
                        <span class="pill-degree" style="background: var(--mohe-tint-bg); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border);"><i class="fa-solid fa-book-open"></i> {{ $app->request_type }}</span>
                    @elseif($isMasterApp)
                        <span class="pill-degree" style="background: #f8fafc; color: #334155; border: 1px solid #cbd5e1;"><i class="fa-solid fa-briefcase"></i> {{ $app->request_type }}</span>
                    @elseif($isFac)
                        <span class="pill-degree" style="background: #f7f3ea; color: #6e531b; border: 1px solid #dfd1b1;"><i class="fa-solid fa-chalkboard-user"></i> {{ $app->request_type }}</span>
                    @else
                        <span class="pill-degree" style="background: var(--mohe-tint-bg); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border);"><i class="fa-solid fa-graduation-cap"></i> {{ $app->request_type ?? 'تعادل' }}</span>
                    @endif
                    @if($app->isUpgrade())
                        @php $isUpgMove = method_exists($app, 'isUpgradeWithTransfer') && $app->isUpgradeWithTransfer(); @endphp
                        <span style="display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; padding: 2px 7px; border-radius: 5px; background: #f8fafc; color: var(--mohe-primary, #094239); border: 1px solid #cbd5e1; font-size: 0.72rem; font-weight: 500;">
                            <i class="fa-solid {{ $isUpgMove ? 'fa-right-left' : 'fa-arrow-up' }}" style="font-size: 0.65rem;"></i> {{ $isUpgMove ? 'ترقية + نقل' : 'ترقية' }}
                        </span>
                    @elseif($app->isTransfer())
                        <span style="display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; padding: 2px 7px; border-radius: 5px; background: #fffbeb; color: #92400e; border: 1px solid #fde68a; font-size: 0.72rem; font-weight: 500;">
                            <i class="fa-solid fa-right-left" style="font-size: 0.65rem;"></i> نقل مرشح
                        </span>
                    @endif
                </td>
                <td style="font-weight: 600; color: #334155;">
                    {{ $app->work_faculty ?? 'غير محدد' }} {{ $app->work_department ? '- ' . $app->work_department : '' }}
                </td>
                <td>
                    @if($app->status == 'تم الصدور' || $app->status == 'موافقة')
                        <span class="status-badge-issued">
                            <i class="fa-solid fa-circle-check"></i> تم الصدور
                        </span>
                    @elseif($app->status == 'تحت التدقيق الأولي' || $app->status == 'قيد الدراسة')
                        <span class="status-badge-study">
                            <i class="fa-solid fa-magnifying-glass"></i> تحت التدقيق الأولي
                        </span>
                    @elseif($app->status == 'بانتظار الوثائق')
                        <span class="status-badge-paper">
                            <i class="fa-solid fa-file-circle-exclamation"></i> بانتظار الوثائق
                        </span>
                    @else
                        <span class="status-badge-suspended">
                            <i class="fa-solid fa-pause"></i> {{ $app->status }}
                        </span>
                    @endif
                </td>
                <td style="color: var(--text-muted); font-size: 0.88rem;">
                    {{ $app->created_at ? $app->created_at->format('d/m/Y') : 'غ/م' }}
                </td>
                <td style="text-align: center;">
                    <div class="action-cell-cluster">
                        {{-- 1. The Smart Stamp Icon (Downloads Zip bundle or single PDF) --}}
                        @if($app->status == 'تم الصدور' && $app->latestDecision)
                            <a href="{{ route('university.applications.view_decision_pdf', $app->id) }}" target="_blank" class="btn-stamp-action" title="تحميل وتنزيل وثائق القرار الصادر الرسمية">
                                <i class="fa-solid fa-stamp"></i>
                            </a>
                        @endif

                        {{-- 2. Edit Action (for drafts or waiting for documents) --}}
                        @if(in_array($app->status, ['بانتظار الوثائق', 'مسودة']) || in_array($app->status_id, [1, 3, 4]))
                            <a href="{{ route('university.applications.edit', $app->id) }}" class="btn-soft-action" style="color: var(--heritage-gold-dark) !important;" title="تعديل الطلب واستكمال الوثائق">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                        @endif

                        {{-- 3. Open Official Candidate Memo (Mozhakkara PDF / Print) in New Tab --}}
                        @if($app->status !== 'مسودة' && (int) $app->status_id !== 1)
                            <a href="{{ route('university.applications.mozhakkara', $app->id) }}" target="_blank" class="btn-soft-action" style="color: #111827 !important;" title="مذكرة عرض بيانات المرشح (فتح وتنزيل PDF وطباعة)">
                                <i class="fa-solid fa-file-pdf"></i>
                            </a>
                        @endif

                        {{-- 4. View Dossier 360 --}}
                        <a href="{{ route('university.applications.show', $app->id) }}" class="btn-soft-action" title="معاينة إضبارة المعاملة كاملة">
                            <i class="fa-solid fa-eye text-primary"></i>
                        </a>

                        {{-- 5. Direct Message / Notification --}}
                        <a href="{{ route('university.messages') }}?application_id={{ $app->id }}" class="btn-soft-action" title="سجل المراسلات مع الوزارة">
                            <i class="fa-solid fa-comment-dots text-muted"></i>
                        </a>

                        {{-- 6. Permanent Delete (University allowed in any stage before archiving) --}}
                        @if($app->canBeDeletedByUniversity())
                            <form action="{{ route('university.applications.destroy', $app->id) }}"
                                  method="POST"
                                  class="d-inline m-0"
                                  onsubmit="return confirm('هل أنت متأكد من حذف الطلب رقم ({{ $app->application_no ?? '#' . $app->id }}) للمرشح ({{ addslashes(optional($app->candidate)->full_name ?? 'المرشح') }}) نهائياً من النظام؟\nسيتم حذف جميع بيانات ومرفقات الطلب ويمكن للمرشح التقديم مجدداً من أي جامعة.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="btn-soft-action"
                                        style="color: #991b1b !important; border-color: #fecaca !important;"
                                        title="حذف الطلب نهائياً (متاح في أي مرحلة قبل الأرشفة)"
                                        aria-label="حذف الطلب">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center py-5 text-muted">
                    <i class="fa-solid fa-folder-open fs-1 opacity-50 mb-2 d-block"></i>
                    <span>لا توجد طلبات مسجلة حالياً تابعة للجامعة.</span>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

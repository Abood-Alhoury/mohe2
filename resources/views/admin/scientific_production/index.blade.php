@extends('layouts.admin')

@section('title', 'إدارة الإنتاج العلمي للجان الدكتوراه (داخلية وخارجية)')

@section('content')
<style>
    /* =========================================================================
       تصميم وزاري رسمي موحد لطلبات الإنتاج العلمي (كحلي ملكي + ذهبي هادئ + رمادي صخري)
       ========================================================================= */
    .sp-list-page {
        --sp-navy: var(--mohe-primary);
        --sp-navy-deep: var(--mohe-primary-dark);
        --sp-ink: #1e293b;
        --sp-slate: #475569;
        --sp-muted: #64748b;
        --sp-border: #e2e8f0;
        --sp-border-strong: #cbd5e1;
        --sp-soft: #f8fafc;
        --sp-gold: #b8964c;
        --sp-gold-soft: #f7f3ea;
        --sp-gold-border: #dfd1b1;
        --sp-gold-ink: #6e531b;
    }

    .sp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    @media (max-width: 991.98px) {
        .sp-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .sp-kpi-box {
        background: #ffffff;
        border: 1px solid var(--sp-border);
        border-radius: 12px;
        padding: 0.82rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.7rem;
        box-shadow: 0 1px 2px rgba(15, 27, 45, 0.03);
    }
    .sp-kpi-box-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--sp-muted);
        margin-bottom: 0.18rem;
    }
    .sp-kpi-box-val {
        font-size: 1.32rem;
        font-weight: 700;
        color: var(--sp-navy-deep);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .sp-kpi-box-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #f1f5f9;
        border: 1px solid var(--sp-border);
        color: var(--sp-navy);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .sp-kpi-box-gold .sp-kpi-box-icon {
        background: var(--sp-gold-soft);
        border-color: var(--sp-gold-border);
        color: var(--sp-gold-ink);
    }
    .sp-kpi-box-gold .sp-kpi-box-val {
        color: var(--sp-gold-ink);
    }

    /* شريط البحث والتصفية السريعة */
    .sp-filter-panel {
        background: #ffffff;
        border: 1px solid var(--sp-border);
        border-radius: 12px;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 2px rgba(15, 27, 45, 0.03);
    }
    .sp-search-input {
        height: 34px;
        font-size: 0.8rem;
        color: var(--sp-ink);
        border: 1px solid #d5dee8;
        border-radius: 8px;
        padding: 0.25rem 0.7rem;
        width: 100%;
    }
    .sp-search-input:focus {
        outline: none;
        border-color: var(--sp-navy);
        box-shadow: 0 0 0 3px rgba(24, 38, 61, 0.08);
    }
    .sp-seg-bar {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 3px;
        background: #eaf0f6;
        border: 1px solid var(--sp-border);
        border-radius: 9px;
        padding: 3px;
    }
    .sp-seg-link {
        padding: 0.3rem 0.72rem;
        border-radius: 7px;
        font-size: 0.77rem;
        font-weight: 600;
        color: var(--sp-slate);
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .sp-seg-link:hover {
        color: var(--sp-navy-deep);
        background: rgba(255, 255, 255, 0.75);
    }
    .sp-seg-link.active {
        background: var(--sp-navy);
        color: #ffffff;
    }
    .sp-bar-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.38rem;
        height: 34px;
        min-height: 34px !important;
        padding: 0 0.9rem;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .sp-bar-btn-navy {
        background: var(--sp-navy);
        color: #ffffff;
        border-color: var(--sp-navy);
    }
    .sp-bar-btn-navy:hover {
        background: var(--sp-navy-deep);
        color: #ffffff;
    }
    .sp-bar-btn-ghost {
        background: #ffffff;
        color: var(--sp-slate);
        border-color: var(--sp-border-strong);
    }
    .sp-bar-btn-ghost:hover {
        background: #f1f5f9;
        color: var(--sp-navy-deep);
    }

    /* جدول الطلبات الرسمي المُبسط */
    #spApplicationsTable {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        font-size: 0.8rem;
        color: var(--sp-ink);
    }
    #spApplicationsTable thead th {
        background: #f5f7fa;
        color: var(--sp-slate);
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.62rem 0.65rem;
        border-bottom: 1px solid #dce4ee;
        white-space: nowrap;
    }
    #spApplicationsTable tbody td {
        padding: 0.64rem 0.65rem;
        vertical-align: middle;
        border-bottom: 1px solid #eef2f6;
        line-height: 1.45;
    }
    #spApplicationsTable tbody tr:hover {
        background-color: #f8fafd;
    }

    .sp-app-no {
        font-weight: 700;
        color: var(--sp-navy);
        font-size: 0.8rem;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        display: inline-block;
    }
    .sp-cand-name {
        font-weight: 700;
        color: var(--sp-navy-deep);
        font-size: 0.82rem;
        white-space: nowrap;
    }
    .sp-cand-nid {
        font-size: 0.73rem;
        color: var(--sp-muted);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        margin-top: 2px;
    }
    .sp-spec-main {
        font-weight: 700;
        color: var(--sp-navy);
        font-size: 0.81rem;
    }
    .sp-spec-gen {
        font-size: 0.73rem;
        color: var(--sp-muted);
    }
    .sp-thesis-line {
        font-size: 0.74rem;
        color: var(--sp-slate);
        max-width: 280px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    /* عمود اللجنة والقرار (رقم القرار وتاريخه بجانب بعضهما على سطر واحد) */
    .sp-comm-meta-row {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        margin-top: 4px;
        white-space: nowrap;
    }
    .sp-dec-date {
        font-size: 0.73rem;
        color: var(--sp-slate);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* شارات الحالة بالهوية الوزارية (كحلي + ذهبي فقط) */
    .sp-status-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        font-size: 0.73rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .sp-status-navy {
        background: #edf1f7;
        color: var(--sp-navy);
        border: 1px solid #cfd9e6;
    }
    .sp-status-navy-solid {
        background: var(--sp-navy);
        color: #ffffff;
        border: 1px solid var(--sp-navy);
    }
    .sp-status-gold {
        background: var(--sp-gold-soft);
        color: var(--sp-gold-ink);
        border: 1px solid var(--sp-gold-border);
    }
    .sp-status-slate {
        background: #f1f5f9;
        color: var(--sp-slate);
        border: 1px solid #cbd5e1;
    }

    /* أزرار الإجراءات والوثائق: أيقونات متساوية 100% في صف واحد (30×30px) */
    .sp-act-strip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
    }
    .sp-act-icon {
        width: 30px !important;
        height: 30px !important;
        min-width: 30px !important;
        min-height: 30px !important;
        max-width: 30px !important;
        max-height: 30px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 8px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.8rem !important;
        line-height: 1 !important;
        text-decoration: none !important;
        box-sizing: border-box !important;
        transition: all 0.15s ease !important;
        flex-shrink: 0;
    }
    .sp-act-icon i {
        line-height: 1;
        font-size: 0.82rem;
    }
    .sp-act-navy {
        background: var(--sp-navy) !important;
        border: 1px solid var(--sp-navy) !important;
        color: #ffffff !important;
    }
    .sp-act-navy:hover {
        background: var(--sp-navy-deep) !important;
        border-color: var(--sp-navy-deep) !important;
        color: #ffffff !important;
    }
    .sp-act-gold {
        background: var(--sp-gold-soft) !important;
        border: 1px solid #d4be8d !important;
        color: var(--sp-gold-ink) !important;
    }
    .sp-act-gold:hover {
        background: var(--sp-gold) !important;
        border-color: var(--sp-gold) !important;
        color: #ffffff !important;
    }
    .sp-act-neutral {
        background: #ffffff !important;
        border: 1px solid #d5dee8 !important;
        color: var(--sp-slate) !important;
    }
    .sp-act-neutral:hover {
        background: var(--sp-navy) !important;
        border-color: var(--sp-navy) !important;
        color: #ffffff !important;
    }
</style>

<div class="container-fluid px-2 px-md-3 sp-list-page">

    @include('admin.scientific_production.partials._nav_tabs')

    {{-- شريط المؤشرات الوزاري (كحلي وذهبي فقط) --}}
    <div class="sp-kpi-grid" id="sp-index-kpis" data-ajax-sync="1">
        <div class="sp-kpi-box">
            <div>
                <div class="sp-kpi-box-label">الطلبات قيد الإنتاج العلمي</div>
                <div class="sp-kpi-box-val">{{ $pendingCount }}</div>
            </div>
            <span class="sp-kpi-box-icon" aria-hidden="true"><i class="fa-solid fa-flask"></i></span>
        </div>

        <div class="sp-kpi-box sp-kpi-box-gold">
            <div>
                <div class="sp-kpi-box-label">بانتظار تقديم طلب تظلم</div>
                <div class="sp-kpi-box-val">{{ $awaitingAppealCount }}</div>
            </div>
            <span class="sp-kpi-box-icon" aria-hidden="true"><i class="fa-solid fa-scale-balanced"></i></span>
        </div>

        <div class="sp-kpi-box">
            <div>
                <div class="sp-kpi-box-label">تقارير بانتظار التقييم</div>
                <div class="sp-kpi-box-val">{{ $pendingReportsCount }}</div>
            </div>
            <span class="sp-kpi-box-icon" aria-hidden="true"><i class="fa-solid fa-hourglass-half"></i></span>
        </div>

        <a href="{{ route('admin.scientific_production.rewards.index') }}" class="sp-kpi-box sp-kpi-box-gold text-decoration-none">
            <div>
                <div class="sp-kpi-box-label">التقارير الشهرية وشام كاش</div>
                <div style="font-size: 0.84rem; font-weight: 700; color: #6e531b;">عرض وتصدير الإكسل</div>
            </div>
            <span class="sp-kpi-box-icon" aria-hidden="true"><i class="fa-solid fa-file-excel"></i></span>
        </a>
    </div>

    {{-- شريط البحث والفلترة السريعة --}}
    <div class="sp-filter-panel">
        <form method="GET" action="{{ route('admin.scientific_production.index') }}" data-server-search="true" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($subFilter !== '')
                <input type="hidden" name="substatus" value="{{ $subFilter }}">
            @endif

            <div class="col-md-5 col-lg-5">
                <input type="search" name="search" value="{{ $search }}" class="sp-search-input"
                       autocomplete="off"
                       placeholder="بحث برقم الطلب، الاسم الكامل للمرشح، أو الرقم الوطني...">
            </div>

            @if($tab === 'pending')
                <div class="col-md-5 col-lg-5" id="sp-index-chips" data-ajax-sync="1">
                    @php
                        $chips = [
                            '' => 'الكل',
                            'awaiting_committee' => 'بانتظار تشكيل لجنة',
                            'in_evaluation' => 'قيد التقييم',
                            'awaiting_appeal' => 'بانتظار تظلم',
                        ];
                    @endphp
                    <div class="sp-seg-bar">
                        @foreach($chips as $val => $lbl)
                            <a href="{{ route('admin.scientific_production.index', array_filter(['tab' => 'pending', 'substatus' => $val !== '' ? $val : null, 'search' => $search !== '' ? $search : null])) }}"
                               data-ajax-nav="1"
                               class="sp-seg-link {{ $subFilter === $val ? 'active' : '' }}">
                                {{ $lbl }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="col-md-5 col-lg-5">
                    <span style="font-size: 0.77rem; color: #64748b;">
                        <i class="fa-solid fa-circle-info me-1" style="color: var(--mohe-primary);"></i>
                        يعرض الأرشيف الطلبات التي انتقلت للمقابلة أو رُفضت، مع إمكانية استكمال أي تقييم متبقٍ.
                    </span>
                </div>
            @endif

            <div class="col-md-2 col-lg-2 d-flex justify-content-end gap-2">
                <button type="submit" class="sp-bar-btn sp-bar-btn-navy">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>بحث</span>
                </button>
                @if($search !== '' || $subFilter !== '')
                    <a href="{{ route('admin.scientific_production.index', ['tab' => $tab]) }}"
                       class="sp-bar-btn sp-bar-btn-ghost px-2" title="إعادة ضبط">
                        <i class="fa-solid fa-rotate-right"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- جدول الطلبات (6 أعمدة نظيفة رسمية دون عمود نتائج المقيمين ودون كتاب/جامعة الطلب) --}}
    <div class="sp-card" id="sp-index-results" data-ajax-results="1">
        <div class="sp-card-header sp-card-header-navy">
            <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.86rem;">
                <i class="fa-solid {{ $tab === 'archive' ? 'fa-box-archive' : 'fa-layer-group' }}" style="color: #d4b475;"></i>
                <span>{{ $tab === 'archive' ? 'أرشيف الإنتاج العلمي ومتابعة التقييمات المتبقية' : 'طلبات الدكتوراه (داخلية وخارجية) المحالة للإنتاج العلمي' }}</span>
            </div>
            <span style="font-size: 0.74rem; padding: 0.2rem 0.68rem; border-radius: 999px; background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); font-variant-numeric: tabular-nums;">
                إجمالي النتائج: {{ $applications->total() }}
            </span>
        </div>

        <div class="table-responsive">
            <table id="spApplicationsTable">
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>بيانات المرشح</th>
                        <th>التخصص وموضوع الأطروحة</th>
                        <th>اللجنة والقرار</th>
                        <th>الحالة</th>
                        <th class="text-center">الإجراءات والوثائق</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                        @php
                            $phdEd = $app->educations->first(fn($e) => (int) $e->education_level_id === 3 || str_contains(optional($e->level)->name ?? '', 'دكتوراه'));
                            $latestCommittee = $app->scientificProductionCommittees->sortByDesc('round_number')->first();
                            $sub = $app->scientific_production_substatus ?? 'awaiting_committee';
                        @endphp
                        <tr>
                            <td class="text-nowrap">
                                <span class="sp-app-no" dir="ltr">{{ $app->application_no ?? '#' . $app->id }}</span>
                                <div class="sp-cand-nid">{{ $app->isInternalDoctorate() ? 'دكتوراه داخلية' : 'دكتوراه خارجية' }}</div>
                            </td>
                            <td class="text-nowrap">
                                <div class="sp-cand-name">{{ optional($app->candidate)->full_name ?? '---' }}</div>
                                <div class="sp-cand-nid">الوطني/الجواز: <span dir="ltr">{{ optional($app->candidate)->national_id ?? '---' }}</span></div>
                            </td>
                            <td style="max-width: 295px;">
                                <div class="sp-spec-main">
                                    {{ $phdEd?->exact_specialization ?: ($phdEd?->general_specialization ?: ($app->work_department ?? 'غير محدد')) }}
                                </div>
                                @if($phdEd?->general_specialization && $phdEd?->exact_specialization && $phdEd->general_specialization !== $phdEd->exact_specialization)
                                    <div class="sp-spec-gen">العام: {{ $phdEd->general_specialization }}</div>
                                @endif
                                @if($phdEd?->thesis_title)
                                    <div class="sp-thesis-line" title="{{ $phdEd->thesis_title }}">
                                        <i class="fa-solid fa-book-open me-1" style="color: #94a3b8;"></i>{{ $phdEd->thesis_title }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if($latestCommittee)
                                    <div>
                                        <span class="sp-status-tag sp-status-navy">
                                            {{ $latestCommittee->round_number === 1 ? 'اللجنة الأساسية (1/2)' : 'لجنة التظلم (2/2)' }}
                                        </span>
                                    </div>
                                    <div class="sp-comm-meta-row">
                                        @if($latestCommittee->decision_no)
                                            <span class="sp-status-tag sp-status-gold" style="padding: 0.14rem 0.52rem; font-size: 0.71rem;">
                                                قرار {{ $latestCommittee->decision_no }}
                                            </span>
                                        @endif
                                        @if($latestCommittee->decision_date)
                                            <span class="sp-dec-date" dir="ltr" title="تاريخ القرار">
                                                {{ $latestCommittee->decision_date->format('Y-m-d') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if(($app->apologized_committee_members_count ?? 0) > 0)
                                        <div class="mt-1">
                                            <a href="{{ route('admin.scientific_production.show', $app->id) }}#apologizedEvaluatorsCard"
                                               class="sp-status-tag sp-status-slate text-decoration-none"
                                               style="padding: 0.12rem 0.5rem; font-size: 0.7rem;"
                                               title="عرض قائمة الدكاترة المعتذرين لهذا المرشح">
                                                <i class="fa-solid fa-user-clock"></i>
                                                معتذرون: {{ $app->apologized_committee_members_count }}
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span style="font-size: 0.75rem; color: #64748b;">لم تُشكل لجنة بعد</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if($app->status === 'بانتظار المقابلة')
                                    <span class="sp-status-tag sp-status-navy-solid">
                                        <i class="fa-solid fa-check-double"></i> ناجح — بانتظار المقابلة
                                    </span>
                                @elseif($app->status === 'مرفوض')
                                    <span class="sp-status-tag sp-status-slate">
                                        <i class="fa-solid fa-ban"></i> مرفوض نهائياً
                                    </span>
                                @else
                                    @switch($sub)
                                        @case('in_evaluation')
                                            <span class="sp-status-tag sp-status-navy">
                                                <i class="fa-solid fa-hourglass-half"></i> قيد التقييم
                                            </span>
                                            @break
                                        @case('awaiting_appeal')
                                            <span class="sp-status-tag sp-status-gold">
                                                <i class="fa-solid fa-scale-balanced"></i> بانتظار تظلم
                                            </span>
                                            @break
                                        @default
                                            <span class="sp-status-tag sp-status-gold">
                                                <i class="fa-solid fa-users-gear"></i> بانتظار تشكيل لجنة
                                            </span>
                                    @endswitch
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="sp-act-strip">
                                    <a href="{{ route('admin.scientific_production.show', $app->id) }}"
                                       class="sp-act-icon sp-act-navy"
                                       title="إدارة اللجنة والتقييم"
                                       aria-label="إدارة اللجنة والتقييم">
                                        <i class="fa-solid fa-sliders"></i>
                                    </a>
                                    @if($latestCommittee)
                                        <a href="{{ route('admin.scientific_production.committees.decision_studio', $latestCommittee->id) }}"
                                           class="sp-act-icon sp-act-gold"
                                           title="محرر وتوليد القرارات (Word / PDF)"
                                           aria-label="محرر وتوليد القرارات">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </a>
                                        <a href="{{ route('admin.scientific_production.committees.download_zip', $latestCommittee->id) }}"
                                           class="sp-act-icon sp-act-neutral"
                                           title="تنزيل حزمة كتب الوورد الـ 4 (ZIP)"
                                           aria-label="تنزيل حزمة كتب الوورد">
                                            <i class="fa-solid fa-file-zipper"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.reports.show', $app->id) }}" target="_blank"
                                       class="sp-act-icon sp-act-neutral"
                                       title="عرض المذكرة الكاملة"
                                       aria-label="عرض المذكرة الكاملة">
                                        <i class="fa-solid fa-file-lines"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #64748b;">
                                <i class="fa-solid fa-flask fs-2 d-block mb-2 opacity-50"></i>
                                لا توجد طلبات دكتوراه مطابقة ضمن هذا التبويب حالياً.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="p-3 border-top" style="background: #f8fafc;">
                {{ $applications->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

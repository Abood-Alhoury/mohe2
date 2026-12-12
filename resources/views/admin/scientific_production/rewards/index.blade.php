@extends('layouts.admin')

@section('title', 'التقارير الشهرية وفورم شام كاش للمالية')

@section('content')
<style>
    .rep-page {
        --rep-navy: var(--mohe-primary);
        --rep-navy-deep: var(--mohe-primary-dark);
        --rep-ink: #1e293b;
        --rep-slate: #475569;
        --rep-muted: #64748b;
        --rep-border: #e2e8f0;
        --rep-border-strong: #cbd5e1;
        --rep-soft: #f8fafc;
        --rep-gold: var(--heritage-gold);
        --rep-gold-soft: #f7f3ea;
        --rep-gold-border: #dfd1b1;
        --rep-gold-ink: #6e531b;
    }

    .rep-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    @media (max-width: 991.98px) {
        .rep-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .rep-kpi {
        background: #ffffff;
        border: 1px solid var(--rep-border);
        border-radius: 12px;
        padding: 0.85rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.7rem;
        box-shadow: 0 1px 2px rgba(15, 27, 45, 0.03);
    }
    .rep-kpi-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--rep-muted);
        margin-bottom: 0.18rem;
    }
    .rep-kpi-val {
        font-size: 1.28rem;
        font-weight: 700;
        color: var(--rep-navy-deep);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .rep-kpi-sub {
        font-size: 0.71rem;
        color: var(--rep-muted);
        margin-top: 3px;
        font-variant-numeric: tabular-nums;
    }
    .rep-kpi-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #f1f5f9;
        border: 1px solid var(--rep-border);
        color: var(--rep-navy);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .rep-kpi-gold .rep-kpi-icon {
        background: var(--rep-gold-soft);
        border-color: var(--rep-gold-border);
        color: var(--rep-gold-ink);
    }
    .rep-kpi-gold .rep-kpi-val {
        color: var(--rep-gold-ink);
    }

    .rep-panel {
        background: #ffffff;
        border: 1px solid var(--rep-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 27, 45, 0.03);
        overflow: hidden;
    }
    .rep-toolbar {
        padding: 0.72rem 1rem;
        background: var(--rep-soft);
        border-bottom: 1px solid var(--rep-border);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
    }
    .rep-segmented {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: #eaf0f6;
        border: 1px solid var(--rep-border);
        border-radius: 9px;
        padding: 3px;
    }
    .rep-seg-item {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.34rem 0.8rem;
        border-radius: 7px;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--rep-slate);
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .rep-seg-item:hover {
        color: var(--rep-navy-deep);
        background: rgba(255, 255, 255, 0.75);
    }
    .rep-seg-item.active {
        background: var(--rep-navy);
        color: #ffffff;
    }
    .rep-seg-count {
        font-size: 0.7rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(24, 38, 61, 0.09);
        color: var(--rep-navy);
    }
    .rep-seg-item.active .rep-seg-count {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    .rep-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        height: 34px;
        min-height: 34px !important;
        padding: 0 0.85rem;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .rep-btn-gold {
        background: var(--rep-gold-soft);
        color: var(--rep-gold-ink);
        border-color: var(--rep-gold-border);
    }
    .rep-btn-gold:hover {
        background: var(--rep-gold);
        color: #ffffff;
        border-color: var(--rep-gold);
    }
    .rep-btn-navy {
        background: var(--rep-navy);
        color: #ffffff;
        border-color: var(--rep-navy);
    }
    .rep-btn-navy:hover {
        background: var(--rep-navy-deep);
        color: #ffffff;
    }
    .rep-btn-ghost {
        background: #ffffff;
        color: var(--rep-slate);
        border-color: var(--rep-border-strong);
    }
    .rep-btn-ghost:hover {
        background: #f1f5f9;
        color: var(--rep-navy-deep);
    }

    .rep-control,
    .rep-select {
        width: 100%;
        height: 34px;
        font-size: 0.79rem;
        color: var(--rep-ink);
        background: #ffffff;
        border: 1px solid #d5dee8;
        border-radius: 8px;
        padding: 0.25rem 0.65rem;
    }
    .rep-control:focus,
    .rep-select:focus {
        outline: none;
        border-color: var(--rep-navy);
        box-shadow: 0 0 0 3px rgba(24, 38, 61, 0.08);
    }
    .rep-filter-label {
        display: block;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--rep-slate);
        margin-bottom: 0.22rem;
    }

    .rep-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        font-size: 0.79rem;
        color: var(--rep-ink);
    }
    .rep-table thead th {
        background: #f5f7fa;
        color: var(--rep-slate);
        font-size: 0.74rem;
        font-weight: 700;
        padding: 0.6rem 0.6rem;
        border-bottom: 1px solid #dce4ee;
        white-space: nowrap;
    }
    .rep-table tbody td {
        padding: 0.58rem 0.6rem;
        vertical-align: middle;
        border-bottom: 1px solid #eef2f6;
        line-height: 1.42;
    }
    .rep-table tbody tr:hover {
        background-color: #f8fafd;
    }
    .rep-mono {
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    span.rep-mono {
        display: inline-block;
    }
    .rep-icon-btn {
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        max-width: 28px !important;
        max-height: 28px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 7px !important;
        border: 1px solid #d5dee8 !important;
        background: #ffffff !important;
        color: var(--rep-slate) !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.76rem !important;
        line-height: 1 !important;
        text-decoration: none !important;
        box-sizing: border-box !important;
        transition: all 0.15s ease !important;
        cursor: pointer;
    }
    .rep-icon-btn:hover {
        background: var(--rep-navy) !important;
        border-color: var(--rep-navy) !important;
        color: #ffffff !important;
    }
    .rep-icon-btn.rep-icon-navy {
        background: var(--rep-navy) !important;
        border-color: var(--rep-navy) !important;
        color: #ffffff !important;
    }
    .rep-icon-btn.rep-icon-navy:hover {
        background: var(--rep-navy-deep) !important;
    }
    .rep-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.18rem 0.58rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .rep-pill-navy { background: #edf1f7; color: var(--rep-navy); border: 1px solid #cfd9e6; }
    .rep-pill-navy-solid { background: var(--rep-navy); color: #ffffff; border: 1px solid var(--rep-navy); }
    .rep-pill-gold { background: var(--rep-gold-soft); color: var(--rep-gold-ink); border: 1px solid var(--rep-gold-border); }
    .rep-pill-slate { background: #f1f5f9; color: var(--rep-slate); border: 1px solid #cbd5e1; }
</style>

<div class="container-fluid px-2 px-md-3 rep-page">

    @include('admin.scientific_production.partials._nav_tabs')

    {{-- ترويسة الطباعة الرسمية --}}
    <div class="d-none d-print-block mb-4 pb-3 border-bottom border-dark">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-1" style="font-family: 'Amiri', 'Traditional Arabic', serif;">الجمهورية العربية السورية — مجلس التعليم العالي</h5>
                <div class="fw-bold">{{ $viewTab === 'study' ? 'تقرير الدراسة والمتابعة الشهرية لتقييمات الإنتاج العلمي' : 'فورم شام كاش الشهري لمكافآت لجان فحص الإنتاج العلمي' }}</div>
            </div>
            <div class="text-end small">
                <div>الشهر المحدد: <strong>{{ $month === 'all' ? 'كافة الأشهر' : $month }}</strong></div>
                <div>تاريخ الطباعة: {{ now()->format('Y-m-d') }}</div>
            </div>
        </div>
    </div>

    {{-- شريط مؤشرات الدراسة الشهرية وفورم شام كاش (كحلي + ذهبي فقط) --}}
    <div class="rep-kpi-grid" id="sp-rewards-kpis" data-ajax-sync="1">
        <div class="rep-kpi">
            <div>
                <div class="rep-kpi-label">التقييمات المنجزة في الشهر</div>
                <div class="rep-kpi-val">{{ $studyStats['evaluated_count'] }}</div>
                <div class="rep-kpi-sub">يرقى: {{ $studyStats['positive_count'] }} · لا يرقى: {{ $studyStats['negative_count'] }}</div>
            </div>
            <span class="rep-kpi-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></span>
        </div>

        <div class="rep-kpi rep-kpi-gold">
            <div>
                <div class="rep-kpi-label">بانتظار التقييم (لم يقيّم بعد)</div>
                <div class="rep-kpi-val">{{ $studyStats['pending_count'] }}</div>
                <div class="rep-kpi-sub">إجمالي التكليفات: {{ $studyStats['total_assigned'] }} · معتذر: {{ $studyStats['apologized_count'] }}</div>
            </div>
            <span class="rep-kpi-icon" aria-hidden="true"><i class="fa-solid fa-hourglass-half"></i></span>
        </div>

        <div class="rep-kpi">
            <div>
                <div class="rep-kpi-label">المقيمون والمرشحون</div>
                <div class="rep-kpi-val">{{ $studyStats['distinct_doctors'] }}</div>
                <div class="rep-kpi-sub">مقيمون مشاركون عن {{ $studyStats['distinct_candidates'] }} مرشحاً</div>
            </div>
            <span class="rep-kpi-icon" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
        </div>

        <div class="rep-kpi rep-kpi-gold">
            <div>
                <div class="rep-kpi-label">إجمالي فورم شام كاش (للمالية)</div>
                <div class="rep-kpi-val">{{ number_format($summary['total_amount']) }} <span style="font-size: 0.76rem;">ل.س</span></div>
                <div class="rep-kpi-sub">{{ $summary['theses_count'] }} تقييم × {{ number_format($rewardAmountSetting) }} ل.س</div>
            </div>
            <span class="rep-kpi-icon" aria-hidden="true"><i class="fa-solid fa-file-excel"></i></span>
        </div>
    </div>

    {{-- شريط التبديل والتصدير والفلترة --}}
    <div class="rep-panel mb-3 no-print-zone">
        <div class="rep-toolbar" id="sp-rewards-toolbar" data-ajax-sync="1">
            <div class="rep-segmented" role="tablist">
                <a href="{{ route('admin.scientific_production.rewards.index', array_filter(['view' => 'finance', 'month' => $month, 'university_id' => $uniFilter, 'search' => $search])) }}"
                   class="rep-seg-item {{ $viewTab === 'finance' ? 'active' : '' }}">
                    <span>فورم شام كاش (للمالية)</span>
                    <span class="rep-seg-count">{{ $records->count() }}</span>
                </a>
                <a href="{{ route('admin.scientific_production.rewards.index', array_filter(['view' => 'study', 'month' => $month, 'university_id' => $uniFilter, 'search' => $search])) }}"
                   class="rep-seg-item {{ $viewTab === 'study' ? 'active' : '' }}">
                    <span>الدراسة الشهرية (من قيّم ومن لم يقيّم)</span>
                    <span class="rep-seg-count">{{ $studyRows->count() }}</span>
                </a>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.scientific_production.rewards.export_csv', ['month' => $month, 'payout_status' => $payoutFilter, 'university_id' => $uniFilter, 'search' => $search]) }}"
                   class="rep-btn rep-btn-gold" title="تصدير ملف Transfer Order لشام كاش جاهز للمالية">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>فورم شام كاش للمالية (.xlsx)</span>
                </a>
                <a href="{{ route('admin.scientific_production.rewards.export_details_csv', ['month' => $month, 'university_id' => $uniFilter, 'search' => $search]) }}"
                   class="rep-btn rep-btn-navy" title="تصدير تقرير إكسل للدراسة الشهرية: ملخص + تفاصيل من قيّم ومن لم يقيّم">
                    <i class="fa-solid fa-chart-column"></i>
                    <span>تقرير الدراسة الشهرية (.xlsx)</span>
                </a>
                <button type="button" class="rep-btn rep-btn-ghost px-2" onclick="window.print()" title="طباعة">
                    <i class="fa-solid fa-print"></i>
                </button>
                <button type="button" class="rep-btn rep-btn-ghost px-2" data-bs-toggle="modal" data-bs-target="#spSettingsModal" title="إعدادات المكافأة واسم الأمين">
                    <i class="fa-solid fa-gear"></i>
                </button>
            </div>
        </div>

        <div class="p-3">
            <form method="GET" action="{{ route('admin.scientific_production.rewards.index') }}" data-server-search="true" class="row g-2 align-items-end">
                <input type="hidden" name="view" value="{{ $viewTab }}">

                <div class="col-md-2">
                    <label class="rep-filter-label">الشهر</label>
                    <select name="month" class="rep-select">
                        <option value="all" {{ $month === 'all' ? 'selected' : '' }}>كافة الأشهر</option>
                        @foreach($availableMonths as $mOpt)
                            <option value="{{ $mOpt }}" {{ $month === $mOpt ? 'selected' : '' }}>{{ $mOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="rep-filter-label">الجامعة (حكومية / خاصة / معاهد)</label>
                    <select name="university_id" class="rep-select">
                        <option value="">كل الجامعات</option>
                        @include('admin.scientific_production.partials._university_options', [
                            'universitiesGrouped' => $universitiesGrouped,
                            'selectedValue' => $uniFilter,
                            'valueField' => 'id',
                        ])
                    </select>
                </div>

                @if($viewTab === 'finance')
                    <div class="col-md-2">
                        <label class="rep-filter-label">التأكيد (اختياري)</label>
                        <select name="payout_status" class="rep-select">
                            <option value="all" {{ $payoutFilter === 'all' ? 'selected' : '' }}>الكل</option>
                            <option value="unpaid" {{ $payoutFilter === 'unpaid' ? 'selected' : '' }}>غير مؤكد</option>
                            <option value="paid" {{ $payoutFilter === 'paid' ? 'selected' : '' }}>تم التأكيد</option>
                        </select>
                    </div>
                @endif

                <div class="{{ $viewTab === 'finance' ? 'col-md-4' : 'col-md-6' }}">
                    <label class="rep-filter-label">بحث بالمقيم أو المرشح أو الرقم الوطني أو شام كاش</label>
                    <input type="search" name="search" value="{{ $search }}" class="rep-control"
                           autocomplete="off"
                           placeholder="الاسم، الرقم الوطني، أو رقم حساب شام كاش...">
                </div>

                <div class="col-md-1 d-grid">
                    <button type="submit" class="rep-btn rep-btn-navy">عرض</button>
                </div>
            </form>
        </div>
    </div>

    <div id="sp-rewards-results" data-ajax-results="1">
    @if($viewTab === 'study')
        {{-- جدول الدراسة والمتابعة الشهرية: من قيّم ومن لم يقيّم ونتائجهم --}}
        <div class="rep-panel">
            <div class="sp-card-header sp-card-header-navy">
                <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.86rem;">
                    <i class="fa-solid fa-chart-simple" style="color: #d4b475;"></i>
                    <span>دراسة ومتابعة تقييمات الشهر ({{ $month === 'all' ? 'كافة الأشهر' : $month }}) — من قيّم ومن لم يقيّم بعد</span>
                </div>
                <span style="font-size: 0.74rem; padding: 0.2rem 0.68rem; border-radius: 999px; background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); font-variant-numeric: tabular-nums;">
                    إجمالي التكليفات: {{ $studyRows->count() }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="rep-table">
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th>اسم المقيم والجهة</th>
                            <th>المرشح والقرار</th>
                            <th class="text-center">تاريخ الإرسال</th>
                            <th class="text-center">حالة التقييم والنتيجة</th>
                            <th class="text-center">تاريخ التقييم</th>
                            <th>ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studyRows as $idx => $it)
                            @php
                                $m = $it->facultyMember;
                                $candName = $it->application?->candidate?->full_name ?? '---';
                                $decNo = $it->committee?->decision_no ?: '---';
                            @endphp
                            <tr>
                                <td class="text-center rep-mono" style="color: #64748b;">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold" style="color: var(--mohe-primary-dark);">{{ $m?->full_name ?? $it->evaluator_name_snapshot }}</div>
                                    <div style="font-size: 0.72rem; color: #64748b;">
                                        {{ $m?->university_name ?: '' }}@if($m?->faculty) — {{ $m->faculty }}@endif
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('admin.scientific_production.show', $it->application_id) }}"
                                       class="fw-bold text-decoration-none" style="color: var(--mohe-primary);">
                                        {{ $candName }}
                                    </a>
                                    <div style="font-size: 0.72rem; color: #64748b;">
                                        قرار {{ $decNo }} · {{ ($it->committee?->round_number === 2) ? 'لجنة تظلم' : 'لجنة أساسية' }}
                                    </div>
                                </td>
                                <td class="text-center text-nowrap" style="color: #334155;">
                                    <span class="rep-mono" dir="ltr">{{ $it->sent_at?->format('Y-m-d') ?? $it->committee?->decision_date?->format('Y-m-d') ?? '---' }}</span>
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($it->status === 'positive')
                                        <span class="rep-pill rep-pill-navy-solid"><i class="fa-solid fa-check"></i> قيّم: يرقى</span>
                                    @elseif($it->status === 'negative')
                                        <span class="rep-pill rep-pill-slate"><i class="fa-solid fa-xmark"></i> قيّم: لا يرقى</span>
                                    @else
                                        <span class="rep-pill rep-pill-gold"><i class="fa-solid fa-clock"></i> لم يقيّم بعد</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap" style="color: var(--mohe-primary); font-weight: 600;">
                                    <span class="rep-mono" dir="ltr">{{ $it->evaluated_at?->format('Y-m-d') ?? '---' }}</span>
                                </td>
                                <td style="font-size: 0.75rem; color: #64748b; max-width: 220px;">
                                    {{ $it->evaluation_notes ?: '---' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5" style="color: #64748b;">
                                    <i class="fa-solid fa-chart-simple fs-2 d-block mb-2 opacity-50"></i>
                                    لا توجد تكليفات أو تقييمات مطابقة للفترة المحددة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- جدول فورم شام كاش للمالية (صف مستقل لكل تقييم أطروحة دون دمج) --}}
        <div class="rep-panel">
            <div class="sp-card-header sp-card-header-navy">
                <div class="fw-bold d-flex align-items-center gap-2" style="font-size: 0.86rem;">
                    <i class="fa-solid fa-table-list" style="color: #d4b475;"></i>
                    <span>فورم شام كاش للمالية (صف مستقل لكل تقييم أطروحة بدون دمج — الرقم الوطني وشام كاش بصيغة نص)</span>
                </div>
                <span style="font-size: 0.74rem; padding: 0.2rem 0.68rem; border-radius: 999px; background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); font-variant-numeric: tabular-nums;">
                    إجمالي الصفوف: {{ $records->count() }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="rep-table">
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th>اسم المقيم والجهة</th>
                            <th>الرقم الوطني وحساب شام كاش</th>
                            <th>القرار والمرشح والنتيجة</th>
                            <th class="text-center">تاريخ التقييم</th>
                            <th class="text-center">المبلغ</th>
                            <th class="text-center no-print-zone">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $idx => $it)
                            @php
                                $m = $it->facultyMember;
                                $candName = $it->application?->candidate?->full_name ?? '---';
                                $decNo = $it->committee?->decision_no ?: '---';
                                $titledEval = \App\Models\FacultyMember::formatTitledName(
                                    $m?->gender,
                                    $m?->full_name ?? $it->evaluator_name_snapshot
                                );
                                $waRewardText = "السلام عليكم {$titledEval}، تحية طيبة من مجلس التعليم العالي.\n"
                                    . "نحيطكم علماً بإدراج مكافأة فحص الإنتاج العلمي الخاصة بأطروحة ({$candName}) بقيمة ("
                                    . number_format($it->reward_amount) . " ل.س)"
                                    . ($m?->sham_cash_account ? " على حساب شام كاش رقم ({$m->sham_cash_account})" : '')
                                    . ".";
                                $waRewardUrl = $m?->whatsapp_phone
                                    ? 'https://wa.me/' . $m->whatsapp_phone . '?text=' . rawurlencode($waRewardText)
                                    : null;
                            @endphp
                            <tr>
                                <td class="text-center rep-mono" style="color: #64748b;">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-bold" style="color: var(--mohe-primary-dark);">{{ $m?->full_name ?? $it->evaluator_name_snapshot }}</div>
                                    <div style="font-size: 0.72rem; color: #64748b;">{{ $m?->formatted_college ?? $it->evaluator_college_snapshot }}</div>
                                </td>
                                <td class="text-nowrap">
                                    <div style="font-size: 0.74rem;">
                                        <span style="color: #64748b;">وطني:</span>
                                        <span class="rep-mono fw-semibold" dir="ltr">{{ $m?->national_id ?: '---' }}</span>
                                    </div>
                                    <div style="font-size: 0.74rem; margin-top: 2px;">
                                        <span style="color: #64748b;">شام:</span>
                                        <span class="rep-mono fw-bold" style="color: var(--mohe-primary);" dir="ltr">{{ $m?->sham_cash_account ?: 'غير مسجل' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <a href="{{ route('admin.scientific_production.show', $it->application_id) }}"
                                           class="rep-pill rep-pill-gold text-decoration-none">
                                            قرار {{ $decNo }}
                                        </a>
                                        <span class="fw-semibold" style="color: var(--mohe-primary-dark);">{{ $candName }}</span>
                                    </div>
                                    <div class="mt-1">
                                        <span class="rep-pill {{ $it->status === 'positive' ? 'rep-pill-navy' : 'rep-pill-slate' }}">
                                            {{ $it->status === 'positive' ? 'يرقى' : 'لا يرقى' }}
                                        </span>
                                        @if($it->payout_status === 'paid')
                                            <span class="rep-pill rep-pill-navy-solid ms-1" title="مرجع: {{ $it->payout_reference }}">تم التحويل</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center text-nowrap" style="color: #334155;">
                                    <span class="rep-mono" dir="ltr">{{ $it->evaluated_at?->format('Y-m-d') ?? '---' }}</span>
                                </td>
                                <td class="text-center text-nowrap fw-bold" style="color: var(--mohe-primary-dark);">
                                    <span class="rep-mono">{{ number_format($it->reward_amount) }} ل.س</span>
                                </td>
                                <td class="text-center text-nowrap no-print-zone">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if($it->payout_status === 'unpaid')
                                            <button type="button"
                                                    class="rep-icon-btn rep-icon-navy btn-open-pay-eval-modal"
                                                    title="تأكيد التحويل (اختياري)"
                                                    data-action="{{ route('admin.scientific_production.rewards.mark_eval_paid', $it->id) }}"
                                                    data-doctor-name="{{ $m?->name_with_title ?? $it->evaluator_name_snapshot }}"
                                                    data-sham-cash="{{ $m?->sham_cash_account ?: 'غير مسجل' }}"
                                                    data-cand-name="{{ $candName }}"
                                                    data-amount="{{ number_format($it->reward_amount) }}">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.scientific_production.rewards.mark_unpaid', $it->id) }}"
                                                  class="m-0 d-inline-flex"
                                                  onsubmit="return confirm('التراجع عن تأكيد تحويل هذه المكافأة؟');">
                                                @csrf
                                                <button type="submit" class="rep-icon-btn" title="تراجع عن التأكيد">
                                                    <i class="fa-solid fa-rotate-left"></i>
                                                </button>
                                            </form>
                                        @endif

                                        @if($waRewardUrl)
                                            <a href="{{ $waRewardUrl }}" target="_blank" rel="noopener"
                                               class="rep-icon-btn" title="إبلاغ المقيم عبر واتساب">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5" style="color: #64748b;">
                                    <i class="fa-solid fa-file-excel fs-2 d-block mb-2 opacity-50"></i>
                                    لا توجد تقييمات مستحقة مطابقة للفلاتر المحددة في هذا الشهر.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    </div>

</div>

{{-- مودال تأكيد استلام مكافأة تقييم واحد (اختياري) --}}
<div class="modal fade" id="payEvalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header sp-card-header-navy text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-money-bill-transfer me-1" style="color: #d4b475;"></i> تأكيد تحويل المكافأة (شام كاش)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="payEvalForm">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 rounded border mb-3 small" style="background: #f8fafc;">
                        <div>المقيم: <strong id="payEvalDoctorName" class="text-dark"></strong></div>
                        <div class="mt-1">المرشح: <strong id="payEvalCandName" class="text-dark"></strong></div>
                        <div class="mt-1">حساب شام كاش: <strong id="payEvalShamCash" style="color: var(--mohe-primary);"></strong></div>
                        <div class="mt-1">قيمة المكافأة: <strong id="payEvalAmount" style="color: #6e531b;"></strong> ل.س</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">مرجع الحوالة (اختياري)</label>
                        <input type="text" name="payout_reference" class="form-control"
                               placeholder="اتركه فارغاً للتوليد التلقائي مثل SHAM-{{ now()->format('Ymd') }}">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="rep-btn rep-btn-ghost" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="rep-btn rep-btn-navy px-4">حفظ التأكيد</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- مودال إعدادات المكافأة واسم أمين مجلس التعليم العالي --}}
<div class="modal fade" id="spSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header sp-card-header-navy text-white">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="fa-solid fa-gear me-1" style="color: #d4b475;"></i> إعدادات نظام الإنتاج العلمي والقرارات
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.scientific_production.settings.update') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">قيمة مكافأة فحص الأطروحة الواحدة (ل.س)</label>
                        <input type="number" name="scientific_production_reward_amount" value="{{ $rewardAmountSetting }}"
                               class="form-control" min="0" step="1000" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">اسم أمين مجلس التعليم العالي</label>
                        <input type="text" name="higher_ed_secretary_name" value="{{ $secretaryNameSetting }}"
                               class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="rep-btn rep-btn-ghost" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="rep-btn rep-btn-navy px-4">حفظ الإعدادات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const payModalEl = document.getElementById('payEvalModal');
    const payModal = payModalEl ? new bootstrap.Modal(payModalEl) : null;

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-open-pay-eval-modal');
        if (!btn || !payModal) return;
        document.getElementById('payEvalForm').action = btn.dataset.action;
        document.getElementById('payEvalDoctorName').textContent = btn.dataset.doctorName;
        document.getElementById('payEvalCandName').textContent = btn.dataset.candName;
        document.getElementById('payEvalShamCash').textContent = btn.dataset.shamCash;
        document.getElementById('payEvalAmount').textContent = btn.dataset.amount;
        payModal.show();
    });
});
</script>
@endsection

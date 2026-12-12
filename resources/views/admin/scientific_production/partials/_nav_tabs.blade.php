@php
    $navPendingCount = $pendingCount ?? \App\Models\Application::doctorateScientificProduction()->where('status', 'بانتظار لجنة إنتاج علمي')->count();
    $navFacultyCount = $facultyCount ?? \App\Models\FacultyMember::count();

    $isIndexPending = request()->routeIs('admin.scientific_production.index') && (($tab ?? 'pending') === 'pending');
    $isIndexArchive = request()->routeIs('admin.scientific_production.index') && (($tab ?? 'pending') === 'archive');
    $isShowPage     = request()->routeIs('admin.scientific_production.show');
    $isFacultyPage  = request()->routeIs('admin.scientific_production.faculty*') || request()->routeIs('admin.faculty_members*');
    $isRewardsPage  = request()->routeIs('admin.scientific_production.rewards*');
@endphp

@once
@push('styles')
<style>
    .sp-tab-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.55rem;
        background: #ffffff;
        padding: 0.5rem 0.6rem;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 4px rgba(15, 27, 45, 0.04);
    }
    .sp-tab-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
    }
    .sp-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 0.95rem;
        border-radius: 9px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: all 0.16s ease;
    }
    .sp-tab-btn:hover {
        background: var(--mohe-tint-bg);
        color: var(--mohe-primary);
        border-color: var(--mohe-tint-border);
    }
    .sp-tab-btn.active {
        background: var(--mohe-primary);
        color: #ffffff;
        border-color: var(--mohe-primary);
        box-shadow: 0 3px 10px -4px var(--mohe-tint-border);
    }
    .sp-tab-btn.active .sp-tab-counter {
        background: var(--heritage-gold) !important;
        color: #ffffff !important;
    }
    .sp-tab-counter {
        font-size: 0.72rem;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        background: var(--mohe-tint-bg-strong);
        color: var(--mohe-primary);
    }
    .sp-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 0.85rem;
        border-radius: 8px;
        font-size: 0.79rem;
        font-weight: 600;
        background: #f7f3ea;
        color: #6e531b;
        border: 1px solid #dfd1b1;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sp-back-link:hover {
        background: #efe6d2;
        color: #4f3a10;
        border-color: var(--heritage-gold);
    }

    /* الأنماط الوزارية المشتركة لصفحات الإنتاج العلمي */
    .sp-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid var(--mohe-primary);
        border-radius: 12px;
        padding: 0.9rem 1.05rem;
        box-shadow: 0 1px 4px rgba(15, 27, 45, 0.03);
        height: 100%;
    }
    .sp-kpi-card.accent-gold { border-top-color: var(--heritage-gold); }
    .sp-kpi-card.accent-slate { border-top-color: #475569; }
    .sp-kpi-label {
        font-size: 0.76rem;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 0.28rem;
    }
    .sp-kpi-value {
        font-size: 1.38rem;
        font-weight: 700;
        color: var(--mohe-primary-dark);
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .sp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(15, 27, 45, 0.03);
        overflow: hidden;
    }
    .sp-card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 1.05rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .sp-card-header-navy {
        background: var(--mohe-primary);
        color: #ffffff;
        border-bottom: 2px solid var(--heritage-gold);
    }
    .sp-table thead th {
        background: #f5f7fa;
        color: #334155;
        font-weight: 700;
        font-size: 0.78rem;
        border-bottom: 1px solid #dce4ee;
        padding: 0.65rem 0.7rem;
        white-space: nowrap;
    }
    .sp-table tbody td {
        padding: 0.68rem 0.7rem;
        vertical-align: middle;
        border-bottom: 1px solid #eef2f6;
        font-size: 0.82rem;
    }
    .sp-table tbody tr:hover {
        background-color: #f8fafd;
    }
    .sp-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        font-size: 0.73rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .sp-pill-navy { background: var(--mohe-tint-bg); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border); }
    .sp-pill-navy-solid { background: var(--mohe-primary); color: #ffffff; border: 1px solid var(--mohe-primary); }
    .sp-pill-gold { background: #f7f3ea; color: #6e531b; border: 1px solid #dfd1b1; }
    .sp-pill-muted { background: #f1f5f9; color: #475569; border: 1px solid #d5dee8; }
    .sp-pill-success { background: var(--mohe-tint-bg); color: var(--mohe-primary); border: 1px solid var(--mohe-tint-border); }
    .sp-pill-danger { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .sp-pill-warning { background: #f7f3ea; color: #6e531b; border: 1px solid #d8c395; }

    .btn-navy-official {
        background: var(--mohe-primary);
        color: #ffffff;
        border: 1px solid var(--mohe-primary);
        font-weight: 600;
    }
    .btn-navy-official:hover {
        background: var(--mohe-primary-dark);
        color: #ffffff;
        border-color: var(--mohe-primary-dark);
    }
    .btn-gold-official {
        background: #f7f3ea;
        color: #6e531b;
        border: 1px solid #d4be8d;
        font-weight: 700;
    }
    .btn-gold-official:hover {
        background: var(--heritage-gold);
        color: #ffffff;
        border-color: var(--heritage-gold);
    }
    .btn-whatsapp-official {
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        font-weight: 600;
    }
    .btn-whatsapp-official:hover {
        background: var(--mohe-primary);
        color: #ffffff;
        border-color: var(--mohe-primary);
    }
</style>
@endpush
@endonce

<div class="mb-3 no-print-zone">
    <div class="sp-tab-strip">
        <div class="sp-tab-group">
            <a href="{{ route('admin.scientific_production.index', ['tab' => 'pending']) }}"
               class="sp-tab-btn {{ ($isIndexPending || $isShowPage) ? 'active' : '' }}">
                <i class="fa-solid fa-flask"></i>
                <span>قيد الفحص واللجان</span>
                <span class="sp-tab-counter">{{ $navPendingCount }}</span>
            </a>

            <a href="{{ route('admin.scientific_production.index', ['tab' => 'archive']) }}"
               class="sp-tab-btn {{ $isIndexArchive ? 'active' : '' }}">
                <i class="fa-solid fa-box-archive"></i>
                <span>الأرشيف والطلبات المنتهية</span>
            </a>

            <a href="{{ route('admin.faculty_members.index') }}"
               class="sp-tab-btn {{ $isFacultyPage ? 'active' : '' }}">
                <i class="fa-solid fa-chalkboard-user"></i>
                <span>أعضاء الهيئة التدريسية والمقيمون</span>
                <span class="sp-tab-counter">{{ number_format($navFacultyCount) }}</span>
            </a>

            <a href="{{ route('admin.scientific_production.rewards.index') }}"
               class="sp-tab-btn {{ $isRewardsPage ? 'active' : '' }}">
                <i class="fa-solid fa-file-excel"></i>
                <span>التقارير الشهرية وشام كاش</span>
            </a>
        </div>

        @if($isShowPage)
            <div class="d-flex align-items-center gap-2">
                @if(isset($application))
                    <span class="sp-pill sp-pill-navy" style="font-variant-numeric: tabular-nums;">
                        {{ $application->application_no ?? '#' . $application->id }}
                    </span>
                @endif
                <a href="{{ route('admin.scientific_production.index') }}" class="sp-back-link">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>العودة لقائمة الطلبات</span>
                </a>
            </div>
        @endif
    </div>
</div>

@if($errors->any())
    <div class="alert alert-light alert-dismissible fade show shadow-sm mb-3 no-print-zone" role="alert" style="border: 1px solid #cbd5e1; border-right: 4px solid var(--mohe-primary) !important;">
        <div class="fw-bold mb-1" style="color: var(--mohe-primary);">
            <i class="fa-solid fa-circle-exclamation me-1"></i> يرجى التحقق من الحقول التالية قبل المتابعة:
        </div>
        <ul class="mb-0 small pe-3 text-dark">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

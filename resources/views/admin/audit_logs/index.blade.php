@extends('layouts.admin')

@section('title', 'سجل العمليات والرقابة الإدارية - مجلس التعليم العالي')

@push('styles')
<style>
    .audit-page {
        --au-ink: #0f172a;
        --au-slate: #475569;
        --au-muted: #64748b;
        --au-border: #e2e8f0;
        --au-soft: #f8fafc;
        font-family: 'Tajawal', 'IBM Plex Sans Arabic', sans-serif;
    }

    .au-hero {
        background: #ffffff;
        border: 1px solid var(--au-border);
        border-right: 3px solid var(--mohe-primary);
        border-radius: 10px;
        padding: 16px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }

    .au-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .au-kpi {
        background: #ffffff;
        border: 1px solid var(--au-border);
        border-radius: 10px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .au-kpi span {
        display: block;
        font-size: 0.79rem;
        color: var(--au-muted);
        margin-bottom: 3px;
    }

    .au-kpi strong {
        font-size: 1.4rem;
        font-weight: 600;
        color: var(--au-ink);
        font-variant-numeric: tabular-nums;
    }

    .au-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: var(--au-soft);
        border: 1px solid var(--au-border);
        color: var(--au-slate);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .au-filter-card {
        background: #ffffff;
        border: 1px solid var(--au-border);
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 16px;
    }

    .au-table-card {
        background: #ffffff;
        border: 1px solid var(--au-border);
        border-radius: 10px;
        overflow: hidden;
    }

    .au-table {
        width: 100%;
        border-collapse: collapse;
        text-align: right;
    }

    .au-table th {
        background: var(--au-soft);
        color: var(--au-slate);
        font-size: 0.78rem;
        font-weight: 600;
        padding: 11px 12px;
        border-bottom: 1px solid var(--au-border);
        white-space: nowrap;
    }

    .au-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.83rem;
        color: var(--au-ink);
        vertical-align: middle;
    }

    .au-table tbody tr:hover td {
        background: #fafbfc;
    }

    .au-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.73rem;
        font-weight: 500;
        background: var(--au-soft);
        color: #334155;
        border: 1px solid var(--au-border);
        white-space: nowrap;
    }

    .au-pill-primary {
        background: var(--mohe-tint-bg);
        color: var(--mohe-primary);
        border-color: var(--mohe-tint-border);
    }

    .au-diff-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        margin-top: 6px;
        font-size: 0.78rem;
    }

    .au-diff-table {
        width: 100%;
        border-collapse: collapse;
    }

    .au-diff-table th,
    .au-diff-table td {
        padding: 5px 8px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.76rem;
    }

    .au-diff-table tr:last-child td {
        border-bottom: none;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 audit-page" dir="rtl">

    {{-- الترويسة --}}
    <section class="au-hero">
        <div class="d-flex align-items-center gap-3">
            <div class="au-kpi-icon" style="width: 42px; height: 42px; color: var(--mohe-primary);">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div>
                <h5 class="mb-1" style="font-weight: 600; color: var(--au-ink);">سجل العمليات والرقابة الإدارية (Audit Log)</h5>
                <p class="mb-0 small text-muted">توثيق تلقائي لكل تعديل أو قرار أو حذف يتم عبر حسابات الإدارة وموظف الإنتاج العلمي والجامعات للرجوع إليه عند الحاجة.</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.audit_logs.export_csv', request()->query()) }}" class="btn btn-sm btn-outline-secondary px-3" title="تصدير السجل المصفّى إلى Excel CSV">
                <i class="fa-solid fa-file-csv me-1"></i> تصدير السجل
            </a>
            <form action="{{ route('admin.audit_logs.run_cleanup') }}" method="POST" class="m-0" onsubmit="return confirm('هل تريد تنفيذ فحص وتنظيف البيانات القديمة الآن وفق السياسة المعتمدة (مع حفظ نسخة CSV لسجل العمليات الأقدم من 4 أشهر)؟');">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary px-3" title="فحص وتنظيف السجلات القديمة وفق السياسة المعتمدة">
                    <i class="fa-solid fa-broom me-1"></i> تشغيل التنظيف الآن
                </button>
            </form>
            <a href="{{ route('admin.settings', ['tab' => 'add_admin']) }}" class="btn btn-sm btn-solid-navy px-3">
                <i class="fa-solid fa-user-shield me-1"></i> إدارة حسابات الموظفين
            </a>
        </div>
    </section>

    {{-- شريط سياسة التنظيف التلقائي وأرشيف CSV الربع سنوي --}}
    <section class="au-filter-card" style="padding: 12px 16px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 0.78rem; color: #475569;">
                <span style="color: #0f172a; font-weight: 600;">
                    <i class="fa-regular fa-clock me-1" style="color: var(--mohe-primary);"></i> سياسة التنظيف التلقائي المفعّلة:
                </span>
                <span class="au-pill">المحادثات المؤرشفة: بعد 30 يوماً</span>
                <span class="au-pill">سجل العمليات: كل 4 أشهر + نسخة CSV</span>
                <span class="au-pill">الإشعارات المقروءة: بعد 30 يوماً</span>
                <span class="au-pill">المسودات المهملة: بعد 30 يوماً</span>
                <span class="au-pill">الملفات اليتيمة: بعد 7 أيام</span>
            </div>
            <div class="text-muted" style="font-size: 0.75rem;">
                آخر فحص تلقائي:
                <span class="font-monospace">{{ $lastCleanupAt ?: 'لم يُنفذ بعد' }}</span>
            </div>
        </div>

        @if(!empty($auditArchives))
            <div class="mt-2.5 pt-2.5 border-top d-flex flex-wrap align-items-center gap-2" style="border-color: #f1f5f9 !important;">
                <span style="font-size: 0.76rem; color: #64748b; font-weight: 500;">
                    <i class="fa-solid fa-box-archive me-1"></i> نسخ أرشيف CSV المحفوظة:
                </span>
                @foreach($auditArchives as $arch)
                    <a href="{{ route('admin.audit_logs.download_archive', $arch['filename']) }}"
                       class="au-pill text-decoration-none"
                       title="تحميل نسخة الأرشيف ({{ $arch['size_kb'] }} KB — {{ $arch['created_at'] }})">
                        <i class="fa-solid fa-file-csv" style="color: var(--mohe-primary);"></i>
                        <span dir="ltr">{{ $arch['filename'] }}</span>
                        <span class="text-muted">({{ $arch['size_kb'] }} KB)</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- المؤشرات --}}
    <section class="au-kpi-grid">
        <div class="au-kpi">
            <div>
                <span>إجمالي العمليات المسجلة</span>
                <strong>{{ number_format($stats['total']) }}</strong>
            </div>
            <div class="au-kpi-icon"><i class="fa-solid fa-database"></i></div>
        </div>
        <div class="au-kpi">
            <div>
                <span>عمليات اليوم</span>
                <strong>{{ number_format($stats['today']) }}</strong>
            </div>
            <div class="au-kpi-icon"><i class="fa-regular fa-calendar-check"></i></div>
        </div>
        <div class="au-kpi">
            <div>
                <span>عمليات مدراء النظام</span>
                <strong>{{ number_format($stats['admin_actions']) }}</strong>
            </div>
            <div class="au-kpi-icon"><i class="fa-solid fa-user-shield"></i></div>
        </div>
        <div class="au-kpi">
            <div>
                <span>عمليات موظف الإنتاج العلمي</span>
                <strong>{{ number_format($stats['sp_actions']) }}</strong>
            </div>
            <div class="au-kpi-icon"><i class="fa-solid fa-flask"></i></div>
        </div>
    </section>

    {{-- فلاتر البحث --}}
    <section class="au-filter-card">
        <form method="GET" action="{{ route('admin.audit_logs.index') }}" data-server-search="true" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">بحث عام</label>
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="اسم الموظف، رقم المعاملة، الوصف، IP...">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">الحساب / الموظف</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">كل الحسابات</option>
                    @foreach($staffUsers as $su)
                        <option value="{{ $su->id }}" {{ (string) $userId === (string) $su->id ? 'selected' : '' }}>
                            {{ $su->name }} ({{ $su->roleLabel() }})
                        </option>
                    @endforeach
                    @foreach($allLoggedUsers as $lu)
                        @if(!$staffUsers->contains('id', $lu->user_id))
                            <option value="{{ $lu->user_id }}" {{ (string) $userId === (string) $lu->user_id ? 'selected' : '' }}>
                                {{ $lu->user_name }} ({{ \App\Models\AuditLog::roleLabels()[$lu->user_role] ?? $lu->user_role }})
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">الصلاحية</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">كل الصلاحيات</option>
                    @foreach($roles as $rk => $rl)
                        <option value="{{ $rk }}" {{ $role === $rk ? 'selected' : '' }}>{{ $rl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">القسم</label>
                <select name="module" class="form-select form-select-sm">
                    <option value="">كل الأقسام</option>
                    @foreach($modules as $mk => $ml)
                        <option value="{{ $mk }}" {{ $module === $mk ? 'selected' : '' }}>{{ $ml }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small text-muted mb-1">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <label class="form-label small text-muted mb-1">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-1 justify-content-end">
                <button type="submit" class="btn btn-sm btn-solid-navy w-100" title="تصفية">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                @if($search || $userId || $role || $module || $action || $dateFrom || $dateTo)
                    <a href="{{ route('admin.audit_logs.index') }}" class="btn btn-sm btn-outline-secondary" title="إعادة ضبط">
                        <i class="fa-solid fa-rotate-right"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- جدول سجل العمليات --}}
    <section class="au-table-card" id="audit-logs-results" data-ajax-results="1">
        <div class="px-3 py-2.5 border-bottom d-flex justify-content-between align-items-center" style="background: #fafbfc;">
            <span style="font-size: 0.88rem; font-weight: 600; color: var(--au-ink);">
                <i class="fa-solid fa-list-ul me-1 text-muted"></i> سجل الحركات والتعديلات
            </span>
            <span class="small text-muted">الإجمالي: {{ number_format($logs->total()) }} عملية</span>
        </div>

        <div class="table-responsive">
            <table class="au-table">
                <thead>
                    <tr>
                        <th>التاريخ والوقت</th>
                        <th>الموظف / الحساب</th>
                        <th>الصلاحية</th>
                        <th>القسم والعملية</th>
                        <th>المعاملة</th>
                        <th>تفاصيل العملية والتعديلات</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $oldArr = is_array($log->old_values) ? $log->old_values : [];
                            $newArr = is_array($log->new_values) ? $log->new_values : [];
                            $diffKeys = array_values(array_unique(array_merge(array_keys($oldArr), array_keys($newArr))));
                            $hasDiff = count($diffKeys) > 0;
                        @endphp
                        <tr>
                            <td class="text-nowrap small" dir="ltr" style="font-family: ui-monospace, monospace; color: #334155;">
                                <div>{{ $log->created_at ? $log->created_at->format('Y-m-d') : '---' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $log->created_at ? $log->created_at->format('H:i:s') : '' }}</div>
                            </td>
                            <td class="text-nowrap">
                                <div style="font-weight: 600; color: var(--au-ink);">{{ $log->user_name ?: 'النظام' }}</div>
                                @if($log->user_email)
                                    <div class="text-muted" style="font-size: 0.73rem;">{{ $log->user_email }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="au-pill {{ $log->user_role === 'admin' ? 'au-pill-primary' : '' }}">
                                    {{ $log->role_label }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <div><span class="au-pill">{{ $log->module_label }}</span></div>
                                <div class="text-muted mt-1" style="font-size: 0.73rem;">{{ $log->action_label }}</div>
                            </td>
                            <td class="text-nowrap">
                                @if($log->application_no)
                                    <span style="font-family: ui-monospace, monospace; font-size: 0.78rem; color: #334155;" dir="ltr">{{ $log->application_no }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td style="min-width: 280px;">
                                <div>{{ $log->description }}</div>
                                @if($hasDiff)
                                    <details class="mt-1">
                                        <summary class="small text-muted" style="cursor: pointer; user-select: none;">
                                            عرض تفاصيل القيم ({{ count($diffKeys) }})
                                        </summary>
                                        <div class="au-diff-box">
                                            <table class="au-diff-table">
                                                <thead>
                                                    <tr>
                                                        <th>الحقل</th>
                                                        <th>القيمة السابقة</th>
                                                        <th>القيمة الجديدة</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($diffKeys as $dk)
                                                        @php
                                                            $ov = $oldArr[$dk] ?? null;
                                                            $nv = $newArr[$dk] ?? null;
                                                            $fmtVal = static function ($v): string {
                                                                if ($v === null || $v === '') return '—';
                                                                if (is_bool($v)) return $v ? 'نعم' : 'لا';
                                                                if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE);
                                                                return (string) $v;
                                                            };
                                                        @endphp
                                                        <tr>
                                                            <td class="fw-semibold text-nowrap">{{ \App\Services\AuditLogger::fieldLabel((string) $dk) }}</td>
                                                            <td class="text-muted">{{ $fmtVal($ov) }}</td>
                                                            <td class="fw-semibold text-dark">{{ $fmtVal($nv) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                @endif
                            </td>
                            <td class="text-nowrap small text-muted" dir="ltr" style="font-family: ui-monospace, monospace; font-size: 0.74rem;">
                                {{ $log->ip_address ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-clock-rotate-left fs-2 opacity-50 d-block mb-2"></i>
                                لا توجد عمليات مسجلة مطابقة للبحث الحالي بعد.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-3 border-top d-flex justify-content-center" style="background: #fafbfc;">
                {{ $logs->links() }}
            </div>
        @endif
    </section>

</div>
@endsection

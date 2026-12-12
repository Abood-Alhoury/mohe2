<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DataRetentionService;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $search   = trim((string) $request->query('search', ''));
        $userId   = $request->query('user_id', '');
        $role     = trim((string) $request->query('role', ''));
        $module   = trim((string) $request->query('module', ''));
        $action   = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo   = trim((string) $request->query('date_to', ''));

        $query = $this->buildFilteredQuery($request);
        $logs = $query->latest('id')->paginate(25)->withQueryString();

        $staffUsers = User::with('role')
            ->where(function ($q) {
                $q->where('role_id', 1)
                  ->orWhereHas('role', fn ($rq) => $rq->whereIn('name', ['admin', 'scientific_production']));
            })
            ->orderBy('role_id')
            ->orderBy('name')
            ->get();

        $allLoggedUsers = AuditLog::query()
            ->whereNotNull('user_id')
            ->select('user_id', 'user_name', 'user_role')
            ->distinct()
            ->orderBy('user_name')
            ->get();

        $stats = [
            'total'          => AuditLog::count(),
            'today'          => AuditLog::whereDate('created_at', today())->count(),
            'admin_actions'  => AuditLog::where('user_role', 'admin')->count(),
            'sp_actions'     => AuditLog::where('user_role', 'scientific_production')->count(),
        ];

        $modules = AuditLog::moduleLabels();
        $actions = AuditLog::actionLabels();
        $roles   = AuditLog::roleLabels();

        $auditArchives = DataRetentionService::listAuditArchives();
        $lastCleanupAt = SiteSetting::get(DataRetentionService::LAST_RUN_SETTING_KEY);

        return view('admin.audit_logs.index', compact(
            'logs',
            'staffUsers',
            'allLoggedUsers',
            'stats',
            'modules',
            'actions',
            'roles',
            'search',
            'userId',
            'role',
            'module',
            'action',
            'dateFrom',
            'dateTo',
            'auditArchives',
            'lastCleanupAt'
        ));
    }

    public function exportCsv(Request $request)
    {
        $logs = $this->buildFilteredQuery($request)->latest('id')->limit(5000)->get();
        $filename = 'سجل_العمليات_والرقابة_' . date('Y-m-d_Hi') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                '#',
                'التاريخ والوقت',
                'المستخدم / الموظف',
                'البريد / المعرّف',
                'الصلاحية',
                'القسم',
                'نوع العملية',
                'رقم المعاملة',
                'تفاصيل العملية',
                'عنوان IP',
            ], ',', '"', '\\');

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id,
                    $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '---',
                    $log->user_name ?: 'النظام',
                    $log->user_email ?: '---',
                    $log->role_label,
                    $log->module_label,
                    $log->action_label,
                    $log->application_no ?: '---',
                    $log->description,
                    $log->ip_address ?: '---',
                ], ',', '"', '\\');
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function runCleanup()
    {
        $summary = DataRetentionService::runAll(false);

        if ($summary['total_removed'] === 0) {
            return redirect()
                ->route('admin.audit_logs.index')
                ->with('success', 'تم فحص سياسة التنظيف التلقائي بنجاح: لا توجد سجلات قديمة مستحقة للحذف حالياً.');
        }

        $details = [];
        if ($summary['archived_messages']['messages_deleted'] > 0) {
            $details[] = 'محادثات مؤرشفة: ' . $summary['archived_messages']['messages_deleted'] . ' رسالة';
        }
        if ($summary['read_notifications']['deleted'] > 0) {
            $details[] = 'إشعارات مقروءة: ' . $summary['read_notifications']['deleted'];
        }
        if ($summary['abandoned_drafts']['drafts_deleted'] > 0) {
            $details[] = 'مسودات مهملة: ' . $summary['abandoned_drafts']['drafts_deleted'];
        }
        if ($summary['orphan_files']['files_deleted'] > 0) {
            $details[] = 'ملفات يتيمة: ' . $summary['orphan_files']['files_deleted'] . ' (' . $summary['orphan_files']['freed_kb'] . ' KB)';
        }
        if ($summary['audit_logs']['deleted'] > 0) {
            $details[] = 'سجل العمليات: ' . $summary['audit_logs']['deleted'] . ' سجل (مع حفظ نسخة CSV)';
        }

        return redirect()
            ->route('admin.audit_logs.index')
            ->with('success', 'تم تنفيذ التنظيف التلقائي بنجاح — ' . implode(' | ', $details));
    }

    public function downloadArchive(string $filename)
    {
        $safeName = basename($filename);
        if ($safeName !== $filename || !str_ends_with($safeName, '.csv')) {
            abort(404);
        }

        $fullPath = DataRetentionService::auditArchiveDirectory() . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $safeName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildFilteredQuery(Request $request)
    {
        $query = AuditLog::with('user.role');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('user_email', 'like', "%{$search}%")
                  ->orWhere('application_no', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        $role = trim((string) $request->query('role', ''));
        if ($role !== '') {
            $query->where('user_role', $role);
        }

        $module = trim((string) $request->query('module', ''));
        if ($module !== '') {
            $query->where('module', $module);
        }

        $action = trim((string) $request->query('action', ''));
        if ($action !== '') {
            $query->where('action', $action);
        }

        $dateFrom = trim((string) $request->query('date_from', ''));
        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = trim((string) $request->query('date_to', ''));
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query;
    }
}

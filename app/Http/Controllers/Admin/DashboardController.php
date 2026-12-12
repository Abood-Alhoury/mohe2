<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationStatus;
use App\Models\LookupUniversity;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // استعلام تجميعي واحد بدل 7 استعلامات COUNT منفصلة
        $rawStatusCounts = DB::table('applications')
            ->select('status', DB::raw('COUNT(*) as aggregate_count'))
            ->groupBy('status')
            ->get();

        $countByName = [];
        $totalApps = 0;

        foreach ($rawStatusCounts as $row) {
            $cnt = (int) $row->aggregate_count;
            $statusVal = $row->status;
            $statusName = is_numeric($statusVal)
                ? (ApplicationStatus::nameById((int) $statusVal) ?? (string) $statusVal)
                : (string) $statusVal;

            $countByName[$statusName] = ($countByName[$statusName] ?? 0) + $cnt;
            if ($statusName !== 'مسودة') {
                $totalApps += $cnt;
            }
        }

        $underStudyCount  = $countByName['تحت التدقيق الأولي'] ?? 0;
        $approvedCount    = $countByName['تم الصدور'] ?? 0;
        $committeeCount   = $countByName['لجنة عامة'] ?? 0;
        $documentsCount   = $countByName['بانتظار الوثائق'] ?? 0;
        $prodScienceCount = $countByName['بانتظار لجنة إنتاج علمي'] ?? 0;
        $interviewCount   = $countByName['بانتظار المقابلة'] ?? 0;

        // Recent active in-progress applications (exclude drafts and finalized/archived applications)
        $recentApplications = Application::query()
            ->select([
                'id',
                'candidate_id',
                'application_no',
                'request_type',
                'work_university_id',
                'work_faculty',
                'status',
                'created_at',
                'updated_at',
            ])
            ->whereNotIn('status', ['مسودة', 1, '1', 'تم الصدور', 8, '8'])
            ->where(function ($q) {
                $q->whereNotIn('status', ['مرفوض', 9, '9', 10, '10'])
                  ->orWhereDoesntHave('decisions');
            })
            ->with([
                'candidate:id,full_name,national_id',
                'workUniversity:id,name',
            ])
            ->latest()
            ->take(10)
            ->get();

        $totalUniversities = LookupUniversity::cachedAll()->count();

        return view('admin.dashboard', compact(
            'totalApps',
            'underStudyCount',
            'approvedCount',
            'committeeCount',
            'documentsCount',
            'prodScienceCount',
            'interviewCount',
            'recentApplications',
            'totalUniversities'
        ));
    }
}

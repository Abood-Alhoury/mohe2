<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FacultyExcelImportService;
use Illuminate\Http\Request;

class FacultyImportController extends Controller
{
    public function __construct(
        private FacultyExcelImportService $importService,
        private FacultyMemberController $facultyController
    ) {}

    /**
     * عرض قاعدة بيانات أعضاء الهيئة التدريسية (على المسار /admin/faculty-members)
     */
    public function index(Request $request)
    {
        return $this->facultyController->index($request);
    }

    /**
     * استيراد ملف Excel (.xlsx / .xls / .csv) لأعضاء الهيئة التدريسية مع اكتشاف اسم الجامعة ومنع التكرار
     */
    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => [
                'required',
                'file',
                'max:15360',
                function ($attribute, $value, $fail) {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt'], true)) {
                        $fail('يجب أن يكون الملف بصيغة .xlsx أو .xls أو .csv');
                    }
                },
            ],
            'fallback_university_id' => 'nullable|exists:lookup_universities,id',
        ], [
            'excel_file.required' => 'يرجى اختيار ملف الإكسل (.xlsx أو .xls أو .csv) للاستيراد.',
        ]);

        $file = $request->file('excel_file');
        try {
            $result = $this->importService->import(
                $file->getRealPath(),
                $file->getClientOriginalExtension(),
                $request->filled('fallback_university_id') ? (int) $request->fallback_university_id : null
            );

            return redirect()->route('admin.faculty_members.index', array_filter(['university_id' => $result['university_id']]))
                ->with('success', "تم استيراد بيانات ({$result['university_name']}) بنجاح: تمت إضافة {$result['inserted']} عضواً جديداً، وتحديث {$result['updated']} عضواً.");
        } catch (\Throwable $e) {
            return back()->with('error', 'فشل استيراد الملف: ' . $e->getMessage());
        }
    }
}

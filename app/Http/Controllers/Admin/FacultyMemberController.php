<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacultyMember;
use App\Models\LookupUniversity;
use App\Services\FacultyExcelImportService;
use App\Services\FacultyExcelTemplateService;
use Illuminate\Http\Request;

class FacultyMemberController extends Controller
{
    public function __construct(
        private FacultyExcelImportService $importService,
        private FacultyExcelTemplateService $templateService
    ) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $uniFilter = $request->query('university_id', '');
        $facultyFilter = trim((string) $request->query('faculty', ''));
        $genSpecFilter = trim((string) $request->query('specialization', ''));
        $exactSpecFilter = trim((string) $request->query('exact_specialization', ''));
        $activeFilter = $request->query('status_filter', '');

        $query = FacultyMember::withCount([
            'evaluations as evaluated_count' => fn($q) => $q->whereIn('status', ['positive', 'negative']),
            'evaluations as active_assignments_count' => fn($q) => $q->where('is_active_slot', true)->where('status', 'pending'),
        ]);

        if ($uniFilter !== '') {
            $query->where('university_id', $uniFilter);
        }
        if ($facultyFilter !== '') {
            $query->where('faculty', $facultyFilter);
        }
        if ($genSpecFilter !== '') {
            $query->where('specialization', $genSpecFilter);
        }
        if ($exactSpecFilter !== '') {
            $query->where('exact_specialization', $exactSpecFilter);
        }
        if ($activeFilter === 'active') {
            $query->where('is_active_for_evaluation', true);
        } elseif ($activeFilter === 'inactive') {
            $query->where('is_active_for_evaluation', false);
        }

        if ($search !== '') {
            $normTerm = FacultyMember::normalizeArabicText($search);
            $query->where(function ($q) use ($search, $normTerm) {
                $q->where('normalized_search_text', 'like', "%{$normTerm}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('specialization', 'like', "%{$search}%")
                  ->orWhere('exact_specialization', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%")
                  ->orWhere('faculty', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%")
                  ->orWhere('phone_raw', 'like', "%{$search}%")
                  ->orWhere('sham_cash_account', 'like', "%{$search}%");
            });
        }

        $members = $query->orderBy('id', 'asc')
            ->paginate(25)
            ->withQueryString();

        // الجامعات الحكومية والخاصة والمعاهد العليا من الدليل الرسمي لوزارة التعليم العالي (PDF)
        $universitiesGrouped = LookupUniversity::officialSyrianGrouped();
        $universities = LookupUniversity::officialSyrianFlat();

        // الكليات والأقسام والاختصاصات العامة والدقيقة تُجلب دائماً من بيانات الإكسل المستوردة
        $cascadeTuples = FacultyMember::select('university_id', 'faculty', 'specialization', 'exact_specialization')
            ->distinct()
            ->get();

        $faculties = $cascadeTuples->pluck('faculty')->filter()->unique()->sort()->values();
        $departments = FacultyMember::whereNotNull('department')
            ->where('department', '!=', '')
            ->where('department', '!=', 'غير محدد')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');
        $generalSpecs = $cascadeTuples->pluck('specialization')->filter()->unique()->sort()->values();
        $exactSpecs = $cascadeTuples->pluck('exact_specialization')->filter()->unique()->sort()->values();

        $stats = [
            'total' => FacultyMember::count(),
            'active' => FacultyMember::where('is_active_for_evaluation', true)->count(),
            'inactive' => FacultyMember::where('is_active_for_evaluation', false)->count(),
            'universities_count' => FacultyMember::distinct('university_name')->count('university_name'),
        ];

        return view('admin.scientific_production.faculty.index', compact(
            'members',
            'universitiesGrouped',
            'universities',
            'cascadeTuples',
            'faculties',
            'departments',
            'generalSpecs',
            'exactSpecs',
            'stats',
            'search',
            'uniFilter',
            'facultyFilter',
            'genSpecFilter',
            'exactSpecFilter',
            'activeFilter'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'university_id' => 'nullable|exists:lookup_universities,id',
            'university_name_manual' => 'nullable|string|max:255',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|in:ذكر,أنثى',
            'faculty' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'exact_specialization' => 'nullable|string|max:255',
            'academic_rank' => 'required|string|max:100',
            'current_status' => 'nullable|string|max:255',
            'phone_raw' => 'nullable|string|max:255',
            'national_id' => 'nullable|string|max:50|unique:faculty_members,national_id',
            'sham_cash_account' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ], [
            'national_id.unique' => 'الرقم الوطني مسجل مسبقاً لدى عضو هيئة تدريسية آخر.',
        ]);

        [$uniId, $uniName] = $this->resolveUniversityInput($request);
        if ($uniName === '') {
            return back()->withInput()->with('error', 'يرجى اختيار الجامعة أو إدخال اسمها.');
        }

        $currentStatus = trim((string) ($validated['current_status'] ?? '')) ?: 'قائم على رأس عمله';
        $member = FacultyMember::create([
            'university_id' => $uniId,
            'university_name' => $uniName,
            'full_name' => trim($validated['full_name']),
            'gender' => $validated['gender'],
            'faculty' => trim($validated['faculty']),
            'department' => trim((string) ($validated['department'] ?? '')) ?: null,
            'specialization' => trim((string) ($validated['specialization'] ?? '')) ?: null,
            'exact_specialization' => trim((string) ($validated['exact_specialization'] ?? '')) ?: null,
            'academic_rank' => trim($validated['academic_rank']),
            'current_status' => $currentStatus,
            'is_active_for_evaluation' => FacultyMember::determineIsActiveFromStatus($currentStatus),
            'phone_raw' => trim((string) ($validated['phone_raw'] ?? '')) ?: null,
            'whatsapp_phone' => FacultyMember::normalizePhoneForWhatsapp($validated['phone_raw'] ?? null),
            'national_id' => trim((string) ($validated['national_id'] ?? '')) ?: null,
            'sham_cash_account' => trim((string) ($validated['sham_cash_account'] ?? '')) ?: null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.faculty_members.index')
            ->with('success', "تمت إضافة عضو الهيئة التدريسية ({$member->name_with_title}) بنجاح.");
    }

    public function update(Request $request, $id)
    {
        $member = FacultyMember::findOrFail($id);

        $validated = $request->validate([
            'university_id' => 'nullable|exists:lookup_universities,id',
            'university_name_manual' => 'nullable|string|max:255',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|in:ذكر,أنثى',
            'faculty' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'exact_specialization' => 'nullable|string|max:255',
            'academic_rank' => 'required|string|max:100',
            'current_status' => 'nullable|string|max:255',
            'is_active_for_evaluation' => 'nullable|boolean',
            'phone_raw' => 'nullable|string|max:255',
            'national_id' => 'nullable|string|max:50|unique:faculty_members,national_id,' . $member->id,
            'sham_cash_account' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        [$uniId, $uniName] = $this->resolveUniversityInput($request, $member);
        $currentStatus = trim((string) ($validated['current_status'] ?? '')) ?: 'قائم على رأس عمله';
        $isActive = $request->has('is_active_for_evaluation')
            ? $request->boolean('is_active_for_evaluation')
            : FacultyMember::determineIsActiveFromStatus($currentStatus);

        $member->update([
            'university_id' => $uniId,
            'university_name' => $uniName,
            'full_name' => trim($validated['full_name']),
            'gender' => $validated['gender'],
            'faculty' => trim($validated['faculty']),
            'department' => trim((string) ($validated['department'] ?? '')) ?: null,
            'specialization' => trim((string) ($validated['specialization'] ?? '')) ?: null,
            'exact_specialization' => trim((string) ($validated['exact_specialization'] ?? '')) ?: null,
            'academic_rank' => trim($validated['academic_rank']),
            'current_status' => $currentStatus,
            'is_active_for_evaluation' => $isActive,
            'phone_raw' => trim((string) ($validated['phone_raw'] ?? '')) ?: null,
            'whatsapp_phone' => FacultyMember::normalizePhoneForWhatsapp($validated['phone_raw'] ?? null),
            'national_id' => trim((string) ($validated['national_id'] ?? '')) ?: null,
            'sham_cash_account' => trim((string) ($validated['sham_cash_account'] ?? '')) ?: null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.faculty_members.index')
            ->with('success', "تم تحديث بيانات ({$member->name_with_title}) بنجاح.");
    }

    public function destroy($id)
    {
        $member = FacultyMember::findOrFail($id);
        if ($member->evaluations()->exists()) {
            return back()->with('error', 'لا يمكن حذف عضو هيئة تدريسية مرتبط بسجلات تقييم إنتاج علمي سابقة.');
        }

        $member->delete();
        return back()->with('success', 'تم حذف سجل عضو الهيئة التدريسية بنجاح.');
    }

    public function importExcel(Request $request)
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

    public function toggleArchive($id)
    {
        $member = FacultyMember::findOrFail($id);
        $newActive = !$member->is_active_for_evaluation;
        $statusText = $member->current_status;
        if (!$newActive && str_contains((string) $statusText, 'قائم على رأس')) {
            $statusText = 'مؤرشف / غير متاح للتقييم';
        } elseif ($newActive && str_contains((string) $statusText, 'مؤرشف')) {
            $statusText = 'قائم على رأس عمله';
        }

        $member->update([
            'is_active_for_evaluation' => $newActive,
            'current_status' => $statusText,
        ]);

        return back()->with('success', $newActive
            ? "تمت إعادة تفعيل ({$member->name_with_title}) ضمن القائمين على رأس عملهم."
            : "تمت أرشفة ({$member->name_with_title}) بنجاح."
        );
    }

    public function downloadSampleTemplate()
    {
        $tmpXlsx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'book1_faculty_template_' . uniqid('', true) . '.xlsx';
        $this->templateService->buildBook1TemplateXlsx($tmpXlsx);

        return response()->download(
            $tmpXlsx,
            'Book1_Faculty_Template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function resolveUniversityInput(Request $request, ?FacultyMember $existing = null): array
    {
        if ($request->filled('university_id')) {
            $uni = LookupUniversity::find($request->university_id);
            if ($uni) {
                return [$uni->id, $uni->name];
            }
        }
        if ($request->filled('university_name_manual')) {
            $name = trim($request->university_name_manual);
            $uni = LookupUniversity::findOfficialByName($name)
                ?? LookupUniversity::firstOrCreate(
                    ['name' => $name],
                    ['country_id' => LookupUniversity::SYRIA_COUNTRY_ID, 'type' => LookupUniversity::TYPE_PRIVATE]
                );
            return [$uni->id, $uni->name];
        }
        if ($existing) {
            return [$existing->university_id, $existing->university_name];
        }
        return [null, ''];
    }
}

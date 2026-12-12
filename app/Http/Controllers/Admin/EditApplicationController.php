<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Application;
use App\Models\EquivalenceProfile;
use App\Models\Education;
use App\Models\LookupCountry;
use App\Models\LookupUniversity;
use App\Models\LookupEducationLevel;
use App\Http\Controllers\University\ApplicationWizardController;

class EditApplicationController extends Controller
{
    public function edit(Request $request, $id)
    {
        return app(ApplicationWizardController::class)->renderAdminEditWizard((int) $id, $request);
    }

    public function updateWizard(Request $request, $id)
    {
        return app(ApplicationWizardController::class)->submitAdminEditWizard((int) $id, $request);
    }

    // Legacy summary editor (preserved for reference/direct links if ever needed)
    public function editLegacy($id)
    {
        $application = Application::with([
            'candidate',
            'workUniversity',
            'courses',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType'
        ])->findOrFail($id);

        $countries = LookupCountry::all();
        $universities = LookupUniversity::all();
        $educationLevels = LookupEducationLevel::all();

        // Categorize Educations for Form
        $candidate = $application->candidate;

        $isFacultyPermission = str_contains($application->request_type ?? '', 'سماح') || str_contains($application->request_type ?? '', 'تدريسية');

        $govEd = $application->educations->first(function($e) {
            return $e->thesis_title === 'عضو هيئة تدريسية في جامعة حكومية' || (optional($e->level)->name && str_contains(optional($e->level)->name, 'حكومية'));
        });

        $phdEd = $application->educations->first(function($e) {
            return $e->thesis_title === 'شهادة الدكتوراه' || (optional($e->level)->name == 'دكتوراه' && $e->thesis_title !== 'عضو هيئة تدريسية في جامعة حكومية');
        });

        $masterEd = $application->educations->first(function($e) {
            return $e->thesis_title === 'شهادة الماجستير' || (optional($e->level)->name == 'ماجستير' && $e->thesis_title !== 'عضو هيئة تدريسية في جامعة حكومية');
        });

        $highSchoolEd = $application->educations->first(function($e) {
            return optional($e->level)->name && str_contains(optional($e->level)->name, 'ثانوية');
        });

        $bachelorEd = $application->educations->first(function($e) {
            return optional($e->level)->name && str_contains(optional($e->level)->name, 'إجازة');
        });

        $diplomaEd = $application->educations->first(function($e) {
            return optional($e->level)->name && str_contains(optional($e->level)->name, 'دبلوم');
        });

        return view('admin.applications.edit', compact(
            'application',
            'candidate',
            'isFacultyPermission',
            'govEd',
            'highSchoolEd',
            'bachelorEd',
            'diplomaEd',
            'masterEd',
            'phdEd',
            'countries',
            'universities',
            'educationLevels'
        ));
    }

    // Update Application & Private University Request Info
    public function updateApplicationDetails(Request $request, $id)
    {
        $app = Application::findOrFail($id);
        $validated = $request->validate([
            'new_uni_request_no'   => 'nullable|string|max:100',
            'new_uni_request_date' => 'nullable|date',
            'work_university_id'   => 'nullable|integer|exists:lookup_universities,id',
            'work_faculty'         => 'nullable|string|max:255',
            'work_department'      => 'nullable|string|max:255',
            'study_system'         => 'nullable|string|max:100',
        ]);
        $app->update($validated);

        return redirect()->back()->with('success', 'تم تحديث بيانات كتاب الجامعة والطلب بنجاح');
    }

    // Update Personal Info Section
    public function updateCandidate(Request $request, $id)
    {
        $app = Application::findOrFail($id);
        $candidate = $app->candidate;

        $candId = $candidate ? $candidate->id : 'NULL';
        $request->validate([
            'national_id' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{5,20}$/', 'unique:equivalence_profiles,national_id,' . $candId],
        ], [
            'national_id.required' => 'الرقم الوطني أو رقم جواز السفر مطلوب.',
            'national_id.regex'    => 'يرجى إدخال الرقم الوطني (11 رقماً) أو رقم جواز السفر (أحرف إنكليزية وأرقام دون مسافات، من 5 إلى 20 خانة).',
            'national_id.unique'   => 'الرقم الوطني أو رقم جواز السفر المدخل مسجل مسبقاً لمرشح آخر في النظام.',
        ]);

        if ($candidate) {
            $candidate->update($request->only([
                'full_name',
                'father_name',
                'mother_name',
                'national_id',
                'dob',
                'gender',
                'job_title',
                'phone',
                'mobile',
                'email',
                'address'
            ]));
        }

        return redirect()->back()->with('success', 'تم تحديث البيانات الشخصية للمرشح بنجاح');
    }

    // Update or Create Education Section (Secondary, Master, PhD, Public Uni, etc.)
    public function updateEducation(Request $request, $appId)
    {
        $app = Application::findOrFail($appId);
        $request->validate([
            'new_attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);
        $educationId = $request->input('education_id');
        $levelId = $request->input('education_level_id');

        $data = array_filter($request->only([
            'country_id',
            'university_id',
            'university_other',
            'faculty',
            'department',
            'section_name',
            'general_specialization',
            'exact_specialization',
            'registration_date',
            'graduation_date',
            'grant_date',
            'defense_date',
            'rank',
            'supervisor',
            'supervisor_name',
            'thesis_title',
            'envoy_decision',
            'envoy_date',
            'experience_from_year',
            'experience_to_year',
            'notes',
        ]), function($v) { return $v !== null; });

        // السماح بمسح أو تحديث الاختصاص الدقيق بدقة بدون الخلط مع القسم
        if ($request->has('exact_specialization')) {
            $exactVal = trim((string) $request->input('exact_specialization', ''));
            $data['exact_specialization'] = $exactVal !== '' ? $exactVal : null;
            if (!$request->has('section_name')) {
                $data['section_name'] = $exactVal !== '' ? $exactVal : null;
            }
        }

        // 1. معالجة اسم الدولة إذا أُرسلت كـ Text Box (للإجازة)
        if ($request->filled('country_name')) {
            $cName = trim($request->input('country_name'));
            $country = LookupCountry::where('name', $cName)->first()
                ?: LookupCountry::create(['name' => $cName]);
            $data['country_id'] = $country->id;
        }

        // 2. معالجة اسم الجامعة إذا أُرسلت كـ Text Box (لماجستير الدكتوراه أو للإجازة)
        if ($request->filled('university_name')) {
            $uniName = trim($request->input('university_name'));
            $uni = LookupUniversity::where('name', $uniName)->first()
                ?: LookupUniversity::where('name', 'like', "%{$uniName}%")->first();

            if ($uni) {
                $data['university_id'] = $uni->id;
                $data['university_other'] = null;
            } else {
                $data['university_id'] = null;
                $data['university_other'] = $uniName;
                $data['university_text'] = $uniName;
            }
        } elseif ($request->filled('university_id')) {
            $data['university_other'] = null;
        }

        if ($educationId) {
            $ed = Education::findOrFail($educationId);
            $ed->update($data);
        } else {
            $data['application_id'] = $app->id;
            $data['education_level_id'] = $levelId;
            $ed = Education::create($data);
        }

        // 3. معالجة المرفق الجديد وحفظه بالرقم المعياري 28 (مرفقات أخرى)
        if ($request->hasFile('new_attachment')) {
            $file = $request->file('new_attachment');
            $path = $file->store('attachments/' . $app->id, 'public');

            $levelName = optional($ed->level)->name ?? '';
            $defaultNote = 'وثيقة مرفقة حديثاً من صفحة التعديل الإداري';
            if (str_contains($levelName, 'ماجستير') || $ed->education_level_id == 2) {
                $defaultNote = 'مرفق إضافي - درجة الماجستير';
            } elseif (str_contains($levelName, 'إجازة') || $ed->education_level_id == 1) {
                $defaultNote = 'مرفق إضافي - الإجازة الجامعية';
            } elseif (str_contains($levelName, 'دكتوراه') || $ed->education_level_id == 3) {
                $defaultNote = 'مرفق إضافي - درجة الدكتوراه';
            }

            \App\Models\EducationAttachment::create([
                'education_id'       => $ed->id,
                'attachment_type_id' => \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS,
                'file_path'          => $path,
                'notes'              => $request->input('attachment_notes', $defaultNote),
            ]);
        }

        return redirect()->back()->with('success', 'تم تحديث البيانات والمؤهل العلمي بنجاح');
    }
    /**
     * استعراض ملف المرفق مباشرة في المتصفح بصيغة PDF
     */
  /**
     * معاينة واستعراض ملف المرفق في المتصفح مباشرة
     */
    public function viewAttachment($id)
    {
        $attachment = \App\Models\EducationAttachment::findOrFail($id);
        $filePath = ltrim(str_replace('\\', '/', (string) $attachment->file_path), '/');

        $storageRoot = realpath(storage_path('app'));
        $fullPath = realpath(storage_path('app/public/' . $filePath))
            ?: realpath(storage_path('app/' . $filePath));

        if (!$fullPath || !$storageRoot || !str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
            abort(404, 'عذراً، الملف غير موجود على الخادم.');
        }

        $mime = mime_content_type($fullPath) ?: 'application/pdf';
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) ?: 'pdf';
        $displayName = 'preview_' . $attachment->id . '.' . $ext;

        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . $displayName . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
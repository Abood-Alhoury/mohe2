@if($drafts->count() > 0)
    <div class="table-responsive">
        <table class="drafts-official-table">
            <thead>
                <tr>
                    <th>رقم المعاملة</th>
                    <th>المرشح</th>
                    <th>مسار المعاملة</th>
                    <th>الكلية والقسم</th>
                    <th>الاكتمال</th>
                    <th>آخر تحديث</th>
                    <th class="text-start">الإجراءات</th>
                </tr>
            </thead>
            <tbody id="drafts-table-body">
                @foreach($drafts as $draft)
                    @php
                        $candidateName = optional($draft->candidate)->full_name;
                        if (!$candidateName || $candidateName === 'مسودة غير مكتملة') {
                            $candidateName = 'مرشح قيد الإدخال';
                        }
                        $nationalId = optional($draft->candidate)->national_id;
                        if ($nationalId && str_starts_with($nationalId, 'TMP-')) {
                            $nationalId = 'غير محدد';
                        }

                        $reqType = (string) ($draft->request_type ?? 'معاملة تعادل');
                        $reqTypeId = (int) $draft->request_type_id;
                        $isDoc = $reqTypeId === 3 || $reqTypeId === 7 || str_contains($reqType, 'دكتور') || str_contains($reqType, 'دكتورة');
                        $isFac = $reqTypeId === 4 || str_contains($reqType, 'سماح') || str_contains($reqType, 'تدريس');
                        $trackIcon = $isDoc ? 'fa-graduation-cap' : ($isFac ? 'fa-chalkboard-user' : 'fa-file-lines');

                        $primaryEd = $draft->educations
                            ? $draft->educations
                                ->filter(fn($e) => !empty($e->faculty) || !empty($e->department))
                                ->sortByDesc(fn($e) => in_array((int)$e->education_level_id, [1, 2, 3], true) ? (int)$e->education_level_id : 0)
                                ->first()
                            : null;
                        $displayFaculty = $draft->work_faculty ?: ($primaryEd?->faculty ?: null);
                        $displayDepartment = $draft->work_department ?: ($primaryEd?->department ?: null);
                        $facultyLine = trim(($displayFaculty ?: 'غير محددة') . ($displayDepartment ? ' - ' . $displayDepartment : ''));

                        $progress = 25;
                        if (!empty($draft->candidate) && $draft->candidate->full_name && $draft->candidate->full_name !== 'مسودة غير مكتملة') {
                            $progress += 25;
                        }
                        if (!empty($displayFaculty) || !empty($draft->new_uni_request_no)) {
                            $progress += 20;
                        }
                        if ($draft->educations && $draft->educations->count() > 0) {
                            $progress += 20;
                        }
                        $progress = min($progress, 90);

                        $searchCorpus = mb_strtolower($candidateName . ' ' . $nationalId . ' ' . $draft->id . ' ' . $draft->application_no . ' ' . $facultyLine . ' ' . $reqType);
                    @endphp

                    <tr class="draft-table-row" data-search-text="{{ $searchCorpus }}">
                        <td class="draft-ref-cell">
                            <span class="draft-ref-no">{{ $draft->application_no ?: ('Draft-' . $draft->id) }}</span>
                            @if($draft->application_no)
                                <span class="draft-ref-id">#{{ $draft->id }}</span>
                            @endif
                        </td>

                        <td>
                            <div class="draft-candidate-name" title="{{ $candidateName }}">{{ $candidateName }}</div>
                            <div class="draft-candidate-nid">{{ $nationalId ?: '—' }}</div>
                        </td>

                        <td>
                            <span class="draft-track-tag">
                                <i class="fa-solid {{ $trackIcon }}"></i>
                                <span>{{ $reqType }}</span>
                            </span>
                        </td>

                        <td>
                            <div class="draft-faculty-text" title="{{ $facultyLine }}">{{ $facultyLine }}</div>
                        </td>

                        <td>
                            <div class="draft-progress-cell" title="نسبة اكتمال البيانات {{ $progress }}%">
                                <div class="draft-progress-bar">
                                    <div class="draft-progress-fill" style="width: {{ $progress }}%;"></div>
                                </div>
                                <span class="draft-progress-pct">{{ $progress }}%</span>
                            </div>
                        </td>

                        <td class="draft-date-cell">
                            {{ $draft->updated_at ? $draft->updated_at->format('Y/m/d H:i') : '—' }}
                        </td>

                        <td class="text-start">
                            <div class="draft-actions-group">
                                <a href="{{ route('university.applications.edit', $draft->id) }}"
                                   class="btn-draft-resume"
                                   title="استكمال بيانات وإرسال الطلب">
                                    <i class="fa-solid fa-pen" style="font-size: 0.7rem;"></i>
                                    <span>استكمال</span>
                                </a>

                                <form action="{{ route('university.applications.delete_draft', $draft->id) }}"
                                      method="POST"
                                      class="m-0"
                                      onsubmit="return confirm('هل أنت متأكد من حذف المسودة رقم ({{ $draft->id }}) نهائياً؟ لا يمكن التراجع عن هذا الإجراء.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-draft-trash" title="حذف المسودة">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($drafts->hasPages())
        <div class="py-3 px-3 border-top d-flex justify-content-center bg-white">
            {{ $drafts->links() }}
        </div>
    @endif
@else
    <div class="drafts-empty-state">
        <div class="drafts-empty-icon">
            <i class="fa-regular fa-folder-open"></i>
        </div>
        <h5 class="drafts-empty-title">لا توجد مسودات محفوظة حالياً</h5>
        <p class="drafts-empty-desc">
            @if(!empty($search))
                لم يتم العثور على أي مسودة مطابقة لعبارة البحث: <strong>"{{ $search }}"</strong>.
            @else
                كافة المعاملات التي يتم حفظها مؤقتاً ستظهر هنا لتتمكن من استكمالها وإرسالها في أي وقت.
            @endif
        </p>

        <div class="d-flex align-items-center justify-content-center gap-2">
            @if(!empty($search))
                <a href="{{ route('university.drafts.index') }}" class="btn btn-sm btn-outline-secondary px-3">
                    <i class="fa-solid fa-rotate-left me-1"></i> عرض كافة المسودات
                </a>
            @elseif(empty($siteLocked) || !$siteLocked)
                <a href="{{ route('university.apply.options') }}" class="drafts-new-btn">
                    <i class="fa-solid fa-plus"></i> تقديم طلب جديد
                </a>
            @endif
        </div>
    </div>
@endif

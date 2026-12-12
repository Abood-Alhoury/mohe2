<!-- MOZHAKKARA OFFICIAL BLACK & WHITE A4 PAPER SNIPPET -->
@php
    $reqType = (string) ($application->request_type ?? '');
    $isForeignDoctorate = str_contains($reqType, 'دكتورة خارجية') || str_contains($reqType, 'دكتوراه خارجية');
    $isInternalDoctorate = !$isForeignDoctorate && (str_contains($reqType, 'دكتور') || str_contains($reqType, 'دكتورة'));
    $isAnyDoctorate = $isForeignDoctorate || $isInternalDoctorate;
    $isForeignMaster = !$isAnyDoctorate && (str_contains($reqType, 'ماجستير خارجي') || (str_contains($reqType, 'خارجي') && !str_contains($reqType, 'دكتور')) || str_contains($reqType, 'غير سوري'));
    $isFacultyPermission = !$isForeignMaster && !$isAnyDoctorate && (str_contains($reqType, 'سماح') || str_contains($reqType, 'هيئة تدريسية'));

    $govEd = $govEd ?? ($application->educations ? $application->educations->first(function($e) {
        return $e->thesis_title === 'عضو هيئة تدريسية في جامعة حكومية' || (optional($e->level)->name && str_contains(optional($e->level)->name, 'حكومية'));
    }) : null);

    if (!isset($phdEd) || str_contains($phdEd->thesis_title ?? '', 'هيئة تدريسية') || str_contains($phdEd->thesis_title ?? '', 'مركز بحوث')) {
        $phdEd = $application->educations ? $application->educations->first(function($e) {
            return $e->thesis_title === 'شهادة الدكتوراه'
                || ((optional($e->level)->name === 'دكتوراه' || (int) $e->education_level_id === 3)
                    && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية')
                    && !str_contains($e->thesis_title ?? '', 'مركز بحوث'));
        }) : null;
    }

    $residences = collect();
    if ($isForeignMaster && $masterEd && $masterEd->residences) {
        $residences = $masterEd->residences->sortBy('entry_date')->values();
    } elseif ($phdEd && $phdEd->residences && $phdEd->residences->count() > 0) {
        $residences = $phdEd->residences->sortBy('entry_date')->values();
    }
    $showResidencesSection = $isForeignMaster || $isForeignDoctorate || !empty($application->is_residence_exempt) || $residences->count() > 0;
    $staySummary = $showResidencesSection ? \App\Models\Application::calculateResidenceSummary($residences) : null;
@endphp

<div class="moz-wrapper" id="mozA4Wrapper">
<div class="moz-fit-inner" id="mozA4Inner">
    {{-- الترويسة الرسمية ثلاثية الأعمدة بالأبيض والأسود --}}
    <table class="moz-header-table">
        <tr>
            <td class="moz-hdr-ar">
                <div>الجمهورية العربية السورية</div>
                <div>مجلس التعليم العالي</div>
            </td>
            <td class="moz-hdr-emblem">
                <img src="{{ asset('assets/syrian_eagle_gold.png') }}?v=20261210" alt="شعار الجمهورية العربية السورية">
            </td>
            <td class="moz-hdr-en" dir="ltr">
                <div>Syrian Arab Republic</div>
                <div>Council of Higher Education</div>
            </td>
        </tr>
    </table>

    {{-- عنوان المذكرة --}}
    <div class="moz-title-box">
        <div class="moz-title">مذكرة عرض بيانات المرشح</div>
        <div class="moz-subtitle">{{ $reqType ?: 'معادلة شهادة علمية' }}</div>
    </div>

    {{-- شريط بيانات الطلب الأساسية --}}
    <table class="moz-meta-strip">
        <tr>
            <td class="ml"><i class="fa-solid fa-hashtag ms-1"></i> رقم الطلب :</td>
            <td class="mv" style="font-family: monospace; font-size: 12px;">{{ $application->application_no ?? ('#' . $application->id) }}</td>
            <td class="ml"><i class="fa-regular fa-calendar ms-1"></i> تاريخ الطلب :</td>
            <td class="mv">{{ format_sys_date($application->created_at ?? now()) }}</td>
        </tr>
        <tr>
            <td class="ml"><i class="fa-solid fa-file-lines ms-1"></i> نوع الطلب :</td>
            <td class="mv">{{ $reqType ?: 'تعادل شهادة' }}</td>
            <td class="ml"><i class="fa-solid fa-building-columns ms-1"></i> الجامعة الطالبة :</td>
            <td class="mv">{{ optional($application->workUniversity)->name ?? '---' }}</td>
        </tr>
        @if($application->new_uni_request_no || $application->new_uni_request_date || $application->work_faculty || $application->work_department)
        <tr>
            <td class="ml"><i class="fa-solid fa-envelope-open-text ms-1"></i> كتاب الجامعة :</td>
            <td class="mv">
                @if($application->new_uni_request_no || $application->new_uni_request_date)
                    رقم ({{ $application->new_uni_request_no ?: '---' }}) — تاريخ {{ format_sys_date($application->new_uni_request_date) }}
                @else
                    ---
                @endif
            </td>
            <td class="ml"><i class="fa-solid fa-sitemap ms-1"></i> الكلية / القسم :</td>
            <td class="mv">{{ $application->work_faculty ?: '---' }}{{ $application->work_department ? (' — ' . $application->work_department) : '' }}</td>
        </tr>
        @endif
    </table>

    {{-- 1. البيانات الشخصية للمرشح --}}
    <div class="moz-section">
        <span><i class="fa-solid fa-user"></i> أولاً: البيانات الشخصية للمرشح</span>
    </div>
    <div class="cname">الاسم الكامل للمرشح : {{ $candidate->full_name ?? '---' }}</div>
    <table class="mt">
        <tr>
            <td class="l">الرقم الوطني :</td>
            <td class="v" style="font-weight: 700; font-family: monospace;">{{ $candidate->national_id ?? '---' }}</td>
            <td class="l">الجنسية :</td>
            <td class="v">{{ $candidate->is_syrian ? 'سورية' : (optional($candidate->nationality)->name ?? 'غير سورية') }}</td>
        </tr>
        <tr>
            <td class="l">تاريخ الميلاد :</td>
            <td class="v">{{ format_sys_date($candidate->dob) }}</td>
            <td class="l">الصفة / الوظيفة :</td>
            <td class="v">{{ $isFacultyPermission ? (optional($govEd)->rank ?? $candidate->job_title ?? 'عضو هيئة تدريسية') : ($candidate->job_title ?: '---') }}</td>
        </tr>
        <tr>
            <td class="l">رقم الجوال :</td>
            <td class="v">{{ $candidate->mobile ?: '---' }}</td>
            <td class="l">رقم الهاتف :</td>
            <td class="v">{{ $candidate->phone ?: '---' }}</td>
        </tr>
        <tr>
            <td class="l">البريد الإلكتروني :</td>
            <td class="v">{{ $candidate->email ?: '---' }}</td>
            <td class="l">العنوان التفصيلي :</td>
            <td class="v">{{ $candidate->address ?: '---' }}</td>
        </tr>
    </table>

    {{-- بيانات التعيين في الجامعة الحكومية (لمعاملة السماح بالتدريس فقط) --}}
    @if($isFacultyPermission)
        <div class="moz-section">
            <span><i class="fa-solid fa-landmark"></i> ثانياً: بيانات التعيين في الجامعة الحكومية السورية</span>
        </div>
        <table class="mt">
            <tr>
                <td class="l">الجامعة الحكومية :</td>
                <td class="v" style="font-weight: 700;">{{ $govEd?->university?->name ?? $govEd?->university_other ?? '---' }}</td>
                <td class="l">الرتبة الأكاديمية :</td>
                <td class="v" style="font-weight: 700;">{{ optional($govEd)->rank ?? 'مدرس' }}</td>
            </tr>
            <tr>
                <td class="l">الكلية :</td>
                <td class="v">{{ optional($govEd)->faculty ?: optional($govEd)->general_specialization ?: '---' }}</td>
                <td class="l">القسم :</td>
                <td class="v">{{ optional($govEd)->department ?: optional($govEd)->exact_specialization ?: '---' }}</td>
            </tr>
        </table>
    @endif

    {{-- 2. الشهادة الثانوية (البكالوريا) --}}
    @if(!$isFacultyPermission && $highSchoolEd)
        <div class="moz-section">
            <span><i class="fa-solid fa-school"></i> معلومات الشهادة الثانوية (البكالوريا)</span>
        </div>
        <table class="mt">
            <tr>
                <td class="l">بلد المنح :</td>
                <td class="v">{{ optional($highSchoolEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">الفرع / النوع :</td>
                <td class="v">{{ $highSchoolEd->section_name ?: ($highSchoolEd->general_specialization ?: ($highSchoolEd->type_or_faculty ?: 'علمي')) }}</td>
            </tr>
            <tr>
                <td class="l">تاريخ / سنة المنح :</td>
                <td class="v">{{ format_sys_date($highSchoolEd->grant_date) }}</td>
                @if(!$isAnyDoctorate && ($highSchoolEd->notes || $highSchoolEd->decision_no))
                    <td class="l">قرار المعادلة :</td>
                    <td class="v">{{ $highSchoolEd->notes ?: $highSchoolEd->decision_no }}</td>
                @else
                    <td class="l">ملاحظات :</td>
                    <td class="v">{{ $isAnyDoctorate ? '---' : ($highSchoolEd->notes ?: '---') }}</td>
                @endif
            </tr>
        </table>
    @endif

    {{-- 3. الإجازة الجامعية الأولى (البكالوريوس) --}}
    @if(!$isFacultyPermission && $bachelorEd)
        <div class="moz-section">
            <span><i class="fa-solid fa-graduation-cap"></i> معلومات الإجازة الجامعية الأولى (البكالوريوس)</span>
        </div>
        <table class="mt">
            <tr>
                <td class="l">بلد المنح :</td>
                <td class="v">{{ optional($bachelorEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">الجامعة المانحة :</td>
                <td class="v" style="font-weight: 700;">{{ optional($bachelorEd->university)->name ?? ($bachelorEd->university_other ?? '---') }}</td>
            </tr>
            <tr>
                <td class="l">الكلية :</td>
                <td class="v">{{ $bachelorEd->faculty ?: ($bachelorEd->general_specialization ?: '---') }}</td>
                <td class="l">القسم / الاختصاص :</td>
                <td class="v">{{ $bachelorEd->exact_specialization ?: ($bachelorEd->department ?: ($bachelorEd->section_name ?: '---')) }}</td>
            </tr>
            <tr>
                <td class="l">تاريخ المنح :</td>
                <td class="v">{{ format_sys_date($bachelorEd->grant_date) }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ $bachelorEd->rank_or_grade ?: '---' }}</td>
            </tr>
        </table>
    @endif

    {{-- 4. دبلوم الدراسات العليا / التأهيل والتخصص (إن وُجد) --}}
    @if($diplomaEd)
        <div class="moz-section">
            <span><i class="fa-solid fa-certificate"></i> معلومات دبلوم الدراسات العليا / التأهيل والتخصص</span>
        </div>
        <table class="mt">
            <tr>
                <td class="l">الجامعة والكلية :</td>
                <td class="v">{{ optional($diplomaEd->university)->name ?? ($diplomaEd->university_other ?? '---') }}{{ $diplomaEd->faculty ? (' — ' . $diplomaEd->faculty) : '' }}</td>
                <td class="l">الاختصاص :</td>
                <td class="v">{{ $diplomaEd->exact_specialization ?: ($diplomaEd->department ?: ($diplomaEd->section_name ?: '---')) }}</td>
            </tr>
            <tr>
                <td class="l">تاريخ المنح :</td>
                <td class="v">{{ format_sys_date($diplomaEd->grant_date) }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ $diplomaEd->rank_or_grade ?: '---' }}</td>
            </tr>
        </table>
    @endif

    {{-- 5. معلومات درجة الماجستير --}}
    @if($masterEd)
        <div class="moz-section">
            <span><i class="fa-solid fa-book-open"></i> معلومات درجة الماجستير</span>
        </div>
        <table class="mt">
            <tr>
                <td class="l">بلد الدراسة :</td>
                <td class="v">{{ optional($masterEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">الجامعة المانحة :</td>
                <td class="v" style="font-weight: 700;">{{ $masterEd->university_other ?: (optional($masterEd->university)->name ?? '---') }}</td>
            </tr>
            <tr>
                <td class="l">الكلية :</td>
                <td class="v">{{ $masterEd->faculty ?: '---' }}</td>
                <td class="l">القسم :</td>
                <td class="v">{{ $masterEd->department ?: '---' }}</td>
            </tr>
            <tr>
                <td class="l">الاختصاص العام :</td>
                <td class="v">{{ $masterEd->general_specialization ?: '---' }}</td>
                <td class="l">الاختصاص الدقيق :</td>
                <td class="v" style="font-weight: 700;">{{ $masterEd->exact_specialization ?: ($masterEd->section_name ?: '---') }}</td>
            </tr>
            @if($masterEd->registration_date || $masterEd->defense_date)
            <tr>
                <td class="l">تاريخ التسجيل :</td>
                <td class="v">{{ format_sys_date($masterEd->registration_date) }}</td>
                <td class="l">تاريخ المناقشة :</td>
                <td class="v">{{ format_sys_date($masterEd->defense_date) }}</td>
            </tr>
            @endif
            <tr>
                <td class="l">تاريخ المنح :</td>
                <td class="v">{{ format_sys_date($masterEd->grant_date) }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ $masterEd->rank_or_grade ?: '---' }}</td>
            </tr>
            @if($masterEd->supervisor_name || $masterEd->supervisor)
            <tr>
                <td class="l">الأستاذ المشرف :</td>
                <td colspan="3">{{ $masterEd->supervisor_name ?? $masterEd->supervisor }}</td>
            </tr>
            @endif
            @if($masterEd->thesis_title)
            <tr>
                <td class="l">عنوان الرسالة :</td>
                <td colspan="3" style="font-weight: 700;">{{ $masterEd->thesis_title }}</td>
            </tr>
            @endif
            @if($masterEd->notes)
            <tr>
                <td class="l">قرار معادلة الماجستير :</td>
                <td colspan="3">{{ $masterEd->notes }}</td>
            </tr>
            @endif
        </table>
    @endif

    {{-- 6. معلومات درجة الدكتوراه --}}
    @if($phdEd)
        <div class="moz-section">
            <span><i class="fa-solid fa-award"></i> معلومات درجة الدكتوراه</span>
        </div>
        <table class="mt">
            <tr>
                <td class="l">بلد الدراسة :</td>
                <td class="v">{{ optional($phdEd->country)->name ?? 'سوريا' }}</td>
                <td class="l">الجامعة المانحة :</td>
                <td class="v" style="font-weight: 700;">{{ $phdEd->university_other ?: (optional($phdEd->university)->name ?? '---') }}</td>
            </tr>
            <tr>
                <td class="l">الكلية :</td>
                <td class="v">{{ $phdEd->faculty ?: ($phdEd->general_specialization ?: '---') }}</td>
                <td class="l">القسم :</td>
                <td class="v">{{ $phdEd->department ?: '---' }}</td>
            </tr>
            <tr>
                <td class="l">الاختصاص العام :</td>
                <td class="v">{{ $phdEd->general_specialization ?: '---' }}</td>
                <td class="l">الاختصاص الدقيق :</td>
                <td class="v" style="font-weight: 700;">{{ $phdEd->exact_specialization ?: ($phdEd->section_name ?: '---') }}</td>
            </tr>
            @if($phdEd->registration_date || $phdEd->defense_date)
            <tr>
                <td class="l">تاريخ التسجيل :</td>
                <td class="v">{{ format_sys_date($phdEd->registration_date) }}</td>
                <td class="l">تاريخ المناقشة :</td>
                <td class="v">{{ format_sys_date($phdEd->defense_date) }}</td>
            </tr>
            @endif
            <tr>
                <td class="l">تاريخ المنح :</td>
                <td class="v">{{ format_sys_date($phdEd->grant_date) }}</td>
                <td class="l">التقدير / المعدل :</td>
                <td class="v">{{ $phdEd->rank_or_grade ?: '---' }}</td>
            </tr>
            @if($phdEd->supervisor_name)
            <tr>
                <td class="l">الأستاذ المشرف :</td>
                <td colspan="3">{{ $phdEd->supervisor_name }}</td>
            </tr>
            @endif
            @if($phdEd->thesis_title && $phdEd->thesis_title !== 'شهادة الدكتوراه')
            <tr>
                <td class="l">عنوان الأطروحة :</td>
                <td colspan="3" style="font-weight: 700;">{{ $phdEd->thesis_title }}</td>
            </tr>
            @endif
        </table>
    @endif

    {{-- 7. حركات الإقامة ببلد الدراسة (للمعاملات الخارجية أو عند وجودها) --}}
    @if($showResidencesSection)
        <div class="moz-section">
            <span><i class="fa-solid fa-passport"></i> بيان حركات الإقامة ببلد الدراسة</span>
            @if(!empty($application->is_residence_exempt))
                <span class="moz-section-badge">معفى من شرط الإقامة (تخصص نظري / دراسة عن بُعد)</span>
            @elseif($staySummary)
                <span class="moz-section-badge">
                    إجمالي الإقامة: {{ $staySummary['years'] }} سنة و {{ $staySummary['months'] }} شهر و {{ $staySummary['days'] }} يوم ({{ $staySummary['total_days'] ?? 0 }} يوماً)
                </span>
            @endif
        </div>

        @if($residences->count() > 0)
            <table class="ct">
                <thead>
                    <tr>
                        <th style="width: 6%;">#</th>
                        <th style="width: 14%;">تاريخ الدخول</th>
                        <th style="width: 17%;">منفذ الدخول</th>
                        <th style="width: 14%;">تاريخ الخروج</th>
                        <th style="width: 17%;">منفذ الخروج</th>
                        <th style="width: 10%;">الصفحة</th>
                        <th style="width: 22%;">المدة المحسوبة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($residences as $idx => $res)
                        @php
                            $inD = \Carbon\Carbon::parse($res->entry_date);
                            $outD = \Carbon\Carbon::parse($res->exit_date);
                            $diff = ($inD && $outD && $outD->gte($inD)) ? $inD->diff($outD) : null;
                        @endphp
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><strong>{{ format_sys_date($res->entry_date) }}</strong></td>
                            <td>{{ $res->entry_airport ?: '---' }}</td>
                            <td><strong>{{ format_sys_date($res->exit_date) }}</strong></td>
                            <td>{{ $res->exit_airport ?: '---' }}</td>
                            <td>{{ $res->page_number ?: '---' }}</td>
                            <td><strong>{{ $diff ? "{$diff->y} سنة و {$diff->m} شهر و {$diff->d} يوم" : '---' }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif(empty($application->is_residence_exempt))
            <div class="wblock">لا توجد حركات إقامة مسجلة لهذه المعاملة.</div>
        @endif
    @endif

    {{-- 8. بيان فترات الخبرة التدريسية المعتمدة (عند وجودها) --}}
    @if($application->experiences && $application->experiences->count() > 0)
        @php
            $expDays = $application->total_experience_days;
            $expYears = floor($expDays / 365);
            $expMonths = floor(($expDays % 365) / 30);
            $expRemDays = ($expDays % 365) % 30;
            $isTheoretical = $application->has_two_years_experience;
        @endphp
        <div class="moz-section">
            <span><i class="fa-solid fa-chalkboard-user"></i> بيان فترات الخبرة التدريسية المعتمدة</span>
            <span class="moz-section-badge">
                الإجمالي: {{ $expYears }} سنة و {{ $expMonths }} شهر و {{ $expRemDays }} يوم ({{ $expDays }} يوماً)
                — {{ $isTheoretical ? 'مستوفي شرط السنتين (نظري)' : 'تطبيقي' }}
            </span>
        </div>
        <table class="ct">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 20%;">الجامعة</th>
                    <th style="width: 16%;">الكلية</th>
                    <th style="width: 15%;">القسم</th>
                    <th style="width: 12%;">الاختصاص العام</th>
                    <th style="width: 10%;">من تاريخ</th>
                    <th style="width: 10%;">إلى تاريخ</th>
                    <th style="width: 12%;">المدة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($application->experiences as $idx => $exp)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $exp->university_display_name ?: '---' }}</strong></td>
                        <td>{{ $exp->faculty ?: '---' }}</td>
                        <td>{{ $exp->department ?: ($exp->role_or_subject ?: '---') }}</td>
                        <td>{{ $exp->general_specialization ?: '---' }}</td>
                        <td>{{ format_sys_date($exp->start_date) }}</td>
                        <td>{{ format_sys_date($exp->end_date) }}</td>
                        <td><strong>{{ $exp->formatted_duration }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- البيانات الإضافية المخصّصة (إن وُجدت في إعدادات المعاملة) --}}
    @php
        $customFieldsList = collect(is_array($application->custom_fields_data ?? null) ? $application->custom_fields_data : [])
            ->filter(fn ($entry) => is_array($entry) && trim((string) ($entry['value'] ?? '')) !== '')
            ->values();
    @endphp
    @if($customFieldsList->isNotEmpty())
        <div class="moz-section">
            <span><i class="fa-solid fa-list-ul"></i> بيانات إضافية معتمدة للمعاملة</span>
        </div>
        <table class="mt">
            @foreach($customFieldsList->chunk(2) as $pair)
                <tr>
                    @foreach($pair as $cfItem)
                        <td class="l">{{ $cfItem['label'] ?? 'بيان إضافي' }} :</td>
                        <td class="v">{{ $cfItem['value'] ?? '---' }}</td>
                    @endforeach
                    @if($pair->count() === 1)
                        <td class="l"></td>
                        <td class="v"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    {{-- التذييل الرسمي: إقرار المرشح + التوقيع + تاريخ الطلب وتاريخ التوقيع --}}
    <div class="moz-footer">
        <div class="moz-declaration">
            <i class="fa-solid fa-check-double ms-1"></i>
            أقرّ أنا المرشح المذكور أعلاه بصحة كافة البيانات والمعلومات الشخصية والأكاديمية الواردة في هذه المذكرة، وأتحمل كامل المسؤولية القانونية عن دقتها، وأتعهّد بإبراز هذه المذكرة موقّعة أصولاً عند حضور المقابلة.
        </div>
        <table class="moz-sign-table">
            <tr>
                <td style="width: 55%; text-align: right;">
                    <div style="font-weight: 700; font-size: 12px;">
                        <i class="fa-solid fa-pen-nib ms-1"></i> توقيع المرشح (العارض) :
                    </div>
                    <div style="font-size: 11px; margin-top: 3px;">الاسم الثلاثي: <strong>{{ $candidate->full_name ?? '---' }}</strong></div>
                    <div class="moz-sign-line"></div>
                    <div style="font-size: 10px; color: #333333; margin-top: 3px;">(توقيع المرشح بخط اليد)</div>
                </td>
                <td style="width: 45%; text-align: left;">
                    <div style="font-weight: 700; font-size: 12px;">
                        <i class="fa-regular fa-calendar-check ms-1"></i> تاريخ تقديم الطلب :
                        <span style="font-family: monospace; font-size: 12px;">{{ format_sys_date($application->created_at ?? now()) }}</span>
                    </div>
                    <div style="font-weight: 700; font-size: 11px; margin-top: 10px;">
                        تاريخ التوقيع : <span style="display: inline-block; min-width: 110px; border-bottom: 1.5px dotted #000000;">&nbsp;</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
</div>

<script>
(function() {
    function fitMozhakkaraToSingleA4() {
        const wrapper = document.getElementById('mozA4Wrapper');
        const inner = document.getElementById('mozA4Inner');
        if (!wrapper || !inner) return;

        // إعادة التعيين قبل القياس
        wrapper.classList.remove('moz-compact-1', 'moz-compact-2');
        inner.style.transform = '';
        inner.style.width = '';

        const getAvailableHeight = () => {
            const style = window.getComputedStyle(wrapper);
            const padTop = parseFloat(style.paddingTop) || 0;
            const padBot = parseFloat(style.paddingBottom) || 0;
            return wrapper.clientHeight - padTop - padBot - 2;
        };

        // الخطوة 1: التضييق التلقائي الأول عند تجاوز ارتفاع صفحة A4 واحدة
        if (inner.scrollHeight > getAvailableHeight()) {
            wrapper.classList.add('moz-compact-1');
        }

        // الخطوة 2: التضييق التلقائي الثاني عند كثافة البيانات العالية
        if (inner.scrollHeight > getAvailableHeight()) {
            wrapper.classList.remove('moz-compact-1');
            wrapper.classList.add('moz-compact-2');
        }

        // الخطوة 3: ضبط نسبي دقيق للمقياس إذا تجاوز المحتوى الاستثنائي ارتفاع الورقة
        const avail = getAvailableHeight();
        const contentH = inner.scrollHeight;
        if (contentH > avail && avail > 100) {
            const scale = Math.max(0.55, (avail / contentH) * 0.99);
            inner.style.transform = `scale(${scale.toFixed(4)})`;
            inner.style.width = `${(100 / scale).toFixed(3)}%`;
        }
    }

    document.addEventListener('DOMContentLoaded', fitMozhakkaraToSingleA4);
    window.addEventListener('load', fitMozhakkaraToSingleA4);
    window.addEventListener('resize', fitMozhakkaraToSingleA4);
    window.addEventListener('beforeprint', fitMozhakkaraToSingleA4);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fitMozhakkaraToSingleA4);
    }
})();
</script>

@php
    $useIndian = (($data['numeral_style'] ?? 'indian') === 'indian');
    $enDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $arDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $fmt = fn($s) => $useIndian ? str_replace($enDigits, $arDigits, (string) $s) : (string) $s;

    $decNoRaw = trim((string) ($data['decision_no'] ?? ''));
    $decNoDisp = $decNoRaw !== '' ? $fmt($decNoRaw) : '........';
    $decDateDisp = $fmt(trim((string) ($data['decision_date'] ?? date('j/n/Y'))));
    $candPrefix = trim((string) ($data['candidate_for_prefix'] ?? 'للسيد الدكتور'));
    $candName = trim((string) ($data['candidate_name'] ?? '---'));
    $candHolder = trim((string) ($data['candidate_holder_word'] ?? 'الحائز'));
    $candSpec = trim((string) ($data['candidate_spec'] ?? '---'));
    $candNominee = trim((string) ($data['candidate_nominee_word'] ?? 'المرشح'));
    $secName = trim((string) ($data['secretary_name'] ?? ''));
    $officials = \App\Models\SiteSetting::officials();
    $secTitle = trim((string) ($data['secretary_title'] ?? $officials['secretary_title']));
    $countryAr = trim((string) ($data['country_header_ar'] ?? $officials['country_header_ar']));
    $councilAr = trim((string) ($data['council_header_ar'] ?? $officials['council_header_ar']));
    $countryEn = trim((string) ($data['country_header_en'] ?? $officials['country_header_en']));
    $councilEn = trim((string) ($data['council_header_en'] ?? $officials['council_header_en']));
    $doctors = $data['doctors'] ?? [];
@endphp

@foreach($scopes as $scope)
    @if($scope === 'main')
        <div class="sp-pdf-sheet">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;" border="0">
                <tr>
                    <td style="width: 36%; text-align: center; vertical-align: top; font-size: 15pt; font-weight: 700; line-height: 1.4;">
                        {{ $countryAr }}<br>
                        {{ $councilAr }}
                    </td>
                    <td style="width: 28%; text-align: center; vertical-align: top;">
                        @if(!empty($logoDataUri))
                            <img src="{{ $logoDataUri }}" alt="الشعار الرسمي" style="width: 82px; opacity: 0.35; object-fit: contain;">
                        @endif
                    </td>
                    <td dir="ltr" style="width: 36%; text-align: center; vertical-align: top; font-size: 11.5pt; font-weight: 700; line-height: 1.4;">
                        {{ $countryEn }}<br>
                        {{ $councilEn }}
                    </td>
                </tr>
            </table>

            <div style="text-align: center; font-size: 17pt; font-weight: 700; margin: 6px 0 14px 0;">
                القرار رقم / <span style="color: #000000;">{{ $decNoDisp }}</span> / ل.ف
            </div>

            <div style="font-size: 15.5pt; line-height: 1.55; margin-bottom: 8px;">
                <div style="font-weight: 700; margin-bottom: 4px; text-decoration: underline;">{{ $secTitle }}:</div>
                <div>بناءً على أحكام قانون تنظيم الجامعات رقم {{ $fmt('6') }} لعام {{ $fmt('2006') }} م وتعديلاته.</div>
                <div>وعلى أحكام اللائحة التنفيذية لقانون تنظيم الجامعات رقم {{ $fmt('250') }} لعام {{ $fmt('2006') }} م وتعديلاتها.</div>
                <div>وعلى قرار مجلس التعليم العالي رقم {{ $fmt('317') }} تاريخ {{ $fmt('10/8/2015') }} م.</div>
                <div>وعلى قرار مجلس التعليم العالي رقم {{ $fmt('233') }} تاريخ {{ $fmt('26/2/2017') }} م.</div>
            </div>

            <div style="text-align: center; font-size: 16pt; font-weight: 700; text-decoration: underline; margin: 10px 0;">
                يقرر الآتي:
            </div>

            <div style="font-size: 15.5pt; margin-bottom: 6px;">
                <strong>المادة {{ $fmt('1') }}-</strong> تؤلف لجنة علمية من:
            </div>

            <table class="sp-comm-table">
                <thead>
                    <tr>
                        <th style="width: 38%;">الاسم</th>
                        <th style="width: 38%;">الكلية</th>
                        <th style="width: 24%;">النتيجة</th>
                    </tr>
                </thead>
                <tbody>
                    @for($i = 0; $i < 3; $i++)
                        @php $d = $doctors[$i] ?? ['name' => '---', 'college' => '---']; @endphp
                        <tr>
                            <td style="color: #000000; font-weight: 700;">{{ $d['name'] ?? '---' }}</td>
                            <td style="color: #000000;">{{ $d['college'] ?? '---' }}</td>
                            <td></td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div style="font-size: 15.5pt; line-height: 1.75; text-align: justify; margin: 12px 0;">
                <strong><u>مهمتها :</u></strong>
                فحص الإنتاج العلمي
                {{ $candPrefix }}
                <strong style="color: #000000;">{{ $candName }}</strong>
                {{ $candHolder }}
                على شهادة الدكتوراه في اختصاص
                <strong style="color: #000000;">{{ $candSpec }}</strong>
                {{ $candNominee }}
                للتعيين في عضو هيئة التدريس بالجامعات السورية الخاصة.
            </div>

            <div style="font-size: 15.5pt; line-height: 1.7; margin-top: 10px;">
                <div><strong>المادة {{ $fmt('2') }}-</strong> تكلف اللجنة بإنجاز مهمتها من تاريخ تبليغ القرار.</div>
                <div><strong>المادة {{ $fmt('3') }}-</strong> تتقاضى اللجنة المكافأة المحددة لذلك.</div>
                <div><strong>المادة {{ $fmt('4') }}-</strong> يبلغ هذا القرار من يلزم لتنفيذه.</div>
            </div>

            @if($secName !== '')
                <div style="margin-top: 28px; display: flex; justify-content: flex-end;">
                    <div style="text-align: center; width: 240px; font-size: 16pt; font-weight: 700; line-height: 1.8;">
                        <div>{{ $secTitle }}</div>
                        <div>{{ $secName }}</div>
                    </div>
                </div>
            @endif

            <div style="position: absolute; bottom: 13mm; left: 20mm; font-size: 14pt; font-weight: 700; color: #000000;">
                {{ $decDateDisp }}
            </div>
        </div>
    @elseif(str_starts_with($scope, 'branch_'))
        @php
            $idx = max(0, ((int) str_replace('branch_', '', $scope)) - 1);
            $doc = $doctors[$idx] ?? ['name' => '---', 'college' => '---'];
        @endphp
        <div class="sp-pdf-sheet">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;" border="0">
                <tr>
                    <td style="width: 38%; text-align: right; vertical-align: top; font-size: 15pt; font-weight: 700; line-height: 1.55;">
                        {{ $countryAr }}<br>
                        {{ $councilAr }}<br>
                        الرقم : <span>{{ $decNoDisp }}</span> / ل.ف<br>
                        التاريخ : <span>{{ $decDateDisp }}</span> م
                    </td>
                    <td style="width: 24%; text-align: center; vertical-align: top;">
                        @if(!empty($logoDataUri))
                            <img src="{{ $logoDataUri }}" alt="الشعار الرسمي" style="width: 82px; opacity: 0.35; object-fit: contain;">
                        @endif
                    </td>
                    <td dir="ltr" style="width: 38%; text-align: left; vertical-align: top; font-size: 11.5pt; font-weight: 700; line-height: 1.4;">
                        {{ $countryEn }}<br>
                        {{ $councilEn }}
                    </td>
                </tr>
            </table>

            <div style="text-align: center; font-size: 16pt; font-weight: 700; line-height: 1.6; margin: 10px 0 14px 0;">
                <div>{{ $doc['name'] ?? '---' }}</div>
                <div>{{ $doc['college'] ?? '---' }}</div>
            </div>

            <div style="font-size: 15pt; line-height: 1.75; text-align: justify; margin-bottom: 10px;">
                إشارة إلى القرار رقم / <span>{{ $decNoDisp }}</span> / ل.ف تاريخ
                <span>{{ $decDateDisp }}</span> م. المتضمن تأليف لجنة فحص الإنتاج العلمي
                <span>{{ $candPrefix }}</span>
                <strong>{{ $candName }}</strong>
                <span>{{ $candNominee }}</span>
                للتعيين في عضوية هيئة التدريس بالجامعات السورية الخاصة
                <br>
                يرجى موافاتنا بتقرير مفصل عن الإنتاج العلمي <u><strong>إلكترونياً</strong></u> يتضمن الإجابة عن الفقرات الآتية:
            </div>

            <div style="font-size: 14.5pt; line-height: 1.7; padding-right: 14px; margin-bottom: 12px;">
                <div>{{ $fmt('1') }} – هل اتبع الباحث منهجية علمية صحيحة ؟</div>
                <div>{{ $fmt('2') }} – الأصالة والابتكار وعمق المناقشة.</div>
                <div>{{ $fmt('3') }} – سلامة اللغة ودقة التعبير.</div>
                <div>{{ $fmt('4') }} – التوثيق ومدى شمولية المراجع وحداثتها.</div>
                <div>{{ $fmt('5') }} – النقاط السلبية في البحث.</div>
                <div>{{ $fmt('6') }} – أهمية النتائج التي توصل إليها الباحث (تمثيل هذه النتائج)</div>
            </div>

            <div style="font-size: 15pt; font-weight: 700; margin: 12px 0 18px 0;">
                <u>النتيجة :</u> إن هذا الإنتاج العلمي يرقى [ &nbsp;&nbsp; ] &nbsp;&nbsp; لا يرقى [ &nbsp;&nbsp; ] بصاحبه للتعيين في الوظيفة المرشح إليها – واللجنة الرأي
            </div>

            <div style="font-size: 14pt; line-height: 1.65; margin-top: 14px;">
                <div style="font-weight: 700; text-decoration: underline;">ملاحظات :</div>
                <div>- الرجاء تسليم التقرير من قبلكم شخصياً إلينا (باليد) ليتسنى لنا تسليمكم المكافأة الخاصة بالتقرير مباشرة.</div>
                <div>- في حال اعتذاركم عن فحص الإنتاج العلمي يرجى إرجاع الأطروحة لإرسالها إلى مقيم آخر.</div>
            </div>

            <div style="text-align: center; font-size: 15pt; font-weight: 700; margin-top: 14px;">
                شاكرين حسن تعاونكم
            </div>

            @if($secName !== '')
                <div style="margin-top: 18px; display: flex; justify-content: flex-end;">
                    <div style="text-align: center; width: 240px; font-size: 15.5pt; font-weight: 700; line-height: 1.75;">
                        <div>{{ $secTitle }}</div>
                        <div>{{ $secName }}</div>
                    </div>
                </div>
            @endif
        </div>
    @endif
@endforeach

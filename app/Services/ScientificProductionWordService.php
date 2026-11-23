<?php

namespace App\Services;

use App\Models\ScientificProductionCommittee;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class ScientificProductionWordService
{
    private string $mainTemplatePath;
    private string $branchTemplatePath;

    public function __construct()
    {
        $this->mainTemplatePath = resource_path('templates/scientific_production/main_template.docx');
        $this->branchTemplatePath = resource_path('templates/scientific_production/branch_template.docx');
    }

    /**
     * توليد ملفات الوورد الـ 4 (القرار الرئيسي + 3 كتب فرعية) وضغطها في ملف ZIP باسم المرشح ورقم الطلب
     */
    public function generatePackageZip(ScientificProductionCommittee $committee): string
    {
        $committee->loadMissing(['application.candidate', 'activeEvaluators.facultyMember']);
        $application = $committee->application;
        $candidate = $application->candidate;

        $evaluators = $committee->activeEvaluators->values();
        if ($evaluators->count() < 3) {
            throw new \RuntimeException('يجب أن تضم اللجنة 3 مقيمين نشطين قبل توليد ملفات الوورد.');
        }

        $packageDirRel = 'scientific_production/packages/' . $application->id . '/round_' . $committee->round_number;
        $packageDirAbs = storage_path('app/public/' . $packageDirRel);
        if (!is_dir($packageDirAbs)) {
            mkdir($packageDirAbs, 0777, true);
        }

        // توليد الورقة الرئيسية
        $mainFileName = $this->sanitizeFilename('قرار رقم ' . $committee->decision_no . ' - الرئيسي') . '.docx';
        $mainAbsPath = $packageDirAbs . DIRECTORY_SEPARATOR . $mainFileName;
        $this->buildMainDocument($committee, $evaluators, $mainAbsPath);

        // توليد الأوراق الفرعية الثلاثة
        $generatedFiles = [$mainAbsPath => $mainFileName];
        foreach ($evaluators as $eval) {
            $prefix = $eval->facultyMember?->title_prefix ?? 'السيد الدكتور';
            $rawName = preg_replace('/^(السيدة الدكتورة|السيد الدكتور|الدكتورة|الدكتور)\s+/u', '', $eval->evaluator_name_snapshot);
            $subFileName = $this->sanitizeFilename($prefix . ' ' . $rawName) . '.docx';
            // ضمان عدم تكرار الاسم في حال تشابه اسمان
            if (in_array($subFileName, $generatedFiles, true)) {
                $subFileName = $this->sanitizeFilename($prefix . ' ' . $rawName . ' (' . $eval->slot_order . ')') . '.docx';
            }
            $subAbsPath = $packageDirAbs . DIRECTORY_SEPARATOR . $subFileName;
            $this->buildBranchDocument($committee, $eval, $subAbsPath);
            $generatedFiles[$subAbsPath] = $subFileName;
        }

        // ضغط الملفات الـ 4 في أرشيف ZIP باسم الدكتور (المرشح) ورقم طلبه
        $zipDisplayName = $this->sanitizeFilename(($candidate->full_name ?? 'مرشح') . ' - ' . ($application->application_no ?? $application->id)) . ($committee->round_number > 1 ? (' - دفعة ' . $committee->round_number) : '') . '.zip';
        $zipRelPath = $packageDirRel . '/' . $zipDisplayName;
        $zipAbsPath = storage_path('app/public/' . $zipRelPath);
        $tempZipAbs = $packageDirAbs . DIRECTORY_SEPARATOR . 'build_' . uniqid('', true) . '.zip';

        $zip = new \ZipArchive();
        $openCode = $zip->open($tempZipAbs, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if ($openCode !== true) {
            throw new \RuntimeException('تعذر إنشاء ملف الأرشيف المضغوط ZIP (كود: ' . var_export($openCode, true) . ').');
        }

        foreach ($generatedFiles as $abs => $entryName) {
            $zip->addFile($abs, $entryName);
        }
        $zip->close();

        if (file_exists($zipAbsPath) && !@unlink($zipAbsPath)) {
            // في حال كان الملف القديم مقروءاً أثناء التحميل على ويندوز، نحفظ النسخة المحدثة باسم بديل آمن
            $zipDisplayName = $this->sanitizeFilename(($candidate->full_name ?? 'مرشح') . ' - ' . ($application->application_no ?? $application->id))
                . ($committee->round_number > 1 ? (' - دفعة ' . $committee->round_number) : '')
                . ' - ' . date('His') . '.zip';
            $zipRelPath = $packageDirRel . '/' . $zipDisplayName;
            $zipAbsPath = storage_path('app/public/' . $zipRelPath);
        }

        if (!@rename($tempZipAbs, $zipAbsPath)) {
            @copy($tempZipAbs, $zipAbsPath);
            @unlink($tempZipAbs);
        }

        $committee->update(['generated_zip_path' => $zipRelPath]);

        return $zipRelPath;
    }

    /**
     * توليد الورقة الرئيسية .docx من البيانات الحية المعدّلة دون أي تخزين دائم على الخادم
     */
    public function buildMainDocxFromData(array $data, string $destPath): string
    {
        $useIndian = (($data['numeral_style'] ?? 'indian') === 'indian');
        $decisionNoRaw = trim((string) ($data['decision_no'] ?? ''));
        $decisionNoFormatted = $decisionNoRaw !== '' ? $this->formatNum($decisionNoRaw, $useIndian) : '......';
        $dateRaw = trim((string) ($data['decision_date'] ?? date('j/n/Y')));
        $decisionDateFormatted = $this->formatNum($dateRaw, $useIndian);
        $officials = SiteSetting::officials();
        $secretaryName = trim((string) ($data['secretary_name'] ?? $officials['secretary_name'])) ?: $officials['secretary_name'];

        $replacements = [
            '${DECISION_NO}' => $decisionNoFormatted,
            '${DECISION_DATE}' => $decisionDateFormatted,
            '${CANDIDATE_FOR_PREFIX}' => trim((string) ($data['candidate_for_prefix'] ?? 'للسيد الدكتور')),
            '${CANDIDATE_NAME}' => trim((string) ($data['candidate_name'] ?? '---')),
            '${CANDIDATE_HOLDER_WORD}' => trim((string) ($data['candidate_holder_word'] ?? 'الحائز')),
            '${CANDIDATE_SPEC}' => trim((string) ($data['candidate_spec'] ?? '---')),
            '${CANDIDATE_NOMINEE_WORD}' => trim((string) ($data['candidate_nominee_word'] ?? 'المرشح')),
            '${SECRETARY_NAME}' => $secretaryName,
        ];

        $doctors = $data['doctors'] ?? [];
        for ($i = 1; $i <= 3; $i++) {
            $doc = $doctors[$i - 1] ?? null;
            $replacements['${DOC_' . $i . '_NAME}'] = trim((string) ($doc['name'] ?? '---'));
            $replacements['${DOC_' . $i . '_COLLEGE}'] = trim((string) ($doc['college'] ?? '---'));
        }

        $this->renderDocxTemplate($this->mainTemplatePath, $destPath, $replacements, $officials);
        return $destPath;
    }

    /**
     * توليد الورقة الفرعية .docx لمقيم واحد من البيانات الحية المعدّلة دون أي تخزين على الخادم
     */
    public function buildBranchDocxFromData(array $data, array $doctorData, string $destPath): string
    {
        $useIndian = (($data['numeral_style'] ?? 'indian') === 'indian');
        $decisionNoRaw = trim((string) ($data['decision_no'] ?? ''));
        $decisionNoFormatted = $decisionNoRaw !== '' ? $this->formatNum($decisionNoRaw, $useIndian) : '......';
        $dateRaw = trim((string) ($data['decision_date'] ?? date('j/n/Y')));
        $decisionDateFormatted = $this->formatNum($dateRaw, $useIndian);
        $officials = SiteSetting::officials();
        $secretaryName = trim((string) ($data['secretary_name'] ?? $officials['secretary_name'])) ?: $officials['secretary_name'];

        $replacements = [
            '${DECISION_NO}' => $decisionNoFormatted,
            '${DECISION_DATE}' => $decisionDateFormatted,
            '${DOCTOR_NAME_WITH_TITLE}' => trim((string) ($doctorData['name'] ?? '---')),
            '${DOCTOR_COLLEGE_UNI}' => trim((string) ($doctorData['college'] ?? '---')),
            '${CANDIDATE_FOR_PREFIX}' => trim((string) ($data['candidate_for_prefix'] ?? 'للسيد الدكتور')),
            '${CANDIDATE_NAME}' => trim((string) ($data['candidate_name'] ?? '---')),
            '${CANDIDATE_NOMINEE_WORD}' => trim((string) ($data['candidate_nominee_word'] ?? 'المرشح')),
            '${SECRETARY_NAME}' => $secretaryName,
        ];

        $this->renderDocxTemplate($this->branchTemplatePath, $destPath, $replacements, $officials);
        return $destPath;
    }

    /**
     * توليد حزمة ZIP مؤقتة للوثائق الأربعة (للتنزيل المباشر دون حفظ على القرص أو قاعدة البيانات)
     */
    public function buildTempZipFromData(array $data, string $zipDestPath): string
    {
        $tmpWorkDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_doc_' . uniqid('', true);
        if (!mkdir($tmpWorkDir, 0777, true) && !is_dir($tmpWorkDir)) {
            throw new \RuntimeException('تعذر إنشاء مجلد مؤقت لتجهيز الوثائق.');
        }

        $cleanupFiles = [];
        try {
            $decLabel = trim((string) ($data['decision_no'] ?? '')) ?: 'مسودة';
            $mainFileName = $this->sanitizeFilename('قرار رقم ' . $decLabel . ' - الرئيسي') . '.docx';
            $mainPath = $tmpWorkDir . DIRECTORY_SEPARATOR . $mainFileName;
            $this->buildMainDocxFromData($data, $mainPath);
            $cleanupFiles[$mainPath] = $mainFileName;

            $doctors = $data['doctors'] ?? [];
            foreach ($doctors as $idx => $doc) {
                $docName = $this->sanitizeFilename((string) ($doc['name'] ?? ('مقيم ' . ($idx + 1)))) . '.docx';
                if (in_array($docName, $cleanupFiles, true)) {
                    $docName = $this->sanitizeFilename((string) ($doc['name'] ?? 'مقيم') . ' (' . ($idx + 1) . ')') . '.docx';
                }
                $subPath = $tmpWorkDir . DIRECTORY_SEPARATOR . $docName;
                $this->buildBranchDocxFromData($data, $doc, $subPath);
                $cleanupFiles[$subPath] = $docName;
            }

            $zip = new \ZipArchive();
            $openCode = $zip->open($zipDestPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            if ($openCode !== true) {
                throw new \RuntimeException('تعذر إنشاء الأرشيف المؤقت للوثائق.');
            }
            foreach ($cleanupFiles as $abs => $entryName) {
                $zip->addFile($abs, $entryName);
            }
            $zip->close();
        } finally {
            foreach (array_keys($cleanupFiles) as $f) {
                if (file_exists($f)) {
                    @unlink($f);
                }
            }
            if (is_dir($tmpWorkDir)) {
                @rmdir($tmpWorkDir);
            }
        }

        return $zipDestPath;
    }

    /**
     * توليد الورقة الفرعية الخاصة بمقيم واحد (تنزيل مباشر مؤقت)
     */
    public function buildSingleBranchDocx(ScientificProductionCommittee $committee, ScientificProductionEvaluator $eval, string $destPath): string
    {
        $committee->loadMissing(['application.candidate']);
        $eval->loadMissing('facultyMember');
        $this->buildBranchDocument($committee, $eval, $destPath);
        return $destPath;
    }

    /**
     * توليد الورقة الرئيسية .docx فقط (تنزيل مباشر مؤقت)
     */
    public function buildSingleMainDocx(ScientificProductionCommittee $committee, string $destPath): string
    {
        $committee->loadMissing(['application.candidate', 'activeEvaluators.facultyMember']);
        $this->buildMainDocument($committee, $committee->activeEvaluators->values(), $destPath);
        return $destPath;
    }

    private function buildMainDocument(ScientificProductionCommittee $committee, $evaluators, string $outputPath): void
    {
        $application = $committee->application;
        $candidate = $application->candidate;
        $isFemaleCandidate = (($candidate->gender ?? 'ذكر') === 'أنثى');

        $useIndian = ($committee->numeral_style === 'indian');
        $decisionNoFormatted = $this->formatNum((string) $committee->decision_no, $useIndian);
        $decisionDateFormatted = $this->formatNum(Carbon::parse($committee->decision_date)->format('j/n/Y'), $useIndian);
        $officials = SiteSetting::officials();
        $secretaryName = $officials['secretary_name'];

        $replacements = [
            '${DECISION_NO}' => $decisionNoFormatted,
            '${DECISION_DATE}' => $decisionDateFormatted,
            '${CANDIDATE_FOR_PREFIX}' => $isFemaleCandidate ? 'للسيدة الدكتورة' : 'للسيد الدكتور',
            '${CANDIDATE_NAME}' => trim((string) ($candidate->full_name ?? '---')),
            '${CANDIDATE_HOLDER_WORD}' => $isFemaleCandidate ? 'الحائزة' : 'الحائز',
            '${CANDIDATE_SPEC}' => trim((string) $committee->candidate_specialization),
            '${CANDIDATE_NOMINEE_WORD}' => $isFemaleCandidate ? 'المرشحة' : 'المرشح',
            '${SECRETARY_NAME}' => $secretaryName,
        ];

        for ($i = 1; $i <= 3; $i++) {
            $ev = $evaluators->get($i - 1);
            $replacements['${DOC_' . $i . '_NAME}'] = $ev ? trim($ev->evaluator_name_snapshot) : '---';
            $replacements['${DOC_' . $i . '_COLLEGE}'] = $ev ? trim($ev->evaluator_college_snapshot) : '---';
        }

        $this->renderDocxTemplate($this->mainTemplatePath, $outputPath, $replacements, $officials);
    }

    private function buildBranchDocument(ScientificProductionCommittee $committee, ScientificProductionEvaluator $eval, string $outputPath): void
    {
        $application = $committee->application;
        $candidate = $application->candidate;
        $isFemaleCandidate = (($candidate->gender ?? 'ذكر') === 'أنثى');

        $useIndian = ($committee->numeral_style === 'indian');
        $decisionNoFormatted = $this->formatNum((string) $committee->decision_no, $useIndian);
        $decisionDateFormatted = $this->formatNum(Carbon::parse($committee->decision_date)->format('j/n/Y'), $useIndian);
        $officials = SiteSetting::officials();
        $secretaryName = $officials['secretary_name'];

        $replacements = [
            '${DECISION_NO}' => $decisionNoFormatted,
            '${DECISION_DATE}' => $decisionDateFormatted,
            '${DOCTOR_NAME_WITH_TITLE}' => trim($eval->evaluator_name_snapshot),
            '${DOCTOR_COLLEGE_UNI}' => trim($eval->evaluator_college_snapshot),
            '${CANDIDATE_FOR_PREFIX}' => $isFemaleCandidate ? 'للسيدة الدكتورة' : 'للسيد الدكتور',
            '${CANDIDATE_NAME}' => trim((string) ($candidate->full_name ?? '---')),
            '${CANDIDATE_NOMINEE_WORD}' => $isFemaleCandidate ? 'المرشحة' : 'المرشح',
            '${SECRETARY_NAME}' => $secretaryName,
        ];

        $this->renderDocxTemplate($this->branchTemplatePath, $outputPath, $replacements, $officials);
    }

    private function renderDocxTemplate(string $templatePath, string $outputPath, array $replacements, array $officials = []): void
    {
        if (!file_exists($templatePath)) {
            throw new \RuntimeException('قالب الوورد الأساسي غير موجود في المسار: ' . $templatePath);
        }

        if (!copy($templatePath, $outputPath)) {
            throw new \RuntimeException('تعذر نسخ قالب الوورد الأساسي لإنتاج الوثيقة.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($outputPath) !== true) {
            throw new \RuntimeException('تعذر فتح ملف الوورد الناتج لتعبئة الحقول.');
        }

        $officials = $officials ?: SiteSetting::officials();
        $fontCfg = SiteSetting::decisionFontConfig();
        $wordFontXml = htmlspecialchars((string) $fontCfg['word_font'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

        try {
            $docReplacements = [];
            foreach ($replacements as $key => $val) {
                $docReplacements[(string) $key] = (string) $val;
            }
            if ($officials['secretary_title'] !== 'أمين مجلس التعليم العالي') {
                $docReplacements['أمين مجلس التعليم العالي'] = $officials['secretary_title'];
            }

            $xml = $zip->getFromName('word/document.xml');
            if ($xml === false) {
                throw new \RuntimeException('ملف الوثيقة الداخلي مفقود داخل قالب الوورد.');
            }
            $xml = $this->patchWordXml($xml, $docReplacements, $wordFontXml, true);
            $zip->addFromString('word/document.xml', $xml);

            // تحديث الترويسة في word/header1.xml (إن وُجدت) بالخط المختار والمسميات المعدلة
            $headerXml = $zip->getFromName('word/header1.xml');
            if ($headerXml !== false) {
                $headerReplacements = [];
                if ($officials['country_header_ar'] !== 'الجمهورية العربية السورية') {
                    $headerReplacements['الجمهورية العربية السورية'] = $officials['country_header_ar'];
                }
                if ($officials['council_header_ar'] !== 'مجلس التعليم العالي') {
                    $headerReplacements['مجلس التعليم العالي'] = $officials['council_header_ar'];
                }
                if ($officials['country_header_en'] !== 'Syrian Arab Republic') {
                    $headerReplacements['Syrian Arab Republic'] = $officials['country_header_en'];
                }
                if ($officials['council_header_en'] !== 'Council of Higher Education') {
                    $headerReplacements['Council of Higher Education'] = $officials['council_header_en'];
                }
                $headerXml = $this->patchWordXml($headerXml, $headerReplacements, $wordFontXml, false);
                $zip->addFromString('word/header1.xml', $headerXml);
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * استبدال النصوص (حتى لو قسمها Word عبر عدة وسوم <w:r>) وتطبيق الخط واللون في XML
     */
    private function patchWordXml(string $xml, array $replacements, string $wordFontXml, bool $forceBlack): string
    {
        if (!empty($replacements)) {
            $escapedMap = [];
            foreach ($replacements as $search => $replace) {
                $escapedMap[$search] = htmlspecialchars((string) $replace, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml = str_replace($search, $escapedMap[$search], $xml);
            }

            // معالجة العبارات المقسمة عبر عناصر <w:r> متجاورة بدون وسوم متداخلة
            $runPattern = '<w:r(?:\s[^>]*)?>(?:(?!<\/?w:r\b|<w:drawing\b|<w:pict\b|<mc:AlternateContent\b).)*?<w:t(?:\s[^>]*)?>[^<]*<\/w:t>(?:(?!<\/?w:r\b).)*?<\/w:r>';
            $xml = preg_replace_callback('/(?:' . $runPattern . ')+/s', function (array $chainMatch) use ($replacements): string {
                $chain = $chainMatch[0];
                $runs = [];
                if (!preg_match_all('/<w:r\b[^>]*>.*?<\/w:r>/s', $chain, $rMatches)) {
                    return $chain;
                }

                $fullText = '';
                $segments = [];
                foreach ($rMatches[0] as $idx => $rXml) {
                    if (!preg_match('/(<w:t\b[^>]*>)([^<]*)(<\/w:t>)/s', $rXml, $tm, PREG_OFFSET_CAPTURE)) {
                        return $chain;
                    }
                    $decoded = html_entity_decode($tm[2][0], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $start = mb_strlen($fullText, 'UTF-8');
                    $len = mb_strlen($decoded, 'UTF-8');
                    $fullText .= $decoded;
                    $segments[] = [
                        'rXml' => $rXml,
                        'openTag' => $tm[1][0],
                        'closeTag' => $tm[3][0],
                        'tagStartOffset' => $tm[0][1],
                        'tagLen' => strlen($tm[0][0]),
                        'start' => $start,
                        'end' => $start + $len,
                        'text' => $decoded,
                    ];
                }

                $modified = false;
                foreach ($replacements as $search => $replace) {
                    if ($search === '' || !str_contains($fullText, $search)) {
                        continue;
                    }

                    while (($pos = mb_strpos($fullText, $search, 0, 'UTF-8')) !== false) {
                        $sLen = mb_strlen($search, 'UTF-8');
                        $rLen = mb_strlen($replace, 'UTF-8');
                        $matchEnd = $pos + $sLen;
                        $delta = $rLen - $sLen;

                        foreach ($segments as &$seg) {
                            if ($seg['end'] <= $pos || $seg['start'] >= $matchEnd) {
                                if ($seg['start'] >= $matchEnd) {
                                    $seg['start'] += $delta;
                                    $seg['end'] += $delta;
                                }
                                continue;
                            }

                            $localStart = max(0, $pos - $seg['start']);
                            $localEnd = min(mb_strlen($seg['text'], 'UTF-8'), $matchEnd - $seg['start']);
                            $before = mb_substr($seg['text'], 0, $localStart, 'UTF-8');
                            $after = mb_substr($seg['text'], $localEnd, null, 'UTF-8');

                            if ($seg['start'] <= $pos && $seg['end'] > $pos) {
                                $seg['text'] = $before . $replace . $after;
                            } else {
                                $seg['text'] = $before . $after;
                            }
                            $modified = true;
                        }
                        unset($seg);

                        // إعادة احتساب الإزاحات بعد كل استبدال متتالي
                        $fullText = '';
                        foreach ($segments as &$seg) {
                            $seg['start'] = mb_strlen($fullText, 'UTF-8');
                            $fullText .= $seg['text'];
                            $seg['end'] = mb_strlen($fullText, 'UTF-8');
                        }
                        unset($seg);
                    }
                }

                if (!$modified) {
                    return $chain;
                }

                $rebuilt = '';
                foreach ($segments as $seg) {
                    $escapedTxt = htmlspecialchars($seg['text'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $openTag = str_contains($seg['openTag'], 'xml:space')
                        ? $seg['openTag']
                        : '<w:t xml:space="preserve">';
                    $newT = $openTag . $escapedTxt . $seg['closeTag'];
                    $rebuilt .= substr_replace($seg['rXml'], $newT, $seg['tagStartOffset'], $seg['tagLen']);
                }
                return $rebuilt;
            }, $xml) ?? $xml;
        }

        // تطبيق نوع الخط المعتمد على النصوص العربية في مستند الوورد دون المساس بالترويسة اللاتينية
        $templateFonts = ['"Sakkal Majalla"', '"Traditional Arabic"', '"Simplified Arabic"'];
        $xml = preg_replace_callback('/<w:r\b[^>]*>.*?<\/w:r>/s', function (array $m) use ($wordFontXml, $templateFonts): string {
            $run = $m[0];
            $plain = strip_tags($run);
            if (preg_match('/[A-Za-z]{3,}/', $plain) && !preg_match('/\$\{[A-Z0-9_]+\}/', $plain)) {
                return $run;
            }
            return str_replace($templateFonts, '"' . $wordFontXml . '"', $run);
        }, $xml) ?? $xml;

        // تطبيق الخط على خصائص الفقرة العربية الافتراضية (<w:pPr><w:rPr>...)
        $xml = preg_replace_callback('/<w:pPr\b[^>]*>.*?<\/w:pPr>/s', function (array $m) use ($wordFontXml, $templateFonts): string {
            if (str_contains($m[0], '<w:bidi w:val="0"')) {
                return $m[0];
            }
            return str_replace($templateFonts, '"' . $wordFontXml . '"', $m[0]);
        }, $xml) ?? $xml;

        if ($forceBlack) {
            // توحيد كافة ألوان النصوص في ملفات الوورد المصدّرة لتكون باللون الأسود الرسمي (#000000)
            $xml = preg_replace('/<w:color\b[^>]*\/>/i', '<w:color w:val="000000"/>', $xml) ?? $xml;
        }

        return $xml;
    }

    private function formatNum(string $input, bool $toIndian): string
    {
        if (!$toIndian) {
            return $input;
        }
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        return str_replace($en, $ar, $input);
    }

    private function sanitizeFilename(string $name): string
    {
        $clean = preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', trim($name));
        $clean = preg_replace('/\s+/u', ' ', $clean);
        return $clean ?: 'document';
    }
}

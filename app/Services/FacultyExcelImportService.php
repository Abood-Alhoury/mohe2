<?php

namespace App\Services;

use App\Models\FacultyMember;
use App\Models\LookupUniversity;
use Illuminate\Support\Facades\DB;

class FacultyExcelImportService
{
    /**
     * استيراد بيانات أعضاء الهيئة التدريسية من ملف Excel (.xlsx) أو CSV
     */
    public function import(string $filePath, string $extension, ?int $fallbackUniversityId = null): array
    {
        $ext = strtolower(trim($extension));
        if ($ext === 'xlsx') {
            $rows = $this->parseXlsxRows($filePath);
        } elseif ($ext === 'xls') {
            $rows = $this->parseXlsRows($filePath);
        } elseif (in_array($ext, ['csv', 'txt'], true)) {
            $rows = $this->parseCsvRows($filePath);
        } else {
            throw new \InvalidArgumentException('صيغة الملف غير مدعومة. يرجى رفع ملف بصيغة .xlsx أو .xls أو .csv');
        }

        if (empty($rows)) {
            throw new \RuntimeException('الملف المرفوع فارغ ولا يحتوي على بيانات.');
        }

        // 1. تحديد سطر الترويسة وفهرس كل عمود ديناميكياً
        $headerRowIdx = $this->findHeaderRowIndex($rows);
        if ($headerRowIdx === null) {
            throw new \RuntimeException('تعذر العثور على سطر العناوين (الاسم الثلاثي، الكلية، القسم، الاختصاص، الرقم الوطني...) داخل الملف.');
        }

        // 2. استكشاف اسم الجامعة من الأسطر السابقة لسطر الترويسة (مثل "جامعة : حماة") أو استخدام الخيار البديل
        $detectedUniName = null;
        for ($preIdx = 0; $preIdx < $headerRowIdx; $preIdx++) {
            $detectedUniName = $this->detectUniversityName($rows[$preIdx] ?? []);
            if ($detectedUniName !== null) {
                break;
            }
        }
        [$defaultUniversityId, $defaultUniversityName] = $this->resolveUniversity($detectedUniName, $fallbackUniversityId);

        $colMap = $this->mapHeaderColumns($rows[$headerRowIdx]);
        if (!isset($colMap['full_name'])) {
            throw new \RuntimeException('العمود الإلزامي (الاسم الثلاثي) غير موجود في ملف الإكسل.');
        }

        if ($defaultUniversityName === '' && !isset($colMap['university_name'])) {
            throw new \RuntimeException('تعذر التعرف على اسم الجامعة تلقائياً من السطر الأول أو عمود الجامعة. يرجى اختيار الجامعة من القائمة المنسدلة والمحاولة مجدداً.');
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $warnings = [];
        $uniCache = [];
        $touchedUniversities = [];
        $lastUniversityId = $defaultUniversityId;
        $lastUniversityName = $defaultUniversityName;

        DB::beginTransaction();
        try {
            for ($rIdx = $headerRowIdx + 1; $rIdx < count($rows); $rIdx++) {
                $row = $rows[$rIdx];
                $fullName = $this->cleanCell($row[$colMap['full_name']] ?? '');
                if ($fullName === '' || is_numeric($fullName)) {
                    continue;
                }

                // قراءة اسم الجامعة من العمود إن وجد وإلا استخدام جامعة العنوان المدمج بالصف الأول
                $rowUniRaw = isset($colMap['university_name']) ? $this->cleanPlaceholderValue($this->cleanCell($row[$colMap['university_name']] ?? '')) : '';
                if ($rowUniRaw !== '') {
                    if (!isset($uniCache[$rowUniRaw])) {
                        $uniCache[$rowUniRaw] = $this->resolveUniversity($rowUniRaw, $fallbackUniversityId);
                    }
                    [$universityId, $universityName] = $uniCache[$rowUniRaw];
                } else {
                    $universityId = $defaultUniversityId;
                    $universityName = $defaultUniversityName;
                }

                if ($universityName === '') {
                    $skipped++;
                    continue;
                }

                $lastUniversityId = $universityId;
                $lastUniversityName = $universityName;
                $touchedUniversities[$universityName] = true;

                $faculty = isset($colMap['faculty']) ? $this->cleanCell($row[$colMap['faculty']] ?? '') : '';
                $department = isset($colMap['department']) ? $this->cleanCell($row[$colMap['department']] ?? '') : '';
                $specialization = isset($colMap['specialization']) ? $this->cleanCell($row[$colMap['specialization']] ?? '') : '';
                $exactSpec = isset($colMap['exact_specialization']) ? $this->cleanCell($row[$colMap['exact_specialization']] ?? '') : '';
                $rank = isset($colMap['academic_rank']) ? $this->cleanCell($row[$colMap['academic_rank']] ?? '') : '';
                $currentStatus = isset($colMap['current_status']) ? $this->cleanCell($row[$colMap['current_status']] ?? '') : '';
                $phoneRaw = isset($colMap['phone_raw']) ? $this->cleanCell($row[$colMap['phone_raw']] ?? '') : '';
                $nationalId = isset($colMap['national_id']) ? $this->cleanNationalId($row[$colMap['national_id']] ?? '') : '';
                $shamCash = isset($colMap['sham_cash_account']) ? $this->cleanCell($row[$colMap['sham_cash_account']] ?? '') : '';
                $rawGender = isset($colMap['gender']) ? $this->cleanCell($row[$colMap['gender']] ?? '') : '';

                // تنظيف الشرطات التجميلية مثل "ـــــــــــــــــــ" أو "لايوجد"
                $department = $this->cleanPlaceholderValue($department);
                $faculty = $this->cleanPlaceholderValue($faculty);
                $specialization = $this->cleanPlaceholderValue($specialization);
                $exactSpec = $this->cleanPlaceholderValue($exactSpec);
                $shamCash = preg_replace('/\s+/u', '', $this->cleanPlaceholderValue($shamCash));

                $gender = ($rawGender === 'أنثى' || str_contains($rawGender, 'أنثى') || str_contains($rawGender, 'انثى'))
                    ? 'أنثى'
                    : (($rawGender === 'ذكر' || str_contains($rawGender, 'ذكر'))
                        ? 'ذكر'
                        : FacultyMember::guessGenderFromName($fullName));

                $whatsapp = FacultyMember::normalizePhoneForWhatsapp($phoneRaw);
                $isActive = FacultyMember::determineIsActiveFromStatus($currentStatus);

                $payload = [
                    'university_id' => $universityId,
                    'university_name' => $universityName,
                    'full_name' => $fullName,
                    'gender' => $gender,
                    'faculty' => $faculty ?: null,
                    'department' => $department ?: null,
                    'specialization' => $specialization ?: null,
                    'exact_specialization' => $exactSpec ?: null,
                    'academic_rank' => $rank ?: 'مدرس',
                    'current_status' => $currentStatus ?: 'قائم على رأس عمله',
                    'is_active_for_evaluation' => $isActive,
                    'phone_raw' => $phoneRaw ?: null,
                    'whatsapp_phone' => $whatsapp,
                    'national_id' => $nationalId ?: null,
                    'sham_cash_account' => $shamCash ?: null,
                ];

                $lookupAttrs = $nationalId !== ''
                    ? ['national_id' => $nationalId]
                    : ['university_name' => $universityName, 'full_name' => $fullName];

                $existing = FacultyMember::where($lookupAttrs)->first();
                if ($existing && $rawGender === '' && $existing->gender) {
                    $payload['gender'] = $existing->gender;
                }

                $record = FacultyMember::updateOrCreate($lookupAttrs, $payload);
                if ($record->wasRecentlyCreated) {
                    $inserted++;
                } else {
                    $updated++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'university_id' => count($touchedUniversities) === 1 ? $lastUniversityId : null,
            'university_name' => count($touchedUniversities) > 1
                ? (count($touchedUniversities) . ' جامعات')
                : $lastUniversityName,
            'universities_count' => count($touchedUniversities),
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'warnings' => $warnings,
        ];
    }

    /**
     * قراءة صفوف ملف .xlsx أصلية عبر ZipArchive + DOMDocument بدون مكتبات خارجية
     */
    private function parseXlsxRows(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('تعذر فتح ملف الإكسل (.xlsx). يرجى التأكد من سلامة الملف.');
        }

        try {
            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml !== false) {
                $ssDom = new \DOMDocument();
                // تعطيل الكيانات الخارجية أثناء تحليل XML ملفات الإكسل
                @$ssDom->loadXML($ssXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                foreach ($ssDom->getElementsByTagName('si') as $si) {
                    $txt = '';
                    foreach ($si->getElementsByTagName('t') as $tNode) {
                        $txt .= $tNode->nodeValue;
                    }
                    $sharedStrings[] = $txt;
                }
            }

            // تحديد أول ورقة عمل فعلية
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                        $sheetXml = $zip->getFromName($name);
                        break;
                    }
                }
            }

            if ($sheetXml === false) {
                throw new \RuntimeException('تعذر العثور على ورقة بيانات صالحة داخل ملف الإكسل.');
            }

            $shDom = new \DOMDocument();
            @$shDom->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

            $rows = [];
            foreach ($shDom->getElementsByTagName('row') as $rowNode) {
                $rowArr = [];
                foreach ($rowNode->getElementsByTagName('c') as $cellNode) {
                    $ref = $cellNode->getAttribute('r');
                    $colLetters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
                    $colIndex = $this->colLettersToIndex($colLetters);
                    $type = $cellNode->getAttribute('t');

                    $val = '';
                    if ($type === 'inlineStr') {
                        foreach ($cellNode->getElementsByTagName('t') as $tNode) {
                            $val .= $tNode->nodeValue;
                        }
                    } else {
                        $vNode = $cellNode->getElementsByTagName('v')->item(0);
                        $rawV = $vNode ? $vNode->nodeValue : '';
                        if ($type === 's' && $rawV !== '') {
                            $val = $sharedStrings[(int) $rawV] ?? '';
                        } else {
                            $val = $rawV;
                        }
                    }

                    $rowArr[$colIndex] = $val;
                }

                if (!empty($rowArr)) {
                    $maxIdx = max(array_keys($rowArr));
                    $normalized = [];
                    for ($i = 0; $i <= $maxIdx; $i++) {
                        $normalized[] = $rowArr[$i] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function parseCsvRows(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return [];
        }
        // إزالة UTF-8 BOM وتحويل Windows-1256 إن وجد
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = @mb_convert_encoding($content, 'UTF-8', 'Windows-1256,ISO-8859-6');
        }

        $lines = preg_split("/\r\n|\n|\r/", $content);
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = str_getcsv($line);
        }
        return $rows;
    }

    /**
     * قراءة ملفات .xls (يدعم ملفات XML SpreadsheetML وملفات HTML-Excel الشائعة في تصديرات الجامعات)
     */
    private function parseXlsRows(string $filePath): array
    {
        $content = @file_get_contents($filePath);
        if ($content === false || $content === '') {
            return [];
        }

        // 1. إذا كان الملف بصيغة ZIP/XLSX مموهة بامتداد .xls
        if (str_starts_with($content, "PK\x03\x04")) {
            return $this->parseXlsxRows($filePath);
        }

        // 2. إذا كان الملف XML Spreadsheet 2003 أو جدول HTML (.xls)
        if (stripos($content, '<table') !== false || stripos($content, '<Worksheet') !== false || stripos($content, '<Row') !== false) {
            $dom = new \DOMDocument();
            libxml_use_internal_errors(true);
            $loaded = @$dom->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
                || @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();
            if ($loaded) {
                $rows = [];
                $trNodes = $dom->getElementsByTagName('tr');
                if ($trNodes->length > 0) {
                    foreach ($trNodes as $tr) {
                        $r = [];
                        foreach ($tr->childNodes as $cell) {
                            if ($cell instanceof \DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                                $r[] = trim($cell->textContent);
                            }
                        }
                        if (!empty($r)) {
                            $rows[] = $r;
                        }
                    }
                    return $rows;
                }

                $xmlRows = $dom->getElementsByTagName('Row');
                foreach ($xmlRows as $xr) {
                    $r = [];
                    foreach ($xr->getElementsByTagName('Cell') as $c) {
                        $r[] = trim($c->textContent);
                    }
                    if (!empty($r)) {
                        $rows[] = $r;
                    }
                }
                return $rows;
            }
        }

        // 3. ملف ثنائي قديم BIFF8 (.xls 97-2003)
        throw new \RuntimeException('ملف .xls المرفوع بصيغة Excel 97-2003 الثنائية القديمة؛ يرجى حفظه من برنامج Excel بصيغة الحديث (.xlsx) أو (.csv) ثم إعادة رفعه.');
    }

    private function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    private function detectUniversityName(array $firstRow): ?string
    {
        foreach ($firstRow as $cell) {
            $c = $this->cleanCell($cell);
            if ($c === '') {
                continue;
            }
            if (preg_match('/جامعة\s*:?\s*(.+)/u', $c, $m)) {
                $namePart = trim($m[1]);
                if ($namePart === '') {
                    return null;
                }
                return str_starts_with($namePart, 'جامعة') ? $namePart : ('جامعة ' . $namePart);
            }
            if (str_contains($c, 'المعهد')) {
                return $c;
            }
        }
        return null;
    }

    private function resolveUniversity(?string $detectedName, ?int $fallbackUniId): array
    {
        if ($detectedName) {
            $official = LookupUniversity::findOfficialByName($detectedName);
            if ($official) {
                return [$official->id, $official->name];
            }

            $cleanCore = trim(preg_replace('/^(جامعة|الجامعة)\s+/u', '', $detectedName));
            $uni = LookupUniversity::where('name', $detectedName)->first()
                ?? ($cleanCore !== '' ? LookupUniversity::where('name', 'like', "%{$cleanCore}%")->first() : null);
            if ($uni) {
                return [$uni->id, $uni->name];
            }
            // إنشاء سجل جامعة جديد داخل سوريا إن لم يكن موجوداً مسبقاً
            $newUni = LookupUniversity::create([
                'name' => $detectedName,
                'country_id' => 1,
            ]);
            return [$newUni->id, $newUni->name];
        }

        if ($fallbackUniId) {
            $uni = LookupUniversity::find($fallbackUniId);
            if ($uni) {
                return [$uni->id, $uni->name];
            }
        }

        return [null, ''];
    }

    private function findHeaderRowIndex(array $rows): ?int
    {
        $limit = min(count($rows), 6);
        for ($i = 0; $i < $limit; $i++) {
            $joined = implode(' ', array_map(fn($c) => $this->cleanCell($c), $rows[$i]));
            if (str_contains($joined, 'الاسم') && (str_contains($joined, 'الكلية') || str_contains($joined, 'الاختصاص'))) {
                return $i;
            }
        }
        return null;
    }

    private function mapHeaderColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $idx => $rawHeader) {
            $h = $this->cleanCell($rawHeader);
            if ($h === '') {
                continue;
            }

            if (str_contains($h, 'الجامعة') || str_contains($h, 'جامعه')) {
                $map['university_name'] = $idx;
            } elseif (str_contains($h, 'الاسم')) {
                $map['full_name'] = $idx;
            } elseif (str_contains($h, 'الكلية') || str_contains($h, 'الكليه')) {
                $map['faculty'] = $idx;
            } elseif (str_contains($h, 'القسم')) {
                $map['department'] = $idx;
            } elseif (str_contains($h, 'الدقيق')) {
                $map['exact_specialization'] = $idx;
            } elseif (str_contains($h, 'الاختصاص') || str_contains($h, 'التخصص')) {
                $map['specialization'] = $idx;
            } elseif (str_contains($h, 'المرتبة') || str_contains($h, 'المرتبه') || str_contains($h, 'الرتبة')) {
                $map['academic_rank'] = $idx;
            } elseif (str_contains($h, 'الوضع')) {
                $map['current_status'] = $idx;
            } elseif (str_contains($h, 'الهاتف') || str_contains($h, 'الجوال') || str_contains($h, 'موبايل')) {
                $map['phone_raw'] = $idx;
            } elseif (str_contains($h, 'الوطني')) {
                $map['national_id'] = $idx;
            } elseif (str_contains($h, 'شام كاش')) {
                $map['sham_cash_account'] = $idx;
            } elseif ($h === 'الجنس' || str_contains($h, 'الجنس')) {
                $map['gender'] = $idx;
            }
        }
        return $map;
    }

    private function cleanCell($value): string
    {
        $str = preg_replace('/\s+/u', ' ', trim((string) $value));
        return $str;
    }

    private function cleanPlaceholderValue(string $val): string
    {
        if (preg_match('/^[ـ\-_=.\s]+$/u', $val) || in_array($val, ['لايوجد', 'لا يوجد', '---'], true)) {
            return '';
        }
        return $val;
    }

    private function cleanNationalId($value): string
    {
        $str = trim((string) $value);
        // الحفاظ على الأصفار البادئة إن حفظت أو استخراج الأرقام فقط
        $digits = preg_replace('/\D+/', '', $str);
        if (strlen($digits) === 10) {
            // الرقم الوطني السوري من 11 خانة غالباً يسقط الصفر الأولي في إكسل
            $digits = '0' . $digits;
        }
        return $digits;
    }
}

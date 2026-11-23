<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class ShamCashFinanceExportService
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private string $templatePath;

    public function __construct()
    {
        $this->templatePath = resource_path('templates/scientific_production/shamcash_finance_template.xlsx');
    }

    /**
     * توليد ملف Excel (.xlsx) للمالية مطابقاً 100% لقالب شام كاش الرسمي (Transfer Order)
     * - صف مستقل لكل أطروحة مقيمة (دون أي دمج للأطروحات)
     * - إظهار رقم قرار الإنتاج العلمي واسم المرشح وتاريخ التقييم بوضوح لتمييز التقييمات المختلفة للطبيب نفسه
     */
    public function buildXlsx(Collection $records, string $month, string $destPath): string
    {
        if (!file_exists($this->templatePath)) {
            throw new \RuntimeException('قالب شام كاش الرسمي غير موجود: ' . $this->templatePath);
        }

        if (!copy($this->templatePath, $destPath)) {
            throw new \RuntimeException('تعذر نسخ قالب شام كاش لإنشاء التقرير.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($destPath) !== true) {
            throw new \RuntimeException('تعذر فتح ملف Excel الناتج للتعبئة.');
        }

        try {
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw new \RuntimeException('ورقة البيانات مفقودة داخل قالب شام كاش.');
            }

            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = false;
            if (!@$dom->loadXML($sheetXml)) {
                throw new \RuntimeException('تعذر تحليل XML لورقة شام كاش.');
            }

            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('x', self::MAIN_NS);

            // تحديث dimension ليشمل أعمدة التوضيح J..M مع إبقاء A..I مطابقة تماماً لقالب شام كاش
            $dimNode = $xpath->query('/x:worksheet/x:dimension')->item(0);
            if ($dimNode instanceof \DOMElement) {
                $maxRow = max(5001, $records->count() + 10);
                $dimNode->setAttribute('ref', "A1:L{$maxRow}");
            }

            // إضافة تعريف عرض الأعمدة J..M داخل <cols>
            $colsNode = $xpath->query('/x:worksheet/x:cols')->item(0);
            if ($colsNode instanceof \DOMElement) {
                $colSpecs = [
                    ['min' => '10', 'max' => '10', 'width' => '24'],
                    ['min' => '11', 'max' => '11', 'width' => '26'],
                    ['min' => '12', 'max' => '12', 'width' => '16'],
                ];
                foreach ($colSpecs as $cs) {
                    $colEl = $dom->createElementNS(self::MAIN_NS, 'col');
                    $colEl->setAttribute('min', $cs['min']);
                    $colEl->setAttribute('max', $cs['max']);
                    $colEl->setAttribute('width', $cs['width']);
                    $colEl->setAttribute('style', '1');
                    $colEl->setAttribute('bestFit', '1');
                    $colEl->setAttribute('customWidth', '1');
                    $colsNode->appendChild($colEl);
                }
            }

            $sheetData = $xpath->query('/x:worksheet/x:sheetData')->item(0);
            if (!$sheetData instanceof \DOMElement) {
                throw new \RuntimeException('عقدة sheetData غير موجودة داخل قالب Excel.');
            }

            $rowMap = [];
            foreach ($xpath->query('./x:row', $sheetData) as $rEl) {
                if ($rEl instanceof \DOMElement) {
                    $rowMap[(int) $rEl->getAttribute('r')] = $rEl;
                }
            }

            // إضافة ترويسة الأعمدة التوضيحية J1..M1 بنفس تنسيق العناوين في القالب (style="10")
            if (isset($rowMap[1])) {
                $r1 = $rowMap[1];
                $r1->setAttribute('spans', '1:12');
                $this->setInlineStringCell($dom, $r1, 'J1', '10', 'رقم قرار الإنتاج العلمي');
                $this->setInlineStringCell($dom, $r1, 'K1', '10', 'اسم المرشح');
                $this->setInlineStringCell($dom, $r1, 'L1', '10', 'تاريخ التقييم');
            }

            // تعبئة السجلات: كل تقييم أطروحة بسطر مستقل بدءاً من الصف 2 (دون أي دمج)
            $totalAmount = 0;
            $nonEmptyAccounts = 0;
            $seq = 0;

            foreach ($records as $it) {
                $seq++;
                $rowNum = 1 + $seq; // يبدأ من الصف 2
                $rowEl = $rowMap[$rowNum] ?? $this->createEmptyDataRow($dom, $sheetData, $rowNum);
                $rowMap[$rowNum] = $rowEl;

                $m = $it->facultyMember;
                $fullName = trim((string) ($m?->full_name ?: $it->evaluator_name_snapshot ?: '---'));
                $nationalId = trim((string) ($m?->national_id ?? ''));
                $rank = trim((string) ($m?->academic_rank ?? '')) ?: 'أستاذ';
                $decNoRaw = trim((string) ($it->committee?->decision_no ?? ''));
                $decLabel = $decNoRaw !== '' ? $decNoRaw : ('لجنة #' . ($it->committee_id ?? ''));
                // دمج رقم القرار مع الفئة الوظيفية أيضاً بحيث يظهر في الأعمدة الأربعة حتى لو قُصت الأعمدة بعد I
                $jobCategory = $decNoRaw !== '' ? "{$rank} - قرار {$decNoRaw}" : $rank;

                // توحيد رقم حساب شام كاش بدون مسافات (16 خانة حسب تحقق القالب E2:E1001)
                $accountClean = preg_replace('/\s+/u', '', trim((string) ($m?->sham_cash_account ?? '')));
                $amount = (int) $it->reward_amount;
                $totalAmount += $amount;
                if ($accountClean !== '') {
                    $nonEmptyAccounts++;
                }

                $candidateName = trim((string) ($it->application?->candidate?->full_name ?? '---'));
                $evalDate = $it->evaluated_at ? Carbon::parse($it->evaluated_at)->format('Y-m-d') : '';

                $rowEl->setAttribute('spans', '1:12');

                // تحديث A..F مع الحفاظ التام على G..I في الصفوف 2..5 (Docid, Note, Total, Count)
                // ضمان حفظ الرقم الوطني (C) ورقم حساب شام كاش (E) كنص صريح (style=3 -> numFmtId=49 "@") لمنع فقدان الأصفار أو التحويل العلمي
                $this->setNumberFormulaCell($dom, $rowEl, "A{$rowNum}", '8', "IF(B{$rowNum}=\"\",\"\",SUBTOTAL(3,\$B\$2:B{$rowNum}))", (string) $seq);
                $this->setInlineStringCell($dom, $rowEl, "B{$rowNum}", '2', $fullName);
                $this->setInlineStringCell($dom, $rowEl, "C{$rowNum}", '3', $nationalId, true);
                $this->setInlineStringCell($dom, $rowEl, "D{$rowNum}", '2', $jobCategory);
                $this->setInlineStringCell($dom, $rowEl, "E{$rowNum}", '3', $accountClean, true);
                $this->setNumericCell($dom, $rowEl, "F{$rowNum}", '4', (string) $amount);

                // أعمدة التوضيح (J..L): رقم القرار لتمييز التقييمات المختلفة للمقيم نفسه
                $this->setInlineStringCell($dom, $rowEl, "J{$rowNum}", '3', $decLabel, true);
                $this->setInlineStringCell($dom, $rowEl, "K{$rowNum}", '2', $candidateName);
                $this->setInlineStringCell($dom, $rowEl, "L{$rowNum}", '2', $evalDate);

                $this->sortRowCellsByColumnOrder($rowEl);
            }

            // تحديث خانات الملخص الرسمية G/H (Note H3, Total H4, Count H5) مع إبقاء Docid=ImfT000395 و Currency=سوري كما هما
            $noteMonth = ($month === '' || $month === 'all') ? 'كافة الأشهر' : $month;
            $noteText = mb_substr("لجان الإنتاج العلمي - {$noteMonth}", 0, 48, 'UTF-8');
            if (isset($rowMap[3])) {
                $this->setInlineStringCell($dom, $rowMap[3], 'H3', '15', $noteText);
                $this->sortRowCellsByColumnOrder($rowMap[3]);
            }
            if (isset($rowMap[4])) {
                $this->setNumberFormulaCell($dom, $rowMap[4], 'H4', '16', 'SUM(F2:F1100)', (string) $totalAmount);
                $this->sortRowCellsByColumnOrder($rowMap[4]);
            }
            if (isset($rowMap[5])) {
                $this->setNumberFormulaCell($dom, $rowMap[5], 'H5', '17', 'COUNTA(E2:E1001)', (string) $nonEmptyAccounts);
                $this->sortRowCellsByColumnOrder($rowMap[5]);
            }

            $zip->addFromString('xl/worksheets/sheet1.xml', $dom->saveXML());

            // تفعيل إعادة حساب الصيغ تلقائياً عند فتح الملف في Excel
            $wbXml = $zip->getFromName('xl/workbook.xml');
            if ($wbXml !== false) {
                $wbXmlUpdated = preg_replace('/<calcPr([^>]*)\/>/', '<calcPr$1 fullCalcOnLoad="1"/>', $wbXml);
                if ($wbXmlUpdated !== null) {
                    $zip->addFromString('xl/workbook.xml', $wbXmlUpdated);
                }
            }
        } finally {
            $zip->close();
        }

        return $destPath;
    }

    private function createEmptyDataRow(\DOMDocument $dom, \DOMElement $sheetData, int $rowNum): \DOMElement
    {
        $row = $dom->createElementNS(self::MAIN_NS, 'row');
        $row->setAttribute('r', (string) $rowNum);
        $row->setAttribute('ht', '18.75');
        $sheetData->appendChild($row);
        return $row;
    }

    private function findOrCreateCell(\DOMDocument $dom, \DOMElement $rowEl, string $cellRef, string $defaultStyle): \DOMElement
    {
        foreach ($rowEl->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->localName === 'c' && $child->getAttribute('r') === $cellRef) {
                while ($child->firstChild) {
                    $child->removeChild($child->firstChild);
                }
                return $child;
            }
        }
        $cell = $dom->createElementNS(self::MAIN_NS, 'c');
        $cell->setAttribute('r', $cellRef);
        $cell->setAttribute('s', $defaultStyle);
        $rowEl->appendChild($cell);
        return $cell;
    }

    private function setInlineStringCell(\DOMDocument $dom, \DOMElement $rowEl, string $cellRef, string $styleId, string $value, bool $forceStyle = false): void
    {
        $cell = $this->findOrCreateCell($dom, $rowEl, $cellRef, $styleId);
        if ($forceStyle || !$cell->hasAttribute('s')) {
            $cell->setAttribute('s', $styleId);
        }
        $cell->setAttribute('t', 'inlineStr');
        $is = $dom->createElementNS(self::MAIN_NS, 'is');
        $t = $dom->createElementNS(self::MAIN_NS, 't');
        $t->appendChild($dom->createTextNode($value));
        $is->appendChild($t);
        $cell->appendChild($is);
    }

    private function setNumericCell(\DOMDocument $dom, \DOMElement $rowEl, string $cellRef, string $styleId, string $numValue): void
    {
        $cell = $this->findOrCreateCell($dom, $rowEl, $cellRef, $styleId);
        if (!$cell->hasAttribute('s')) {
            $cell->setAttribute('s', $styleId);
        }
        $cell->removeAttribute('t');
        $v = $dom->createElementNS(self::MAIN_NS, 'v', $numValue);
        $cell->appendChild($v);
    }

    private function setNumberFormulaCell(\DOMDocument $dom, \DOMElement $rowEl, string $cellRef, string $styleId, string $formula, string $cachedNum): void
    {
        $cell = $this->findOrCreateCell($dom, $rowEl, $cellRef, $styleId);
        $cell->setAttribute('s', $styleId);
        $cell->removeAttribute('t');
        $f = $dom->createElementNS(self::MAIN_NS, 'f', $formula);
        $v = $dom->createElementNS(self::MAIN_NS, 'v', $cachedNum);
        $cell->appendChild($f);
        $cell->appendChild($v);
    }

    private function sortRowCellsByColumnOrder(\DOMElement $rowEl): void
    {
        $cells = [];
        foreach ($rowEl->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->localName === 'c') {
                $letters = preg_replace('/[^A-Z]/', '', strtoupper($child->getAttribute('r')));
                $cells[] = ['idx' => $this->colToInt($letters), 'node' => $child];
            }
        }
        usort($cells, fn($a, $b) => $a['idx'] <=> $b['idx']);
        foreach ($cells as $c) {
            $rowEl->appendChild($c['node']);
        }
    }

    private function colToInt(string $letters): int
    {
        $n = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $n = $n * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $n;
    }
}

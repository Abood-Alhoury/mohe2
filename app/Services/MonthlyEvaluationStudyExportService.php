<?php

namespace App\Services;

use Illuminate\Support\Collection;

class MonthlyEvaluationStudyExportService
{
    /**
     * توليد تقرير إكسل شهري (.xlsx) للدراسة والمتابعة الإدارية في مجلس التعليم العالي:
     * - الورقة 1 (ملخص الدراسة الشهرية): مؤشرات الأداء الشهرية + توزيع التقييمات حسب الجامعة
     * - الورقة 2 (تفاصيل المقيمين والنتائج): من قيّم ومن لم يقيّم بعد، المرشح، الأطروحة، القرار، التواريخ، النتيجة
     *   مع حفظ الأرقام الوطنية كنص صريح (@) لمنع فقدان الأصفار البادئة.
     */
    public function buildXlsx(Collection $rows, array $studyStats, string $month, string $destPath): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($destPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('تعذر إنشاء ملف إكسل لتقرير الدراسة الشهرية.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildSummarySheetXml($rows, $studyStats, $month));
            $zip->addFromString('xl/worksheets/sheet2.xml', $this->buildDetailsSheetXml($rows, $month));
        } finally {
            $zip->close();
        }

        return $destPath;
    }

    private function buildSummarySheetXml(Collection $rows, array $studyStats, string $month): string
    {
        $monthLabel = ($month === '' || $month === 'all') ? 'كافة الأشهر' : $month;
        $totalAssigned = (int) ($studyStats['total_assigned'] ?? $rows->count());
        $evaluatedTotal = (int) ($studyStats['evaluated_count'] ?? 0);
        $positiveCount = (int) ($studyStats['positive_count'] ?? 0);
        $negativeCount = (int) ($studyStats['negative_count'] ?? 0);
        $pendingCount = (int) ($studyStats['pending_count'] ?? 0);
        $apologizedCount = (int) ($studyStats['apologized_count'] ?? 0);
        $distinctDoctors = (int) ($studyStats['distinct_doctors'] ?? 0);
        $distinctCandidates = (int) ($studyStats['distinct_candidates'] ?? 0);
        $completionPct = $totalAssigned > 0 ? round(($evaluatedTotal / $totalAssigned) * 100, 1) . '%' : '0%';

        $rowsXml = '';
        // ترويسة التقرير
        $rowsXml .= '<row r="1" ht="28" customHeight="1">'
            . $this->inlineStrCell('A1', 1, 'مجلس التعليم العالي — تقرير الدراسة والمتابعة الشهرية لتقييمات الإنتاج العلمي')
            . $this->inlineStrCell('B1', 1, '')
            . $this->inlineStrCell('C1', 1, '')
            . $this->inlineStrCell('D1', 1, '')
            . $this->inlineStrCell('E1', 1, '')
            . $this->inlineStrCell('F1', 1, '')
            . '</row>';

        $rowsXml .= '<row r="2" ht="20" customHeight="1">'
            . $this->inlineStrCell('A2', 5, 'الفترة المشمولة: ' . $monthLabel)
            . $this->inlineStrCell('B2', 5, 'تاريخ الاستخراج: ' . now()->format('Y-m-d'))
            . '</row>';

        // جدول المؤشرات الشهرية
        $rowsXml .= '<row r="4" ht="22" customHeight="1">'
            . $this->inlineStrCell('A4', 1, 'المؤشر التحليلي الشهري')
            . $this->inlineStrCell('B4', 1, 'العدد / القيمة')
            . '</row>';

        $kpis = [
            ['إجمالي التكليفات الفعالة (المُرسلة ضمن الفترة)', $totalAssigned, true],
            ['التقييمات المنجزة (تم استلام التقييم)', $evaluatedTotal, true],
            ['نتيجة التقييم: يرقى (موافق)', $positiveCount, true],
            ['نتيجة التقييم: لا يرقى (رافض)', $negativeCount, true],
            ['بانتظار رد المقيم (لم يقيّم بعد)', $pendingCount, true],
            ['حالات الاعتذار المسجلة في الفترة', $apologizedCount, true],
            ['عدد أعضاء الهيئة التدريسية المكلفين (بدون تكرار)', $distinctDoctors, true],
            ['عدد المرشحين المشمولين في الفترة', $distinctCandidates, true],
            ['نسبة إنجاز التقييمات', $completionPct, false],
        ];

        $r = 5;
        foreach ($kpis as [$label, $val, $isNum]) {
            $rowsXml .= '<row r="' . $r . '" ht="20" customHeight="1">'
                . $this->inlineStrCell("A{$r}", 2, $label)
                . ($isNum ? $this->numCell("B{$r}", 4, (string) $val) : $this->inlineStrCell("B{$r}", 4, (string) $val))
                . '</row>';
            $r++;
        }

        // جدول التوزيع حسب الجامعة
        $r += 2;
        $uniHeaderRow = $r;
        $rowsXml .= '<row r="' . $uniHeaderRow . '" ht="22" customHeight="1">'
            . $this->inlineStrCell("A{$uniHeaderRow}", 1, 'الجامعة')
            . $this->inlineStrCell("B{$uniHeaderRow}", 1, 'إجمالي التكليفات')
            . $this->inlineStrCell("C{$uniHeaderRow}", 1, 'قيّم (منجز)')
            . $this->inlineStrCell("D{$uniHeaderRow}", 1, 'يرقى')
            . $this->inlineStrCell("E{$uniHeaderRow}", 1, 'لا يرقى')
            . $this->inlineStrCell("F{$uniHeaderRow}", 1, 'لم يقيّم بعد')
            . '</row>';

        $byUni = $rows->groupBy(fn($it) => $it->facultyMember?->university_name ?: 'غير محددة')
            ->sortByDesc(fn($grp) => $grp->count());

        $r++;
        foreach ($byUni as $uniName => $grp) {
            $tot = $grp->count();
            $pos = $grp->where('status', 'positive')->count();
            $neg = $grp->where('status', 'negative')->count();
            $done = $pos + $neg;
            $pend = $grp->where('status', 'pending')->count();

            $rowsXml .= '<row r="' . $r . '" ht="20" customHeight="1">'
                . $this->inlineStrCell("A{$r}", 2, (string) $uniName)
                . $this->numCell("B{$r}", 4, (string) $tot)
                . $this->numCell("C{$r}", 4, (string) $done)
                . $this->numCell("D{$r}", 4, (string) $pos)
                . $this->numCell("E{$r}", 4, (string) $neg)
                . $this->numCell("F{$r}", 4, (string) $pend)
                . '</row>';
            $r++;
        }

        $maxRow = max($r, 20);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:F' . $maxRow . '"/>'
            . '<sheetViews><sheetView rightToLeft="1" tabSelected="1" workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="19"/>'
            . '<cols>'
            . '<col min="1" max="1" width="44" customWidth="1"/>'
            . '<col min="2" max="2" width="18" customWidth="1"/>'
            . '<col min="3" max="3" width="16" customWidth="1"/>'
            . '<col min="4" max="4" width="14" customWidth="1"/>'
            . '<col min="5" max="5" width="14" customWidth="1"/>'
            . '<col min="6" max="6" width="16" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '<mergeCells count="1"><mergeCell ref="A1:F1"/></mergeCells>'
            . '</worksheet>';
    }

    private function buildDetailsSheetXml(Collection $rows, string $month): string
    {
        $headers = [
            'م',
            'الشهر',
            'رقم الطلب',
            'اسم المرشح',
            'الرقم الوطني للمرشح',
            'عنوان الأطروحة / الرسالة',
            'اختصاص المرشح',
            'نوع اللجنة',
            'رقم القرار',
            'تاريخ القرار',
            'اسم المقيم',
            'الرقم الوطني للمقيم',
            'الجامعة',
            'الكلية',
            'الاختصاص العام للمقيم',
            'الاختصاص الدقيق للمقيم',
            'تاريخ الإرسال',
            'حالة التقييم',
            'تاريخ التقييم',
            'ملاحظات التقييم',
        ];

        $widths = [
            1 => 6, 2 => 11, 3 => 18, 4 => 24, 5 => 16,
            6 => 36, 7 => 22, 8 => 14, 9 => 12, 10 => 13,
            11 => 24, 12 => 16, 13 => 20, 14 => 22, 15 => 22,
            16 => 26, 17 => 13, 18 => 24, 19 => 13, 20 => 28,
        ];

        $colsXml = '';
        foreach ($widths as $idx => $w) {
            $colStyle = in_array($idx, [3, 5, 9, 12], true) ? ' style="3"' : '';
            $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . $w . '"' . $colStyle . ' customWidth="1"/>';
        }

        $rowsXml = '<row r="1" ht="24" customHeight="1">';
        foreach ($headers as $cIdx => $title) {
            $rowsXml .= $this->inlineStrCell($this->colLetter($cIdx + 1) . '1', 1, $title);
        }
        $rowsXml .= '</row>';

        $seq = 0;
        $monthLabel = ($month === '' || $month === 'all') ? 'الكل' : $month;

        foreach ($rows as $it) {
            $seq++;
            $rowNum = $seq + 1;
            $m = $it->facultyMember;
            $app = $it->application;
            $cand = $app?->candidate;
            $comm = $it->committee;
            $phdEd = $app?->educations?->first(
                fn($e) => (int) $e->education_level_id === 3 || str_contains(optional($e->level)->name ?? '', 'دكتوراه')
            );

            $statusText = match ($it->status) {
                'positive' => 'قيّم: يرقى (موافق)',
                'negative' => 'قيّم: لا يرقى (رافض)',
                default => 'لم يقيّم بعد (بانتظار الرد)',
            };

            $vals = [
                (string) $seq,
                $monthLabel,
                (string) ($app?->application_no ?? ''),
                (string) ($cand?->full_name ?? ''),
                (string) ($cand?->national_id ?? ''),
                (string) ($phdEd?->thesis_title ?? ''),
                (string) ($comm?->candidate_specialization ?? ''),
                ($comm?->round_number === 2) ? 'لجنة تظلم' : 'لجنة أساسية',
                (string) ($comm?->decision_no ?? ''),
                (string) ($comm?->decision_date?->format('Y-m-d') ?? ''),
                (string) ($m?->full_name ?? $it->evaluator_name_snapshot ?? ''),
                (string) ($m?->national_id ?? ''),
                (string) ($m?->university_name ?? ''),
                (string) ($m?->faculty ?? ''),
                (string) ($m?->specialization ?? ''),
                (string) ($m?->exact_specialization ?? ''),
                (string) ($it->sent_at?->format('Y-m-d') ?? $comm?->decision_date?->format('Y-m-d') ?? ''),
                $statusText,
                (string) ($it->evaluated_at?->format('Y-m-d') ?? ''),
                (string) ($it->evaluation_notes ?? ''),
            ];

            $rowsXml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            foreach ($vals as $cIdx => $v) {
                $colNum = $cIdx + 1;
                $ref = $this->colLetter($colNum) . $rowNum;
                if ($colNum === 1) {
                    $rowsXml .= $this->numCell($ref, 4, $v);
                } elseif (in_array($colNum, [3, 5, 9, 12], true)) {
                    // نص صريح (@) للرقم الوطني ورقم الطلب ورقم القرار
                    $rowsXml .= $this->inlineStrCell($ref, 3, $v);
                } elseif (in_array($colNum, [2, 8, 10, 17, 19], true)) {
                    $rowsXml .= $this->inlineStrCell($ref, 4, $v);
                } else {
                    $rowsXml .= $this->inlineStrCell($ref, 2, $v);
                }
            }
            $rowsXml .= '</row>';
        }

        $maxRow = max($seq + 1, 2);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:T' . $maxRow . '"/>'
            . '<sheetViews><sheetView rightToLeft="1" workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="19"/>'
            . '<cols>' . $colsXml . '</cols>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="11"/><color rgb="FF0F1B2D"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF6E531B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF18263D"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF7F3EA"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD5DEE8"/></left>'
            . '<right style="thin"><color rgb="FFD5DEE8"/></right>'
            . '<top style="thin"><color rgb="FFD5DEE8"/></top>'
            . '<bottom style="thin"><color rgb="FFD5DEE8"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            // 0: default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: Navy Header
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: Right-aligned text
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 3: Explicit TEXT (@ = numFmtId 49) centered
            . '<xf numFmtId="49" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4: Centered value
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 5: Subtle Gold meta bar
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="ملخص الدراسة الشهرية" sheetId="1" r:id="rId1"/>'
            . '<sheet name="تفاصيل المقيمين والنتائج" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function inlineStrCell(string $ref, int $styleId, string $value): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
    }

    private function numCell(string $ref, int $styleId, string $value): string
    {
        return '<c r="' . $ref . '" s="' . $styleId . '"><v>' . (int) $value . '</v></c>';
    }

    private function colLetter(int $num): string
    {
        $letter = '';
        while ($num > 0) {
            $rem = ($num - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $num = intdiv($num - 1, 26);
        }
        return $letter;
    }
}

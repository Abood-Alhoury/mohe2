<?php

namespace App\Services;

class FacultyExcelTemplateService
{
    /**
     * توليد نموذج إكسل رسمي (.xlsx) مطابق 100% لتنسيق Book1 (12 عموداً بالترتيب الدقيق)
     * مع تنسيق أعمدة رقم الهاتف والرقم الوطني وحساب شام كاش كنص صريح (@) لمنع إسقاط الأصفار أو التحويل العلمي.
     */
    public function buildBook1TemplateXlsx(string $destPath): string
    {
        $headers = [
            'م',
            'الكلية',
            'القسم',
            'الاختصاص العام',
            'الاختصاص الدقيق',
            'الجامعة',
            'الاسم الثلاثي',
            'المرتبة العلمية',
            'الوضع الحالي',
            'رقم الهاتف',
            'الرقم الوطني',
            'حساب شام كاش',
        ];

        $sampleRows = [
            [
                '1',
                'الآداب والعلوم الإنسانية',
                'التاريخ',
                'التاريخ',
                'تاريخ أفريقيا الحديث والمعاصر',
                'جامعة حمص',
                'حلا مؤيد العلي',
                'مدرس متفرغ',
                'قائم على رأس عمله',
                '0937285435',
                '05020028086',
                '6889212752340529',
            ],
            [
                '2',
                'الهندسة المدنية',
                'الهندسة الإنشائية',
                'خرسانة مسلحة',
                'الهندسة الإنشائية',
                'جامعة حماة',
                'أحمد محمد العلي',
                'أستاذ مساعد',
                'قائم على رأس عمله',
                '0933123456',
                '05010012345',
                '1234567890123456',
            ],
        ];

        $colWidths = [
            1 => 6,
            2 => 26,
            3 => 24,
            4 => 22,
            5 => 36,
            6 => 20,
            7 => 26,
            8 => 16,
            9 => 20,
            10 => 18,
            11 => 18,
            12 => 22,
        ];

        $zip = new \ZipArchive();
        if ($zip->open($destPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('تعذر إنشاء ملف نموذج إكسل (Book1).');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($headers, $sampleRows, $colWidths));
        } finally {
            $zip->close();
        }

        return $destPath;
    }

    private function sheetXml(array $headers, array $sampleRows, array $colWidths): string
    {
        $colsXml = '';
        foreach ($colWidths as $idx => $w) {
            // أعمدة J(10)=رقم الهاتف، K(11)=الرقم الوطني، L(12)=حساب شام كاش تحمل نمط النص الصريح (style=3 -> @)
            $colStyle = ($idx >= 10) ? ' style="3"' : '';
            $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . $w . '"' . $colStyle . ' customWidth="1"/>';
        }

        $rowsXml = '';

        // الصف 1: الترويسة الرسمية المطابقة لـ Book1
        $rowsXml .= '<row r="1" ht="24" customHeight="1">';
        foreach ($headers as $cIdx => $title) {
            $ref = $this->colLetter($cIdx + 1) . '1';
            $rowsXml .= $this->inlineStrCell($ref, 1, $title);
        }
        $rowsXml .= '</row>';

        // الصفوف النموذجية (2..3)
        foreach ($sampleRows as $rOffset => $rowData) {
            $rowNum = $rOffset + 2;
            $rowsXml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            foreach ($rowData as $cIdx => $val) {
                $colNum = $cIdx + 1;
                $ref = $this->colLetter($colNum) . $rowNum;
                if ($colNum === 1) {
                    $rowsXml .= '<c r="' . $ref . '" s="4"><v>' . (int) $val . '</v></c>';
                } elseif ($colNum >= 10) {
                    // نص صريح (@) للأرقام الطويلة والهواتف
                    $rowsXml .= $this->inlineStrCell($ref, 3, (string) $val);
                } else {
                    $rowsXml .= $this->inlineStrCell($ref, 2, (string) $val);
                }
            }
            $rowsXml .= '</row>';
        }

        // تهيئة 300 صف إضافي بتنسيق نصي صريح لأعمدة الهاتف والوطني وشام كاش
        for ($rowNum = count($sampleRows) + 2; $rowNum <= 300; $rowNum++) {
            $rowsXml .= '<row r="' . $rowNum . '">';
            $rowsXml .= '<c r="J' . $rowNum . '" s="3"/>';
            $rowsXml .= '<c r="K' . $rowNum . '" s="3"/>';
            $rowsXml .= '<c r="L' . $rowNum . '" s="3"/>';
            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:L300"/>'
            . '<sheetViews><sheetView rightToLeft="1" tabSelected="1" workbookViewId="0">'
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
            . '<fonts count="3">'
            . '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="11"/><color rgb="FF0F1B2D"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF18263D"/><bgColor indexed="64"/></patternFill></fill>'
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
            . '<cellXfs count="5">'
            // 0: default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: header (Navy fill, white bold centered)
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: standard RTL text cell
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 3: explicit TEXT (@ = numFmtId 49) centered for Phone / National ID / Sham Cash
            . '<xf numFmtId="49" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4: centered sequence number (م)
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="أعضاء الهيئة التدريسية" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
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
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function inlineStrCell(string $ref, int $styleId, string $value): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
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

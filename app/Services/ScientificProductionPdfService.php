<?php

namespace App\Services;

use App\Models\SiteSetting;
use Barryvdh\DomPDF\Facade\Pdf;

class ScientificProductionPdfService
{
    /**
     * توليد ملف PDF مؤقت (لورقة واحدة أو للقرارات الـ 4 مدمجة) عبر Chromium أو DomPDF كبديل تلقائي
     */
    public function buildPdfFromData(array $payload, array $scopes, ?array $livePanes, string $destPdfPath): string
    {
        $html = $this->buildStandaloneHtml($payload, $scopes, $livePanes);
        $this->renderHtmlToPdf($html, $destPdfPath);
        return $destPdfPath;
    }

    /**
     * توليد حزمة ZIP تحتوي 4 ملفات PDF مستقلة (القرار الرئيسي + كتب المقيمين الثلاثة) عبر توليد واحد سريع ثم تقسيم الصفحات بـ FPDI
     */
    public function buildPdfZipFromData(array $payload, ?array $livePanes, string $zipDestPath): string
    {
        $scopes = ['main', 'branch_1', 'branch_2', 'branch_3'];
        $tmpWorkDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_pdfzip_' . uniqid('', true);
        if (!mkdir($tmpWorkDir, 0777, true) && !is_dir($tmpWorkDir)) {
            throw new \RuntimeException('تعذر إنشاء مجلد مؤقت لتجهيز ملفات PDF.');
        }

        $cleanup = [];
        try {
            $combinedPdf = $tmpWorkDir . DIRECTORY_SEPARATOR . 'all_four.pdf';
            $this->buildPdfFromData($payload, $scopes, $livePanes, $combinedPdf);
            $cleanup[] = $combinedPdf;

            $decLabel = trim((string) ($payload['decision_no'] ?? '')) ?: 'مسودة';
            $doctors = $payload['doctors'] ?? [];
            $targetNames = [
                $this->sanitizeFilename('قرار رقم ' . $decLabel . ' - الرئيسي') . '.pdf',
            ];
            foreach ($doctors as $idx => $doc) {
                $docFile = $this->sanitizeFilename((string) ($doc['name'] ?? ('مقيم ' . ($idx + 1)))) . '.pdf';
                if (in_array($docFile, $targetNames, true)) {
                    $docFile = $this->sanitizeFilename((string) ($doc['name'] ?? 'مقيم') . ' (' . ($idx + 1) . ')') . '.pdf';
                }
                $targetNames[] = $docFile;
            }

            $splitFiles = [];
            $fpdi = new \setasign\Fpdi\Fpdi();
            $pageCount = $fpdi->setSourceFile($combinedPdf);

            if ($pageCount >= count($targetNames)) {
                foreach ($targetNames as $idx => $entryName) {
                    $single = new \setasign\Fpdi\Fpdi();
                    $single->setSourceFile($combinedPdf);
                    $tpl = $single->importPage($idx + 1);
                    $size = $single->getTemplateSize($tpl);
                    $single->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $single->useTemplate($tpl);

                    $singlePath = $tmpWorkDir . DIRECTORY_SEPARATOR . $entryName;
                    $single->Output('F', $singlePath);
                    $splitFiles[$singlePath] = $entryName;
                    $cleanup[] = $singlePath;
                }
            } else {
                // في حال تفاوت عدد الصفحات لأي سبب، نولد كل ورقة بشكل مستقل لضمان الدقة
                foreach ($scopes as $idx => $sc) {
                    $entryName = $targetNames[$idx] ?? ($sc . '.pdf');
                    $singlePath = $tmpWorkDir . DIRECTORY_SEPARATOR . $entryName;
                    $this->buildPdfFromData($payload, [$sc], $livePanes, $singlePath);
                    $splitFiles[$singlePath] = $entryName;
                    $cleanup[] = $singlePath;
                }
            }

            $zip = new \ZipArchive();
            if ($zip->open($zipDestPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('تعذر إنشاء الأرشيف المضغوط لملفات PDF.');
            }
            foreach ($splitFiles as $abs => $entryName) {
                $zip->addFile($abs, $entryName);
            }
            $zip->close();
        } finally {
            foreach ($cleanup as $f) {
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

    private function buildStandaloneHtml(array $data, array $scopes, ?array $livePanes): string
    {
        $logoPath = file_exists(public_path('assets/report_logo.png'))
            ? public_path('assets/report_logo.png')
            : (file_exists(public_path('report_logo.png')) ? public_path('report_logo.png') : null);
        $logoDataUri = $logoPath ? ('data:image/png;base64,' . base64_encode(file_get_contents($logoPath))) : '';

        $bodyHtml = '';
        $hasAllLivePanes = is_array($livePanes) && count(array_intersect($scopes, array_keys($livePanes))) === count($scopes);

        if ($hasAllLivePanes) {
            foreach ($scopes as $sc) {
                $paneHtml = $this->sanitizePaneHtml((string) ($livePanes[$sc] ?? ''), $logoDataUri);
                $bodyHtml .= '<div class="sp-pdf-sheet">' . $paneHtml . '</div>';
            }
        } else {
            $bodyHtml = view('admin.scientific_production.partials._decision_pdf_pages', [
                'data' => $data,
                'scopes' => $scopes,
                'logoDataUri' => $logoDataUri,
            ])->render();
        }

        $ibmReg = str_replace('\\', '/', public_path('fonts/IBMPlexSansArabic-Regular.ttf'));
        $ibmBold = str_replace('\\', '/', public_path('fonts/IBMPlexSansArabic-Bold.ttf'));
        $fallbackFace = '';
        if (file_exists($ibmReg)) {
            $fallbackFace .= "@font-face{font-family:'IBMPlexArabicLocal';src:url('file:///{$ibmReg}') format('truetype');font-weight:normal;}";
        }
        if (file_exists($ibmBold)) {
            $fallbackFace .= "@font-face{font-family:'IBMPlexArabicLocal';src:url('file:///{$ibmBold}') format('truetype');font-weight:bold;}";
        }

        // تضمين جميع الخطوط المحلية مباشرة عبر file:/// لمنع أي طلب HTTP خارجي أو إلى 127.0.0.1 (يمنع التعليق Deadlock نهائياً)
        $localWebfontsCss = $this->buildInlineLocalFontsCss();

        $font = SiteSetting::decisionFontConfig();
        $fontCssStack = $font['css_stack'];

        return <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>قرارات لجنة الإنتاج العلمي</title>
<style>
{$fallbackFace}
/* __LOCAL_WOFF2_START__ */
{$localWebfontsCss}
/* __LOCAL_WOFF2_END__ */
@page { size: A4 portrait; margin: 0; }
* { box-sizing: border-box; }
html, body {
    margin: 0;
    padding: 0;
    background: #ffffff;
    color: #000000;
    direction: rtl;
    text-align: right;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
.sp-pdf-sheet,
.sp-pdf-sheet * {
    font-family: {$fontCssStack} !important;
    color: #000000 !important;
}
.sp-pdf-sheet [dir="ltr"],
.sp-pdf-sheet [dir="ltr"] * {
    font-family: 'Times New Roman', Georgia, serif !important;
}
.sp-pdf-sheet {
    width: 210mm;
    height: 296.5mm;
    padding: 13mm 17mm;
    position: relative;
    overflow: hidden;
    page-break-after: always;
    background: #ffffff;
}
.sp-pdf-sheet:last-child {
    page-break-after: auto;
}
.sp-comm-table {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0 12px 0;
}
.sp-comm-table th,
.sp-comm-table td {
    border: 1.5px solid #000000;
    padding: 6px 10px;
    text-align: center;
    vertical-align: middle;
    font-size: 16pt;
    line-height: 1.35;
}
.sp-comm-table th {
    font-weight: 700;
    background: #f8fafc;
}
</style>
</head>
<body>
{$bodyHtml}
</body>
</html>
HTML;
    }

    public function renderHtmlToPdf(string $html, string $destPdfPath, string $orientation = 'portrait'): void
    {
        // تطهير أي روابط HTTP/HTTPS من ملف HTML قبل تمريره لـ Chromium (منع أي طلب شبكة أو تعليق مع خادم PHP المحلي)
        $offlineHtml = $this->makeHtmlStrictlyOffline($html);

        $browser = $this->findChromiumBinary();
        if ($browser !== null) {
            $tmpHtml = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_render_' . uniqid('', true) . '.html';
            $tmpProfile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sp_chrome_prof_' . uniqid('', true);
            file_put_contents($tmpHtml, $offlineHtml);

            try {
                $url = 'file:///' . str_replace('\\', '/', $tmpHtml);
                $cmd = escapeshellarg($browser)
                    . ' --headless=new --disable-gpu --no-sandbox --no-first-run --disable-extensions'
                    . ' --disable-background-networking --disable-sync --disable-default-apps --mute-audio'
                    . ' --allow-file-access-from-files --host-resolver-rules="MAP * ~NOTFOUND"'
                    . ' --user-data-dir=' . escapeshellarg($tmpProfile)
                    . ' --no-pdf-header-footer'
                    . ' --print-to-pdf=' . escapeshellarg($destPdfPath)
                    . ' ' . escapeshellarg($url);

                $nullPath = (PHP_OS_FAMILY === 'Windows') ? 'NUL' : '/dev/null';
                $procOptions = (PHP_OS_FAMILY === 'Windows') ? ['bypass_shell' => true] : [];
                $proc = proc_open($cmd, [
                    0 => ['file', $nullPath, 'r'],
                    1 => ['file', $nullPath, 'a'],
                    2 => ['file', $nullPath, 'a'],
                ], $pipes, null, null, $procOptions);

                if (is_resource($proc)) {
                    // مهلة أمان قصوى (20 ثانية) لمنع تعليق الخادم نهائياً تحت أي ظرف
                    $deadline = microtime(true) + 20.0;
                    while (true) {
                        $st = proc_get_status($proc);
                        if (!$st['running']) {
                            break;
                        }
                        if (microtime(true) >= $deadline) {
                            $pid = (int) ($st['pid'] ?? 0);
                            if (PHP_OS_FAMILY === 'Windows' && $pid > 0) {
                                @exec("taskkill /F /T /PID {$pid} >NUL 2>&1");
                            }
                            @proc_terminate($proc);
                            break;
                        }
                        usleep(100000);
                    }
                    proc_close($proc);
                }

                if (file_exists($destPdfPath) && filesize($destPdfPath) > 512) {
                    return;
                }
            } finally {
                if (file_exists($tmpHtml)) {
                    @unlink($tmpHtml);
                }
                $this->deleteDirectory($tmpProfile);
            }
        }

        // بديل احتياطي عبر DomPDF + ArPHP إذا لم يتوفر Chromium على الخادم
        $domHtml = preg_replace('#/\* __LOCAL_WOFF2_START__ \*/.*?/\* __LOCAL_WOFF2_END__ \*/#s', '', $offlineHtml) ?? $offlineHtml;
        try {
            $arabic = new \ArPHP\I18N\Arabic();
            $styles = [];
            $domHtml = preg_replace_callback('/<style[^>]*>.*?<\/style>/si', function ($m) use (&$styles) {
                $key = '___PDF_STYLE_' . count($styles) . '___';
                $styles[$key] = $m[0];
                return $key;
            }, $domHtml);

            $p = $arabic->arIdentify($domHtml);
            if ($p && count($p) > 0) {
                for ($i = count($p) - 1; $i >= 0; $i -= 2) {
                    $glyphs = $arabic->utf8Glyphs(substr($domHtml, $p[$i - 1], $p[$i] - $p[$i - 1]), 1000000);
                    $domHtml = substr_replace($domHtml, $glyphs, $p[$i - 1], $p[$i] - $p[$i - 1]);
                }
            }
            foreach ($styles as $k => $blk) {
                $domHtml = str_replace($k, $blk, $domHtml);
            }
        } catch (\Throwable $e) {
            // متابعة بدون تشكيل إضافي عند تعذر ArPHP
        }

        $orientationClean = ($orientation === 'landscape') ? 'landscape' : 'portrait';
        $pdf = Pdf::loadHTML($domHtml)->setPaper('A4', $orientationClean);
        file_put_contents($destPdfPath, $pdf->output());
    }

    /**
     * قراءة ملف الخطوط المحلي (public/vendor/fonts/fonts.css) وتحويل مساراته إلى file:/// محلية مباشرة دون HTTP
     */
    private function buildInlineLocalFontsCss(): string
    {
        $cssFile = public_path('vendor/fonts/fonts.css');
        if (!is_file($cssFile)) {
            return '';
        }
        $css = @file_get_contents($cssFile);
        if (!is_string($css) || $css === '') {
            return '';
        }
        $fontsDirUrl = 'file:///' . str_replace('\\', '/', public_path('vendor/fonts/'));
        return str_replace(
            ["url('./files/", 'url("./files/', 'url(./files/'],
            ["url('{$fontsDirUrl}files/", "url(\"{$fontsDirUrl}files/", "url({$fontsDirUrl}files/"],
            $css
        );
    }

    /**
     * تحويل أي صور محلية (http://127.0.0.1/assets/... أو /assets/...) إلى Base64 وإزالة أي روابط HTTP خارجية/محلية
     */
    private function makeHtmlStrictlyOffline(string $html): string
    {
        // إزالة أي <link href="http..."> أو @import url("http...") لمنع تعليق المتصفح بالانتظار على الشبكة
        $clean = preg_replace('/<link\b[^>]*\bhref=["\']https?:\/\/[^"\']+["\'][^>]*>/i', '', $html) ?? $html;
        $clean = preg_replace('/@import\s+url\(["\']?https?:\/\/[^)]+["\']?\)\s*;?/i', '', $clean) ?? $clean;

        // تحويل أي صور تشير إلى خادم محلي أو مسار نسبي داخل public إلى data URI مباشرة
        $clean = preg_replace_callback(
            '/(<img\b[^>]*\bsrc=)(["\'])([^"\']+)\2/i',
            function ($m) {
                $src = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
                if (str_starts_with($src, 'data:') || str_starts_with($src, 'file:///')) {
                    return $m[0];
                }
                $pathPart = parse_url($src, PHP_URL_PATH);
                if (is_string($pathPart) && $pathPart !== '') {
                    $rel = ltrim($pathPart, '/');
                    $abs = public_path($rel);
                    if (is_file($abs)) {
                        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'jpg', 'jpeg' => 'image/jpeg',
                            'gif' => 'image/gif',
                            'svg' => 'image/svg+xml',
                            'webp' => 'image/webp',
                            default => 'application/octet-stream',
                        };
                        $b64 = base64_encode((string) @file_get_contents($abs));
                        if ($b64 !== '') {
                            return $m[1] . '"data:' . $mime . ';base64,' . $b64 . '"';
                        }
                    }
                }
                return $m[0];
            },
            $clean
        ) ?? $clean;

        return $clean;
    }

    private function findChromiumBinary(): ?string
    {
        $candidates = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/usr/bin/microsoft-edge',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    private function sanitizePaneHtml(string $paneHtml, string $logoDataUri): string
    {
        $clean = preg_replace('#<(script|iframe|object|embed)[^>]*>.*?</\1>#is', '', $paneHtml) ?? $paneHtml;
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+contenteditable\s*=\s*(?:"[^"]*"|\'[^\']*\')/i', '', $clean) ?? $clean;
        // تحويل ألوان التحرير الحمراء على الشاشة إلى اللون الأسود الخالص عند التصدير إلى PDF
        $clean = preg_replace('/color\s*:\s*(?:#[0-9a-fA-F]{3,6}|rgb\([^)]+\))/i', 'color: #000000', $clean) ?? $clean;

        if ($logoDataUri !== '') {
            $clean = preg_replace(
                '/(<img\b[^>]*\bsrc=)(["\'])[^"\']*(?:report_logo\.png|syrian_eagle_gold\.png|logo\.jpg)[^"\']*\2/i',
                '$1"__SP_LOGO_DATA_URI__"',
                $clean
            ) ?? $clean;
            $clean = str_replace('__SP_LOGO_DATA_URI__', $logoDataUri, $clean);
        }
        return $clean;
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        try {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($it as $item) {
                $item->isDir() ? @rmdir($item->getRealPath()) : @unlink($item->getRealPath());
            }
            @rmdir($dir);
        } catch (\Throwable $e) {
            // تجاهل أي ملفات قيد التحرير المؤقت في النظام
        }
    }

    private function sanitizeFilename(string $name): string
    {
        $clean = preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', trim($name));
        $clean = preg_replace('/\s+/u', ' ', $clean);
        return $clean ?: 'decision';
    }
}

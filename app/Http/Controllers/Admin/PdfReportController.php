<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\PdfMergerService;

class PdfReportController extends Controller
{
    public function show($id)
    {
        $application = Application::with([
            'candidate.nationality',
            'workUniversity',
            'courses',
            'experiences',
            'parentApplication.workUniversity',
            'parentApplication.latestDecision',
            'parentApplication.courses',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType'
        ])->findOrFail($id);

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        return view('admin.reports.mozhakkara', compact(
            'application',
            'candidate',
            'highSchoolEd',
            'bachelorEd',
            'diplomaEd',
            'masterEd',
            'phdEd'
        ));
    }

    /**
     * توليد ملف PDF لمذكرة العرض بحيث يخرج دائماً في صفحة A4 واحدة فقط
     * عبر تصغير تلقائي تدريجي للخط والمسافات في حال كثافة البيانات.
     */
    public static function buildSinglePageMozhakkaraPdf(array $viewData): string
    {
        $scales = [1.00, 0.92, 0.85, 0.78, 0.72, 0.66];
        $lastPdfContent = '';

        foreach ($scales as $scale) {
            $html = view('admin.reports.pdf_template', array_merge($viewData, [
                'pdfScale' => $scale,
            ]))->render();

            try {
                $arabic = new \ArPHP\I18N\Arabic();
                $styleBlocks = [];
                $html = preg_replace_callback('/<style[^>]*>.*?<\/style>/si', function ($m) use (&$styleBlocks) {
                    $placeholder = '___STYLE_BLOCK_' . count($styleBlocks) . '___';
                    $styleBlocks[$placeholder] = $m[0];
                    return $placeholder;
                }, $html);

                $p = $arabic->arIdentify($html);
                if ($p && count($p) > 0) {
                    for ($i = count($p) - 1; $i >= 0; $i -= 2) {
                        $utf8ar = $arabic->utf8Glyphs(substr($html, $p[$i - 1], $p[$i] - $p[$i - 1]), 1000000);
                        $html   = substr_replace($html, $utf8ar, $p[$i - 1], $p[$i] - $p[$i - 1]);
                    }
                }

                foreach ($styleBlocks as $placeholder => $block) {
                    $html = str_replace($placeholder, $block, $html);
                }
            } catch (\Throwable $e) {}

            $pdf = Pdf::loadHtml($html)->setPaper('a4', 'portrait')->setWarnings(false);
            $dompdf = $pdf->getDomPDF();
            $dompdf->render();
            $pageCount = (int) $dompdf->getCanvas()->get_page_count();
            $lastPdfContent = $dompdf->output();

            if ($pageCount <= 1) {
                return $lastPdfContent;
            }
        }

        return $lastPdfContent;
    }

    public function downloadPdf($id)
    {
        $application = Application::with([
            'candidate.nationality',
            'workUniversity',
            'courses',
            'experiences',
            'parentApplication.workUniversity',
            'parentApplication.latestDecision',
            'parentApplication.courses',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences'
        ])->findOrFail($id);

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        $pdfContent = self::buildSinglePageMozhakkaraPdf(compact(
            'application',
            'candidate',
            'highSchoolEd',
            'bachelorEd',
            'diplomaEd',
            'masterEd',
            'phdEd'
        ));

        $safeAppNo = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $application->application_no ?? ('App_' . $application->id));
        $candidateName = $candidate ? preg_replace('/[^\p{L}\p{N}\s\-_]/u', '', $candidate->full_name) : '';
        $cleanCandidateName = trim(preg_replace('/\s+/', '_', $candidateName));

        $fileName = 'Mozhakkara_' . $safeAppNo . ($cleanCandidateName ? '_' . $cleanCandidateName : '') . '.pdf';
        $disposition = request()->has('download') ? 'attachment' : 'inline';

        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Length'      => strlen($pdfContent),
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma'              => 'public',
        ]);
    }


    // Consolidated Viewer: Page 1 Mozhakkara report + Page 2+ attachments & decisions
    public function consolidatedView($id)
    {
        $application = Application::with([
            'candidate.nationality',
            'workUniversity',
            'courses',
            'experiences',
            'parentApplication.workUniversity',
            'parentApplication.latestDecision',
            'parentApplication.courses',
            'parentApplication.educations.attachments.attachmentType',
            'parentApplication.decisions',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType',
            'decisions',
            'latestDecision',
        ])->findOrFail($id);

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        return view('admin.reports.consolidated', compact(
            'application', 'candidate', 'highSchoolEd', 'bachelorEd', 'diplomaEd', 'masterEd', 'phdEd'
        ));
    }

    public function downloadConsolidatedPdf($id)
    {
        $application = Application::with([
            'candidate.nationality',
            'workUniversity',
            'courses',
            'experiences',
            'parentApplication.workUniversity',
            'parentApplication.latestDecision',
            'parentApplication.courses',
            'parentApplication.educations.attachments.attachmentType',
            'parentApplication.decisions',
            'educations.level',
            'educations.country',
            'educations.university',
            'educations.residences',
            'educations.attachments.attachmentType',
            'decisions',
            'latestDecision',
        ])->findOrFail($id);

        $candidate = $application->candidate;

        $highSchoolEd = $application->educations->where('level.name', 'ثانوية عامة')->first();
        $bachelorEd   = $application->educations->where('level.name', 'إجازة جامعية')->first();
        $diplomaEd    = $application->educations->where('level.name', 'دبلوم دراسات عليا')->first();
        $masterEd     = $application->educations->where('level.name', 'ماجستير')->first();
        $phdEd        = $application->educations->first(function($e) {
            return ($e->level?->name === 'دكتوراه' || $e->education_level_id == 3) && !str_contains($e->thesis_title ?? '', 'هيئة تدريسية') && !str_contains($e->thesis_title ?? '', 'مركز بحوث');
        }) ?? $application->educations->where('level.name', 'دكتوراه')->first();

        // 1. Generate single-page A4 Mozhakkara PDF (page 1) using DomPDF
        $mozhakkaraBytes = self::buildSinglePageMozhakkaraPdf(compact(
            'application', 'candidate', 'highSchoolEd', 'bachelorEd', 'diplomaEd', 'masterEd', 'phdEd'
        ));
        $mozhakkaraTmpPath = storage_path('app/tmp_mozhakkara_' . $id . '_' . uniqid() . '.pdf');
        file_put_contents($mozhakkaraTmpPath, $mozhakkaraBytes);

        // 2. Build consolidated PDF via PdfMergerService (merges Mozhakkara + decisions + all attachments)
        $mergedContent = PdfMergerService::buildConsolidatedPdf($mozhakkaraTmpPath, $application);
        @unlink($mozhakkaraTmpPath);

        if (!$mergedContent) {
            $mergedContent = $mozhakkaraBytes;
        }

        // 3. Output merged PDF with clean, descriptive filename
        $safeAppNo = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $application->application_no ?? ('App_' . $application->id));
        $candidateName = $candidate ? preg_replace('/[^\p{L}\p{N}\s\-_]/u', '', $candidate->full_name) : '';
        $cleanCandidateName = trim(preg_replace('/\s+/', '_', $candidateName));

        $fileName = 'Merged_Package_' . $safeAppNo . ($cleanCandidateName ? '_' . $cleanCandidateName : '') . '.pdf';

        $disposition = request()->has('download') ? 'attachment' : 'inline';

        return response($mergedContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma'              => 'public',
        ]);
    }
}

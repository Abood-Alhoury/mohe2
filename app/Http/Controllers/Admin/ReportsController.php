<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ExecutiveReportsService;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function __construct(private readonly ExecutiveReportsService $reports)
    {
    }

    /**
     * لوحة مركز التقارير والإحصائيات التنفيذية الشاملة.
     */
    public function index(Request $request)
    {
        $filters = $this->reports->parseFilters($request);
        $payload = $this->reports->buildReportPayload($filters, true);

        return view('admin.reports.index', $payload);
    }

    /**
     * توليد وتنزيل (أو معاينة) التقرير التنفيذي بصيغة PDF حقيقية بدعم الأرقام الهندية والخطوط العربية.
     */
    public function exportPdf(Request $request)
    {
        @set_time_limit(120);

        $filters = $this->reports->parseFilters($request);
        $payload = $this->reports->buildReportPayload($filters, false);
        $pdfPath = $this->reports->renderPdfBinary($payload);

        $asciiName = 'MOHE_Report_' . $filters['report_type']
            . ($payload['selectedUniversity'] ? '_U' . $payload['selectedUniversity']->id : '')
            . '_' . now()->format('Ymd_His') . '.pdf';

        $arabicTitle = $filters['report_title']
            . ($payload['selectedUniversity'] ? ' - ' . $payload['selectedUniversity']->name : '')
            . '_' . now()->format('Y-m-d') . '.pdf';

        $dispositionType = $request->boolean('preview') ? 'inline' : 'attachment';
        $disposition = $dispositionType
            . '; filename="' . $asciiName . '"'
            . "; filename*=UTF-8''" . rawurlencode($arabicTitle);

        return response()->file($pdfPath, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => $disposition,
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    /**
     * تصدير بيانات التقرير المختار بصيغة Excel (UTF-8 RTL).
     */
    public function exportExcel(Request $request)
    {
        $filters = $this->reports->parseFilters($request);
        $payload = $this->reports->buildReportPayload($filters, false);
        $html = $this->reports->streamExcelHtml($payload);

        $asciiName = 'MOHE_Report_' . $filters['report_type'] . '_' . now()->format('Ymd_His') . '.xls';
        $arabicTitle = $filters['report_title']
            . ($payload['selectedUniversity'] ? ' - ' . $payload['selectedUniversity']->name : '')
            . '_' . now()->format('Y-m-d') . '.xls';

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $asciiName . "\"; filename*=UTF-8''" . rawurlencode($arabicTitle),
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }
}

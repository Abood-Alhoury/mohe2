@extends('layouts.admin')
@section('title', 'مذكرة عرض بيانات المرشح (A4) - ' . ($candidate->full_name ?? ''))

@push('styles')
    @include('admin.reports.partials._mozhakkara_styles')
@endpush

@section('content')
<div class="container-fluid px-4 py-3 moz-page-shell" dir="rtl">
    <div class="d-flex flex-column align-items-center w-100">
        <!-- ACTION BAR (ADMIN) -->
        <div class="w-100 mb-4 no-print p-3 bg-white shadow-sm rounded border d-flex flex-wrap justify-content-between align-items-center gap-3" style="max-width: 210mm;">
            <a href="{{ Auth::user()?->isScientificProductionOfficer() ? route('admin.scientific_production.show', $application->id) : route('admin.applications.index') }}" class="btn btn-outline-dark fw-bold px-3">
                <i class="fa-solid fa-arrow-right me-1.5"></i> {{ Auth::user()?->isScientificProductionOfficer() ? 'العودة لملف الإنتاج العلمي' : 'العودة لجدول الطلبات' }}
            </a>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.download_pdf', ['id' => $application->id, 'download' => 1]) }}" class="btn btn-dark fw-bold px-4 py-2 shadow-xs">
                    <i class="fa-solid fa-file-pdf me-1.5"></i> تنزيل PDF
                </a>
                <button type="button" onclick="window.print()" class="btn btn-outline-dark fw-bold px-4 py-2">
                    <i class="fa-solid fa-print me-1.5"></i> طباعة A4
                </button>
            </div>
        </div>

        <!-- MOZHAKKARA DOCUMENT PAPER (EXACT A4 OFFICIAL B&W) -->
        <div class="d-flex justify-content-center w-100 overflow-auto py-1">
            @include('admin.reports.mozhakkara_paper_snippet')
        </div>
    </div>
</div>
@endsection

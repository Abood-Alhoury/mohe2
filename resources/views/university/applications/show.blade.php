<!DOCTYPE html>
<html lang="ar" dir="rtl" data-mohe-theme="{{ \App\Models\SiteSetting::themeMode() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="إضبارة معاملة التعادل - البوابة الإلكترونية لمجلس التعليم العالي في الجمهورية العربية السورية">
    <title>إضبارة المعاملة رقم {{ $application->application_no ?? '#' . $application->id }} | مجلس التعليم العالي</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">

    <style>
        :root {
            --mohe-primary: #18263d;
            --mohe-primary-dark: #0f1b2d;
            --mohe-gold: #b8964c;
            --mohe-gold-soft: #dfd1b1;
            --bg-body: #f5f7fa;
            --surface-card: #ffffff;
            --surface-soft: #f8fafc;
            --border-color: #e2e8f0;
            --border-strong: #cbd5e1;
            --text-ink: #0f172a;
            --text-slate: #334155;
            --text-muted: #64748b;
        }

        :root[data-mohe-theme="green"] {
            --mohe-primary: #094239;
            --mohe-primary-dark: #002623;
            --mohe-gold: #b9a779;
            --mohe-gold-soft: #ede3cb;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Tajawal', 'IBM Plex Sans Arabic', sans-serif;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-ink);
            min-height: 100vh;
            padding-bottom: 48px;
            line-height: 1.55;
        }

        /* الترويسة الوزارية العليا */
        .gov-top-bar {
            background: var(--mohe-primary);
            color: #ffffff;
            padding: 12px 28px;
            border-bottom: 2px solid var(--mohe-gold);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .gov-branding {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .gov-logo-box {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: var(--mohe-gold-soft);
        }

        .gov-titles h1 {
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.1px;
        }

        .gov-titles span {
            font-size: 0.76rem;
            color: rgba(255, 255, 255, 0.72);
            display: block;
            margin-top: 1px;
        }

        .gov-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            padding: 6px 14px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 0.84rem;
            font-weight: 500;
        }

        /* الحاوية الرئيسية */
        .dossier-container {
            max-width: 1320px;
            width: 94%;
            margin: 22px auto 0;
        }

        /* بطاقة هوية المعاملة العليا */
        .dossier-hero {
            background: var(--surface-card);
            border-radius: 10px;
            padding: 18px 24px;
            border: 1px solid var(--border-color);
            border-right: 3px solid var(--mohe-primary);
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .dossier-hero-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .candidate-avatar {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            background: var(--surface-soft);
            color: var(--mohe-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            font-weight: 600;
            border: 1px solid var(--border-strong);
            flex-shrink: 0;
        }

        .candidate-meta h2 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-ink);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .dossier-app-no {
            background: var(--surface-soft);
            color: var(--text-slate);
            font-family: ui-monospace, 'Cascadia Mono', monospace;
            padding: 2px 9px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
            border: 1px solid var(--border-color);
        }

        .candidate-sub-tags {
            display: flex;
            gap: 10px;
            margin-top: 5px;
            font-size: 0.82rem;
            color: var(--text-muted);
            align-items: center;
            flex-wrap: wrap;
        }

        /* شريط الإجراءات الرسمي الموحد */
        .hero-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-official {
            height: 37px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 500;
            border: 1px solid var(--border-strong);
            background: #ffffff;
            color: var(--text-slate);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .btn-official:hover {
            background: var(--surface-soft);
            border-color: var(--mohe-primary);
            color: var(--mohe-primary);
        }

        .btn-official-primary {
            background: var(--mohe-primary);
            border-color: var(--mohe-primary);
            color: #ffffff;
        }

        .btn-official-primary:hover {
            background: var(--mohe-primary-dark);
            border-color: var(--mohe-primary-dark);
            color: #ffffff;
        }

        .btn-official-attachments {
            background: var(--surface-soft);
            border-color: var(--border-strong);
            color: var(--text-ink);
        }

        .btn-official-attachments:hover {
            background: #ffffff;
            border-color: var(--mohe-primary);
            color: var(--mohe-primary);
        }

        .btn-count-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: #e2e8f0;
            color: var(--text-ink);
            font-size: 0.74rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }

        .btn-official-danger {
            background: #ffffff;
            border-color: #d8dee6;
            color: #64748b;
        }

        .btn-official-danger:hover {
            background: #fef2f2;
            border-color: #dc2626;
            color: #991b1b;
        }

        /* شريط القرار الرسمي الصادر (رسمي هادئ) */
        .decision-issued-bar {
            background: #ffffff;
            border: 1px solid var(--border-strong);
            border-right: 4px solid var(--mohe-primary);
            border-radius: 10px;
            padding: 16px 22px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
        }

        .decision-issued-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .decision-seal-icon {
            width: 44px;
            height: 44px;
            background: var(--surface-soft);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--mohe-primary);
            flex-shrink: 0;
        }

        .decision-issued-titles h3 {
            font-size: 0.98rem;
            font-weight: 600;
            color: var(--text-ink);
            margin-bottom: 5px;
        }

        .decision-pills {
            display: flex;
            gap: 8px;
            font-size: 0.8rem;
            flex-wrap: wrap;
        }

        .decision-badge-item {
            background: var(--surface-soft);
            border: 1px solid var(--border-color);
            color: var(--text-slate);
            padding: 3px 10px;
            border-radius: 6px;
            font-weight: 500;
        }

        /* شبكة البطاقات */
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
        }

        @media (max-width: 900px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }

        .card-panel {
            background: var(--surface-card);
            border-radius: 10px;
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .card-panel-header {
            padding: 12px 18px;
            background: var(--surface-soft);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .card-panel-header h3 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-ink);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-panel-header h3 i {
            color: var(--text-muted);
            font-size: 0.88rem;
        }

        .official-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #ffffff;
            color: var(--text-slate);
            border: 1px solid var(--border-strong);
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 0.76rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .official-pill-solid {
            background: var(--mohe-primary);
            color: #ffffff;
            border-color: var(--mohe-primary);
        }

        .card-panel-body {
            padding: 18px;
        }

        .info-matrix {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px 18px;
        }

        .info-cell span {
            display: block;
            font-size: 0.76rem;
            color: var(--text-muted);
            font-weight: 400;
            margin-bottom: 2px;
        }

        .info-cell strong {
            font-size: 0.88rem;
            color: var(--text-ink);
            font-weight: 500;
        }

        /* قسم التسلسل العلمي والخبرات */
        .section-card {
            background: var(--surface-card);
            border-radius: 10px;
            border: 1px solid var(--border-color);
            padding: 18px 22px;
            margin-bottom: 18px;
        }

        .section-headline {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-ink);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 11px;
        }

        .section-headline i {
            color: var(--text-muted);
            margin-left: 6px;
        }

        .section-sub-note {
            font-size: 0.78rem;
            color: var(--text-muted);
            font-weight: 400;
        }

        .timeline-stepper {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 14px;
        }

        .degree-card {
            background: var(--surface-soft);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px 16px;
            transition: border-color 0.15s ease;
        }

        .degree-card:hover {
            border-color: var(--border-strong);
            background: #ffffff;
        }

        .degree-card.target-degree {
            background: #ffffff;
            border: 1px solid var(--border-strong);
            border-top: 3px solid var(--mohe-primary);
        }

        .degree-tag {
            font-size: 0.74rem;
            font-weight: 500;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }

        .degree-title {
            font-size: 0.93rem;
            font-weight: 600;
            color: var(--text-ink);
            margin-bottom: 10px;
        }

        .degree-meta-list {
            font-size: 0.81rem;
            color: var(--text-muted);
            line-height: 1.75;
        }

        .degree-meta-list div {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            border-top: 1px dashed #e2e8f0;
            padding-top: 4px;
            margin-top: 4px;
        }

        .degree-meta-list div:first-child {
            border-top: none;
            padding-top: 0;
            margin-top: 0;
        }

        .degree-meta-list strong {
            color: var(--text-ink);
            font-weight: 500;
            text-align: left;
        }

        /* جدول الخبرات التدريسية الرسمي */
        .exp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }

        @media (max-width: 768px) {
            .exp-kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .exp-kpi-tile {
            background: var(--surface-soft);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 12px;
            text-align: center;
        }

        .exp-kpi-tile span {
            display: block;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 2px;
        }

        .exp-kpi-tile strong {
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--text-ink);
        }

        .official-table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--border-color);
            border-radius: 8px;
        }

        .official-table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            font-size: 0.83rem;
        }

        .official-table th {
            background: var(--surface-soft);
            color: var(--text-slate);
            font-weight: 600;
            font-size: 0.78rem;
            padding: 10px 12px;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        .official-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-ink);
            vertical-align: middle;
        }

        .official-table tr:last-child td {
            border-bottom: none;
        }

        .exp-summary-note {
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 8px;
            background: var(--surface-soft);
            border: 1px solid var(--border-color);
            border-right: 3px solid var(--mohe-primary);
            font-size: 0.82rem;
            color: var(--text-slate);
        }

        /* شبكة المرفقات الرسمية */
        .files-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 12px;
        }

        .file-item-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 11px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            transition: border-color 0.15s ease, background 0.15s ease;
        }

        .file-item-card:hover {
            border-color: var(--mohe-primary);
            background: var(--surface-soft);
        }

        .file-item-info {
            display: flex;
            align-items: center;
            gap: 11px;
            overflow: hidden;
        }

        .file-symbol {
            width: 36px;
            height: 36px;
            background: var(--surface-soft);
            color: var(--text-slate);
            border: 1px solid var(--border-color);
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .file-names-box {
            overflow: hidden;
        }

        .file-name-txt {
            font-size: 0.84rem;
            font-weight: 500;
            color: var(--text-ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
        }

        .file-date-sub {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 2px;
            display: block;
        }

        .file-actions {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
        }

        .btn-file-icon {
            width: 31px;
            height: 31px;
            border-radius: 6px;
            border: 1px solid var(--border-strong);
            background: #ffffff;
            color: var(--text-slate);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
            font-size: 0.78rem;
        }

        .btn-file-icon:hover {
            background: var(--mohe-primary);
            color: #ffffff;
            border-color: var(--mohe-primary);
        }
    </style>
</head>
<body>

    @php
        $allAttachments = collect();
        if ($application->educations) {
            foreach ($application->educations as $ed) {
                if ($ed->attachments) {
                    foreach ($ed->attachments as $att) {
                        if (!$allAttachments->contains('id', $att->id)) {
                            $allAttachments->push($att);
                        }
                    }
                }
            }
        }
        if ($application->parentApplication && $application->parentApplication->educations) {
            foreach ($application->parentApplication->educations as $pEd) {
                if ($pEd->attachments) {
                    foreach ($pEd->attachments as $att) {
                        if (!$allAttachments->contains('id', $att->id)) {
                            $allAttachments->push($att);
                        }
                    }
                }
            }
        }

        $allAttachments = $allAttachments
            ->sortBy(fn ($att) => sprintf('%04d-%010d', (int) ($att->attachment_type_id ?? 999), (int) $att->id))
            ->values();

        $decision = $application->latestDecision ?? ($application->decisions ? $application->decisions->sortByDesc('id')->first() : null);

        $initial = mb_substr(trim($candidate->full_name ?? 'م'), 0, 1, 'UTF-8');
        if (in_array($initial, ['ا', 'أ', 'إ', 'آ'], true)) {
            $initial = 'أ';
        }
    @endphp

    <!-- الترويسة الوزارية العليا -->
    <header class="gov-top-bar">
        <div class="gov-branding">
            <div class="gov-logo-box">
                <i class="fa-solid fa-landmark"></i>
            </div>
            <div class="gov-titles">
                <h1>الجمهورية العربية السورية | مجلس التعليم العالي والتعادل الأكاديمي</h1>
                <span>بوابة الجامعات الخاصة | استعراض الإضبارة الإلكترونية للمعاملة</span>
            </div>
        </div>
        <div class="gov-user-pill">
            <i class="fa-solid fa-building-columns" style="color: var(--mohe-gold-soft);"></i>
            <span>{{ $application->workUniversity->name ?? (Auth::user()->university->name ?? 'الجامعة الخاصة') }}</span>
        </div>
    </header>

    <div class="dossier-container">

        <!-- 1. بطاقة الهوية والإجراءات -->
        <section class="dossier-hero">
            <div class="dossier-hero-left">
                <div class="candidate-avatar">{{ $initial }}</div>
                <div class="candidate-meta">
                    <h2>
                        {{ $candidate->full_name ?? 'غير محدد' }}
                        <span class="dossier-app-no" dir="ltr">{{ $application->application_no ?? ('#' . $application->id) }}</span>
                    </h2>
                    <div class="candidate-sub-tags">
                        <span><i class="fa-regular fa-id-card"></i> <span dir="ltr" style="font-family: ui-monospace, monospace;">{{ $candidate->national_id ?? $candidate->id_number ?? '—' }}</span></span>
                        <span>•</span>
                        <span><i class="fa-solid fa-building-columns"></i> {{ $application->workUniversity->name ?? 'غير محدد' }}</span>
                        @if($application->work_faculty || $application->work_department)
                            <span>•</span>
                            <span>{{ $application->work_faculty ?? '—' }}@if($application->work_department) ({{ $application->work_department }})@endif</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="hero-actions">
                <a href="{{ route('university.dashboard') }}" class="btn-official">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>رجوع للطلبات</span>
                </a>
                <a href="{{ route('university.applications.mozhakkara', $application->id) }}"
                   target="_blank"
                   class="btn-official btn-official-primary"
                   title="فتح مذكرة العرض الرسمية في تبويب جديد لتنزيلها PDF أو طباعتها وتوقيعها">
                    <i class="fa-regular fa-file-pdf"></i>
                    <span>مذكرة العرض (PDF)</span>
                </a>
                <a href="#attachments-anchor" class="btn-official btn-official-attachments" title="الانتقال إلى مستودع الوثائق والمرفقات">
                    <i class="fa-solid fa-paperclip"></i>
                    <span>المرفقات</span>
                    <span class="btn-count-pill">{{ $allAttachments->count() }}</span>
                </a>
                @if($application->canBeDeletedByUniversity() && !(Auth::user()?->isCouncilStaff()))
                    <form action="{{ route('university.applications.destroy', $application->id) }}"
                          method="POST"
                          style="display: inline; margin: 0;"
                          onsubmit="return confirm('هل أنت متأكد من حذف الطلب رقم ({{ $application->application_no ?? '#' . $application->id }}) نهائياً من النظام؟\nسيتم حذف جميع بيانات ومرفقات الطلب ويمكن للمرشح التقديم مجدداً من أي جامعة.');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="redirect_to" value="dashboard">
                        <button type="submit" class="btn-official btn-official-danger" title="حذف الطلب نهائياً (متاح في جميع المراحل قبل الأرشفة)">
                            <i class="fa-regular fa-trash-can"></i>
                            <span>حذف الطلب</span>
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <!-- 2. شريط القرار الرسمي الصادر (إن وُجد) -->
        @if($decision)
        <section class="decision-issued-bar">
            <div class="decision-issued-info">
                <div class="decision-seal-icon">
                    <i class="fa-solid fa-stamp"></i>
                </div>
                <div class="decision-issued-titles">
                    <h3>تم صدور واعتماد القرار الرسمي</h3>
                    <div class="decision-pills">
                        @if($decision->decision_no)
                            <span class="decision-badge-item">رقم القرار: <strong>{{ $decision->decision_no }}</strong></span>
                        @endif
                        @if($decision->decision_date)
                            <span class="decision-badge-item">تاريخ القرار: <strong>{{ \Carbon\Carbon::parse($decision->decision_date)->format('d/m/Y') }}</strong></span>
                        @endif
                        @if($decision->eligibility_decision_no)
                            <span class="decision-badge-item">رقم قرار الأهلية: <strong>{{ $decision->eligibility_decision_no }}</strong></span>
                        @endif
                        @if($decision->eligibility_decision_date)
                            <span class="decision-badge-item">تاريخ الأهلية: <strong>{{ \Carbon\Carbon::parse($decision->eligibility_decision_date)->format('d/m/Y') }}</strong></span>
                        @endif
                    </div>
                </div>
            </div>

            <a href="{{ route('university.applications.view_decision_pdf', $application->id) }}" target="_blank" class="btn-official btn-official-primary">
                <i class="fa-regular fa-file-pdf"></i>
                <span>معاينة القرار الرسمي الصادر (PDF)</span>
            </a>
        </section>
        @endif

        <!-- 3. البيانات الشخصية وحالة المعاملة -->
        <div class="profile-grid">
            <div class="card-panel">
                <div class="card-panel-header">
                    <h3><i class="fa-regular fa-user"></i> 1. البيانات الشخصية للمرشح</h3>
                    <span class="official-pill">
                        {{ optional($candidate->nationality)->name ?? ($candidate->is_syrian ? 'سوريا' : 'غير سوري') }}
                    </span>
                </div>
                <div class="card-panel-body">
                    <div class="info-matrix">
                        <div class="info-cell">
                            <span>الاسم والكنية الكاملة :</span>
                            <strong>{{ $candidate->full_name ?? '—' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>اسم الأب والأم :</span>
                            <strong>{{ $candidate->father_name ?? '—' }} / {{ $candidate->mother_name ?? '—' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>الرقم الوطني / الجواز :</span>
                            <strong dir="ltr" style="font-family: ui-monospace, monospace;">{{ $candidate->national_id ?? $candidate->id_number ?? '—' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>تاريخ الميلاد والوظيفة :</span>
                            <strong>{{ $candidate->dob ? \Carbon\Carbon::parse($candidate->dob)->format('d/m/Y') : '—' }} | {{ $candidate->job_title ?? 'لا يعمل' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>رقم الهاتف المحمول :</span>
                            <strong dir="ltr">{{ $candidate->mobile ?? $candidate->phone ?? '—' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>البريد الإلكتروني :</span>
                            <strong style="font-size: 0.84rem;">{{ $candidate->email ?? '—' }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-panel">
                <div class="card-panel-header">
                    <h3><i class="fa-regular fa-file-lines"></i> 2. حالة وتفاصيل المعاملة</h3>
                    <span class="official-pill {{ $application->status === 'تم الصدور' ? 'official-pill-solid' : '' }}">
                        {{ $application->status === 'تم الصدور' ? 'تم الصدور (مؤرشفة)' : $application->status }}
                    </span>
                </div>
                <div class="card-panel-body">
                    <div class="info-matrix">
                        <div class="info-cell">
                            <span>نوع المسار الأكاديمي :</span>
                            <strong>{{ $application->request_type }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>تاريخ تقديم الطلب :</span>
                            <strong dir="ltr">{{ $application->created_at ? $application->created_at->format('d/m/Y - h:i A') : '—' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>الجامعة المرفوعة منها :</span>
                            <strong>{{ $application->workUniversity->name ?? '—' }}</strong>
                        </div>
                        @if($application->work_faculty || $application->work_department)
                        <div class="info-cell">
                            <span>الكلية والقسم المستهدف :</span>
                            <strong>{{ $application->work_faculty ?? '—' }}@if($application->work_department) — {{ $application->work_department }}@endif</strong>
                        </div>
                        @endif
                        <div class="info-cell">
                            <span>نظام الدراسة :</span>
                            <strong>{{ $application->study_system ?? 'نظام فصلي' }}</strong>
                        </div>
                        <div class="info-cell">
                            <span>الرقم المرجعي بالوزارة :</span>
                            <strong dir="ltr" style="font-family: ui-monospace, monospace;">{{ $application->application_no ?? ('MOHE-' . $application->id) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. السجل الأكاديمي والشهادات المسجلة -->
        <section class="section-card">
            <div class="section-headline">
                <span><i class="fa-solid fa-graduation-cap"></i> 3. السجل الأكاديمي والشهادات المسجلة (التسلسل العلمي)</span>
                <span class="section-sub-note">مسار موثّق أصولاً من الشهادة الثانوية حتى أعلى درجة علمية</span>
            </div>

            @php
                $govEd = $application->educations->first(function ($e) {
                    return $e->thesis_title === 'عضو هيئة تدريسية في جامعة حكومية' || (optional($e->level)->name && str_contains(optional($e->level)->name, 'حكومية'));
                });
            @endphp
            <div class="timeline-stepper">
                @if($govEd)
                <div class="degree-card target-degree">
                    <div class="degree-tag">
                        <span>التعيين بالجامعة الحكومية</span>
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div class="degree-title">
                        {{ $govEd->rank ?? 'عضو هيئة تدريسية' }} — {{ $govEd->university?->name ?? ($govEd->university_other ?? 'جامعة حكومية') }}
                    </div>
                    <div class="degree-meta-list">
                        <div><span>الكلية:</span> <strong>{{ $govEd->faculty ?: ($govEd->general_specialization ?: '—') }}</strong></div>
                        <div><span>القسم:</span> <strong>{{ $govEd->department ?: ($govEd->exact_specialization ?: '—') }}</strong></div>
                    </div>
                </div>
                @endif

                @if($highSchoolEd)
                <div class="degree-card">
                    <div class="degree-tag">
                        <span>1. الشهادة الثانوية</span>
                        <i class="fa-solid fa-school"></i>
                    </div>
                    <div class="degree-title">
                        الثانوية العامة ({{ $highSchoolEd->general_specialization ?? $highSchoolEd->section_name ?? 'علمي' }})
                    </div>
                    <div class="degree-meta-list">
                        <div><span>بلد المنح:</span> <strong>{{ $highSchoolEd?->country?->name ?? 'سوريا' }}</strong></div>
                        <div><span>سنة الحصول:</span> <strong>{{ $highSchoolEd?->graduation_date ? \Carbon\Carbon::parse($highSchoolEd->graduation_date)->format('Y') : ($highSchoolEd?->grant_date ? (strlen($highSchoolEd->grant_date) <= 4 ? $highSchoolEd->grant_date : \Carbon\Carbon::parse($highSchoolEd->grant_date)->format('Y')) : ($highSchoolEd?->graduation_year ?? '—')) }}</strong></div>
                    </div>
                </div>
                @endif

                @if($bachelorEd)
                <div class="degree-card">
                    <div class="degree-tag">
                        <span>2. الإجازة الجامعية</span>
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div class="degree-title">
                        {{ $bachelorEd?->general_specialization ? 'إجازة في ' . $bachelorEd->general_specialization : ($bachelorEd?->faculty ? 'إجازة في ' . $bachelorEd->faculty : 'إجازة جامعية') }}
                    </div>
                    <div class="degree-meta-list">
                        <div><span>الجامعة المانحة:</span> <strong>{{ $bachelorEd?->university?->name ?? $bachelorEd?->university_other ?? ($bachelorEd?->faculty ?? '—') }}</strong></div>
                        <div><span>التقدير العام:</span> <strong>{{ $bachelorEd?->rank ?? '—' }}</strong></div>
                        <div><span>تاريخ المنح:</span> <strong>{{ $bachelorEd?->graduation_date ? \Carbon\Carbon::parse($bachelorEd->graduation_date)->format('d/m/Y') : ($bachelorEd?->grant_date ? \Carbon\Carbon::parse($bachelorEd->grant_date)->format('d/m/Y') : '—') }}</strong></div>
                    </div>
                </div>
                @endif

                @if($masterEd)
                <div class="degree-card {{ !$phdEd ? 'target-degree' : '' }}">
                    <div class="degree-tag">
                        <span>3. درجة الماجستير {{ !$phdEd ? '(محل التكليف)' : '' }}</span>
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div class="degree-title">
                        {{ $masterEd->exact_specialization ?? $masterEd->general_specialization ?? 'ماجستير' }}
                    </div>
                    <div class="degree-meta-list">
                        <div><span>الجامعة والكلية:</span> <strong>{{ $masterEd->university?->name ?? ($masterEd->university_other ?? '') }} {{ $masterEd->faculty ? '- ' . $masterEd->faculty : '' }}</strong></div>
                        <div><span>المشرف العلمي:</span> <strong>{{ $masterEd->supervisor_name ?? $masterEd->supervisor ?? '—' }}</strong></div>
                        <div><span>التقدير:</span> <strong>{{ $masterEd->rank ?? '—' }}</strong></div>
                        <div><span>تاريخ المنح:</span> <strong>{{ $masterEd->graduation_date ? \Carbon\Carbon::parse($masterEd->graduation_date)->format('d/m/Y') : ($masterEd->grant_date ? \Carbon\Carbon::parse($masterEd->grant_date)->format('d/m/Y') : '—') }}</strong></div>
                    </div>
                </div>
                @endif

                @if($phdEd)
                <div class="degree-card target-degree">
                    <div class="degree-tag">
                        <span>4. درجة الدكتوراه (محل التكليف)</span>
                        <i class="fa-solid fa-award"></i>
                    </div>
                    <div class="degree-title">
                        {{ $phdEd->exact_specialization ?? $phdEd->general_specialization ?? 'دكتوراه الفلسفة' }}
                    </div>
                    <div class="degree-meta-list">
                        <div><span>الجامعة والكلية:</span> <strong>{{ $phdEd->university?->name ?? ($phdEd->university_other ?? '') }} {{ $phdEd->faculty ? '- ' . $phdEd->faculty : '' }}</strong></div>
                        <div><span>التقدير:</span> <strong>{{ $phdEd->rank ?? '—' }}</strong></div>
                        <div><span>تاريخ منح الدرجة:</span> <strong>{{ $phdEd->graduation_date ? \Carbon\Carbon::parse($phdEd->graduation_date)->format('d/m/Y') : ($phdEd->grant_date ? \Carbon\Carbon::parse($phdEd->grant_date)->format('d/m/Y') : '—') }}</strong></div>
                    </div>
                </div>
                @endif
            </div>
        </section>

        <!-- 5. بيان الخبرات التدريسية (إن وُجد) -->
        @if($application->experiences && $application->experiences->isNotEmpty())
        @php
            $expDays = $application->total_experience_days;
            $expYears = floor($expDays / 365);
            $expMonths = floor(($expDays % 365) / 30);
            $expRemDays = ($expDays % 365) % 30;
            $isTheoretical = $application->has_two_years_experience;
        @endphp
        <section class="section-card">
            <div class="section-headline">
                <span><i class="fa-solid fa-chalkboard-user"></i> 4. بيان الخبرات التدريسية ({{ $application->experiences->count() }} فترات)</span>
                <span class="official-pill {{ $isTheoretical ? 'official-pill-solid' : '' }}">
                    {{ $isTheoretical ? 'ماجستير نظري — مستوفي شرط السنتين (≥ 730 يوماً)' : 'ماجستير تطبيقي — خبرة أقل من سنتين' }}
                </span>
            </div>

            <div class="exp-kpi-grid">
                <div class="exp-kpi-tile">
                    <span>السنوات</span>
                    <strong>{{ $expYears }}</strong>
                </div>
                <div class="exp-kpi-tile">
                    <span>الأشهر</span>
                    <strong>{{ $expMonths }}</strong>
                </div>
                <div class="exp-kpi-tile">
                    <span>الأيام المتبقية</span>
                    <strong>{{ $expRemDays }}</strong>
                </div>
                <div class="exp-kpi-tile">
                    <span>إجمالي الأيام</span>
                    <strong>{{ $expDays }} يوماً</strong>
                </div>
            </div>

            <div class="official-table-wrap">
                <table class="official-table">
                    <thead>
                        <tr>
                            <th style="width: 44px; text-align: center;">#</th>
                            <th>الجامعة</th>
                            <th>الكلية</th>
                            <th>القسم</th>
                            <th>الاختصاص العام</th>
                            <th style="text-align: center;">من تاريخ</th>
                            <th style="text-align: center;">إلى تاريخ</th>
                            <th style="text-align: center;">المدة المحسوبة</th>
                            <th style="text-align: center;">الأيام</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($application->experiences as $idx => $exp)
                        <tr>
                            <td style="text-align: center; color: var(--text-muted);">{{ $idx + 1 }}</td>
                            <td style="font-weight: 500;">{{ $exp->university_display_name ?: '—' }}</td>
                            <td>{{ $exp->faculty ?: '—' }}</td>
                            <td>{{ $exp->department ?: ($exp->role_or_subject ?: '—') }}</td>
                            <td style="color: var(--text-muted);">{{ $exp->general_specialization ?: '—' }}</td>
                            <td style="text-align: center;" dir="ltr">{{ \Carbon\Carbon::parse($exp->start_date)->format('d/m/Y') }}</td>
                            <td style="text-align: center;" dir="ltr">{{ \Carbon\Carbon::parse($exp->end_date)->format('d/m/Y') }}</td>
                            <td style="text-align: center;"><span class="official-pill">{{ $exp->formatted_duration }}</span></td>
                            <td style="text-align: center; font-weight: 500;">{{ $exp->duration_days }} يوماً</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="exp-summary-note">
                @if($isTheoretical)
                    <strong>تأكيد المسار النظري:</strong> مجموع الخبرة التدريسية يبلغ {{ $expDays }} يوماً (مستوفي شرط السنتين ≥ 730 يوماً) ويتطلب إجراء مقابلة الأهلية وتقديم وثائق الخبرة المعتمدة.
                @else
                    <strong>تأكيد المسار التطبيقي:</strong> مجموع فترات الخبرة يبلغ {{ $expDays }} يوماً (أقل من 730 يوماً) ويُعتمد المرشح كعضو هيئة فنية دون الحاجة للمقابلة.
                @endif
            </div>
        </section>
        @endif

        <!-- 6. الوثائق والمرفقات الرسمية -->
        <section class="section-card" id="attachments-anchor">
            <div class="section-headline">
                <span><i class="fa-solid fa-paperclip"></i> {{ ($application->experiences && $application->experiences->isNotEmpty()) ? '5' : '4' }}. الوثائق والمرفقات الرسمية المودعة مع المعاملة</span>
                <span class="official-pill">{{ $allAttachments->count() }} مستند</span>
            </div>

            <div class="files-grid">
                @forelse($allAttachments as $att)
                    @php
                        $isPdf = str_ends_with(strtolower($att->file_path), '.pdf');
                        $fullPath = storage_path('app/public/' . $att->file_path);
                        $fileSize = 'مستند رقمي';
                        if (file_exists($fullPath)) {
                            $bytes = filesize($fullPath);
                            if ($bytes >= 1048576) {
                                $fileSize = number_format($bytes / 1048576, 1) . ' MB';
                            } elseif ($bytes >= 1024) {
                                $fileSize = number_format($bytes / 1024, 0) . ' KB';
                            } else {
                                $fileSize = $bytes . ' B';
                            }
                        }
                        $fileName = $att->attachmentType->name ?? ($att->notes ?: 'وثيقة رسمية');
                        $fileDate = $att->created_at ? $att->created_at->format('d/m/Y') : date('d/m/Y');
                    @endphp
                    <div class="file-item-card">
                        <div class="file-item-info">
                            <div class="file-symbol">
                                <i class="fa-regular {{ $isPdf ? 'fa-file-pdf' : 'fa-file-image' }}"></i>
                            </div>
                            <div class="file-names-box">
                                <span class="file-name-txt" title="{{ $fileName }}">{{ $fileName }}</span>
                                <span class="file-date-sub">{{ $fileDate }} • {{ $fileSize }}</span>
                            </div>
                        </div>
                        <div class="file-actions">
                            <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" class="btn-file-icon" title="معاينة في المتصفح">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                            <a href="{{ asset('storage/' . $att->file_path) }}" download class="btn-file-icon" title="تحميل المستند">
                                <i class="fa-solid fa-download"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <div style="grid-column: 1 / -1; text-align: center; padding: 36px; color: var(--text-muted); font-size: 0.88rem;">
                        <i class="fa-regular fa-folder-open" style="font-size: 2rem; opacity: 0.5; margin-bottom: 8px; display: block;"></i>
                        <span>لا توجد مرفقات مودعة مع هذا الطلب.</span>
                    </div>
                @endforelse
            </div>
        </section>

    </div>

</body>
</html>

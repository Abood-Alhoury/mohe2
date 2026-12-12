<!DOCTYPE html>
<html lang="ar" dir="rtl" data-mohe-theme="{{ \App\Models\SiteSetting::themeMode() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="النظام الإلكتروني الرسمي لإدارة ومعادلة الشهادات العلمية ولجان الإنتاج العلمي — مجلس التعليم العالي">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'نظام إدارة وقرارات معادلة الشهادات') - مجلس التعليم العالي</title>
    
    <!-- Site Icon / Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo.jpg') }}">
    <link rel="shortcut icon" type="image/jpeg" href="{{ asset('assets/logo.jpg') }}">
    
    <!-- Local Fonts: IBM Plex Sans Arabic + Tajawal + Amiri + Noto Naskh Arabic + Cairo -->
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">

    <!-- Bootstrap 5 RTL CSS (Local) -->
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <!-- FontAwesome 6 (Local) -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">

    <!-- Custom MoHE Theme -->
    <link rel="stylesheet" href="{{ asset('assets/css/mohe.css') }}?v={{ filemtime(public_path('assets/css/mohe.css')) }}">
    
    <!-- Alpine.js (Local) -->
    <script defer src="{{ asset('vendor/alpinejs/alpine.min.js') }}"></script>

    <style>
        /* Global System-Wide Print Optimization Rules */
        @media print {
            @page {
                size: auto;
                margin: 8mm 10mm;
            }
            .mohe-header, 
            .mohe-sidebar-nav, 
            .mohe-footer-institutional, 
            .executive-footer, 
            header, 
            aside, 
            footer, 
            nav, 
            .no-print, 
            .no-print-zone,
            .btn, 
            button, 
            .alert {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden !important;
            }
            body, main, .container-fluid {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                box-shadow: none !important;
            }
            .moz-wrapper {
                box-shadow: none !important;
                border: none !important;
                margin: 0 auto !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
                border-top: none !important;
            }
        }
    </style>

    @stack('styles')
</head>
<body class="mohe-app-body" x-data="{ isExpanded: localStorage.getItem('sidebar_expanded') === 'true' }" x-init="$watch('isExpanded', val => localStorage.setItem('sidebar_expanded', val))">

    <!-- الترويسة العلوية -->
    <header class="mohe-header">
        @php
            $currentStaff = Auth::user();
            $isFullAdmin = $currentStaff && $currentStaff->isAdmin();
            $isSpOfficer = $currentStaff && $currentStaff->isScientificProductionOfficer();
        @endphp
        <div class="container-fluid px-4 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ $isSpOfficer ? route('admin.scientific_production.index') : route('admin.dashboard') }}" class="d-flex align-items-center gap-3 text-decoration-none">
                    <div class="mohe-emblem-ring">
                        <img src="{{ asset('assets/logo.jpg') }}" 
                             alt="وزارة التعليم العالي" 
                             onerror="this.onerror=null; this.src='{{ asset('images/mohe_logo.jpg') }}';">
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge" style="background: rgba(197,160,89,0.2); color: #FED488; font-size: 0.65rem; font-weight: 700; letter-spacing: 0.5px; border: 1px solid rgba(197,160,89,0.35); border-radius: 4px; padding: 2px 7px;">
                                الجمهورية العربية السورية | وزارة التعليم العالي
                            </span>
                        </div>
                        <h1 class="brand-title">مجلس التعليم العالي والتعادل الأكاديمي</h1>
                        <p class="brand-subtitle">نظام الإدارة المركزية والقرارات الوزارية لمعادلة الشهادات والدرجات العلمية</p>
                    </div>
                </a>
            </div>

            <div class="d-flex align-items-center gap-3 ms-auto">
                @php
                    $siteLocked = \App\Models\SiteSetting::get('site_locked', '0') === '1';
                @endphp
                @if($siteLocked)
                    <span class="status-badge" style="background: rgba(239,68,68,0.12); border-color: rgba(239,68,68,0.35); color: #fca5a5;">
                        <span class="status-dot pulse-red"></span>
                        <span>الموقع مغلق للجامعات</span>
                    </span>
                @else
                    <span class="status-badge" style="background: rgba(34,197,94,0.12); border-color: rgba(34,197,94,0.35); color: #86efac;">
                        <span class="status-dot pulse-green"></span>
                        <span>النظام متاح وشغال</span>
                    </span>
                @endif

                @if($isFullAdmin)
                <!-- ADMIN NOTIFICATIONS DROPDOWN BUTTON -->
                <div class="dropdown">
                    <button class="btn position-relative p-2" type="button" id="adminNotifDropdown" data-bs-toggle="dropdown" aria-expanded="false" 
                            style="border-radius: 50%; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(197, 160, 89, 0.4); backdrop-filter: blur(6px);" 
                            title="مركز التنبيهات والإشعارات القادمة من الجامعات">
                        <i class="fa-regular fa-bell fs-5" style="color: var(--heritage-gold-light);"></i>
                        @if(isset($adminNotifications) && $adminNotifications->count() > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.7rem; box-shadow: 0 0 8px rgba(220,38,38,0.6);">
                                {{ $adminNotifications->count() }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-lg py-0 border-0" aria-labelledby="adminNotifDropdown" style="width: 330px; border-top: 3px solid var(--heritage-gold) !important; margin-top: 8px;">
                        <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold" style="color: var(--imperial-navy);"><i class="fa-solid fa-bell me-1" style="color: var(--heritage-gold);"></i> إشعارات ورسائل الجامعات</h6>
                            @if(isset($adminNotifications) && $adminNotifications->count() > 0)
                                <span class="badge bg-danger">{{ $adminNotifications->count() }} جديدة</span>
                            @endif
                        </div>
                        <div style="max-height: 330px; overflow-y: auto;">
                            @if(isset($adminNotifications) && $adminNotifications->count() > 0)
                                @foreach($adminNotifications as $notif)
                                    <a href="{{ route('admin.applications.index') }}?open_message={{ $notif->application_id }}" class="dropdown-item p-3 border-bottom text-wrap">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <span class="badge bg-warning text-dark fs-8">{{ $notif->application->application_no ?? ('طلب #' . $notif->application_id) }}</span>
                                            <small class="text-muted fs-8">{{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}</small>
                                        </div>
                                        <div class="small fw-bold text-dark mb-1">
                                            {{ $notif->application->candidate->full_name ?? 'المرشح' }}
                                            <span class="text-muted fw-normal" style="font-size: 0.78rem;">({{ optional($notif->application->workUniversity)->name ?? 'جامعة مسجلة' }})</span>
                                        </div>
                                        <div class="text-muted text-truncate fs-7" style="max-width: 290px;">{{ $notif->message }}</div>
                                    </a>
                                @endforeach
                            @else
                                <div class="text-center py-4 text-muted">
                                    <i class="fa-regular fa-bell-slash fs-2 mb-2 d-block" style="color: var(--heritage-gold);"></i>
                                    لا توجد إشعارات أو رسائل جديدة حالياً
                                </div>
                            @endif
                        </div>
                        <div class="p-2 border-top text-center bg-light">
                            <a href="{{ route('admin.messages.index') }}" class="btn btn-sm btn-link fw-bold text-decoration-none" style="color: var(--imperial-navy);">
                                استعراض كافة المحادثات والرسائل <i class="fa-solid fa-arrow-left ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                @endif

                <!-- MODERN INSTITUTIONAL USER PROFILE DROPDOWN -->
                <div class="dropdown">
                    <div class="user-menu-pill" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                        <div class="user-avatar-circle">
                            <i class="fa-solid {{ $isSpOfficer ? 'fa-flask' : 'fa-user-shield' }}"></i>
                        </div>
                        <div class="d-none d-sm-block text-start pe-1">
                            <span class="fw-bold d-block lh-1 text-white" style="font-size: 0.88rem;">{{ Auth::user()->name ?? 'مدير التعادل' }}</span>
                            <span class="text-white-50 lh-1" style="font-size: 0.72rem;">{{ Auth::user()?->roleLabel() ?? 'مدير النظام' }}</span>
                        </div>
                        <i class="fa-solid fa-chevron-down ms-1" style="font-size: 0.75rem; color: var(--heritage-gold);"></i>
                    </div>

                    <div class="dropdown-menu dropdown-menu-end user-dropdown-card shadow-lg p-0">
                        <div class="user-dropdown-header">
                            <div class="d-inline-flex align-items-center justify-content-center p-1 rounded-circle bg-white shadow-sm mb-2" style="border: 2px solid var(--heritage-gold); width: 54px; height: 54px;">
                                <i class="fa-solid {{ $isSpOfficer ? 'fa-flask' : 'fa-user-shield' }} fs-4" style="color: var(--imperial-navy);"></i>
                            </div>
                            <h6 class="fw-bold mb-0 text-white">{{ Auth::user()->name ?? 'مدير التعادل' }}</h6>
                            <small class="text-white-50 fs-8">{{ Auth::user()->email ?? 'admin@mohe.gov.sy' }}</small>
                        </div>
                        <div class="py-2 bg-white">
                            @if($isFullAdmin)
                                <a class="user-dropdown-item" href="{{ route('admin.messages.index') }}">
                                    <i class="fa-regular fa-comments text-primary fs-5"></i>
                                    <span>مركز المحادثات والرسائل</span>
                                </a>
                                <a class="user-dropdown-item" href="{{ route('admin.audit_logs.index') }}">
                                    <i class="fa-solid fa-clock-rotate-left text-secondary fs-5"></i>
                                    <span>سجل العمليات والرقابة</span>
                                </a>
                                <a class="user-dropdown-item" href="{{ route('admin.settings') }}">
                                    <i class="fa-solid fa-gear text-secondary fs-5"></i>
                                    <span>إعدادات الموقع والحسابات</span>
                                </a>
                                <div class="dropdown-divider my-1"></div>
                            @endif
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button class="user-dropdown-item logout-item w-100 border-0 bg-transparent text-start" type="submit">
                                    <i class="fa-solid fa-right-from-bracket fs-5"></i>
                                    <span>تسجيل الخروج</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- 2. MAIN LAYOUT WITH COLLAPSED-BY-DEFAULT SIDEBAR & CANVAS -->
    <div class="d-flex flex-1">
        <!-- GLOBAL SIDE NAVIGATION MENU (COLLAPSED BY DEFAULT, EXPANDS ONLY ON USER TOGGLE) -->
        <aside class="sidebar-container" :class="{ 'expanded': isExpanded }">
            <!-- MIDDLE-EDGE TOGGLE ARROW BUTTON -->
            <button type="button" 
                    @click="isExpanded = !isExpanded" 
                    class="sidebar-edge-toggle" 
                    :title="isExpanded ? 'طَي القائمة الجانبية' : 'توسيع القائمة الجانبية'">
                <i class="fa-solid fa-chevron-left" :class="{ 'rotated': isExpanded }"></i>
            </button>
            
            <!-- User Profile Box inside Sidebar -->
            <div class="sidebar-profile-box text-center p-3 mb-2 border-bottom border-secondary-subtle">
                <div class="d-inline-flex align-items-center justify-content-center p-1.5 rounded-circle bg-white shadow-sm mb-2" style="border: 2px solid var(--heritage-gold); width: 60px; height: 60px;">
                    <i class="fa-solid {{ $isSpOfficer ? 'fa-flask' : 'fa-user-gear' }} fs-3" style="color: var(--imperial-navy);"></i>
                </div>
                <h6 class="fw-bold mb-0 text-truncate" style="color: var(--imperial-navy);">{{ Auth::user()->name ?? 'مدير النظام' }}</h6>
                <small class="text-muted">{{ Auth::user()?->roleLabel() ?? 'لوحة التحكم الإدارية' }}</small>
            </div>

            <!-- Side Navigation Links -->
            <nav class="d-flex flex-column gap-1 p-2">
                @if($isFullAdmin)
                <a href="{{ route('admin.dashboard') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" 
                   :title="!isExpanded ? 'لوحة التحكم الرئيسية' : ''">
                    <div class="sidebar-icon-tile tile-amber">
                        <i class="fa-solid fa-gauge-high"></i>
                    </div>
                    <span class="sidebar-text-label">لوحة التحكم الرئيسية</span>
                </a>

                <a href="{{ route('admin.settings') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'إعدادات الموقع' : ''">
                    <div class="sidebar-icon-tile tile-indigo">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <span class="sidebar-text-label">إعدادات الموقع</span>
                </a>

                <a href="{{ route('admin.applications.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.applications.index') || request()->routeIs('admin.applications.edit') ? 'active' : '' }}"
                   :title="!isExpanded ? 'سجل طلبات التعادل' : ''">
                    <div class="sidebar-icon-tile tile-emerald">
                        <i class="fa-solid fa-list-check"></i>
                    </div>
                    <span class="sidebar-text-label">سجل طلبات التعادل</span>
                </a>

                @php
                    $sidebarBadges = \Illuminate\Support\Facades\Cache::remember(
                        \App\Models\Application::ADMIN_SIDEBAR_BADGES_CACHE_KEY,
                        60,
                        function () {
                            return [
                                'interviews' => \App\Models\Application::where('status', 'بانتظار المقابلة')
                                    ->where('request_type', 'not like', '%تطبيقي%')
                                    ->where('request_type', 'not like', '%سماح%')
                                    ->where('request_type', 'not like', '%تدريسية%')
                                    ->where('request_type', 'not like', '%بحوث%')
                                    ->count(),
                                'sp' => \App\Models\Application::where('status', 'بانتظار لجنة إنتاج علمي')->count(),
                            ];
                        }
                    );
                    $awaitingInterviewsBadge = (int) ($sidebarBadges['interviews'] ?? 0);
                @endphp
                <a href="{{ route('admin.interviews.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.interviews.index') ? 'active' : '' }}"
                   :title="!isExpanded ? 'بانتظار المقابلات' : ''">
                    <div class="sidebar-icon-tile">
                        <i class="fa-solid fa-calendar-check"></i>
                        @if($awaitingInterviewsBadge > 0)
                            <span class="sidebar-notif-badge">{{ $awaitingInterviewsBadge }}</span>
                        @endif
                    </div>
                    <span class="sidebar-text-label">بانتظار المقابلات</span>
                </a>

                <a href="{{ route('admin.messages.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.messages*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'سجل الرسائل والمحادثات' : ''">
                    <div class="sidebar-icon-tile tile-sky">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <span class="sidebar-text-label">سجل الرسائل والمحادثات</span>
                </a>

                <a href="{{ route('admin.committee.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.committee*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'مواضيع اللجنة العامة' : ''">
                    <div class="sidebar-icon-tile tile-purple">
                        <i class="fa-solid fa-users-rectangle"></i>
                    </div>
                    <span class="sidebar-text-label">مواضيع اللجنة العامة</span>
                </a>
                @endif

                @php
                    $awaitingSpBadge = isset($sidebarBadges)
                        ? (int) ($sidebarBadges['sp'] ?? 0)
                        : (int) \Illuminate\Support\Facades\Cache::remember(
                            \App\Models\Application::ADMIN_SIDEBAR_BADGES_CACHE_KEY . '_sp',
                            60,
                            fn () => \App\Models\Application::where('status', 'بانتظار لجنة إنتاج علمي')->count()
                        );
                @endphp
                <a href="{{ route('admin.scientific_production.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.scientific_production.index') || request()->routeIs('admin.scientific_production.show') || request()->routeIs('admin.scientific_production.committees*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'لجنة الإنتاج العلمي' : ''">
                    <div class="sidebar-icon-tile">
                        <i class="fa-solid fa-flask"></i>
                        @if($awaitingSpBadge > 0)
                            <span class="sidebar-notif-badge">{{ $awaitingSpBadge }}</span>
                        @endif
                    </div>
                    <span class="sidebar-text-label">لجنة الإنتاج العلمي</span>
                </a>

                @if($isSpOfficer)
                <a href="{{ route('admin.scientific_production.faculty.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.scientific_production.faculty*') || request()->routeIs('admin.faculty_members*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'دليل أعضاء الهيئة التدريسية' : ''">
                    <div class="sidebar-icon-tile">
                        <i class="fa-solid fa-users-line"></i>
                    </div>
                    <span class="sidebar-text-label">أعضاء الهيئة التدريسية</span>
                </a>

                <a href="{{ route('admin.scientific_production.rewards.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.scientific_production.rewards*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'المكافآت وكشوف شام كاش' : ''">
                    <div class="sidebar-icon-tile">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <span class="sidebar-text-label">المكافآت وشام كاش</span>
                </a>
                @endif

                @if($isFullAdmin)
                <a href="{{ route('admin.reports.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.reports*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'التقارير السنوية' : ''">
                    <div class="sidebar-icon-tile tile-rose">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                    <span class="sidebar-text-label">التقارير السنوية</span>
                </a>

                <a href="{{ route('admin.decisions.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.decisions*') || request()->routeIs('admin.doctorate_decisions*') || request()->routeIs('admin.applied_decisions*') || request()->routeIs('admin.faculty_decisions*') || request()->routeIs('admin.rejected_decisions*') || request()->routeIs('admin.theoretical_decisions*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'إصدار القرارات' : ''">
                    <div class="sidebar-icon-tile tile-amber">
                        <i class="fa-solid fa-stamp"></i>
                    </div>
                    <span class="sidebar-text-label">إصدار القرارات</span>
                </a>

                <a href="{{ route('admin.archive.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.archive*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'الأرشيف المركزي' : ''">
                    <div class="sidebar-icon-tile">
                        <i class="fa-solid fa-box-archive"></i>
                    </div>
                    <span class="sidebar-text-label">الأرشيف المركزي</span>
                </a>

                <a href="{{ route('admin.audit_logs.index') }}" 
                   class="sidebar-link {{ request()->routeIs('admin.audit_logs*') ? 'active' : '' }}"
                   :title="!isExpanded ? 'سجل العمليات والرقابة' : ''">
                    <div class="sidebar-icon-tile">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <span class="sidebar-text-label">سجل العمليات والرقابة</span>
                </a>
                @endif

            </nav>
        </aside>

        <!-- MAIN CANVAS -->
        <main class="flex-grow-1 p-4" style="min-width: 0;">
            <!-- Flash Alert Messages -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" id="autoDismissAlertAdmin" role="alert" style="border-right: 4px solid #059669 !important;">
                    <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        setTimeout(function() {
                            var alertEl = document.getElementById('autoDismissAlertAdmin');
                            if (alertEl) {
                                alertEl.style.transition = 'opacity 0.6s ease';
                                alertEl.style.opacity = '0';
                                setTimeout(function() { alertEl.remove(); }, 600);
                            }
                        }, 2500);
                    });
                </script>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert" style="border-right: 4px solid #ba1a1a !important;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('action_banner'))
                @php($banner = session('action_banner'))
                <div class="alert alert-{{ $banner['variant'] ?? 'danger' }} alert-dismissible fade show shadow-sm border-0 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" role="alert" style="border-right: 4px solid {{ ($banner['variant'] ?? 'danger') === 'success' ? '#059669' : '#dc2626' }} !important;">
                    <div>
                        <div class="fw-bold mb-1">
                            <i class="fa-solid {{ ($banner['variant'] ?? 'danger') === 'success' ? 'fa-circle-check' : 'fa-file-circle-xmark' }} me-1"></i>
                            {{ $banner['title'] ?? '' }}
                        </div>
                        @if(!empty($banner['message']))
                            <div class="small">{{ $banner['message'] }}</div>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                        @if(!empty($banner['generate_url']))
                            <a href="{{ $banner['generate_url'] }}" target="_blank" class="btn btn-sm btn-danger fw-bold px-3">
                                <i class="fa-solid fa-file-word me-1"></i> {{ $banner['generate_label'] ?? 'توليد / Word كتاب عدم الموافقة' }}
                            </a>
                        @endif
                        @if(!empty($banner['issue_url']))
                            <a href="{{ $banner['issue_url'] }}" class="btn btn-sm btn-solid-navy fw-bold px-3">
                                <i class="fa-solid fa-stamp me-1"></i> {{ $banner['issue_label'] ?? 'الانتقال لإصدار القرارات' }}
                            </a>
                        @endif
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- 3. OFFICIAL EXECUTIVE FOOTER -->
    @include('partials.footer')

    <!-- Bootstrap 5 JS Bundle -->
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Global File Size Validation (5MB for Theses/Dissertations/Abstracts, 2MB for Standard Files) -->
    <script>
        document.addEventListener('change', function(e) {
            if (e.target && e.target.tagName === 'INPUT' && e.target.type === 'file') {
                const file = e.target.files[0];
                if (file) {
                    const name = (e.target.name || '').toLowerCase();
                    const id = (e.target.id || '').toLowerCase();
                    const labelText = (e.target.closest('div')?.querySelector('label')?.textContent || '') + ' ' +
                                      (e.target.closest('.field-group')?.querySelector('label')?.textContent || '') + ' ' +
                                      (e.target.closest('.border')?.querySelector('label')?.textContent || '') + ' ' +
                                      (e.target.closest('.upload-field-row')?.querySelector('span')?.textContent || '') + ' ' +
                                      (e.target.getAttribute('title') || '');

                    // Dynamic max MB: explicit data-max-mb first, then 10MB for full PhD thesis, 5MB for summaries/abstracts, 2MB default
                    const explicitMaxMb = parseInt(e.target.dataset.maxMb || e.target.dataset.maxSize || '', 10);
                    const is10MB = (
                        explicitMaxMb === 10 ||
                        name === 'file_phd_full_thesis' ||
                        id.includes('fullthesis') ||
                        (labelText.includes('أطروحة') && !labelText.includes('ملخص') && !labelText.includes('إيصال') && !name.includes('receipt'))
                    );
                    const is5MB = (
                        explicitMaxMb === 5 ||
                        ['file_thesis_summary', 'file_thesis_abstract', 'file_master_thesis_abstract', 'file_phd_thesis_abstract', 'file_ma_thesis_summary'].includes(name) ||
                        name.includes('abstract') || name.includes('summary') ||
                        id.includes('thesissummary') || id.includes('thesisabstract') ||
                        ((labelText.includes('رسالة') || labelText.includes('ملخص')) && !labelText.includes('إيصال') && !name.includes('receipt'))
                    );

                    const maxLimitMB = (!isNaN(explicitMaxMb) && explicitMaxMb > 0)
                        ? explicitMaxMb
                        : (is10MB ? 10 : (is5MB ? 5 : 2));
                    const maxBytes = maxLimitMB * 1024 * 1024;

                    if (file.size > maxBytes) {
                        const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                        alert('عذراً، حجم الملف المرفق (' + fileSizeMB + ' ميغابايت) يتجاوز الحد الأقصى المسموح به (' + maxLimitMB + ' ميغابايت).\nيرجى اختيار ملف بحجم أصغر لضمان استقرار النظام.');
                        e.target.value = '';
                    }
                }
            }
        });
    </script>

    <!-- Native System Calendar & DD/MM/YYYY Format & Alert Dismissal -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[type="date"]').forEach(function(input) {
                input.setAttribute('lang', 'en-GB'); // Renders day/month/year order natively in browser
                input.style.direction = 'ltr';
                input.style.textAlign = 'right';
            });
        });

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('[data-bs-dismiss="alert"]');
            if (btn) {
                const alertEl = btn.closest('.alert');
                if (alertEl) {
                    alertEl.style.transition = 'opacity 0.2s ease';
                    alertEl.style.opacity = '0';
                    setTimeout(() => alertEl.remove(), 200);
                }
            }
        });
    </script>

    <!-- Universal Instant Live AJAX Search & Pagination Styling -->
    <style>
        .pagination { margin-bottom: 0; gap: 4px; flex-wrap: wrap; }
        .pagination .page-link { color: var(--imperial-navy, #0f1b2d); border-radius: 6px !important; font-size: 0.82rem; font-weight: 600; padding: 0.35rem 0.72rem; border-color: #d5dee8; }
        .pagination .page-item.active .page-link { background-color: var(--imperial-navy, #0f1b2d); border-color: var(--imperial-navy, #0f1b2d); color: #fff; }
        .pagination svg, nav[role="navigation"] svg { width: 1rem !important; height: 1rem !important; max-width: 1rem !important; max-height: 1rem !important; vertical-align: middle; }
        [data-ajax-loading="1"] { opacity: 0.62; transition: opacity 0.15s ease; pointer-events: none; }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Ensure [onkeyup] search inputs also react to input/search/clear events (Cut, Paste, Clear X, Backspace)
            document.querySelectorAll('input[onkeyup]').forEach(function(inp) {
                if (inp.type === 'text' || inp.type === 'search' || !inp.type) {
                    const triggerKeyup = function() { inp.dispatchEvent(new KeyboardEvent('keyup')); };
                    inp.addEventListener('input', triggerKeyup);
                    inp.addEventListener('search', triggerKeyup);
                }
            });

            // 2. Server-Side Live AJAX Forms (data-server-search="true")
            document.querySelectorAll('form[data-server-search="true"]').forEach(function(form, formIdx) {
                if (!form.id) form.id = 'mohe-live-ajax-form-' + formIdx;
                let timer = null;
                let abortCtrl = null;

                function buildFormUrl(extraPageUrl) {
                    if (extraPageUrl) return new URL(extraPageUrl, window.location.origin);
                    const base = form.getAttribute('action') || window.location.pathname;
                    const url = new URL(base, window.location.origin);
                    const fd = new FormData(form);
                    for (const [k, v] of fd.entries()) {
                        const str = String(v ?? '').trim();
                        if (str !== '') {
                            url.searchParams.set(k, str);
                        }
                    }
                    return url;
                }

                function runAjaxFetch(explicitUrl) {
                    if (abortCtrl) abortCtrl.abort();
                    abortCtrl = new AbortController();

                    const targetUrl = buildFormUrl(explicitUrl);
                    const resultsZones = document.querySelectorAll('[data-ajax-results]');
                    resultsZones.forEach(z => z.setAttribute('data-ajax-loading', '1'));

                    fetch(targetUrl.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        signal: abortCtrl.signal
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.text();
                    })
                    .then(html => {
                        const doc = new DOMParser().parseFromString(html, 'text/html');

                        document.querySelectorAll('[data-ajax-results][id], [data-ajax-sync][id]').forEach(function(el) {
                            const nextEl = doc.getElementById(el.id);
                            if (nextEl) {
                                el.innerHTML = nextEl.innerHTML;
                                if (el.tagName === 'A' && nextEl.hasAttribute('href')) {
                                    el.setAttribute('href', nextEl.getAttribute('href'));
                                }
                            }
                        });

                        // Sync hidden inputs inside form (e.g. view, tab, substatus, status_filter)
                        const nextForm = doc.getElementById(form.id) || doc.querySelector('form[data-server-search="true"]');
                        if (nextForm) {
                            form.querySelectorAll('input[type="hidden"][name]').forEach(h => h.remove());
                            nextForm.querySelectorAll('input[type="hidden"][name]').forEach(nh => {
                                const clone = document.createElement('input');
                                clone.type = 'hidden';
                                clone.name = nh.name;
                                clone.value = nh.value;
                                form.prepend(clone);
                            });
                        }

                        window.history.replaceState({}, '', targetUrl.toString());
                    })
                    .catch(err => {
                        if (err.name !== 'AbortError') console.error('Live AJAX filter error:', err);
                    })
                    .finally(() => {
                        resultsZones.forEach(z => z.removeAttribute('data-ajax-loading'));
                    });
                }

                form.querySelectorAll('input[name="search"], input[type="search"]').forEach(function(sInp) {
                    const onTypeOrClear = function() {
                        if (timer) clearTimeout(timer);
                        const isCleared = this.value.trim() === '';
                        timer = setTimeout(() => runAjaxFetch(), isCleared ? 0 : 220);
                    };
                    sInp.addEventListener('input', onTypeOrClear);
                    sInp.addEventListener('search', onTypeOrClear);
                });

                form.querySelectorAll('select').forEach(function(sel) {
                    sel.addEventListener('change', function() {
                        if (timer) clearTimeout(timer);
                        setTimeout(() => runAjaxFetch(), 10);
                    });
                });

                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    if (timer) clearTimeout(timer);
                    runAjaxFetch();
                });

                document.addEventListener('click', function(e) {
                    const ajaxLink = e.target.closest('[data-ajax-results] .pagination a, a[data-ajax-nav]');
                    if (ajaxLink && ajaxLink.href) {
                        e.preventDefault();
                        if (timer) clearTimeout(timer);
                        runAjaxFetch(ajaxLink.href);
                    }
                });
            });

            // 3. Client-Side Instant Table Search for standalone search inputs
            document.querySelectorAll('input[name="search"]').forEach(function(input) {
                const form = input.closest('form');
                if (
                    !form ||
                    form.id === 'recent-apps-search-form' ||
                    form.id === 'admin-apps-search-form' ||
                    form.id === 'drafts-search-form' ||
                    form.dataset.serverSearch === 'true' ||
                    form.querySelector('select') !== null
                ) {
                    return;
                }

                const cardOrSection = form.closest('.card, .card-academic-table, .container, main') || document.body;
                const table = cardOrSection.querySelector('table');

                if (table) {
                    const tbody = table.querySelector('tbody');
                    if (tbody) {
                        const filterRows = function() {
                            const term = input.value.trim().toLowerCase();
                            const rows = tbody.querySelectorAll('tr:not(.client-search-empty-row)');
                            let visibleCount = 0;

                            rows.forEach(function(row) {
                                const text = row.innerText.toLowerCase();
                                if (!term || text.includes(term)) {
                                    row.style.display = '';
                                    visibleCount++;
                                } else {
                                    row.style.display = 'none';
                                }
                            });

                            let emptyMsg = tbody.querySelector('.client-search-empty-row');
                            if (visibleCount === 0 && term) {
                                if (!emptyMsg) {
                                    const colCount = table.querySelectorAll('thead th').length || 7;
                                    emptyMsg = document.createElement('tr');
                                    emptyMsg.className = 'client-search-empty-row';

                                    const td = document.createElement('td');
                                    td.colSpan = colCount;
                                    td.className = 'text-center py-4 text-muted fs-7';
                                    td.appendChild(document.createTextNode('لم يتم العثور على أي نتائج مطابقة لعبارة البحث: '));

                                    const strong = document.createElement('strong');
                                    strong.textContent = `"${term}"`;
                                    td.appendChild(strong);
                                    td.appendChild(document.createTextNode('.'));

                                    emptyMsg.appendChild(td);
                                    tbody.appendChild(emptyMsg);
                                } else {
                                    const strong = emptyMsg.querySelector('strong');
                                    if (strong) strong.textContent = `"${term}"`;
                                }
                            } else if (emptyMsg) {
                                emptyMsg.remove();
                            }
                        };

                        input.addEventListener('input', filterRows);
                        input.addEventListener('search', filterRows);

                        form.addEventListener('submit', function(e) {
                            e.preventDefault();
                            filterRows();
                        });
                    }
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>

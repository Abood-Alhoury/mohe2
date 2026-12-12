<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ApplicationsController;
use App\Http\Controllers\Admin\EditApplicationController;
use App\Http\Controllers\Admin\CommitteeController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\PdfReportController;
use App\Http\Controllers\Admin\DecisionsController;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\GeneratedDecisionController;
use App\Http\Controllers\Admin\InterviewsController;
use App\Http\Controllers\Admin\ScientificProductionController;
use App\Http\Controllers\Admin\FacultyMemberController;
use App\Http\Controllers\Admin\FacultyImportController;
use App\Http\Controllers\Admin\ScientificProductionRewardsController;
use App\Http\Controllers\Admin\UniversitiesController;
use App\Http\Controllers\University\DashboardController as UniDashboardController;
use App\Http\Controllers\University\ApplicationWizardController;
use App\Http\Controllers\University\EligibilityPortalController;
use App\Http\Controllers\University\UpgradeApplicationController;
use App\Http\Controllers\University\OnboardingProfileController;

// 1. Root URL always requires fresh authentication (no silent auto-login on 127.0.0.1:8000)
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (Auth::check()) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
    return redirect()->route('login');
});

// 2. Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// 3. Admin Area (Protected by role:admin)
Route::prefix('admin')->middleware(['auth', 'role:admin'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
    Route::post('/settings/theme', [SettingsController::class, 'updateTheme'])->name('admin.settings.update_theme');
    Route::post('/settings/gemini-key', [SettingsController::class, 'updateGeminiKey'])->name('admin.settings.update_gemini_key');
    Route::post('/settings/officials-decisions', [SettingsController::class, 'updateOfficialsAndDecisions'])->name('admin.settings.update_officials');
    Route::post('/settings/transactions/{track}', [SettingsController::class, 'updateTransactionConfig'])->name('admin.settings.transactions.update');
    Route::post('/settings/transactions/{track}/reset', [SettingsController::class, 'resetTransactionConfig'])->name('admin.settings.transactions.reset');
    Route::post('/settings/admin', [SettingsController::class, 'storeAdmin'])->name('admin.settings.store_admin');
    Route::patch('/settings/staff/{id}/toggle-active', [SettingsController::class, 'toggleStaffActive'])->name('admin.settings.toggle_staff_active');
    Route::post('/settings/university', [SettingsController::class, 'storeUniversity'])->name('admin.settings.store_university');
    Route::post('/settings/uni-account', [SettingsController::class, 'storeUniAccount'])->name('admin.settings.store_uni_account');
    Route::patch('/settings/uni-status/{id}', [SettingsController::class, 'updateUniStatus'])->name('admin.settings.update_uni_status');
    Route::post('/settings/country', [SettingsController::class, 'storeCountry'])->name('admin.settings.store_country');
    Route::post('/settings/level', [SettingsController::class, 'storeEducationLevel'])->name('admin.settings.store_level');
    Route::post('/settings/site-lock', [SettingsController::class, 'toggleSiteLock'])->name('admin.settings.toggle_site_lock');
    Route::delete('/settings/user/{id}', [SettingsController::class, 'deleteUser'])->name('admin.settings.delete_user');
    Route::delete('/settings/university/{id}', [SettingsController::class, 'deleteUniversity'])->name('admin.settings.delete_university');
    Route::delete('/settings/country/{id}', [SettingsController::class, 'deleteCountry'])->name('admin.settings.delete_country');
    Route::delete('/settings/level/{id}', [SettingsController::class, 'deleteEducationLevel'])->name('admin.settings.delete_level');

    // Audit Logs & Accountability Registry (سجل العمليات والرقابة الإدارية — لمدير النظام فقط)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit_logs.index');
    Route::get('/audit-logs/export-csv', [AuditLogController::class, 'exportCsv'])->name('admin.audit_logs.export_csv');
    Route::post('/audit-logs/run-cleanup', [AuditLogController::class, 'runCleanup'])->name('admin.audit_logs.run_cleanup');
    Route::get('/audit-logs/archives/{filename}', [AuditLogController::class, 'downloadArchive'])
        ->where('filename', '[A-Za-z0-9_\-\.]+\.csv')
        ->name('admin.audit_logs.download_archive');

    // University Accounts & Delegates Management (/admin/universities)
    Route::get('/universities', [UniversitiesController::class, 'index'])->name('admin.universities.index');
    Route::get('/universities/search-json', [UniversitiesController::class, 'searchJson'])->name('admin.universities.search_json');
    Route::post('/universities', [UniversitiesController::class, 'store'])->name('admin.universities.store');
    Route::put('/universities/{id}', [UniversitiesController::class, 'update'])->name('admin.universities.update');
    Route::post('/universities/{id}/reset-password', [UniversitiesController::class, 'resetPassword'])->name('admin.universities.reset_password');
    Route::patch('/universities/{id}/toggle-active', [UniversitiesController::class, 'toggleActive'])->name('admin.universities.toggle_active');

    // Equivalence Applications & Messages Center
    Route::get('/applications', [ApplicationsController::class, 'index'])->name('admin.applications.index');
    Route::patch('/applications/{id}/status', [ApplicationsController::class, 'updateStatus'])->name('admin.applications.update_status');
    Route::post('/applications/{id}/message', [ApplicationsController::class, 'sendMessage'])->name('admin.applications.send_message');
    Route::delete('/applications/{id}', [ApplicationsController::class, 'destroy'])->name('admin.applications.destroy');
    Route::get('/messages', [ApplicationsController::class, 'messagesLog'])->name('admin.messages.index');
    Route::get('/applications/{id}/edit', [EditApplicationController::class, 'edit'])->name('admin.applications.edit');
    Route::post('/applications/{id}/wizard-update', [EditApplicationController::class, 'updateWizard'])->name('admin.applications.wizard_update');
    Route::patch('/applications/{id}/candidate', [EditApplicationController::class, 'updateCandidate'])->name('admin.applications.update_candidate');
    Route::patch('/applications/{id}/education', [EditApplicationController::class, 'updateEducation'])->name('admin.applications.update_education');
    Route::patch('/applications/{id}/details', [EditApplicationController::class, 'updateApplicationDetails'])->name('admin.applications.update_details');
    // General Committee Topics
    Route::get('/committee', [CommitteeController::class, 'index'])->name('admin.committee.index');
    Route::patch('/committee/{id}', [CommitteeController::class, 'decide'])->name('admin.committee.decide');

    // Advanced Search (Redirected to applications index)
    Route::get('/search', function() {
        return redirect()->route('admin.applications.index');
    })->name('admin.search.index');

    // Reports & Statistics
    Route::get('/reports', [ReportsController::class, 'index'])->name('admin.reports.index');
    Route::get('/reports/export-pdf', [ReportsController::class, 'exportPdf'])->name('admin.reports.pdf');
    Route::get('/reports/export-excel', [ReportsController::class, 'exportExcel'])->name('admin.reports.excel');
    Route::get('/reports/{id}/consolidated', [PdfReportController::class, 'consolidatedView'])->name('admin.reports.consolidated');
    Route::get('/reports/{id}/consolidated-pdf', [PdfReportController::class, 'downloadConsolidatedPdf'])->name('admin.reports.download_consolidated_pdf');

    // 1. Group 1: Applied Master Equivalence Decisions (ماجستير تطبيقي داخلي + خارجي - ورقة وحيدة)
    Route::get('/applied-decisions', [DecisionsController::class, 'appliedIndex'])->name('admin.applied_decisions.index');
    Route::post('/applied-decisions', [DecisionsController::class, 'appliedStore'])->name('admin.applied_decisions.store');

    // 2. Group 2: Theoretical Master Equivalence Decisions (ماجستير نظري داخلي - ورقتان)
    Route::get('/decisions', [DecisionsController::class, 'index'])->name('admin.decisions.index');
    Route::post('/decisions', [DecisionsController::class, 'store'])->name('admin.decisions.store');
    Route::get('/theoretical-decisions', [DecisionsController::class, 'theoreticalIndex'])->name('admin.theoretical_decisions.index');
    Route::post('/theoretical-decisions', [DecisionsController::class, 'theoreticalStore'])->name('admin.theoretical_decisions.store');

    // 3. Group 3: Faculty Teaching Permission Decisions (سماح بالتدريس لأعضاء الجامعات الحكومية - ورقة وحيدة)
    Route::get('/faculty-decisions', [DecisionsController::class, 'facultyIndex'])->name('admin.faculty_decisions.index');
    Route::post('/faculty-decisions', [DecisionsController::class, 'facultyStore'])->name('admin.faculty_decisions.store');

    // 4. Group 4: Doctorate Equivalence Decisions (دكتوراه سورية + خارجية - ورقتان)
    Route::get('/doctorate-decisions', [DecisionsController::class, 'doctorateIndex'])->name('admin.doctorate_decisions.index');
    Route::post('/doctorate-decisions', [DecisionsController::class, 'doctorateStore'])->name('admin.doctorate_decisions.store');

    // 5. Group 5: Rejection Decisions / Letters (قرارات وكتب عدم الموافقة المسببة - ورقة وحيدة)
    Route::get('/rejected-decisions', [DecisionsController::class, 'rejectedIndex'])->name('admin.rejected_decisions.index');
    Route::post('/rejected-decisions', [DecisionsController::class, 'rejectedStore'])->name('admin.rejected_decisions.store');

    // Legacy Route Aliases with clean redirection to prevent 404
    Route::get('/foreign-master-applied-decisions', function () {
        return redirect()->route('admin.applied_decisions.index');
    })->name('admin.foreign_master_applied_decisions.index');
    Route::post('/foreign-master-applied-decisions', [DecisionsController::class, 'appliedStore'])->name('admin.foreign_master_applied_decisions.store');

    Route::get('/foreign-doctorate-decisions', function () {
        return redirect()->route('admin.doctorate_decisions.index');
    })->name('admin.foreign_doctorate_decisions.index');
    Route::post('/foreign-doctorate-decisions', [DecisionsController::class, 'doctorateStore'])->name('admin.foreign_doctorate_decisions.store');

    Route::get('/foreign-master-decisions', function () {
        return redirect()->route('admin.applied_decisions.index');
    })->name('admin.foreign_master_decisions.index');
    Route::post('/foreign-master-decisions', [DecisionsController::class, 'appliedStore'])->name('admin.foreign_master_decisions.store');

    // Central Archive & Academic Decisions Registry (الأرشيف المركزي وسجل القرارات الأكاديمية)
    Route::get('/archive', [ArchiveController::class, 'index'])->name('admin.archive.index');
    Route::get('/archive/export-excel', [ArchiveController::class, 'exportExcel'])->name('admin.archive.export_excel');

    // Decision Attachment Viewer & Bundle Downloader & Excel Export
    Route::get('/decisions/export-excel', [DecisionsController::class, 'exportExcel'])->name('admin.decisions.export_excel');
    Route::get('/decisions/view-attachment/{id}/{type}', [DecisionsController::class, 'viewAttachment'])->name('admin.decisions.view-file');
    Route::get('/decisions/download-bundle/{id}', [DecisionsController::class, 'downloadBundle'])->name('admin.decisions.download-bundle');

    // Interviews Management & Scheduling ('بانتظار المقابلة')
    Route::get('/interviews', [InterviewsController::class, 'index'])->name('admin.interviews.index');
    Route::get('/interviews/report', [InterviewsController::class, 'report'])->name('admin.interviews.report');
    Route::match(['post', 'patch'], '/interviews/batch-schedule', [InterviewsController::class, 'batchSchedule'])->name('admin.interviews.batch_schedule');
    Route::match(['post', 'patch'], '/interviews/{id}/outcome', [InterviewsController::class, 'decideOutcome'])->name('admin.interviews.decide_outcome');

    // Official Decision Adoption (Admin only)
    Route::post('/reports/{id}/adopt-generated-decision', [GeneratedDecisionController::class, 'adopt'])->name('admin.reports.adopt_generated_decision');
});

// 3B. Scientific Production Area (Accessible by Full Admin AND Scientific Production Officer ONLY)
Route::prefix('admin')->middleware(['auth', 'role:admin,scientific_production'])->group(function () {
    // Viewing thesis/application attachments & candidate Mozhakkara for scientific evaluation
    Route::get('/admin/attachments/{id}/view/{filename?}', [\App\Http\Controllers\Admin\EditApplicationController::class, 'viewAttachment'])->name('admin.attachments.view');
    Route::get('/reports/{id}/mozhakkara', [PdfReportController::class, 'show'])->name('admin.reports.show');
    Route::get('/reports/{id}/pdf', [PdfReportController::class, 'downloadPdf'])->name('admin.reports.download_pdf');
    Route::get('/reports/{id}/generate-decision', [GeneratedDecisionController::class, 'show'])->name('admin.reports.generate_decision');
    Route::match(['get', 'post'], '/reports/{id}/download-generated-decision-pdf', [GeneratedDecisionController::class, 'downloadPdf'])->name('admin.reports.download_generated_decision_pdf');

    // Scientific Production Management ('بانتظار لجنة إنتاج علمي')
    Route::get('/scientific-production', [ScientificProductionController::class, 'index'])->name('admin.scientific_production.index');
    Route::get('/scientific-production/applications/{id}', [ScientificProductionController::class, 'show'])->name('admin.scientific_production.show');
    Route::post('/scientific-production/applications/{id}/committees', [ScientificProductionController::class, 'storeCommittee'])->name('admin.scientific_production.committees.store');
    Route::post('/scientific-production/applications/{id}/ai-recommend', [ScientificProductionController::class, 'aiRecommend'])->name('admin.scientific_production.ai_recommend');
    Route::post('/scientific-production/applications/{id}/reserve-members', [ScientificProductionController::class, 'addReserveMember'])->name('admin.scientific_production.reserve.store');
    Route::delete('/scientific-production/reserve-members/{memberRowId}', [ScientificProductionController::class, 'removeReserveMember'])->name('admin.scientific_production.reserve.destroy');
    Route::post('/scientific-production/evaluators/{evaluatorId}/promote-reserve/{reserveRowId}', [ScientificProductionController::class, 'promoteReserve'])->name('admin.scientific_production.evaluators.promote_reserve');
    Route::post('/scientific-production/applications/{id}/final-reject', [ScientificProductionController::class, 'finalReject'])->name('admin.scientific_production.final_reject');
    Route::patch('/scientific-production/{id}/decide', [ScientificProductionController::class, 'decide'])->name('admin.scientific_production.decide');

    Route::get('/scientific-production/committees/{committeeId}/decision-studio', [ScientificProductionController::class, 'decisionStudio'])->name('admin.scientific_production.committees.decision_studio');
    Route::patch('/scientific-production/committees/{committeeId}/decision-meta', [ScientificProductionController::class, 'updateDecisionMeta'])->name('admin.scientific_production.committees.update_decision_meta');
    Route::post('/scientific-production/committees/{committeeId}/stream-live-doc', [ScientificProductionController::class, 'streamLiveDoc'])->name('admin.scientific_production.committees.stream_live_doc');
    Route::post('/scientific-production/committees/{committeeId}/stream-live-pdf', [ScientificProductionController::class, 'streamLivePdf'])->name('admin.scientific_production.committees.stream_live_pdf');
    Route::get('/scientific-production/committees/{committeeId}/download-zip', [ScientificProductionController::class, 'downloadZip'])->name('admin.scientific_production.committees.download_zip');
    Route::get('/scientific-production/committees/{committeeId}/download-main', [ScientificProductionController::class, 'downloadMainDoc'])->name('admin.scientific_production.committees.download_main');

    Route::get('/scientific-production/evaluators/{evaluatorId}/download-doc', [ScientificProductionController::class, 'downloadEvaluatorDoc'])->name('admin.scientific_production.evaluators.download_doc');
    Route::get('/scientific-production/evaluators/{evaluatorId}/download-pdf', [ScientificProductionController::class, 'downloadEvaluatorPdf'])->name('admin.scientific_production.evaluators.download_pdf');
    Route::post('/scientific-production/evaluators/{evaluatorId}/evaluate', [ScientificProductionController::class, 'recordEvaluation'])->name('admin.scientific_production.evaluators.evaluate');
    Route::patch('/scientific-production/evaluators/{evaluatorId}/sent-date', [ScientificProductionController::class, 'updateSentDate'])->name('admin.scientific_production.evaluators.update_sent_date');
    Route::post('/scientific-production/evaluators/{evaluatorId}/replace', [ScientificProductionController::class, 'replaceEvaluator'])->name('admin.scientific_production.evaluators.replace');
    Route::patch('/scientific-production/evaluators/{evaluatorId}/toggle-reward', [ScientificProductionController::class, 'toggleRewardEligibility'])->name('admin.scientific_production.evaluators.toggle_reward');
    Route::get('/scientific-production/files/{type}/{id}', [ScientificProductionController::class, 'viewStoredFile'])->name('admin.scientific_production.view_file');

    // Evaluators Directory (أعضاء الهيئة التدريسية - استيراد إكسل وإدارة يدوية وأرشفة)
    Route::get('/faculty-members', [FacultyImportController::class, 'index'])->name('admin.faculty_members.index');
    Route::post('/faculty-members/import', [FacultyImportController::class, 'import'])->name('admin.faculty_members.import');
    Route::get('/scientific-production/faculty', [FacultyMemberController::class, 'index'])->name('admin.scientific_production.faculty.index');
    Route::get('/scientific-production/faculty/sample-template', [FacultyMemberController::class, 'downloadSampleTemplate'])->name('admin.scientific_production.faculty.sample_template');
    Route::post('/scientific-production/faculty', [FacultyMemberController::class, 'store'])->name('admin.scientific_production.faculty.store');
    Route::put('/scientific-production/faculty/{id}', [FacultyMemberController::class, 'update'])->name('admin.scientific_production.faculty.update');
    Route::patch('/scientific-production/faculty/{id}/toggle-archive', [FacultyMemberController::class, 'toggleArchive'])->name('admin.scientific_production.faculty.toggle_archive');
    Route::delete('/scientific-production/faculty/{id}', [FacultyMemberController::class, 'destroy'])->name('admin.scientific_production.faculty.destroy');
    Route::post('/scientific-production/faculty/import', [FacultyMemberController::class, 'importExcel'])->name('admin.scientific_production.faculty.import');

    // Monthly Sham Cash Rewards & Details Ledgers (كشف المالية الشهري + كشف المتابعة والتفاصيل)
    Route::get('/scientific-production/rewards', [ScientificProductionRewardsController::class, 'index'])->name('admin.scientific_production.rewards.index');
    Route::post('/scientific-production/rewards/mark-paid', [ScientificProductionRewardsController::class, 'markDoctorPaid'])->name('admin.scientific_production.rewards.mark_paid');
    Route::post('/scientific-production/rewards/{id}/mark-eval-paid', [ScientificProductionRewardsController::class, 'markEvaluationPaid'])->name('admin.scientific_production.rewards.mark_eval_paid');
    Route::post('/scientific-production/rewards/bulk-pay', [ScientificProductionRewardsController::class, 'bulkPay'])->name('admin.scientific_production.rewards.bulk_pay');
    Route::post('/scientific-production/rewards/{id}/mark-unpaid', [ScientificProductionRewardsController::class, 'markUnpaid'])->name('admin.scientific_production.rewards.mark_unpaid');
    Route::get('/scientific-production/rewards/export-csv', [ScientificProductionRewardsController::class, 'exportCsv'])->name('admin.scientific_production.rewards.export_csv');
    Route::get('/scientific-production/rewards/export-details-csv', [ScientificProductionRewardsController::class, 'exportDetailsCsv'])->name('admin.scientific_production.rewards.export_details_csv');
    Route::post('/scientific-production/settings', [ScientificProductionRewardsController::class, 'updateSettings'])->name('admin.scientific_production.settings.update');
});

// 4. University Area (Protected by role:university)
Route::prefix('university')->middleware(['auth', 'role:university'])->group(function () {
    // First-Login Mandatory Onboarding (Password Change & Delegate Profile Completion)
    Route::get('/onboarding', [OnboardingProfileController::class, 'showOnboarding'])->name('university.onboarding');
    Route::post('/onboarding', [OnboardingProfileController::class, 'submitOnboarding'])->name('university.onboarding.submit');

    // All operational University Portal routes require completed onboarding & active account
    Route::middleware(['uni.onboarding'])->group(function () {
        // University & Delegate Profile Management
        Route::get('/profile', [OnboardingProfileController::class, 'showProfile'])->name('university.profile.edit');
        Route::put('/profile', [OnboardingProfileController::class, 'updateProfile'])->name('university.profile.update');
        Route::put('/profile/password', [OnboardingProfileController::class, 'updatePassword'])->name('university.profile.password');

        // Dashboard, Archive & Required Documents
        Route::get('/dashboard', [UniDashboardController::class, 'index'])->name('university.dashboard');
    Route::get('/archive', [UniDashboardController::class, 'archive'])->name('university.archive');
    Route::get('/archive/export-excel', [UniDashboardController::class, 'exportArchiveExcel'])->name('university.archive.export_excel');
    Route::get('/drafts', [UniDashboardController::class, 'drafts'])->name('university.drafts.index');
    Route::get('/required-documents', [UniDashboardController::class, 'requiredDocuments'])->name('university.required_documents');
    
    // Notifications & Messages
    Route::get('/messages', [UniDashboardController::class, 'messages'])->name('university.messages');
    Route::post('/applications/{appId}/reply', [UniDashboardController::class, 'replyMessage'])->name('university.applications.reply');
    Route::post('/applications/{appId}/nudge', [UniDashboardController::class, 'nudgeApplication'])->name('university.applications.nudge');

    // بوابة الفحص والتوجيه الذكي (نقطة بداية تقديم الطلبات والترقيات والنقل)
    Route::get('/apply', [EligibilityPortalController::class, 'index'])->name('university.apply.portal');
    Route::post('/apply/check', [EligibilityPortalController::class, 'check'])->name('university.apply.check');
    Route::post('/apply/start-new/{serviceCode}', [EligibilityPortalController::class, 'startNew'])->name('university.apply.start_new');
    Route::get('/apply/options', [EligibilityPortalController::class, 'index'])->name('university.apply.options');

    // مسار معاملات الترقية المنفصل (لحملة الماجستير المؤرشفين في نفس الجامعة فقط)
    Route::get('/upgrades/create/{candidate}/{targetServiceCode}', [UpgradeApplicationController::class, 'create'])->name('university.upgrades.create');
    Route::post('/upgrades/store/{candidate}/{targetServiceCode}', [UpgradeApplicationController::class, 'store'])->name('university.upgrades.store');

    // مسار معاملة نقل مرشح (للمرشحين المؤرشفين في جامعة أخرى)
    Route::get('/transfers/create/{candidate}', [UpgradeApplicationController::class, 'createTransfer'])->name('university.transfers.create');
    Route::post('/transfers/store/{candidate}', [UpgradeApplicationController::class, 'storeTransfer'])->name('university.transfers.store');
    
    // Wizard: Syrian Master's - Applied Track (ماجستير داخلي - تطبيقي)
    Route::get('/apply/syrian-masters-applied', [ApplicationWizardController::class, 'showSyrianMastersAppliedWizard'])->name('university.apply.syrian_masters_applied');
    Route::post('/apply/syrian-masters-applied', [ApplicationWizardController::class, 'submitSyrianMastersAppliedWizard'])->name('university.apply.syrian_masters_applied.submit');

    // Wizard: Syrian Master's - Theoretical Track (ماجستير داخلي - نظري)
    Route::get('/apply/syrian-masters-theoretical', [ApplicationWizardController::class, 'showSyrianMastersTheoreticalWizard'])->name('university.apply.syrian_masters_theoretical');
    Route::post('/apply/syrian-masters-theoretical', [ApplicationWizardController::class, 'submitSyrianMastersTheoreticalWizard'])->name('university.apply.syrian_masters_theoretical.submit');

    // Wizard: Syrian Master's step-by-step (Legacy / Compatibility Route)
    Route::get('/apply/syrian-masters', [ApplicationWizardController::class, 'showSyrianMastersWizard'])->name('university.apply.syrian_masters');
    Route::post('/apply/syrian-masters', [ApplicationWizardController::class, 'submitSyrianMastersWizard'])->name('university.apply.syrian_masters.submit');

    // Wizard: Syrian Doctorate step-by-step
    Route::get('/apply/syrian-doctorate', [ApplicationWizardController::class, 'showSyrianDoctorateWizard'])->name('university.apply.syrian_doctorate');
    Route::post('/apply/syrian-doctorate', [ApplicationWizardController::class, 'submitSyrianDoctorateWizard'])->name('university.apply.syrian_doctorate.submit');
    
    // Wizard: Foreign Master's - Applied Track Only (ماجستير خارجي - تطبيقي حصراً)
    Route::get('/apply/foreign-masters-applied', [ApplicationWizardController::class, 'showForeignMastersAppliedWizard'])->name('university.apply.foreign_masters_applied');
    Route::post('/apply/foreign-masters-applied', [ApplicationWizardController::class, 'submitForeignMastersAppliedWizard'])->name('university.apply.foreign_masters_applied.submit');

    // Wizard: Foreign Master's step-by-step (Legacy / Compatibility Route)
    Route::get('/apply/foreign-masters', [ApplicationWizardController::class, 'showForeignMastersWizard'])->name('university.apply.foreign_masters');
    Route::post('/apply/foreign-masters', [ApplicationWizardController::class, 'submitForeignMastersWizard'])->name('university.apply.foreign_masters.submit');

    // Wizard: Foreign Doctorate step-by-step (معاملة الدكتوراه غير السورية - الخارجية)
    Route::get('/apply/foreign-doctorate', [ApplicationWizardController::class, 'showForeignDoctorateWizard'])->name('university.apply.foreign_doctorate');
    Route::post('/apply/foreign-doctorate', [ApplicationWizardController::class, 'submitForeignDoctorateWizard'])->name('university.apply.foreign_doctorate.submit');

    // Wizard: Faculty Permission step-by-step (معاملة السماح لأعضاء الهيئة التدريسية)
    Route::get('/apply/faculty-permission', [ApplicationWizardController::class, 'showFacultyPermissionWizard'])->name('university.apply.faculty_permission');
    Route::post('/apply/faculty-permission', [ApplicationWizardController::class, 'submitFacultyPermissionWizard'])->name('university.apply.faculty_permission.submit');

    // Candidate Lookup API (for candidate info auto-fill)
    Route::get('/candidate/lookup', [ApplicationWizardController::class, 'lookupCandidate'])->name('university.candidate.lookup');

    // View, Edit, Update, Cancel & Delete Application / Draft
    Route::get('/applications/{appId}/show', [UniDashboardController::class, 'showApplication'])->name('university.applications.show');
    Route::get('/applications/{appId}/edit', [UniDashboardController::class, 'editApplication'])->name('university.applications.edit');
    Route::post('/applications/{appId}/update', [UniDashboardController::class, 'updateApplication'])->name('university.applications.update');
    Route::post('/applications/{appId}/cancel', [UniDashboardController::class, 'cancelApplication'])->name('university.applications.cancel');
    Route::delete('/applications/{appId}', [UniDashboardController::class, 'deleteApplication'])->name('university.applications.destroy');
    Route::delete('/applications/{appId}/draft', [UniDashboardController::class, 'deleteDraft'])->name('university.applications.delete_draft');

    // Official Application Report & Mozhakkara PDF Download
    Route::get('/applications/{appId}/mozhakkara', [UniDashboardController::class, 'showMozhakkara'])->name('university.applications.mozhakkara');
    Route::get('/applications/{appId}/show-mozhakkara', [UniDashboardController::class, 'showMozhakkara'])->name('university.applications.show_mozhakkara');
    Route::get('/applications/{appId}/download-pdf', [UniDashboardController::class, 'downloadPdf'])->name('university.applications.download_pdf');
    Route::get('/applications/{appId}/consolidated-pdf', [UniDashboardController::class, 'downloadConsolidatedPdf'])->name('university.applications.download_consolidated_pdf');
    Route::get('/applications/{appId}/view-decision', [UniDashboardController::class, 'viewDecisionPdf'])->name('university.applications.view_decision_pdf');
    });
});

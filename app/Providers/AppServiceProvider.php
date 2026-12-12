<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationMessage;
use App\Models\EquivalenceProfile;
use App\Models\FacultyMember;
use App\Models\LookupCountry;
use App\Models\LookupEducationLevel;
use App\Models\LookupUniversity;
use App\Models\ScientificProductionCommittee;
use App\Models\ScientificProductionEvaluator;
use App\Models\SiteSetting;
use App\Models\User;
use App\Observers\AuditModelObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // تسجيل مراقب سجل العمليات الإدارية (Audit Log) على كافة الجداول التشغيلية الأساسية
        foreach ([
            Application::class,
            ApplicationDecision::class,
            ScientificProductionCommittee::class,
            ScientificProductionEvaluator::class,
            FacultyMember::class,
            User::class,
            SiteSetting::class,
            LookupUniversity::class,
            LookupCountry::class,
            LookupEducationLevel::class,
            EquivalenceProfile::class,
        ] as $auditableModel) {
            $auditableModel::observe(AuditModelObserver::class);
        }

        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email', ''));

            return Limit::perMinutes(5, 5)->by($email . '|' . $request->ip());
        });

        // Share unread notifications with Admin Layout
        View::composer('layouts.admin', function ($view) {
            if (auth()->check()) {
                $adminId = auth()->id();
                $adminNotifications = ApplicationMessage::where('sender_id', '!=', $adminId)
                    ->where('is_read', false)
                    ->with(['application.candidate', 'application.workUniversity', 'sender'])
                    ->latest()
                    ->take(10)
                    ->get();
                $view->with('adminNotifications', $adminNotifications);

                \App\Services\DataRetentionService::schedulePassiveDailyCheck();
            }
        });

        // Share unread notifications with University Layout
        View::composer('layouts.university', function ($view) {
            if (auth()->check()) {
                $user = auth()->user();
                $uniId = $user->university_id;
                $notifications = ApplicationMessage::whereHas('application', function($q) use ($uniId) {
                        $q->where('work_university_id', $uniId);
                    })
                    ->where('sender_id', '!=', $user->id)
                    ->where('is_read', false)
                    ->with(['application.candidate', 'sender'])
                    ->latest()
                    ->take(10)
                    ->get();
                $view->with('notifications', $notifications);
            }
        });
    }
}

if (!function_exists('format_sys_date')) {
    function format_sys_date($date, $hasTime = false) {
        if (empty($date)) return 'غ/م';
        try {
            $format = $hasTime ? 'd/m/Y H:i' : 'd/m/Y';
            if ($date instanceof \DateTimeInterface) {
                return $date->format($format);
            }
            return \Carbon\Carbon::parse($date)->format($format);
        } catch (\Throwable $e) {
            return $date;
        }
    }
}

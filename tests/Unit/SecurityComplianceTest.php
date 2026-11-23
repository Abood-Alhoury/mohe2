<?php

namespace Tests\Unit;

use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Models\LookupUniversity;
use App\Models\SiteSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityComplianceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('site_settings');
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function test_theme_mode_defaults_to_blue_and_switches_safely_to_green(): void
    {
        $this->assertSame(SiteSetting::SITE_THEME_BLUE, SiteSetting::themeMode());

        SiteSetting::set('site_color_theme', SiteSetting::SITE_THEME_GREEN);
        $this->assertSame(SiteSetting::SITE_THEME_GREEN, SiteSetting::themeMode());

        SiteSetting::set('site_color_theme', 'invalid-value');
        $this->assertSame(SiteSetting::SITE_THEME_BLUE, SiteSetting::themeMode());
    }

    public function test_security_headers_middleware_attaches_required_government_headers(): void
    {
        $middleware = new SecurityHeadersMiddleware();

        $httpRequest = Request::create('http://localhost/login', 'GET');
        $httpResponse = $middleware->handle($httpRequest, fn () => new Response('ok', 200));

        $this->assertSame('SAMEORIGIN', $httpResponse->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $httpResponse->headers->get('X-Content-Type-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $httpResponse->headers->get('Referrer-Policy'));
        $this->assertSame('camera=(), microphone=(), geolocation=()', $httpResponse->headers->get('Permissions-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $httpResponse->headers->get('Content-Security-Policy'));
        $this->assertFalse($httpResponse->headers->has('Strict-Transport-Security'));

        $httpsRequest = Request::create('https://mohe.gov.sy/login', 'GET');
        $httpsResponse = $middleware->handle($httpsRequest, fn () => new Response('ok', 200));

        $this->assertSame(
            'max-age=31536000; includeSubDomains',
            $httpsResponse->headers->get('Strict-Transport-Security')
        );
    }

    public function test_login_rate_limiter_enforces_five_attempts_per_five_minutes(): void
    {
        $limiter = RateLimiter::limiter('login');
        $this->assertNotNull($limiter, 'Login rate limiter must be registered.');

        $request = Request::create('/login', 'POST', ['email' => 'Admin@Mohe.Gov.Sy'], [], [], ['REMOTE_ADDR' => '10.0.0.5']);
        $limit = $limiter($request);

        $this->assertInstanceOf(Limit::class, $limit);
        $this->assertSame(5, $limit->maxAttempts);
        $this->assertSame(300, $limit->decaySeconds);
        $this->assertSame('admin@mohe.gov.sy|10.0.0.5', $limit->key);
    }

    public function test_archive_university_groups_include_public_private_and_custom_syrian_universities(): void
    {
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('lookup_countries');
        Schema::dropIfExists('lookup_universities');

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('lookup_countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('lookup_universities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('university_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });

        \DB::table('lookup_countries')->insert([
            ['id' => 1, 'name' => 'سوريا'],
            ['id' => 2, 'name' => 'ألمانيا'],
        ]);
        \DB::table('lookup_universities')->insert([
            ['id' => 1, 'country_id' => 1, 'name' => 'جامعة دمشق'],
            ['id' => 2, 'country_id' => 1, 'name' => 'جامعة تشرين'],
            ['id' => 3, 'country_id' => 1, 'name' => 'الجامعة المضافة الخاصة'],
            ['id' => 4, 'country_id' => 2, 'name' => 'جامعة ميونخ'],
        ]);

        $grouped = LookupUniversity::archiveFilterGrouped();

        $this->assertArrayHasKey('الجامعات الحكومية', $grouped);
        $this->assertArrayHasKey('الجامعات الخاصة', $grouped);

        $publicNames = $grouped['الجامعات الحكومية']->pluck('name')->all();
        $privateNames = $grouped['الجامعات الخاصة']->pluck('name')->all();

        $this->assertContains('جامعة دمشق', $publicNames);
        $this->assertContains('الجامعة المضافة الخاصة', $privateNames);
        $this->assertNotContains('جامعة تشرين', $publicNames);
        $this->assertNotContains('جامعة تشرين', $privateNames);
        $this->assertNotContains('جامعة ميونخ', $privateNames);
    }

    public function test_university_archive_excel_export_route_is_registered(): void
    {
        $this->assertTrue(Route::has('university.archive.export_excel'));
    }
}

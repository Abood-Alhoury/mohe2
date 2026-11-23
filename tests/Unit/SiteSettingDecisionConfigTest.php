<?php

namespace Tests\Unit;

use App\Models\SiteSetting;
use App\Services\ScientificProductionWordService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SiteSettingDecisionConfigTest extends TestCase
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

    public function test_abbreviates_academic_and_engineering_titles(): void
    {
        $this->assertSame('د. علي الجاسم', SiteSetting::abbreviateTitle('الدكتور علي الجاسم'));
        $this->assertSame('د. فاتن الأحمد', SiteSetting::abbreviateTitle('السيدة الدكتورة فاتن الأحمد'));
        $this->assertSame('م. عمار هلال', SiteSetting::abbreviateTitle('المهندس عمار هلال'));
        $this->assertSame('أ.د. طارق منصور', SiteSetting::abbreviateTitle('الأستاذ الدكتور طارق منصور'));
    }

    public function test_officials_defaults_and_custom_overrides_work_correctly(): void
    {
        $defaults = SiteSetting::officials();
        $this->assertSame('الدكتور علي الجاسم', $defaults['secretary_name']);
        $this->assertSame('مدير التعادل والإنتاج العلمي', $defaults['director_title']);
        $this->assertSame('المهندس عمار هلال', $defaults['director_name']);
        $this->assertSame('الدكتور عبد الحميد الخالد', $defaults['committee_chair_name']);
        $this->assertSame('معاون وزير التعليم العالي والبحث العلمي', $defaults['committee_chair_subtitle']);
        $this->assertSame('', $defaults['minister_name']);
        $this->assertFalse($defaults['show_minister_signature']);

        SiteSetting::set('higher_ed_secretary_name', 'الدكتور سامر العلي');
        SiteSetting::set('higher_ed_secretary_title', 'أمين مجلس التعليم العالي المكلف');
        SiteSetting::set('equivalence_director_title', 'رئيس التعادل في المجلس');
        SiteSetting::set('equivalence_director_name', 'المهندس باسل محمود');
        SiteSetting::set('equivalence_committee_chair_subtitle', '');
        SiteSetting::set('higher_ed_minister_name', 'الدكتور بسام إبراهيم');
        SiteSetting::set('decision_include_minister_signature', '1');

        $updated = SiteSetting::officials();
        $this->assertSame('الدكتور سامر العلي', $updated['secretary_name']);
        $this->assertSame('د. سامر العلي', $updated['secretary_short']);
        $this->assertSame('أمين مجلس التعليم العالي المكلف', $updated['secretary_title']);
        $this->assertSame('رئيس التعادل في المجلس', $updated['director_title']);
        $this->assertSame('المهندس باسل محمود', $updated['director_name']);
        $this->assertSame('', $updated['committee_chair_subtitle']);
        $this->assertSame('الدكتور بسام إبراهيم', $updated['minister_name']);
        $this->assertTrue($updated['show_minister_signature']);
    }

    public function test_decision_font_config_resolves_selected_font_and_falls_back_safely(): void
    {
        $default = SiteSetting::decisionFontConfig();
        $this->assertSame('traditional_arabic', $default['key']);
        $this->assertSame('Traditional Arabic', $default['word_font']);

        SiteSetting::set('decision_font_family', 'amiri');
        $amiri = SiteSetting::decisionFontConfig();
        $this->assertSame('amiri', $amiri['key']);
        $this->assertSame('Amiri', $amiri['word_font']);
        $this->assertStringContainsString("'Amiri'", $amiri['css_stack']);

        SiteSetting::set('decision_font_family', 'non_existent_font');
        $fallback = SiteSetting::decisionFontConfig();
        $this->assertSame('traditional_arabic', $fallback['key']);
    }

    public function test_scientific_production_docx_applies_configured_font_and_secretary_title(): void
    {
        SiteSetting::set('decision_font_family', 'amiri');
        SiteSetting::set('higher_ed_secretary_title', 'الأمين العام لمجلس التعليم العالي');
        SiteSetting::set('higher_ed_secretary_name', 'الدكتور خالد حديد');

        $outPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_sp_font_' . uniqid('', true) . '.docx';
        try {
            $service = new ScientificProductionWordService();
            $service->buildMainDocxFromData([
                'decision_no' => '999',
                'decision_date' => '23/11/2026',
                'numeral_style' => 'english',
                'candidate_name' => 'أحمد حسن',
                'candidate_spec' => 'فيزياء',
                'doctors' => [
                    ['name' => 'الدكتور أ', 'college' => 'العلوم'],
                    ['name' => 'الدكتور ب', 'college' => 'العلوم'],
                    ['name' => 'الدكتور ج', 'college' => 'العلوم'],
                ],
            ], $outPath);

            $this->assertFileExists($outPath);
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($outPath) === true);
            $xml = $zip->getFromName('word/document.xml');
            $headerXml = $zip->getFromName('word/header1.xml');
            $zip->close();

            $this->assertIsString($xml);
            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadXML($xml));
            if (is_string($headerXml)) {
                $this->assertTrue($dom->loadXML($headerXml));
                $this->assertStringContainsString('w:cs="Amiri"', $headerXml);
            }
            $this->assertStringContainsString('الدكتور خالد حديد', $xml);
            $this->assertStringContainsString('الأمين العام لمجلس التعليم العالي', $xml);
            $this->assertStringContainsString('w:cs="Amiri"', $xml);
        } finally {
            if (file_exists($outPath)) {
                @unlink($outPath);
            }
        }
    }
}

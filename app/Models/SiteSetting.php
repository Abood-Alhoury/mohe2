<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public const SITE_THEME_BLUE = 'blue';
    public const SITE_THEME_GREEN = 'green';

    public const CACHE_KEY = 'mohe_site_settings_all_v1';

    protected $table = 'site_settings';
    protected $fillable = ['key', 'value'];

    /** @var array<string, mixed>|null */
    private static ?array $memoryMap = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    /**
     * @return array<string, mixed>
     */
    public static function allMap(): array
    {
        if (self::$memoryMap !== null) {
            return self::$memoryMap;
        }

        try {
            $map = \Illuminate\Support\Facades\Cache::remember(self::CACHE_KEY, 3600, function () {
                return static::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable $e) {
            try {
                $map = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable $inner) {
                return [];
            }
        }

        return self::$memoryMap = $map;
    }

    public static function flushCache(): void
    {
        self::$memoryMap = null;
        try {
            \Illuminate\Support\Facades\Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // تجاهل عند غياب الكاش
        }
    }

    public static function themeCatalog(): array
    {
        return [
            self::SITE_THEME_BLUE => [
                'key' => self::SITE_THEME_BLUE,
                'label' => 'الأزرق الملكي والذهبي والأبيض (الافتراضي)',
                'primary' => '#18263d',
                'dark' => '#0f1b2d',
                'gold' => '#b8964c',
            ],
            self::SITE_THEME_GREEN => [
                'key' => self::SITE_THEME_GREEN,
                'label' => 'الأخضر الحكومي والذهبي والأبيض (الهوية البصرية)',
                'primary' => '#094239',
                'dark' => '#002623',
                'gold' => '#b9a779',
            ],
        ];
    }

    public static function themeMode(): string
    {
        try {
            $mode = trim((string) static::get('site_color_theme', self::SITE_THEME_BLUE));
            return $mode === self::SITE_THEME_GREEN ? self::SITE_THEME_GREEN : self::SITE_THEME_BLUE;
        } catch (\Throwable $e) {
            return self::SITE_THEME_BLUE;
        }
    }

    public static function get($key, $default = null)
    {
        $map = static::allMap();
        return array_key_exists((string) $key, $map) ? $map[(string) $key] : $default;
    }

    public static function set($key, $value)
    {
        $setting = static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::flushCache();
        return $setting;
    }

    /**
     * أسماء وصفات المسؤولين المعتمدين في القرارات والأرشيف مع القيم القياسية الاحتياطية
     */
    public static function officials(): array
    {
        $keys = [
            'higher_ed_secretary_title',
            'higher_ed_secretary_name',
            'equivalence_director_title',
            'equivalence_director_name',
            'equivalence_committee_chair_title',
            'equivalence_committee_chair_subtitle',
            'equivalence_committee_chair_name',
            'higher_ed_minister_title',
            'higher_ed_minister_name',
            'decision_include_minister_signature',
            'decision_country_header_ar',
            'decision_council_header_ar',
            'decision_committee_header_ar',
            'decision_country_header_en',
            'decision_council_header_en',
        ];

        $stored = static::whereIn('key', $keys)->pluck('value', 'key')->all();

        $val = static function (string $key, string $default) use ($stored): string {
            if (!array_key_exists($key, $stored)) {
                return $default;
            }
            $trimmed = trim((string) $stored[$key]);
            return $trimmed !== '' ? $trimmed : $default;
        };

        $optionalVal = static function (string $key, string $default) use ($stored): string {
            return array_key_exists($key, $stored) ? trim((string) $stored[$key]) : $default;
        };

        $secName = $val('higher_ed_secretary_name', 'الدكتور علي الجاسم');
        $dirName = $val('equivalence_director_name', 'المهندس عمار هلال');
        $chairName = $val('equivalence_committee_chair_name', 'الدكتور عبد الحميد الخالد');
        $minName = trim((string) ($stored['higher_ed_minister_name'] ?? ''));

        return [
            'secretary_title' => $val('higher_ed_secretary_title', 'أمين مجلس التعليم العالي'),
            'secretary_name' => $secName,
            'secretary_short' => self::abbreviateTitle($secName),

            'director_title' => $val('equivalence_director_title', 'مدير التعادل والإنتاج العلمي'),
            'director_name' => $dirName,
            'director_short' => self::abbreviateTitle($dirName),

            'committee_chair_title' => $val('equivalence_committee_chair_title', 'رئيس لجنة التأهيل ومعادلة الدرجات العلمية'),
            'committee_chair_subtitle' => $optionalVal('equivalence_committee_chair_subtitle', 'معاون وزير التعليم العالي والبحث العلمي'),
            'committee_chair_name' => $chairName,
            'committee_chair_short' => self::abbreviateTitle($chairName),

            'minister_title' => $val('higher_ed_minister_title', 'وزير التعليم العالي والبحث العلمي'),
            'minister_name' => $minName,
            'minister_short' => $minName !== '' ? self::abbreviateTitle($minName) : '',
            'show_minister_signature' => ($stored['decision_include_minister_signature'] ?? '0') === '1',

            'country_header_ar' => $val('decision_country_header_ar', 'الجمهورية العربية السورية'),
            'council_header_ar' => $val('decision_council_header_ar', 'مجلس التعليم العالي'),
            'committee_header_ar' => $val('decision_committee_header_ar', 'لجنة التأهيل ومعادلة الدرجات العلمية'),
            'country_header_en' => $val('decision_country_header_en', 'Syrian Arab Republic'),
            'council_header_en' => $val('decision_council_header_en', 'Council of Higher Education'),
        ];
    }

    /**
     * اختصار اللقب العلمي لشريط الأدوات السريع (مثلاً: الدكتور -> د.، المهندس -> م.)
     */
    public static function abbreviateTitle(string $fullName): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($fullName));
        if ($name === '') {
            return '';
        }
        $replacements = [
            '/^الأستاذة\s+الدكتورة\s+/u' => 'أ.د. ',
            '/^الأستاذ\s+الدكتور\s+/u' => 'أ.د. ',
            '/^السيدة\s+الدكتورة\s+/u' => 'د. ',
            '/^السيد\s+الدكتور\s+/u' => 'د. ',
            '/^(?:الدكتورة|الدكتور)\s+/u' => 'د. ',
            '/^(?:المهندسة|المهندس)\s+/u' => 'م. ',
        ];
        foreach ($replacements as $pattern => $prefix) {
            if (preg_match($pattern, $name)) {
                return preg_replace($pattern, $prefix, $name, 1);
            }
        }
        return $name;
    }

    /**
     * دليل الخطوط الرسمية المتاحة لتوليد القرارات (المعاينة، الطباعة، PDF، و Word)
     */
    public static function decisionFonts(): array
    {
        return [
            'traditional_arabic' => [
                'key' => 'traditional_arabic',
                'label' => 'Traditional Arabic — الخط الوزاري التقليدي (الافتراضي)',
                'word_font' => 'Traditional Arabic',
                'css_stack' => "'Traditional Arabic', 'Amiri', 'Noto Naskh Arabic', 'IBMPlexArabicLocal', serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Traditional Arabic', serif",
                'google_family' => 'Amiri:wght@400;700&family=Noto+Naskh+Arabic:wght@400;500;600;700',
            ],
            'sakkal_majalla' => [
                'key' => 'sakkal_majalla',
                'label' => 'Sakkal Majalla — خط سكال مجلة (المعتمد في المخاطبات)',
                'word_font' => 'Sakkal Majalla',
                'css_stack' => "'Sakkal Majalla', 'Traditional Arabic', 'Amiri', 'IBMPlexArabicLocal', serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Sakkal Majalla', serif",
                'google_family' => 'Amiri:wght@400;700',
            ],
            'simplified_arabic' => [
                'key' => 'simplified_arabic',
                'label' => 'Simplified Arabic — الخط العربي المبسط',
                'word_font' => 'Simplified Arabic',
                'css_stack' => "'Simplified Arabic', 'Traditional Arabic', 'Noto Naskh Arabic', 'IBMPlexArabicLocal', serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Simplified Arabic', serif",
                'google_family' => 'Noto+Naskh+Arabic:wght@400;500;600;700',
            ],
            'noto_naskh_arabic' => [
                'key' => 'noto_naskh_arabic',
                'label' => 'Noto Naskh Arabic — خط النسخ الرسمي الحديث',
                'word_font' => 'Noto Naskh Arabic',
                'css_stack' => "'Noto Naskh Arabic', 'Amiri', 'Traditional Arabic', 'IBMPlexArabicLocal', serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Tajawal', serif",
                'google_family' => 'Noto+Naskh+Arabic:wght@400;500;600;700',
            ],
            'amiri' => [
                'key' => 'amiri',
                'label' => 'Amiri — الخط الأميري التراثي للقرارات',
                'word_font' => 'Amiri',
                'css_stack' => "'Amiri', 'Traditional Arabic', 'Noto Naskh Arabic', 'IBMPlexArabicLocal', serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Tajawal', serif",
                'google_family' => 'Amiri:wght@400;700',
            ],
            'ibm_plex_arabic' => [
                'key' => 'ibm_plex_arabic',
                'label' => 'IBM Plex Sans Arabic — خط مؤسسي عصري واضح',
                'word_font' => 'IBM Plex Sans Arabic',
                'css_stack' => "'IBM Plex Sans Arabic', 'IBMPlexArabicLocal', 'Noto Naskh Arabic', sans-serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Tajawal', sans-serif",
                'google_family' => 'IBM+Plex+Sans+Arabic:wght@400;500;600;700',
            ],
            'cairo' => [
                'key' => 'cairo',
                'label' => 'Cairo — خط القاهرة الإداري',
                'word_font' => 'Cairo',
                'css_stack' => "'Cairo', 'IBM Plex Sans Arabic', 'Noto Naskh Arabic', sans-serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', 'Tajawal', sans-serif",
                'google_family' => 'Cairo:wght@400;500;600;700',
            ],
            'tajawal' => [
                'key' => 'tajawal',
                'label' => 'Tajawal — خط تجوّل الواضح',
                'word_font' => 'Tajawal',
                'css_stack' => "'Tajawal', 'IBM Plex Sans Arabic', sans-serif",
                'dompdf_stack' => "'Tajawal', 'IBMPlexArabicLocal', 'IBM Plex Sans Arabic', sans-serif",
                'google_family' => 'Tajawal:wght@400;500;700',
            ],
            'arial' => [
                'key' => 'arial',
                'label' => 'Arial — الخط القياسي البسيط',
                'word_font' => 'Arial',
                'css_stack' => "'Arial', 'Tahoma', sans-serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'Tajawal', Arial, sans-serif",
                'google_family' => null,
            ],
            'tahoma' => [
                'key' => 'tahoma',
                'label' => 'Tahoma — خط تاهوما',
                'word_font' => 'Tahoma',
                'css_stack' => "'Tahoma', 'Arial', sans-serif",
                'dompdf_stack' => "'IBMPlexArabicLocal', 'Tajawal', Tahoma, sans-serif",
                'google_family' => null,
            ],
        ];
    }

    /**
     * استرجاع إعدادات الخط المختار حالياً لتوليد القرارات
     */
    public static function decisionFontConfig(?string $overrideKey = null): array
    {
        $fonts = self::decisionFonts();
        $key = $overrideKey ?? trim((string) static::get('decision_font_family', 'traditional_arabic'));
        $font = $fonts[$key] ?? $fonts['traditional_arabic'];
        $font['google_import_url'] = !empty($font['google_family'])
            ? asset('vendor/fonts/fonts.css')
            : '';
        return $font;
    }

    /**
     * رابط الخطوط العربية المحلي الموحد لمعاينة جميع الخطوط العربية داخل شاشة الإعدادات
     */
    public static function allDecisionGoogleFontsUrl(): string
    {
        return asset('vendor/fonts/fonts.css');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class LookupUniversity extends Model
{
    protected $table = 'lookup_universities';

    public const SYRIA_COUNTRY_ID = 1;
    public const TYPE_PUBLIC = 'حكومية';
    public const TYPE_PRIVATE = 'خاصة';

    protected $fillable = [
        'country_id',
        'name',
        'type',
        'governorate',
        'established_year',
        'website',
    ];

    protected $casts = [
        'country_id'       => 'integer',
        'established_year' => 'integer',
    ];

    /**
     * القائمة الرسمية الموحدة للجامعات السورية فقط (9 حكومية + 36 خاصة = 45 جامعة)
     * المعترف بها في وزارة التعليم العالي والبحث العلمي، وجميعها مرتبطة بـ country_id = 1 (سوريا).
     */
    public static function officialSyrianCatalog(): array
    {
        return [
            'الجامعات الحكومية' => [
                ['id' => 1, 'label' => 'جامعة دمشق', 'type' => self::TYPE_PUBLIC, 'governorate' => 'دمشق', 'established_year' => 1923, 'website' => 'damascusuniversity.edu.sy', 'aliases' => ['جامعة دمشق']],
                ['id' => 2, 'label' => 'جامعة حلب', 'type' => self::TYPE_PUBLIC, 'governorate' => 'حلب', 'established_year' => 1958, 'website' => 'alepuniv.edu.sy', 'aliases' => ['جامعة حلب']],
                ['id' => 3, 'label' => 'جامعة اللاذقية', 'type' => self::TYPE_PUBLIC, 'governorate' => 'اللاذقية', 'established_year' => 1971, 'website' => 'tishreen.edu.sy', 'aliases' => ['جامعة اللاذقية', 'جامعة تشرين']],
                ['id' => 4, 'label' => 'جامعة حمص', 'type' => self::TYPE_PUBLIC, 'governorate' => 'حمص', 'established_year' => 1979, 'website' => 'albaath-univ.edu.sy', 'aliases' => ['جامعة حمص', 'جامعة البعث']],
                ['id' => 5, 'label' => 'الجامعة الافتراضية السورية', 'type' => self::TYPE_PUBLIC, 'governorate' => 'دمشق', 'established_year' => 2002, 'website' => 'svuonline.org', 'aliases' => ['الجامعة الافتراضية السورية']],
                ['id' => 6, 'label' => 'جامعة الفرات', 'type' => self::TYPE_PUBLIC, 'governorate' => 'دير الزور', 'established_year' => 2006, 'website' => 'alfuratuniv.edu.sy', 'aliases' => ['جامعة الفرات']],
                ['id' => 7, 'label' => 'جامعة حماة', 'type' => self::TYPE_PUBLIC, 'governorate' => 'حماة', 'established_year' => 2014, 'website' => 'hama-univ.edu.sy', 'aliases' => ['جامعة حماة']],
                ['id' => 8, 'label' => 'جامعة طرطوس', 'type' => self::TYPE_PUBLIC, 'governorate' => 'طرطوس', 'established_year' => 2015, 'website' => 'tartous-univ.edu.sy', 'aliases' => ['جامعة طرطوس']],
                ['id' => 9, 'label' => 'جامعة إدلب', 'type' => self::TYPE_PUBLIC, 'governorate' => 'إدلب', 'established_year' => 2015, 'website' => 'idlib.university', 'aliases' => ['جامعة إدلب']],
            ],
            'الجامعات الخاصة' => [
                ['id' => 10, 'label' => 'الأكاديمية العربية للعلوم والتكنولوجيا والنقل البحري', 'type' => self::TYPE_PRIVATE, 'governorate' => 'اللاذقية', 'established_year' => 2001, 'website' => 'Latakia.aast.edu', 'aliases' => ['الأكاديمية العربية للعلوم والتكنولوجيا والنقل البحري']],
                ['id' => 11, 'label' => 'جامعة القلمون', 'type' => self::TYPE_PRIVATE, 'governorate' => 'ريف دمشق', 'established_year' => 2003, 'website' => 'uok.edu.sy', 'aliases' => ['جامعة القلمون', 'جامعة القلمون الخاصة']],
                ['id' => 12, 'label' => 'الجامعة العربية الدولية', 'type' => self::TYPE_PRIVATE, 'governorate' => 'درعا', 'established_year' => 2004, 'website' => 'aiu.edu.sy', 'aliases' => ['الجامعة العربية الدولية']],
                ['id' => 13, 'label' => 'الجامعة السورية الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'ريف دمشق', 'established_year' => 2005, 'website' => 'spu.edu.sy', 'aliases' => ['الجامعة السورية الخاصة']],
                ['id' => 14, 'label' => 'الجامعة الدولية الخاصة للعلوم والتكنولوجيا', 'type' => self::TYPE_PRIVATE, 'governorate' => 'درعا', 'established_year' => 2005, 'website' => 'iust.edu.sy', 'aliases' => ['الجامعة الدولية الخاصة للعلوم والتكنولوجيا']],
                ['id' => 15, 'label' => 'جامعة الوادي الدولية', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حمص', 'established_year' => 2005, 'website' => 'wiu.edu.sy', 'aliases' => ['جامعة الوادي الدولية']],
                ['id' => 16, 'label' => 'الرشيد الدولية الخاصة للعلوم والتكنولوجيا', 'type' => self::TYPE_PRIVATE, 'governorate' => 'درعا', 'established_year' => 2007, 'website' => 'ru.edu.sy', 'aliases' => ['الرشيد الدولية الخاصة للعلوم والتكنولوجيا', 'جامعة الرشيد الدولية']],
                ['id' => 17, 'label' => 'جامعة اليرموك الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'درعا', 'established_year' => 2008, 'website' => 'ypu.edu.sy', 'aliases' => ['جامعة اليرموك الخاصة']],
                ['id' => 18, 'label' => 'الجامعة الوطنية الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حماة', 'established_year' => 2006, 'website' => 'nu.edu.om', 'aliases' => ['الجامعة الوطنية الخاصة']],
                ['id' => 19, 'label' => 'جامعة قرطبة الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب', 'established_year' => 2003, 'website' => 'cpu.edu.sy', 'aliases' => ['جامعة قرطبة الخاصة']],
                ['id' => 20, 'label' => 'جامعة الاتحاد الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'الرقة', 'established_year' => 2003, 'website' => 'uu-sy.com', 'aliases' => ['جامعة الاتحاد الخاصة']],
                ['id' => 21, 'label' => 'جامعة الشهباء الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب', 'established_year' => 2005, 'website' => 'su.edu.sy', 'aliases' => ['جامعة الشهباء الخاصة']],
                ['id' => 22, 'label' => 'جامعة الجزيرة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'دير الزور', 'established_year' => 2007, 'website' => 'jude.edu.sy', 'aliases' => ['جامعة الجزيرة', 'جامعة الجزيرة الخاصة']],
                ['id' => 23, 'label' => 'الجامعة العربية الخاصة للعلوم والتكنولوجيا', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حماة', 'established_year' => 2007, 'website' => 'aust.edu.sy', 'aliases' => ['الجامعة العربية الخاصة للعلوم والتكنولوجيا']],
                ['id' => 24, 'label' => 'جامعة الأندلس للعلوم الطبية', 'type' => self::TYPE_PRIVATE, 'governorate' => 'طرطوس', 'established_year' => 2008, 'website' => 'au.edu.sy', 'aliases' => ['جامعة الأندلس للعلوم الطبية']],
                ['id' => 25, 'label' => 'جامعة الحواش الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حمص', 'established_year' => 2009, 'website' => 'hpu.sy', 'aliases' => ['جامعة الحواش الخاصة']],
                ['id' => 26, 'label' => 'جامعة إيبلا الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'إدلب', 'established_year' => 2009, 'website' => 'ebla-uni.edu.sy', 'aliases' => ['جامعة إيبلا الخاصة']],
                ['id' => 27, 'label' => 'جامعة الشام الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'ريف دمشق', 'established_year' => 2011, 'website' => 'aspu.edu.sy', 'aliases' => ['جامعة الشام الخاصة']],
                ['id' => 28, 'label' => 'جامعة بلاد الشام للعلوم الشرعية', 'type' => self::TYPE_PRIVATE, 'governorate' => 'دمشق', 'established_year' => 2011, 'website' => 'shamkuftaro.org', 'aliases' => ['جامعة بلاد الشام للعلوم الشرعية']],
                ['id' => 29, 'label' => 'جامعة قاسيون الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'درعا', 'established_year' => 2014, 'website' => 'qpu.edu.sy', 'aliases' => ['جامعة قاسيون الخاصة']],
                ['id' => 30, 'label' => 'جامعة الشمال الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'إدلب', 'established_year' => 2015, 'website' => 'spu.sy.org', 'aliases' => ['جامعة الشمال الخاصة']],
                ['id' => 31, 'label' => 'جامعة ماري الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'إدلب', 'established_year' => 2015, 'website' => 'mari-university.com', 'aliases' => ['جامعة ماري الخاصة']],
                ['id' => 32, 'label' => 'جامعة الشام', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/إعزاز', 'established_year' => 2015, 'website' => 'https://shamuniversity.com/', 'aliases' => ['جامعة الشام']],
                ['id' => 33, 'label' => 'جامعة المنارة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'اللاذقية', 'established_year' => 2016, 'website' => 'manara.edu.sy', 'aliases' => ['جامعة المنارة']],
                ['id' => 34, 'label' => 'جامعة أنطاكية السورية الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'ريف دمشق', 'established_year' => 2017, 'website' => 'asu.edu.sy', 'aliases' => ['جامعة أنطاكية السورية الخاصة']],
                ['id' => 35, 'label' => 'الجامعة الدولية للعلوم والنهضة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/إعزاز', 'established_year' => 2017, 'website' => 'https://iusr.university/', 'aliases' => ['الجامعة الدولية للعلوم والنهضة']],
                ['id' => 36, 'label' => 'جامعة آرام للعلوم', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/إعزاز', 'established_year' => 2018, 'website' => 'www.aram-sy.com', 'aliases' => ['جامعة آرام للعلوم']],
                ['id' => 37, 'label' => 'السورية للعلوم والتكنولوجيا', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/إعزاز', 'established_year' => 2018, 'website' => 'https://www.syrian-university.com/en', 'aliases' => ['السورية للعلوم والتكنولوجيا']],
                ['id' => 38, 'label' => 'جامعة باشاك شهير', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/الباب', 'established_year' => 2021, 'website' => 'Rector@bs-uni.com', 'aliases' => ['جامعة باشاك شهير']],
                ['id' => 39, 'label' => 'جامعة الزهراء', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/جرابلس', 'established_year' => 2021, 'website' => 'https://alzahraa.university/', 'aliases' => ['جامعة الزهراء']],
                ['id' => 40, 'label' => 'جامعة المعالي', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/الباب', 'established_year' => 2021, 'website' => 'https://students.almaali-univ.org/', 'aliases' => ['جامعة المعالي']],
                ['id' => 41, 'label' => 'جامعة الزيتونة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/إعزاز', 'established_year' => 2021, 'website' => 'https://ziu-university.net', 'aliases' => ['جامعة الزيتونة']],
                ['id' => 42, 'label' => 'جامعة الرواد للعلوم والثقافة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/جرابلس', 'established_year' => 2023, 'website' => 'https://alrowaduni.com/', 'aliases' => ['جامعة الرواد للعلوم والثقافة']],
                ['id' => 43, 'label' => 'جامعة الأمانوس', 'type' => self::TYPE_PRIVATE, 'governorate' => 'حلب/عفرين', 'established_year' => 2023, 'website' => 'https://amanus.com.tr', 'aliases' => ['جامعة الأمانوس']],
                ['id' => 44, 'label' => 'جامعة المعارف الخاصة', 'type' => self::TYPE_PRIVATE, 'governorate' => 'إدلب', 'established_year' => 2024, 'website' => 'mas-university.com', 'aliases' => ['جامعة المعارف الخاصة']],
                ['id' => 45, 'label' => 'الجامعة الإسلامية', 'type' => self::TYPE_PRIVATE, 'governorate' => 'إدلب', 'established_year' => 2024, 'website' => 'luis.university', 'aliases' => ['الجامعة الإسلامية']],
            ],
        ];
    }

    public function scopeSyrian(Builder $query): Builder
    {
        return $query->where('country_id', self::SYRIA_COUNTRY_ID);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('country_id', self::SYRIA_COUNTRY_ID)
            ->where('type', self::TYPE_PUBLIC);
    }

    public function scopePrivate(Builder $query): Builder
    {
        return $query->where('country_id', self::SYRIA_COUNTRY_ID)
            ->where('type', self::TYPE_PRIVATE);
    }

    public function isPublic(): bool
    {
        return $this->type === self::TYPE_PUBLIC;
    }

    public function isPrivate(): bool
    {
        return $this->type === self::TYPE_PRIVATE;
    }

    /** @var array<string, Collection<int, self>> */
    private static array $requestCache = [];

    protected static function booted(): void
    {
        static::saved(fn () => self::$requestCache = []);
        static::deleted(fn () => self::$requestCache = []);
    }

    /**
     * الجامعات الحكومية السورية التسع فقط (country_id = 1, type = 'حكومية')
     */
    public static function syrianPublic(): Collection
    {
        return self::$requestCache['public'] ??= static::public()->orderBy('id')->get();
    }

    /**
     * الجامعات الخاصة السورية (country_id = 1, type = 'خاصة')
     */
    public static function syrianPrivate(): Collection
    {
        return self::$requestCache['private'] ??= static::private()->orderBy('id')->get();
    }

    /**
     * كافة الجامعات السورية (الحكومية ثم الخاصة)
     */
    public static function syrianAll(): Collection
    {
        return self::$requestCache['all'] ??= static::syrian()
            ->orderByRaw("CASE WHEN type = 'حكومية' THEN 0 ELSE 1 END, id ASC")
            ->get();
    }

    /**
     * إرجاع الجامعات السورية الرسمية مصنّفة (حكومية 9 / خاصة 36) مباشرة من قاعدة البيانات.
     *
     * @return array<string, Collection<int, self>>
     */
    public static function officialSyrianGrouped(): array
    {
        $public = static::syrianPublic()->map(function (self $item) {
            $item->setAttribute('official_label', $item->name);
            $item->setAttribute('official_group', 'الجامعات الحكومية');
            return $item;
        });

        $private = static::syrianPrivate()->map(function (self $item) {
            $item->setAttribute('official_label', $item->name);
            $item->setAttribute('official_group', 'الجامعات الخاصة');
            return $item;
        });

        return [
            'الجامعات الحكومية' => $public,
            'الجامعات الخاصة'  => $private,
        ];
    }

    /**
     * قائمة مسطحة للجامعات السورية (الحكومية ثم الخاصة)
     */
    public static function officialSyrianFlat(): Collection
    {
        $flat = collect();
        foreach (static::officialSyrianGrouped() as $items) {
            foreach ($items as $item) {
                $flat->push($item);
            }
        }
        return $flat;
    }

    /**
     * قائمة مصنفة للجامعات الحكومية والخاصة لاستخدامها في فلاتر الأرشيف.
     *
     * @return array<string, Collection<int, self>>
     */
    public static function archiveFilterGrouped(): array
    {
        return static::officialSyrianGrouped();
    }

    /**
     * مطابقة اسم جامعة وارد من الإكسل أو الإدخال اليدوي مع السجل الرسمي المعتمد
     */
    public static function findOfficialByName(string $name): ?self
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return null;
        }

        $exact = static::syrian()->where('name', $trimmed)->first();
        if ($exact) {
            return $exact;
        }

        foreach (static::officialSyrianCatalog() as $entries) {
            foreach ($entries as $entry) {
                if ($entry['label'] === $trimmed || in_array($trimmed, $entry['aliases'], true)) {
                    $found = static::syrian()
                        ->whereIn('name', array_merge([$entry['label']], $entry['aliases']))
                        ->first();
                    if ($found) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    public function country()
    {
        return $this->belongsTo(LookupCountry::class, 'country_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'work_university_id');
    }
}

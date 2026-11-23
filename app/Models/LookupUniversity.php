<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class LookupUniversity extends Model
{
    protected $table = 'lookup_universities';
    protected $fillable = ['country_id', 'name'];

    /**
     * القائمة الرسمية للجامعات الحكومية والخاصة والمعاهد العليا السورية
     * المعترف بها في وزارة التعليم العالي والبحث العلمي (48 مؤسسة)
     */
    public static function officialSyrianCatalog(): array
    {
        return [
            'الجامعات الحكومية' => [
                ['label' => 'جامعة دمشق', 'aliases' => ['جامعة دمشق']],
                ['label' => 'جامعة حلب', 'aliases' => ['جامعة حلب']],
                ['label' => 'جامعة اللاذقية', 'aliases' => ['جامعة اللاذقية']],
                ['label' => 'جامعة حمص', 'aliases' => ['جامعة حمص']],
                ['label' => 'الجامعة الافتراضية السورية', 'aliases' => ['الجامعة الافتراضية السورية']],
                ['label' => 'جامعة الفرات', 'aliases' => ['جامعة الفرات']],
                ['label' => 'جامعة حماة', 'aliases' => ['جامعة حماة']],
                ['label' => 'جامعة طرطوس', 'aliases' => ['جامعة طرطوس']],
                ['label' => 'جامعة إدلب', 'aliases' => ['جامعة إدلب']],
            ],
            'الجامعات الخاصة' => [
                ['label' => 'الأكاديمية العربية للعلوم والتكنولوجيا والنقل البحري', 'aliases' => ['الأكاديمية العربية للعلوم والتكنولوجيا والنقل البحري']],
                ['label' => 'جامعة القلمون', 'aliases' => ['جامعة القلمون', 'جامعة القلمون الخاصة']],
                ['label' => 'الجامعة العربية الدولية', 'aliases' => ['الجامعة العربية الدولية']],
                ['label' => 'الجامعة السورية الخاصة', 'aliases' => ['الجامعة السورية الخاصة']],
                ['label' => 'الجامعة الدولية الخاصة للعلوم والتكنولوجيا', 'aliases' => ['الجامعة الدولية الخاصة للعلوم والتكنولوجيا']],
                ['label' => 'جامعة الوادي الدولية', 'aliases' => ['جامعة الوادي الدولية']],
                ['label' => 'الرشيد الدولية الخاصة للعلوم والتكنولوجيا', 'aliases' => ['الرشيد الدولية الخاصة للعلوم والتكنولوجيا', 'جامعة الرشيد الدولية']],
                ['label' => 'جامعة اليرموك الخاصة', 'aliases' => ['جامعة اليرموك الخاصة']],
                ['label' => 'الجامعة الوطنية الخاصة', 'aliases' => ['الجامعة الوطنية الخاصة']],
                ['label' => 'جامعة قرطبة الخاصة', 'aliases' => ['جامعة قرطبة الخاصة']],
                ['label' => 'جامعة الاتحاد الخاصة', 'aliases' => ['جامعة الاتحاد الخاصة']],
                ['label' => 'جامعة الشهباء الخاصة', 'aliases' => ['جامعة الشهباء الخاصة']],
                ['label' => 'جامعة الجزيرة', 'aliases' => ['جامعة الجزيرة', 'جامعة الجزيرة الخاصة']],
                ['label' => 'الجامعة العربية الخاصة للعلوم والتكنولوجيا', 'aliases' => ['الجامعة العربية الخاصة للعلوم والتكنولوجيا']],
                ['label' => 'جامعة الأندلس للعلوم الطبية', 'aliases' => ['جامعة الأندلس للعلوم الطبية']],
                ['label' => 'جامعة الحواش الخاصة', 'aliases' => ['جامعة الحواش الخاصة']],
                ['label' => 'جامعة إيبلا الخاصة', 'aliases' => ['جامعة إيبلا الخاصة']],
                ['label' => 'جامعة الشام الخاصة', 'aliases' => ['جامعة الشام الخاصة']],
                ['label' => 'جامعة بلاد الشام للعلوم الشرعية', 'aliases' => ['جامعة بلاد الشام للعلوم الشرعية']],
                ['label' => 'جامعة قاسيون الخاصة', 'aliases' => ['جامعة قاسيون الخاصة']],
                ['label' => 'جامعة الشمال الخاصة', 'aliases' => ['جامعة الشمال الخاصة']],
                ['label' => 'جامعة ماري الخاصة', 'aliases' => ['جامعة ماري الخاصة']],
                ['label' => 'جامعة الشام', 'aliases' => ['جامعة الشام']],
                ['label' => 'جامعة المنارة', 'aliases' => ['جامعة المنارة']],
                ['label' => 'جامعة أنطاكية السورية الخاصة', 'aliases' => ['جامعة أنطاكية السورية الخاصة']],
                ['label' => 'الجامعة الدولية للعلوم والنهضة', 'aliases' => ['الجامعة الدولية للعلوم والنهضة']],
                ['label' => 'جامعة آرام للعلوم', 'aliases' => ['جامعة آرام للعلوم']],
                ['label' => 'السورية للعلوم والتكنولوجيا', 'aliases' => ['السورية للعلوم والتكنولوجيا']],
                ['label' => 'جامعة باشاك شهير', 'aliases' => ['جامعة باشاك شهير']],
                ['label' => 'جامعة الزهراء', 'aliases' => ['جامعة الزهراء']],
                ['label' => 'جامعة المعالي', 'aliases' => ['جامعة المعالي']],
                ['label' => 'جامعة الزيتونة', 'aliases' => ['جامعة الزيتونة']],
                ['label' => 'جامعة الرواد للعلوم والثقافة', 'aliases' => ['جامعة الرواد للعلوم والثقافة']],
                ['label' => 'جامعة الأمانوس', 'aliases' => ['جامعة الأمانوس']],
                ['label' => 'جامعة المعارف الخاصة', 'aliases' => ['جامعة المعارف الخاصة']],
                ['label' => 'الجامعة الإسلامية', 'aliases' => ['الجامعة الإسلامية']],
            ],
            'المعاهد العليا' => [
                ['label' => 'المعهد العالي لإدارة الأعمال', 'aliases' => ['المعهد العالي لإدارة الأعمال']],
                ['label' => 'المعهد الوطني للإدارة العامة', 'aliases' => ['المعهد الوطني للإدارة العامة']],
                ['label' => 'المعهد العالي للدراسات والبحوث السكانية', 'aliases' => ['المعهد العالي للدراسات والبحوث السكانية']],
            ],
        ];
    }

    /**
     * إرجاع الجامعات والمعاهد السورية الرسمية (48 مؤسسة) مصنفة حسب النوع وبنفس الترتيب الوزاري،
     * مع استبعاد المسميات القديمة الملغاة (تشرين / البعث) دون المساس بسلامة المفاتيح الأجنبية.
     *
     * @return array<string, Collection<int, self>>
     */
    public static function officialSyrianGrouped(): array
    {
        $syriaId = (int) (LookupCountry::where('name', 'سوريا')->value('id') ?: 1);
        $existingByName = static::where('country_id', $syriaId)->get()->keyBy('name');

        $grouped = [];
        foreach (static::officialSyrianCatalog() as $groupLabel => $entries) {
            $items = collect();
            foreach ($entries as $entry) {
                $record = null;
                foreach ($entry['aliases'] as $alias) {
                    if ($existingByName->has($alias)) {
                        $record = $existingByName->get($alias);
                        break;
                    }
                }
                if (!$record) {
                    $record = static::firstOrCreate(
                        ['name' => $entry['label']],
                        ['country_id' => $syriaId]
                    );
                    $existingByName->put($record->name, $record);
                }

                $clone = clone $record;
                $clone->setAttribute('official_label', $entry['label']);
                $clone->setAttribute('official_group', $groupLabel);
                $items->push($clone);
            }
            $grouped[$groupLabel] = $items;
        }

        return $grouped;
    }

    /**
     * قائمة مسطحة للـ 48 مؤسسة رسمية بنفس الترتيب الوزاري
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
     * قائمة مصنفة للجامعات الحكومية والخاصة والمعاهد (+ أي جامعات سورية مضافة من الإعدادات) لاستخدامها في فلاتر الأرشيف.
     *
     * @return array<string, Collection<int, self>>
     */
    public static function archiveFilterGrouped(): array
    {
        $grouped = static::officialSyrianGrouped();
        $includedIds = collect($grouped)->flatten(1)->pluck('id')->all();
        $excludedAliases = ['جامعة تشرين', 'جامعة البعث'];

        $syriaId = (int) (LookupCountry::where('name', 'سوريا')->value('id') ?: 1);
        $accountUniIds = User::whereNotNull('university_id')->pluck('university_id')->all();

        $customSyrian = static::query()
            ->whereNotIn('id', $includedIds)
            ->whereNotIn('name', $excludedAliases)
            ->where(function ($q) use ($syriaId, $accountUniIds) {
                $q->where('country_id', $syriaId);
                if (!empty($accountUniIds)) {
                    $q->orWhereIn('id', $accountUniIds);
                }
            })
            ->orderBy('name')
            ->get();

        foreach ($customSyrian as $item) {
            $clone = clone $item;
            $clone->setAttribute('official_label', $item->name);
            $clone->setAttribute('official_group', 'الجامعات الخاصة');
            $grouped['الجامعات الخاصة']->push($clone);
        }

        return $grouped;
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

        $syriaId = (int) (LookupCountry::where('name', 'سوريا')->value('id') ?: 1);
        $exact = static::where('country_id', $syriaId)->where('name', $trimmed)->first();
        if ($exact) {
            return $exact;
        }

        foreach (static::officialSyrianCatalog() as $entries) {
            foreach ($entries as $entry) {
                if ($entry['label'] === $trimmed || in_array($trimmed, $entry['aliases'], true)) {
                    $found = static::where('country_id', $syriaId)
                        ->whereIn('name', $entry['aliases'])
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

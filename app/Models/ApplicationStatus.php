<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ApplicationStatus extends Model
{
    public const CACHE_KEY = 'mohe_lookup_application_statuses_v1';

    protected $table = 'application_statuses';
    protected $fillable = ['name'];

    /** @var array<int, string>|null */
    private static ?array $memoryMap = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    /**
     * @return array<int, string>
     */
    public static function allMap(): array
    {
        if (self::$memoryMap !== null) {
            return self::$memoryMap;
        }

        try {
            $map = Cache::remember(self::CACHE_KEY, 3600, function () {
                return static::query()
                    ->pluck('name', 'id')
                    ->mapWithKeys(fn ($name, $id) => [(int) $id => (string) $name])
                    ->all();
            });
        } catch (\Throwable $e) {
            $map = static::query()
                ->pluck('name', 'id')
                ->mapWithKeys(fn ($name, $id) => [(int) $id => (string) $name])
                ->all();
        }

        return self::$memoryMap = $map;
    }

    public static function nameById(int $id): ?string
    {
        $map = static::allMap();
        return $map[$id] ?? null;
    }

    public static function idByName(string $name): ?int
    {
        $map = static::allMap();
        $found = array_search($name, $map, true);
        if ($found !== false) {
            return (int) $found;
        }

        // مطابقة غير حساسة لحالة الأحرف (توافقاً مع SQLite/MySQL LIKE/Collation)
        $lower = mb_strtolower($name);
        foreach ($map as $id => $label) {
            if (mb_strtolower($label) === $lower) {
                return (int) $id;
            }
        }

        return null;
    }

    /**
     * مطابقة نمط SQL LIKE في الذاكرة دون استعلام قاعدة البيانات.
     *
     * @return array<int, int>
     */
    public static function idsMatchingLike(string $pattern): array
    {
        $escaped = preg_quote($pattern, '/');
        $regex = '/^' . str_replace(['%', '_'], ['.*', '.'], $escaped) . '$/iu';

        $ids = [];
        foreach (static::allMap() as $id => $label) {
            if (preg_match($regex, $label) === 1) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    public static function flushCache(): void
    {
        self::$memoryMap = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // تجاهل عند غياب الكاش
        }
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'status_id');
    }
}

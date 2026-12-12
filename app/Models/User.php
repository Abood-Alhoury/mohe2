<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'university_id',
        'name',
        'email',
        'password',
        'is_active',
        'card_status',
        'delegate_name',
        'delegate_phone',
        'contact_email',
        'landline_phone',
        'university_address',
        'must_change_password',
        'profile_completed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active'            => 'boolean',
        'must_change_password' => 'boolean',
        'profile_completed_at' => 'datetime',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function university()
    {
        return $this->belongsTo(LookupUniversity::class, 'university_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return (int) $this->role_id === 1 || $this->role?->name === 'admin';
    }

    public function isScientificProductionOfficer(): bool
    {
        return $this->role?->name === 'scientific_production';
    }

    public function isCouncilStaff(): bool
    {
        return $this->isAdmin() || $this->isScientificProductionOfficer();
    }

    public function isUniversity(): bool
    {
        if ($this->isCouncilStaff()) {
            return false;
        }
        return (int) $this->role_id === 2 || $this->role?->name === 'university';
    }

    public function roleLabel(): string
    {
        if ($this->isAdmin()) {
            return 'مدير النظام (صلاحيات كاملة)';
        }
        if ($this->isScientificProductionOfficer()) {
            return 'موظف الإنتاج العلمي';
        }
        if ($this->isUniversity()) {
            return 'حساب جامعة';
        }
        return 'مستخدم';
    }

    /**
     * هل يتطلب حساب الجامعة إتمام شاشة الإعداد الإلزامي (تغيير كلمة المرور المؤقتة أو إكمال ملف المندوب)؟
     */
    public function needsOnboarding(): bool
    {
        if (!$this->isUniversity()) {
            return false;
        }

        return (bool) $this->must_change_password || $this->profile_completed_at === null;
    }

    /**
     * هل ملف الجامعة والمندوب مكتمل ومفعّل؟
     */
    public function isProfileCompleted(): bool
    {
        return $this->profile_completed_at !== null && !$this->must_change_password;
    }

    /**
     * تحويل رقم الموبايل السوري (مثل 0944123456) إلى رابط واتساب مباشر https://wa.me/963944123456
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        return self::formatSyrianWhatsappUrl($this->delegate_phone);
    }

    public static function formatSyrianWhatsappUrl(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return null;
        }

        // تحويل الأرقام المشرقية إلى لاتينية وتنظيف الرموز
        $latin = str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $raw
        );
        $digits = preg_replace('/\D+/', '', $latin);
        if (!$digits) {
            return null;
        }

        if (str_starts_with($digits, '00963')) {
            $digits = '963' . substr($digits, 5);
        } elseif (str_starts_with($digits, '9630')) {
            $digits = '963' . substr($digits, 4);
        } elseif (str_starts_with($digits, '09') && strlen($digits) === 10) {
            $digits = '963' . substr($digits, 1);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 9) {
            $digits = '963' . $digits;
        }

        return 'https://wa.me/' . $digits;
    }

    /**
     * توليد كلمة مرور مؤقتة واضحة وسهلة القراءة للنسخ (مثل Mohe@4829)
     */
    public static function generateTemporaryPassword(): string
    {
        $symbols = ['@', '#', '$', '!'];
        $symbol = $symbols[random_int(0, count($symbols) - 1)];
        $digits = (string) random_int(1000, 9999);
        return 'Mohe' . $symbol . $digits;
    }

    /**
     * البحث عن حساب الجامعة والمندوب المرتبط بمعاملة معينة لعرض بطاقة التواصل في لوحة الأدمن.
     */
    public static function findUniversityDelegateAccount(?int $universityId, ?int $applicationUserId = null): ?self
    {
        if ($applicationUserId) {
            $submitter = static::with(['role', 'university'])->find($applicationUserId);
            if ($submitter && $submitter->isUniversity()) {
                return $submitter;
            }
        }

        if ($universityId) {
            return static::with(['role', 'university'])
                ->where('university_id', $universityId)
                ->where(function ($q) {
                    $q->where('role_id', 2)
                      ->orWhereHas('role', fn($rq) => $rq->where('name', 'university'));
                })
                ->orderByDesc('is_active')
                ->orderByRaw('CASE WHEN profile_completed_at IS NOT NULL THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->first();
        }

        return null;
    }
}

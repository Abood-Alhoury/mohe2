<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookupAttachmentType extends Model
{
    protected $table = 'lookup_attachment_types';
    protected $fillable = ['name'];

    // الترتيب المعياري الموحد لكافة أنواع المرفقات في النظام (1 .. 28)
    public const ID_OR_PASSPORT                   = 1;
    public const HIGH_SCHOOL_CERT                 = 2;
    public const HIGH_SCHOOL_EQUIVALENCE          = 3;
    public const BACHELOR_CERT                    = 4;
    public const MASTER_CERT                      = 5;
    public const MASTER_EQUIVALENCE               = 6;
    public const MASTER_COUNCIL_DECISIONS         = 7;
    public const MASTER_THESIS_SUMMARY            = 8;
    public const PHD_CERT                         = 9;
    public const PHD_COUNCIL_DECISIONS            = 10;
    public const PHD_THESIS_SUMMARY               = 11;
    public const PHD_FULL_THESIS                  = 12;
    public const PHD_TRANSCRIPT                   = 13;
    public const MASTER_FEE_RECEIPT               = 14;
    public const PHD_FEE_RECEIPT                  = 15;
    public const FACULTY_PERMISSION_FEE_RECEIPT   = 16;
    public const CANDIDATE_CV                     = 17;
    public const UNIVERSITY_REQUEST               = 18;
    public const GOV_UNIVERSITY_SERVICE_STATEMENT = 19;
    public const PASSPORT_WITH_STAMPS             = 20;
    public const IMMIGRATION_MOVEMENT             = 21;
    public const ICDL_CERT                        = 22;
    public const ENGLISH_CERT                     = 23;
    public const NATIONAL_LIBRARY_RECEIPT         = 24;
    public const TEACHING_CONTRACTS               = 25;
    public const SALARY_SLIPS                     = 26;
    public const TEACHING_EXPERIENCE_CERT         = 27;
    public const OTHER_ATTACHMENTS                = 28;

    public const CANONICAL_TYPES = [
        self::ID_OR_PASSPORT                   => 'صورة عن الهوية الشخصية أو جواز السفر',
        self::HIGH_SCHOOL_CERT                 => 'نسخة مصدقة عن الشهادة الثانوية',
        self::HIGH_SCHOOL_EQUIVALENCE          => 'صورة عن قرار معادلة الشهادة الثانوية',
        self::BACHELOR_CERT                    => 'مصدقة الإجازة الجامعية الأولى',
        self::MASTER_CERT                      => 'نسخة مصدقة عن شهادة الماجستير',
        self::MASTER_EQUIVALENCE               => 'صورة عن قرار معادلة شهادة الماجستير',
        self::MASTER_COUNCIL_DECISIONS         => 'صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الماجستير',
        self::MASTER_THESIS_SUMMARY            => 'ملخص رسالة الماجستير باللغة العربية إلكترونياً',
        self::PHD_CERT                         => 'صورة عن شهادة الدكتوراه',
        self::PHD_COUNCIL_DECISIONS            => 'صور عن قرارات مجلس الجامعة في التسجيل والمناقشة والمنح لدرجة الدكتوراه',
        self::PHD_THESIS_SUMMARY               => 'ملخص أطروحة الدكتوراه',
        self::PHD_FULL_THESIS                  => 'أطروحة الدكتوراه كاملة',
        self::PHD_TRANSCRIPT                   => 'كشف علامات الدكتوراه',
        self::MASTER_FEE_RECEIPT               => 'إيصال تسديد رسم تعادل الماجستير (10,000 ل.س جديدة)',
        self::PHD_FEE_RECEIPT                  => 'إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة)',
        self::FACULTY_PERMISSION_FEE_RECEIPT   => 'إيصال تسديد رسم السماح بالتدريس (20,000 ل.س جديدة)',
        self::CANDIDATE_CV                     => 'السيرة الذاتية للمرشح',
        self::UNIVERSITY_REQUEST               => 'طلب الجامعة للتعادل (كتاب طلب التقويم الصادر عن الجامعة)',
        self::GOV_UNIVERSITY_SERVICE_STATEMENT => 'بيان وضع أو بطاقة ذاتية من الجامعة الحكومية',
        self::PASSPORT_WITH_STAMPS             => 'جواز السفر مع صفحات الأختام',
        self::IMMIGRATION_MOVEMENT             => 'بيان حركة من الهجرة والجوازات',
        self::ICDL_CERT                        => 'شهادة ICDL',
        self::ENGLISH_CERT                     => 'شهادة اللغة الإنكليزية',
        self::NATIONAL_LIBRARY_RECEIPT         => 'إيصال المكتبة الوطنية لاستلام الرسالة',
        self::TEACHING_CONTRACTS               => 'صور العقود التدريسية المصدقة لمدة لا تقل عن سنتين',
        self::SALARY_SLIPS                     => 'كشوفات الرواتب أو التحويلات البنكية المصدقة',
        self::TEACHING_EXPERIENCE_CERT         => 'وثائق وشهادات الخبرة التدريسية',
        self::OTHER_ATTACHMENTS                => 'مرفقات أخرى',
    ];

    public static function canonicalName(int $id): string
    {
        return self::CANONICAL_TYPES[$id] ?? 'وثيقة رسمية';
    }
}

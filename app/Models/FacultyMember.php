<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacultyMember extends Model
{
    protected $table = 'faculty_members';

    protected $fillable = [
        'university_id',
        'university_name',
        'full_name',
        'gender',
        'faculty',
        'department',
        'specialization',
        'exact_specialization',
        'academic_rank',
        'current_status',
        'is_active_for_evaluation',
        'phone_raw',
        'whatsapp_phone',
        'national_id',
        'sham_cash_account',
        'notes',
        'normalized_search_text',
    ];

    protected $casts = [
        'is_active_for_evaluation' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $member) {
            $member->normalized_search_text = self::normalizeArabicText(implode(' ', array_filter([
                $member->university_name,
                $member->full_name,
                $member->faculty,
                $member->department,
                $member->specialization,
                $member->exact_specialization,
                $member->academic_rank,
                $member->current_status,
                $member->phone_raw,
                $member->national_id,
                $member->sham_cash_account,
            ])));
        });
    }

    /**
     * تطبيع النص العربي للفهرسة والبحث السريع (أ إ آ -> ا، ة -> ه، ى -> ي، وحذف التشكيل والتطويل)
     */
    public static function normalizeArabicText(?string $text): string
    {
        $s = mb_strtolower(trim((string) $text), 'UTF-8');
        if ($s === '') {
            return '';
        }
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s);
        $s = str_replace(['أ', 'إ', 'آ', 'ٱ', 'ة', 'ى', 'ؤ', 'ئ'], ['ا', 'ا', 'ا', 'ا', 'ه', 'ي', 'و', 'ي'], $s);
        $s = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s]+/u', ' ', $s);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    // أسماء مستعارة متوافقة مع بنية حقول الإكسل (faculty_name / department_name / general_specialization / phone)
    public function getFacultyNameAttribute(): ?string { return $this->faculty; }
    public function getDepartmentNameAttribute(): ?string { return $this->department; }
    public function getGeneralSpecializationAttribute(): ?string { return $this->specialization; }
    public function getPhoneAttribute(): ?string { return $this->phone_raw; }

    public function university()
    {
        return $this->belongsTo(LookupUniversity::class, 'university_id');
    }

    public function evaluations()
    {
        return $this->hasMany(ScientificProductionEvaluator::class, 'faculty_member_id');
    }

    public function committeeMemberships()
    {
        return $this->hasMany(ApplicationCommitteeMember::class, 'faculty_member_id');
    }

    /**
     * اللقب الرسمي المعتمد في المخاطبات والقرارات الوزارية حسب الجنس
     */
    public function getTitlePrefixAttribute(): string
    {
        return ($this->gender === 'أنثى') ? 'السيدة الدكتورة' : 'السيد الدكتور';
    }

    /**
     * إزالة الألقاب العلمية المسبقة من الاسم للوصول إلى الاسم الثلاثي الصافي
     */
    public static function stripHonorificPrefix(?string $name): string
    {
        return trim((string) preg_replace('/^(السيدة الدكتورة|السيد الدكتور|الدكتورة|الدكتور|أ\.د\.|د\.)\s+/u', '', trim((string) $name)));
    }

    /**
     * تحديد الجنس الفعلي للعضو (ذكر / أنثى) بالاعتماد على الحقل الصريح أو اللقب أو الاسم الأول
     */
    public static function resolveGender(?string $explicitGender = null, ?string $nameOrSnapshot = null): string
    {
        $raw = trim((string) $nameOrSnapshot);
        if ($raw !== '' && (str_contains($raw, 'السيدة') || str_contains($raw, 'الدكتورة'))) {
            return 'أنثى';
        }
        if ($explicitGender === 'أنثى' || $explicitGender === 'ذكر') {
            return $explicitGender;
        }
        $clean = self::stripHonorificPrefix($raw);
        return $clean !== '' ? self::guessGenderFromName($clean) : 'ذكر';
    }

    /**
     * تنسيق الاسم المسبوق باللقب الرسمي حسب التذكير والتأنيث دون تكرار اللقب
     */
    public static function formatTitledName(?string $explicitGender, ?string $nameOrSnapshot): string
    {
        $gender = self::resolveGender($explicitGender, $nameOrSnapshot);
        $clean = self::stripHonorificPrefix($nameOrSnapshot);
        $prefix = ($gender === 'أنثى') ? 'السيدة الدكتورة' : 'السيد الدكتور';
        return trim($prefix . ' ' . $clean);
    }

    /**
     * الاسم الكامل مسبوقاً باللقب الرسمي (مثلاً: السيد الدكتور حامد محمود المرعي)
     */
    public function getNameWithTitleAttribute(): string
    {
        $cleanName = self::stripHonorificPrefix($this->full_name);
        return $this->title_prefix . ' ' . $cleanName;
    }

    /**
     * صياغة الكلية والجامعة وفق قالب القرار الرسمي (مثلاً: كلية الشريعة – جامعة دمشق)
     */
    public function getFormattedCollegeAttribute(): string
    {
        $fac = trim((string) $this->faculty);
        $uni = trim((string) $this->university_name);

        if ($fac !== '' && !preg_match('/^(كلية|المعهد|معهد|قسم)\s+/u', $fac)) {
            $fac = 'كلية ' . $fac;
        }

        if ($fac !== '' && $uni !== '') {
            if (str_contains($fac, $uni)) {
                return $fac;
            }
            return $fac . ' – ' . $uni;
        }

        return $fac ?: $uni ?: '---';
    }

    /**
     * استخراج رقم الموبايل وتهيئته بصيغة واتساب الدولية السورية (9639xxxxxxxx)
     */
    public static function normalizePhoneForWhatsapp(?string $raw): ?string
    {
        if (!$raw) {
            return null;
        }

        $parts = preg_split('/[\/|,،\-]+/', $raw);
        foreach ($parts as $part) {
            $digits = preg_replace('/\D+/', '', $part);
            if ($digits === '') {
                continue;
            }

            if (preg_match('/^00963(9\d{8})$/', $digits, $m)) {
                return '963' . $m[1];
            }
            if (preg_match('/^963(9\d{8})$/', $digits, $m)) {
                return '963' . $m[1];
            }
            if (preg_match('/^0(9\d{8})$/', $digits, $m)) {
                return '963' . $m[1];
            }
            if (preg_match('/^(9\d{8})$/', $digits, $m)) {
                return '963' . $m[1];
            }
        }

        // احتياط: رقم دولي عام إن كان ≥ 10 أرقام
        foreach ($parts as $part) {
            $digits = preg_replace('/\D+/', '', $part);
            if (strlen($digits) >= 10) {
                return ltrim($digits, '0');
            }
        }

        return null;
    }

    /**
     * استنتاج قابلية التقييم الفورية من نص «الوضع الحالي» (مع بقاء التعيين يدوياً متاحاً دائماً)
     */
    public static function determineIsActiveFromStatus(?string $status): bool
    {
        $s = trim((string) $status);
        if ($s === '') {
            return true;
        }
        if (str_contains($s, 'تمديد') || str_contains($s, 'إبقاء') || str_contains($s, 'ابقاء')) {
            return true;
        }
        $inactiveKeywords = ['إعارة', 'اعارة', 'إجازة بلا أجر', 'اجازة بلا اجر', 'بلا أجر', 'كف يد', 'إيقاف', 'ايقاف', 'ندب كلي', 'متقاعد', 'تقاعد'];
        foreach ($inactiveKeywords as $kw) {
            if (mb_stripos($s, $kw) !== false) {
                return false;
            }
        }
        return true;
    }

    /**
     * تقدير الجنس من الاسم الأول عند الاستيراد من ملفات إكسل التي لا تحوي عمود جنس
     */
    public static function guessGenderFromName(string $fullName): string
    {
        $first = preg_split('/\s+/u', trim($fullName))[0] ?? '';
        $firstNorm = str_replace(['أ', 'إ', 'آ', 'ٱ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ا', 'ه', 'ي'], $first);

        $femaleFirstNames = [
            'ابتسام', 'احلام', 'اسراء', 'اسماء', 'اسمهان', 'اسيل', 'افتخار', 'الفت', 'اماني', 'امنه',
            'انتصار', 'ايفا', 'ايمان', 'ايناس', 'باسمه', 'بثينه', 'بدور', 'براءه', 'بشري', 'بيان',
            'تراث', 'تغريد', 'تماره', 'تهاني', 'تيماء', 'ثريا', 'ثناء', 'جمانا', 'جمانه', 'جميله',
            'جيهان', 'حسناء', 'حلا', 'حنان', 'حوريه', 'حياه', 'خاتون', 'ختام', 'خديجه', 'خلود',
            'خنسا', 'خنساء', 'خوله', 'دارين', 'داليا', 'دانه', 'دعاء', 'دعد', 'دلال', 'دنيا',
            'ديما', 'ديمه', 'ديموتيلا', 'رؤي', 'رازان', 'راما', 'راميا', 'راميه', 'رانيا', 'رانيه',
            'ربا', 'رباب', 'رجاء', 'رحاب', 'رحمه', 'رزان', 'رشا', 'رضوي', 'رغد', 'رفاه', 'رفيف',
            'رقيه', 'رنا', 'رناد', 'رنوه', 'رنيم', 'رهام', 'رهف', 'روان', 'روزبه', 'روعه', 'رولا',
            'رولانا', 'رويده', 'ريا', 'ريتا', 'ريم', 'ريما', 'زكيه', 'زهره', 'زهريه', 'زين', 'زينب',
            'زينه', 'سارا', 'ساره', 'سالي', 'ساميه', 'سحر', 'سعاد', 'سلاف', 'سلافه', 'سلام', 'سلمي',
            'سلوي', 'سماح', 'سمر', 'سميره', 'سميه', 'سنا', 'سناء', 'سهام', 'سهي', 'سهير', 'سوزان',
            'سوزي', 'سونيا', 'سيرين', 'شام', 'شذا', 'شذي', 'شعله', 'شكريه', 'شهد', 'شهناز', 'شيرين',
            'شيماء', 'شيناز', 'صبا', 'صفاء', 'ضحي', 'ضلال', 'طله', 'ظلال', 'عائده', 'عائشه', 'عبله',
            'عبير', 'عتاب', 'عروبه', 'عزه', 'عصماء', 'عفاف', 'علا', 'عليا', 'علياء', 'عندليب', 'عهد',
            'غاده', 'غاليه', 'غانيا', 'غدير', 'غزل', 'غصون', 'غني', 'غيداء', 'غيثاء', 'فاتن', 'فاديا',
            'فاطمه', 'فائزه', 'فجر', 'فدا', 'فداء', 'فرزنده', 'فرح', 'فريال', 'فلوره', 'فوزيه', 'فيحاء',
            'فيروز', 'فينا', 'قمر', 'كاتيا', 'كارولين', 'كاميليا', 'كريمه', 'كوثر', 'لارا', 'لانا',
            'لبانه', 'لبني', 'لجين', 'لحاظ', 'لما', 'لمي', 'لمياء', 'لميس', 'لوليا', 'ليال', 'ليلي',
            'لينا', 'ليندا', 'مائسه', 'ماجده', 'مادلين', 'ماري', 'ماريا', 'ماريلين', 'مارلين', 'مارينا',
            'ماسه', 'مايا', 'مايزه', 'مرح', 'مرام', 'مرفت', 'مروه', 'مريم', 'ملاك', 'منار', 'منال',
            'منتهي', 'مني', 'منيره', 'مها', 'مؤمنه', 'مي', 'مياده', 'ميري', 'ميس', 'ميساء', 'ميسم',
            'ميسون', 'ميليا', 'ناديا', 'ناديه', 'نادين', 'ناريمان', 'نازك', 'ناهد', 'نايفه', 'نبيله',
            'نجاح', 'نجلا', 'نجلاء', 'نجوي', 'نداء', 'ندوه', 'ندي', 'نرمين', 'نسرين', 'نعمه', 'نغم',
            'نها', 'نهال', 'نهايه', 'نهله', 'نهي', 'نوار', 'نوال', 'نور', 'نورا', 'نورما', 'نوره',
            'نوفا', 'نيفين', 'هاجر', 'هاديه', 'هاله', 'هبه', 'هدي', 'هدير', 'هديل', 'هزار', 'هلا',
            'هنا', 'هناء', 'هند', 'هوازن', 'هويدا', 'هيام', 'هيفاء', 'وداد', 'وديان', 'ورده', 'ورود',
            'وصال', 'وعد', 'وفاء', 'ولاء', 'وئام', 'يارا', 'ياسمين', 'يسر', 'يسري', 'يمام', 'يمن',
        ];

        $maleExceptionsEndingTaa = ['حمزه', 'اسامه', 'معاويه', 'طلحه', 'قتيبه', 'عباده', 'عكرمه', 'عقبه', 'حذيفه', 'سلمه', 'طرفه', 'ربيعه', 'عنتره', 'عروه'];

        if (in_array($firstNorm, $maleExceptionsEndingTaa, true)) {
            return 'ذكر';
        }
        if (in_array($firstNorm, $femaleFirstNames, true)) {
            return 'أنثى';
        }
        if (str_ends_with($first, 'ة')) {
            return 'أنثى';
        }

        return 'ذكر';
    }
}

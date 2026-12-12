<?php

namespace App\Services;

use App\Models\Application;
use App\Models\FacultyMember;
use App\Models\ScientificProductionEvaluator;
use Illuminate\Support\Collection;
use Smalot\PdfParser\Parser;

class LocalCommitteeMatcherService
{
    /**
     * كلمات ربط وكلمات إدارية شائعة تُستثنى عند استخراج الكلمات المفتاحية
     */
    private const STOPWORDS = [
        'في', 'من', 'علي', 'الي', 'عن', 'مع', 'بين', 'لدي', 'تحت', 'فوق', 'حول', 'خلال', 'عبر',
        'بعد', 'قبل', 'منذ', 'حتي', 'لدى', 'هذا', 'هذه', 'ذلك', 'تلك', 'التي', 'الذي', 'الذين',
        'اللواتي', 'وهي', 'وهو', 'وهم', 'كما', 'لكن', 'او', 'ام', 'ثم', 'اذا', 'ان', 'كان', 'كانت',
        'يكون', 'تكون', 'غير', 'كل', 'بعض', 'اهم', 'اثر', 'تاثير', 'دراسه', 'تقييم', 'تحليل', 'بحث',
        'رساله', 'اطروحه', 'دكتوراه', 'ماجستير', 'ملخص', 'عنوان', 'كليه', 'قسم', 'جامعه', 'الجامعه',
        'معادله', 'شهاده', 'المرشح', 'مرشح', 'وثيقه', 'مرفقه', 'طلب', 'رقم', 'تاريخ', 'سوريا',
        'السوريه', 'العربيه', 'الجمهوريه', 'الاختصاص', 'التخصص', 'الدقيق', 'العام', 'تطوير', 'مقارنه',
        'معاصره', 'الحديث', 'الحديثه', 'الخاصه', 'الحكوميه', 'العلمي', 'العلميه', 'الانتاج',
    ];

    /**
     * استخراج نص ملخص أطروحة الدكتوراه (PDF) محلياً عبر smalot/pdfparser + بناء ملف التطابق لكل أستاذ
     */
    public function analyzeForApplication(Application $application, Collection $eligibleMembers): array
    {
        $phdEd = $application->educations->first(function ($e) {
            return (int) $e->education_level_id === 3 || str_contains(optional($e->level)->name ?? '', 'دكتوراه');
        });

        $pdfInfo = $this->extractThesisPdfText($application);
        $pdfText = $pdfInfo['text'];

        // تجميع النص المرجعي للمرشح: عنوان الأطروحة + ملخص PDF + الاختصاص الدقيق + الاختصاص العام + الكلية والقسم
        $thesisTitle = (string) ($phdEd?->thesis_title ?? '');
        $exactSpec = (string) ($phdEd?->exact_specialization ?? '');
        $genSpec = (string) ($phdEd?->general_specialization ?? '');
        $deptFac = trim(((string) ($phdEd?->department ?? '')) . ' ' . ((string) ($phdEd?->faculty ?? '')) . ' ' . ((string) ($application->work_faculty ?? '')) . ' ' . ((string) ($application->work_department ?? '')));

        $exactNorm = FacultyMember::normalizeArabicText($exactSpec);
        $genNorm = FacultyMember::normalizeArabicText($genSpec);
        $titleTokens = $this->extractKeywords($thesisTitle);
        $specTokens = $this->extractKeywords($exactSpec . ' ' . $genSpec . ' ' . $deptFac);
        $pdfTokens = $this->extractKeywords($pdfText, 40);

        $allKeywords = array_values(array_unique(array_merge($specTokens, $titleTokens, $pdfTokens)));

        // حساب عدد اللجان الحالية المكلف بها كل أستاذ (اللجان النشطة قيد التقييم)
        $activeLoadMap = ScientificProductionEvaluator::query()
            ->selectRaw('faculty_member_id, COUNT(*) as cnt')
            ->where('is_active_slot', true)
            ->where('status', 'pending')
            ->groupBy('faculty_member_id')
            ->pluck('cnt', 'faculty_member_id')
            ->all();

        $totalEvaluatedMap = ScientificProductionEvaluator::query()
            ->selectRaw('faculty_member_id, COUNT(*) as cnt')
            ->whereIn('status', ['positive', 'negative'])
            ->groupBy('faculty_member_id')
            ->pluck('cnt', 'faculty_member_id')
            ->all();

        $scored = [];
        $maxRawScore = 1;

        foreach ($eligibleMembers as $member) {
            $mExact = FacultyMember::normalizeArabicText((string) $member->exact_specialization);
            $mGen = FacultyMember::normalizeArabicText((string) $member->specialization);
            $mDept = FacultyMember::normalizeArabicText((string) $member->department);
            $mFac = FacultyMember::normalizeArabicText((string) $member->faculty);
            $mHaystack = trim("{$mExact} {$mGen} {$mDept} {$mFac}");
            $mTokens = $this->extractKeywords($mHaystack);

            $score = 0;
            $matchedTerms = [];

            // 1. تطابق الاختصاص الدقيق
            if ($exactNorm !== '' && $mExact !== '') {
                if ($mExact === $exactNorm || str_contains($mExact, $exactNorm) || str_contains($exactNorm, $mExact)) {
                    $score += 120;
                    $matchedTerms[] = $member->exact_specialization;
                }
            }
            if ($exactNorm !== '' && $mGen !== '' && ($mGen === $exactNorm || str_contains($mGen, $exactNorm))) {
                $score += 85;
                $matchedTerms[] = $member->specialization;
            }

            // 2. تطابق الاختصاص العام
            if ($genNorm !== '' && $mGen !== '') {
                if ($mGen === $genNorm || str_contains($mGen, $genNorm) || str_contains($genNorm, $mGen)) {
                    $score += 70;
                    $matchedTerms[] = $member->specialization;
                }
            }
            if ($genNorm !== '' && $mExact !== '' && str_contains($mExact, $genNorm)) {
                $score += 55;
            }

            // 3. تقاطع الكلمات المفتاحية (الاختصاص + عنوان الأطروحة + نص ملخص الـ PDF)
            $specOverlap = array_intersect($specTokens, $mTokens);
            $titleOverlap = array_intersect($titleTokens, $mTokens);
            $pdfOverlap = array_intersect($pdfTokens, $mTokens);

            $score += count($specOverlap) * 24;
            $score += count($titleOverlap) * 20;
            $score += count($pdfOverlap) * 14;

            foreach (array_unique(array_merge($specOverlap, $titleOverlap, $pdfOverlap)) as $tok) {
                $matchedTerms[] = $tok;
            }

            // 4. أفضلية خفيفة للرتبة العلمية الأعلى (أستاذ / أستاذ مساعد) عند التساوي
            $rankBonus = match (trim((string) $member->academic_rank)) {
                'أستاذ', 'أستاذ دكتور' => 8,
                'أستاذ مساعد' => 5,
                default => 2,
            };

            $activeLoad = (int) ($activeLoadMap[$member->id] ?? 0);
            $totalEvaluated = (int) ($totalEvaluatedMap[$member->id] ?? 0);

            if ($score > $maxRawScore) {
                $maxRawScore = $score;
            }

            $scored[$member->id] = [
                'raw_score' => $score,
                'sort_score' => ($member->is_active_for_evaluation ? 10000 : 0) + $score + $rankBonus - ($activeLoad * 4),
                'matched_terms' => array_values(array_slice(array_unique(array_filter($matchedTerms)), 0, 5)),
                'active_assignments' => $activeLoad,
                'total_evaluated' => $totalEvaluated,
            ];
        }

        // حساب نسبة مئوية مقروءة للتطابق المحلي (0 - 99%)
        foreach ($scored as $id => &$entry) {
            $entry['match_percent'] = $entry['raw_score'] > 0
                ? min(99, max(12, (int) round(($entry['raw_score'] / max($maxRawScore, 120)) * 98)))
                : 0;
        }
        unset($entry);

        return [
            'scores' => $scored,
            'keywords' => array_slice($allKeywords, 0, 20),
            'pdf_source_name' => $pdfInfo['source_name'],
            'pdf_text_snippet' => mb_substr($pdfText, 0, 2200, 'UTF-8'),
            'pdf_extracted_chars' => mb_strlen($pdfText, 'UTF-8'),
        ];
    }

    /**
     * تحديد أفضل ملف مرفق معتمد لقراءة الذكاء الاصطناعي (وفق إعدادات معاملة الدكتوراه في إعدادات الموقع)
     */
    public function resolveThesisSummaryFile(Application $application, bool $pdfOnly = false): ?array
    {
        $files = $this->resolveAiSourceFiles($application, $pdfOnly);
        return $files[0] ?? null;
    }

    /**
     * إرجاع كافة المرفقات المحددة كـ «يعتمد عليه الذكاء الاصطناعي» في إعدادات معاملة الدكتوراه.
     */
    public function resolveAiSourceFiles(Application $application, bool $pdfOnly = false): array
    {
        $aiCfg = TransactionFormConfigService::getAiSourceConfigForApplication($application);
        if (!$aiCfg['any_enabled']) {
            return [];
        }

        $ordered = $this->getOrderedThesisAttachments($application);
        $allowedMimes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];
        $maxBytes = (int) ($aiCfg['max_bytes'] ?? (15 * 1024 * 1024));
        $resolved = [];

        foreach ($ordered as $att) {
            $rel = trim((string) $att->file_path);
            if ($rel === '') {
                continue;
            }
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            if ($pdfOnly && $ext !== 'pdf') {
                continue;
            }
            if (!isset($allowedMimes[$ext])) {
                continue;
            }

            $abs = storage_path('app/public/' . $rel);
            if (!file_exists($abs)) {
                $abs = storage_path('app/' . $rel);
            }
            if (!file_exists($abs) || !is_readable($abs)) {
                continue;
            }
            $size = @filesize($abs);
            if ($size === false || $size <= 0 || $size > $maxBytes) {
                continue;
            }

            $resolved[] = [
                'attachment_id' => $att->id,
                'abs_path' => $abs,
                'mime_type' => $allowedMimes[$ext],
                'extension' => $ext,
                'size' => $size,
                'source_name' => $att->notes ?: ($att->attachmentType?->name ?? basename($abs)),
            ];
        }

        return $resolved;
    }

    /**
     * تصفية وترتيب مرفقات الأطروحة وفق خانات اختيار الذكاء الاصطناعي المضبوطة في إعدادات المعاملة:
     * - يعتمد فقط على المرفقات المعلّمة بـ «يعتمد عليه AI» (الافتراضي: ملخص أطروحة الدكتوراه، ويمكن تفعيل الأطروحة كاملة أو مرفق مخصّص).
     */
    private function getOrderedThesisAttachments(Application $application): Collection
    {
        $aiCfg = TransactionFormConfigService::getAiSourceConfigForApplication($application);
        if (!$aiCfg['any_enabled']) {
            return collect();
        }

        $allowedTypeIds = $aiCfg['attachment_type_ids'];
        $allowedCustomLabels = $aiCfg['custom_labels'];

        $attachments = $application->educations->flatMap->attachments;
        if ($attachments->isEmpty()) {
            return collect();
        }

        return $attachments
            ->filter(function ($att) use ($allowedTypeIds, $allowedCustomLabels) {
                $tid = (int) $att->attachment_type_id;
                $note = trim((string) ($att->notes ?? ''));

                if ($tid === \App\Models\LookupAttachmentType::MASTER_THESIS_SUMMARY) {
                    return false;
                }
                if (in_array($tid, $allowedTypeIds, true)) {
                    return true;
                }
                if ($tid === \App\Models\LookupAttachmentType::OTHER_ATTACHMENTS && $note !== '' && in_array($note, $allowedCustomLabels, true)) {
                    return true;
                }
                return false;
            })
            ->sortBy(function ($att) {
                $tid = (int) $att->attachment_type_id;
                if ($tid === \App\Models\LookupAttachmentType::PHD_THESIS_SUMMARY) {
                    return 0;
                }
                if ($tid === \App\Models\LookupAttachmentType::PHD_FULL_THESIS) {
                    return 1;
                }
                return 2;
            })
            ->values();
    }

    /**
     * قراءة نص المرفقات المعتمدة للذكاء الاصطناعي (PDF) محلياً باستخدام smalot/pdfparser
     */
    public function extractThesisPdfText(Application $application): array
    {
        $files = $this->resolveAiSourceFiles($application, true);
        if (empty($files)) {
            return ['text' => '', 'source_name' => null];
        }

        $parser = new Parser();
        $texts = [];
        $sourceNames = [];

        foreach ($files as $f) {
            try {
                $pdf = $parser->parseFile($f['abs_path']);
                $rawText = trim((string) $pdf->getText());
                if ($rawText !== '') {
                    $cleanText = preg_replace('/\s+/u', ' ', $rawText);
                    $texts[] = $cleanText;
                    $sourceNames[] = $f['source_name'];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        if (empty($texts)) {
            return ['text' => '', 'source_name' => null];
        }

        return [
            'text' => implode("\n\n", $texts),
            'source_name' => implode(' + ', array_unique($sourceNames)),
        ];
    }

    /**
     * استخراج كلمات مفتاحية نظيفة ومطبّعة بعد حذف كلمات الربط
     */
    public function extractKeywords(string $text, int $maxCount = 25): array
    {
        $norm = FacultyMember::normalizeArabicText($text);
        if ($norm === '') {
            return [];
        }

        $parts = preg_split('/\s+/u', $norm) ?: [];
        $freq = [];
        foreach ($parts as $w) {
            $w = trim($w);
            if (mb_strlen($w, 'UTF-8') < 3 || is_numeric($w)) {
                continue;
            }
            if (in_array($w, self::STOPWORDS, true)) {
                continue;
            }
            $freq[$w] = ($freq[$w] ?? 0) + 1;
            if (mb_strlen($w, 'UTF-8') >= 5 && str_starts_with($w, 'ال')) {
                $stem = mb_substr($w, 2, null, 'UTF-8');
                if (mb_strlen($stem, 'UTF-8') >= 3 && !in_array($stem, self::STOPWORDS, true)) {
                    $freq[$stem] = ($freq[$stem] ?? 0) + 1;
                }
            }
        }

        arsort($freq);
        return array_slice(array_keys($freq), 0, $maxCount);
    }
}

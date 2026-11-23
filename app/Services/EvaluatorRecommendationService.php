<?php

namespace App\Services;

use App\Models\Application;
use App\Models\FacultyMember;
use App\Models\ScientificProductionEvaluator;

class EvaluatorRecommendationService
{
    /**
     * ترشيح وترتيب أعضاء الهيئة التدريسية حسب ملاءمة الاختصاص وتفضيل القائمين على رأس عملهم
     * مع استبعاد كل من شارك مسبقاً في تقييم (أو الاعتذار عن) هذا المرشح عبر الدفعات السابقة.
     */
    public function rankForApplication(Application $application, int $limit = 30): array
    {
        $phdEd = $application->educations
            ->first(fn($e) => (int) $e->education_level_id === 3 || str_contains(optional($e->level)->name ?? '', 'دكتوراه'));

        $candidateSpecParts = array_filter([
            $phdEd?->exact_specialization,
            $phdEd?->general_specialization,
            $phdEd?->department,
            $phdEd?->faculty,
            $application->work_department,
            $application->work_faculty,
            $phdEd?->thesis_title,
        ]);

        $excludedIds = ScientificProductionEvaluator::where('application_id', $application->id)
            ->pluck('faculty_member_id')
            ->unique()
            ->all();

        $members = FacultyMember::query()
            ->when(!empty($excludedIds), fn($q) => $q->whereNotIn('id', $excludedIds))
            ->get();

        $specTokens = $this->tokenizeArabic(implode(' ', $candidateSpecParts));
        $exactSpecNorm = $this->normalizeArabic((string) ($phdEd?->exact_specialization ?? ''));
        $genSpecNorm = $this->normalizeArabic((string) ($phdEd?->general_specialization ?: $phdEd?->department ?? ''));

        $scored = [];
        foreach ($members as $member) {
            $mExact = $this->normalizeArabic((string) $member->exact_specialization);
            $mSpec  = $this->normalizeArabic((string) $member->specialization);
            $mDept  = $this->normalizeArabic((string) $member->department);
            $mFac   = $this->normalizeArabic((string) $member->faculty);

            $matchScore = 0;

            if ($exactSpecNorm !== '' && ($mExact === $exactSpecNorm || $mSpec === $exactSpecNorm)) {
                $matchScore += 120;
            } elseif ($exactSpecNorm !== '' && ($this->containsAny($mExact . ' ' . $mSpec, [$exactSpecNorm]))) {
                $matchScore += 80;
            }

            if ($genSpecNorm !== '' && ($this->containsAny($mSpec . ' ' . $mDept . ' ' . $mFac, [$genSpecNorm]))) {
                $matchScore += 55;
            }

            $memberHaystackTokens = $this->tokenizeArabic("{$member->exact_specialization} {$member->specialization} {$member->department} {$member->faculty}");
            $overlap = array_intersect($specTokens, $memberHaystackTokens);
            $matchScore += count($overlap) * 18;

            // ترتيب القابلية والرتبة العلمية
            $activeBonus = $member->is_active_for_evaluation ? 500 : -500;
            $rankBonus = match (trim((string) $member->academic_rank)) {
                'أستاذ' => 15,
                'أستاذ مساعد' => 10,
                default => 5,
            };

            $totalScore = $activeBonus + $matchScore + $rankBonus;

            $scored[] = [
                'member' => $member,
                'match_score' => $matchScore,
                'total_score' => $totalScore,
            ];
        }

        usort($scored, fn($a, $b) => $b['total_score'] <=> $a['total_score']);

        $top = array_slice($scored, 0, $limit);
        $suggestedIds = [];
        foreach ($top as $item) {
            if (count($suggestedIds) >= 3) {
                break;
            }
            if ($item['member']->is_active_for_evaluation) {
                $suggestedIds[] = $item['member']->id;
            }
        }
        // إن قلّ القائمون على رأس عملهم عن 3، أتمم من الأعلى تقييماً
        foreach ($top as $item) {
            if (count($suggestedIds) >= 3) {
                break;
            }
            if (!in_array($item['member']->id, $suggestedIds, true)) {
                $suggestedIds[] = $item['member']->id;
            }
        }

        return [
            'ranked' => $top,
            'suggested_ids' => $suggestedIds,
            'excluded_ids' => $excludedIds,
        ];
    }

    private function normalizeArabic(string $text): string
    {
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text); // إزالة التشكيل
        $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
        $text = str_replace('ة', 'ه', $text);
        $text = str_replace('ى', 'ي', $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);
        $text = preg_replace('/\b(ال|قسم|كليه|اختصاص|علوم|في)\b/u', ' ', $text);
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($text, 'UTF-8')));
    }

    private function tokenizeArabic(string $text): array
    {
        $norm = $this->normalizeArabic($text);
        if ($norm === '') {
            return [];
        }
        $tokens = array_filter(explode(' ', $norm), fn($t) => mb_strlen($t, 'UTF-8') >= 3);
        return array_values(array_unique($tokens));
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if ($n !== '' && mb_stripos($haystack, $n, 0, 'UTF-8') !== false) {
                return true;
            }
        }
        return false;
    }
}

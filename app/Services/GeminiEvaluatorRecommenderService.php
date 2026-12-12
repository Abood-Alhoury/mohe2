<?php

namespace App\Services;

use App\Models\Application;
use App\Models\FacultyMember;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiEvaluatorRecommenderService
{
    public function __construct(
        private LocalCommitteeMatcherService $localMatcher
    ) {}

    /**
     * استدعاء Google Gemini API اختيارياً عند ضغط الموظف على زر الذكاء الاصطناعي فقط.
     * يرسل ملف PDF ملخص الأطروحة مباشرة (inline_data) لقراءته بصرياً ونصياً،
     * ويطبق آلية إعادة المحاولة والانتقال التلقائي عبر سلسلة النماذج البديلة (Fallback).
     */
    public function recommend(Application $application, Collection $eligibleMembers): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $dbApiKey = trim((string) SiteSetting::get('gemini_api_key', ''));
        $envApiKey = trim((string) (config('services.gemini.api_key') ?: config('services.gemini.key', '')));
        $apiKey = $dbApiKey !== '' ? $dbApiKey : $envApiKey;
        if ($apiKey === '') {
            throw new \RuntimeException('مفتاح Gemini API غير مضبوط في إعدادات الموقع أو ملف .env. يرجى إضافته من إعدادات الموقع ← الذكاء الاصطناعي لتفعيل الترشيح الذكي.');
        }

        $activeMembers = $eligibleMembers->where('is_active_for_evaluation', true)->values();
        $pool = $activeMembers->count() >= 6
            ? $activeMembers
            : ($activeMembers->count() >= 3 ? $activeMembers : $eligibleMembers->values());

        if ($pool->count() < 3) {
            throw new \RuntimeException('عدد أعضاء الهيئة التدريسية المتاحين أقل من 3 محكمين.');
        }

        $local = $this->localMatcher->analyzeForApplication($application, $pool);
        $scores = $local['scores'];

        $candidatePool = $this->buildUnrestrictedCandidatePool($pool, $scores);
        $memberMap = $pool->keyBy('id');

        $phdEd = $application->educations->first(function ($e) {
            return (int) $e->education_level_id === 3 || str_contains(optional($e->level)->name ?? '', 'دكتوراه');
        });

        $aiSourceFiles = $this->localMatcher->resolveAiSourceFiles($application);
        $pdfSent = false;
        $parts = [];
        $totalInlineBytes = 0;
        $maxCombinedInlineBytes = 18 * 1024 * 1024;

        foreach ($aiSourceFiles as $srcFile) {
            $fileSize = (int) ($srcFile['size'] ?? 0);
            if ($fileSize <= 0 || ($totalInlineBytes + $fileSize) > $maxCombinedInlineBytes) {
                continue;
            }
            $rawBytes = @file_get_contents($srcFile['abs_path']);
            if ($rawBytes !== false && $rawBytes !== '') {
                $parts[] = [
                    'inline_data' => [
                        'mime_type' => $srcFile['mime_type'],
                        'data' => base64_encode($rawBytes),
                    ],
                ];
                $totalInlineBytes += strlen($rawBytes);
                $pdfSent = true;
            }
        }

        $parts[] = [
            'text' => $this->buildPrompt($application, $phdEd, $local, $candidatePool, $scores, $pdfSent),
        ];

        $models = $this->resolveModelChain();
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com'), '/');
        $proxyUrl = trim((string) (config('services.gemini.proxy_url') ?: config('services.gemini.proxy', '')));
        $timeout = max(15, min(25, (int) config('services.gemini.timeout', 25)));

        $httpOptions = ['connect_timeout' => 8];
        if ($proxyUrl !== '') {
            $httpOptions['proxy'] = $proxyUrl;
        }

        $schema = $this->responseSchema();
        $decoded = [];
        $usedModel = $models[0];
        $lastError = 'فشل الاتصال بخدمة Gemini AI.';
        $sawTransient503 = false;

        foreach ($models as $model) {
            $isPrimaryLite = in_array($model, ['gemini-3.5-flash-lite', 'gemini-flash-lite-latest'], true);
            $maxAttempts = $isPrimaryLite ? 2 : 1;
            $attemptTimeout = ($model === 'gemini-3.8-flash') ? 12 : $timeout;
            $useSchema = true;

            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                $endpoint = "{$baseUrl}/v1beta/models/{$model}:generateContent";
                $generationConfig = [
                    'temperature' => 0.15,
                    'responseMimeType' => 'application/json',
                ];
                if ($useSchema) {
                    $generationConfig['responseSchema'] = $schema;
                }

                try {
                    $response = Http::timeout($attemptTimeout)
                        ->withOptions($httpOptions)
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->post($endpoint, [
                            'contents' => [
                                [
                                    'role' => 'user',
                                    'parts' => $parts,
                                ],
                            ],
                            'generationConfig' => $generationConfig,
                        ]);
                } catch (\Throwable $e) {
                    $lastError = $this->sanitizeError($e->getMessage());
                    $sawTransient503 = true;
                    Log::warning('Gemini AI request exception', [
                        'model' => $model,
                        'attempt' => $attempt,
                        'error' => $lastError,
                    ]);
                    // عند انتهاء المهلة أو انقطاع الاتصال ننتقل فوراً للنموذج البديل دون إعادة إضاعة الوقت على نفس النموذج
                    break;
                }

                $status = $response->status();
                if ($response->successful()) {
                    $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                    $parsed = $this->parseJsonResponse($rawText);
                    if (!empty($parsed['primary'])) {
                        $decoded = $parsed;
                        $usedModel = $model;
                        break 2;
                    }
                    $lastError = 'أعاد النموذج استجابة غير مكتملة.';
                    Log::warning('Gemini AI returned empty/unparsed primary list', [
                        'model' => $model,
                        'raw_preview' => mb_substr($rawText, 0, 250, 'UTF-8'),
                    ]);
                    break;
                }

                $errMsg = $this->sanitizeError((string) ($response->json('error.message') ?: ('HTTP ' . $status)));
                $lastError = $errMsg;

                Log::warning('Gemini AI non-200 response', [
                    'model' => $model,
                    'status' => $status,
                    'attempt' => $attempt,
                    'error' => $errMsg,
                ]);

                // أخطاء مفتاح API أو الصلاحيات لا تُحل بتبديل النموذج
                if (in_array($status, [401, 403], true) || stripos($errMsg, 'API key') !== false || stripos($errMsg, 'API_KEY') !== false) {
                    throw new \RuntimeException('مفتاح Gemini API غير صالح أو مرفوض: ' . $errMsg);
                }

                // إذا رفض النموذج responseSchema، أعد المحاولة مرة واحدة بدونه
                if ($status === 400 && $useSchema && (stripos($errMsg, 'schema') !== false || stripos($errMsg, 'responseSchema') !== false)) {
                    $useSchema = false;
                    $maxAttempts = max($maxAttempts, $attempt + 1);
                    continue;
                }

                // نموذج متوقف أو غير متوفر -> انتقل مباشرة إلى النموذج البديل التالي
                if ($status === 404) {
                    break;
                }

                // أخطاء الضغط المؤقت (503 / 429 / 5xx) -> مهلة قصيرة ثم إعادة المحاولة أو التبديل للنموذج التالي
                if (in_array($status, [429, 500, 502, 503, 504], true)) {
                    $sawTransient503 = true;
                    if ($attempt < $maxAttempts) {
                        usleep(800000);
                        continue;
                    }
                }

                break;
            }
        }

        if (empty($decoded['primary'])) {
            if ($sawTransient503) {
                throw new \RuntimeException('تشهد خوادم Gemini AI ضغطاً مؤقتاً حالياً (503). يرجى المحاولة مرة أخرى بعد ثوانٍ قليلة، أو اختيار المحكمين من جدول التطابق المحلي أدناه.');
            }
            throw new \RuntimeException('تعذر الحصول على ترشيح من Gemini AI: ' . $lastError);
        }

        $used = [];
        $hydrate = function (array $items, int $limit) use ($memberMap, $scores, &$used): array {
            $out = [];
            foreach ($items as $it) {
                $mid = (int) ($it['faculty_member_id'] ?? $it['id'] ?? 0);
                if (!$mid || isset($used[$mid]) || !$memberMap->has($mid)) {
                    continue;
                }
                $used[$mid] = true;
                /** @var FacultyMember $m */
                $m = $memberMap->get($mid);
                $out[] = $this->formatMemberOutput(
                    $m,
                    $scores[$m->id]['active_assignments'] ?? 0,
                    trim((string) ($it['reason'] ?? '')) ?: 'مطابق للتخصص العلمي للأطروحة',
                    trim((string) ($it['gender'] ?? ''))
                );
                if (count($out) >= $limit) {
                    break;
                }
            }
            return $out;
        };

        $primary = $hydrate((array) ($decoded['primary'] ?? []), 3);
        $reserve = $hydrate((array) ($decoded['reserve'] ?? []), 3);

        if (empty($primary)) {
            throw new \RuntimeException('لم يرجع نموذج الذكاء الاصطناعي معرفات صالحة مطابقة لقاعدة أعضاء الهيئة التدريسية.');
        }

        // استكمال العدد (3 أساسيين + 3 احتياط) من الأعلى تطابقاً فقط إذا أرجع النموذج عدداً ناقصاً
        $sortedFallback = $pool->sortByDesc(fn($m) => $scores[$m->id]['sort_score'] ?? 0);
        foreach ($sortedFallback as $m) {
            if (count($primary) >= 3) {
                break;
            }
            if (isset($used[$m->id])) {
                continue;
            }
            $used[$m->id] = true;
            $primary[] = $this->formatMemberOutput(
                $m,
                $scores[$m->id]['active_assignments'] ?? 0,
                'مطابق للاختصاص العلمي وفق قاعدة البيانات'
            );
        }
        foreach ($sortedFallback as $m) {
            if (count($reserve) >= 3) {
                break;
            }
            if (isset($used[$m->id])) {
                continue;
            }
            $used[$m->id] = true;
            $reserve[] = $this->formatMemberOutput(
                $m,
                $scores[$m->id]['active_assignments'] ?? 0,
                'مرشح احتياطي مطابق للاختصاص العلمي'
            );
        }

        return [
            'model' => $usedModel,
            'primary' => $primary,
            'reserve' => $reserve,
            'pdf_used' => $pdfSent || ($local['pdf_extracted_chars'] > 0),
            'pdf_sent_directly' => $pdfSent,
            'pdf_source_name' => $thesisFile['source_name'] ?? $local['pdf_source_name'],
            'detected_general_spec' => trim((string) ($decoded['detected_general_spec'] ?? '')),
            'detected_exact_spec' => trim((string) ($decoded['detected_exact_spec'] ?? '')),
        ];
    }

    /**
     * بناء سلسلة النماذج بدون تكرار وباستبعاد النماذج المتوقفة (2.5)
     */
    private function resolveModelChain(): array
    {
        $retired = ['gemini-2.5-flash', 'gemini-2.5-flash-lite'];
        $configured = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $fallbacks = (array) config('services.gemini.fallback_models', [
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-3.1-flash-lite',
            'gemini-3.1-flash-lite-preview',
            'gemini-4-hydrogen',
            'gemini-3.8-flash',
            'gemini-3.6-flash',
            'gemini-3.5-flash',
        ]);

        // إذا كان النموذج المضبوط قديماً (مثلاً من بيئة تشغيل لم يُعد تشغيلها بعد) نقدّم 3.5-flash-lite أولاً لتفادي الانتظار
        $raw = ($configured === 'gemini-3.8-flash')
            ? array_merge($fallbacks, [$configured])
            : array_merge([$configured], $fallbacks);

        $clean = [];
        foreach ($raw as $m) {
            $name = trim((string) $m);
            if ($name !== '' && !in_array($name, $retired, true) && !in_array($name, $clean, true)) {
                $clean[] = $name;
            }
        }

        return $clean ?: ['gemini-3.5-flash-lite'];
    }

    /**
     * بناء قائمة مرشحين شاملة لجميع الجامعات والمحافظات السورية دون تقييد جغرافي،
     * مع تقليص حجم التوكنز (~12K-15K بدلاً من 57K+) لتجنب اختناق الخطة المجانية وزيادة السرعة.
     */
    private function buildUnrestrictedCandidatePool(Collection $pool, array $scores): Collection
    {
        $sorted = $pool->sortByDesc(fn($m) => $scores[$m->id]['sort_score'] ?? 0)->values();
        if ($sorted->count() <= 350) {
            return $sorted;
        }

        $primaryMatches = $sorted->take(200);
        $chosenIds = $primaryMatches->pluck('id')->flip()->all();
        $diverseSlice = collect();

        foreach ($sorted->groupBy(fn($m) => ($m->university_name ?? '') . '|' . ($m->faculty ?? '') . '|' . ($m->specialization ?? '')) as $cluster) {
            $added = 0;
            foreach ($cluster as $m) {
                if (isset($chosenIds[$m->id])) {
                    continue;
                }
                $chosenIds[$m->id] = true;
                $diverseSlice->push($m);
                if (++$added >= 1 || ($primaryMatches->count() + $diverseSlice->count()) >= 340) {
                    break;
                }
            }
            if (($primaryMatches->count() + $diverseSlice->count()) >= 340) {
                break;
            }
        }

        return $primaryMatches->merge($diverseSlice)->values();
    }

    private function buildPrompt(
        Application $application,
        mixed $phdEd,
        array $local,
        Collection $candidatePool,
        array $scores,
        bool $pdfSent
    ): string {
        $sanitizeField = static fn(?string $val): string => trim((string) preg_replace('/[\r\n|]+/u', ' ', (string) $val));

        $candidateMeta = [
            'candidate_name' => $application->candidate?->full_name ?? '---',
            'phd_faculty' => $phdEd?->faculty ?? $application->work_faculty ?? '',
            'phd_department' => $phdEd?->department ?? $application->work_department ?? '',
            'recorded_general_spec' => $phdEd?->general_specialization ?? '',
            'recorded_exact_spec' => $phdEd?->exact_specialization ?? '',
            'thesis_title' => $phdEd?->thesis_title ?? '',
            'pdf_attached_directly' => $pdfSent ? 'نعم (اقرأ كل صفحات الملف المرفق بصرياً ونصياً)' : 'لا',
            'local_pdf_excerpt' => (!$pdfSent && !empty($local['pdf_text_snippet'])) ? $local['pdf_text_snippet'] : '',
        ];

        $rowsText = $candidatePool->map(function (FacultyMember $m) use ($scores, $sanitizeField) {
            $load = (int) ($scores[$m->id]['active_assignments'] ?? 0);
            return implode(' | ', [
                $m->id,
                $sanitizeField($m->full_name),
                $sanitizeField($m->university_name),
                $sanitizeField($m->faculty),
                $sanitizeField($m->department),
                $sanitizeField($m->specialization),
                $sanitizeField($m->exact_specialization),
                $sanitizeField($m->academic_rank),
                $load,
            ]);
        })->implode("\n");

        return "أنت مستشار أكاديمي في مجلس التعليم العالي السوري لاقتراح لجنة فحص الإنتاج العلمي لدرجة الدكتوراه.\n"
            . ($pdfSent
                ? "مرفق ملف ملخص أطروحة الدكتوراه بصيغة PDF/صورة: افتحه واقرأ جميع صفحاته بصرياً ونصياً بدقة (حتى لو كان ممسوحاً ضوئياً)، وحدد الاختصاص العام والاختصاص الدقيق للأطروحة.\n"
                : "اعتمد على بيانات الأطروحة وعنوانها واختصاصها المسجل لتحديد الاختصاص العام والدقيق للأطروحة.\n")
            . "المطلوب:\n"
            . "1. مطابقة موضوع الأطروحة واختصاصها الدقيق والعام مع قاعدة أعضاء الهيئة التدريسية أدناه (الاختصاص الدقيق + الاختصاص العام + القسم + الكلية) **من جميع الجامعات والمحافظات السورية كافة بدون أي تقييد جغرافي**.\n"
            . "2. ترشيح أفضل **3 محكمين أساسيين (primary)** و**3 محكمين احتياطيين (reserve)** حصراً من القائمة أدناه.\n"
            . "3. أولوية الاختيار: التطابق العلمي الدقيق مع موضوع الأطروحة أولاً، ثم تفضيل المرتبة العلمية الأعلى (أستاذ ثم أستاذ مساعد ثم مدرس) والأقل عبئاً في عدد التكليفات الحالية.\n"
            . "4. يُمنع اختراع أي رقم معرّف (faculty_member_id) غير موجود في القائمة أو تكرار نفس الشخص بين الأساسيين والاحتياطيين.\n"
            . "5. اكتب لكل مرشح سبباً علمياً مختصراً ودقيقاً بالعربية يوضح صلة تخصصه بموضوع الأطروحة، وحدد صيغة التذكير والتأنيث تلقائياً في حقل gender (\"ذكر\" أو \"أنثى\") من الاسم.\n\n"
            . "بيانات المرشح والأطروحة:\n" . json_encode($candidateMeta, JSON_UNESCAPED_UNICODE) . "\n\n"
            . "قاعدة أعضاء الهيئة التدريسية (id | الاسم | الجامعة | الكلية | القسم | الاختصاص العام | الاختصاص الدقيق | المرتبة | التكليفات_الحالية):\n"
            . $rowsText;
    }

    private function responseSchema(): array
    {
        $itemSchema = [
            'type' => 'OBJECT',
            'properties' => [
                'faculty_member_id' => ['type' => 'INTEGER'],
                'gender' => ['type' => 'STRING'],
                'reason' => ['type' => 'STRING'],
            ],
            'required' => ['faculty_member_id', 'gender', 'reason'],
        ];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'detected_general_spec' => ['type' => 'STRING'],
                'detected_exact_spec' => ['type' => 'STRING'],
                'primary' => [
                    'type' => 'ARRAY',
                    'items' => $itemSchema,
                ],
                'reserve' => [
                    'type' => 'ARRAY',
                    'items' => $itemSchema,
                ],
            ],
            'required' => ['detected_general_spec', 'detected_exact_spec', 'primary', 'reserve'],
        ];
    }

    private function formatMemberOutput(FacultyMember $m, int $activeAssignments, string $reason, ?string $aiGender = null): array
    {
        $gender = ($aiGender === 'ذكر' || $aiGender === 'أنثى')
            ? $aiGender
            : FacultyMember::resolveGender($m->gender, $m->full_name);

        return [
            'faculty_member_id' => $m->id,
            'full_name' => $m->full_name,
            'name_with_title' => FacultyMember::formatTitledName($gender, $m->full_name),
            'gender' => $gender,
            'university_name' => $m->university_name,
            'faculty' => $m->faculty,
            'department' => $m->department,
            'specialization' => $m->specialization,
            'exact_specialization' => $m->exact_specialization,
            'academic_rank' => $m->academic_rank,
            'active_assignments' => $activeAssignments,
            'reason' => $reason,
        ];
    }

    private function sanitizeError(string $msg): string
    {
        return (string) preg_replace('/([?&]key=)[^&\s]+/i', '$1***', trim($msg));
    }

    private function parseJsonResponse(string $rawText): array
    {
        $clean = trim($rawText);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $clean);
        }
        $decoded = json_decode(trim((string) $clean), true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/\{.*\}/s', (string) $clean, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }
}

<?php

namespace Tests\Unit;

use App\Models\Application;
use App\Models\FacultyMember;
use App\Services\GeminiEvaluatorRecommenderService;
use App\Services\LocalCommitteeMatcherService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class GeminiEvaluatorRecommenderServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_retries_on_503_falls_back_to_next_model_sends_pdf_inline_and_returns_3_plus_2_without_geo_restriction(): void
    {
        $tmpPdf = tempnam(sys_get_temp_dir(), 'thesis_') . '.pdf';
        file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

        try {
            config([
                'services.gemini.api_key' => 'test-key-123',
                'services.gemini.model' => 'gemini-3.5-flash-lite',
                'services.gemini.fallback_models' => [
                    'gemini-3.5-flash-lite',
                    'gemini-flash-lite-latest',
                    'gemini-4-hydrogen',
                ],
                'services.gemini.base_url' => 'https://generativelanguage.googleapis.com',
                'services.gemini.timeout' => 20,
            ]);

            $members = $this->makeSampleFacultyAcrossGovernorates();
            $scores = $members->mapWithKeys(fn($m) => [
                $m->id => [
                    'raw_score' => 50,
                    'sort_score' => 10000 + $m->id,
                    'matched_terms' => [],
                    'active_assignments' => 0,
                    'total_evaluated' => 0,
                    'match_percent' => 60,
                ],
            ])->all();

            $matcher = Mockery::mock(LocalCommitteeMatcherService::class);
            $matcher->shouldReceive('analyzeForApplication')->once()->andReturn([
                'scores' => $scores,
                'keywords' => ['الأسماك'],
                'pdf_source_name' => 'ملخص أطروحة الدكتوراه',
                'pdf_text_snippet' => '',
                'pdf_extracted_chars' => 0,
            ]);
            $matcher->shouldReceive('resolveThesisSummaryFile')->once()->andReturn([
                'attachment_id' => 96,
                'abs_path' => $tmpPdf,
                'mime_type' => 'application/pdf',
                'extension' => 'pdf',
                'size' => filesize($tmpPdf),
                'source_name' => 'ملخص أطروحة الدكتوراه',
            ]);

            $geminiPayload = json_encode([
                'detected_general_spec' => 'الطب البيطري',
                'detected_exact_spec' => 'الأسماك وأمراضها',
                'primary' => [
                    ['faculty_member_id' => 1, 'gender' => 'ذكر', 'reason' => 'سبب 1'],
                    ['faculty_member_id' => 2, 'gender' => 'ذكر', 'reason' => 'سبب 2'],
                    ['faculty_member_id' => 3, 'gender' => 'أنثى', 'reason' => 'سبب 3'],
                ],
                'reserve' => [
                    ['faculty_member_id' => 4, 'gender' => 'ذكر', 'reason' => 'احتياط 1'],
                    ['faculty_member_id' => 5, 'gender' => 'أنثى', 'reason' => 'احتياط 2'],
                    ['faculty_member_id' => 6, 'gender' => 'ذكر', 'reason' => 'احتياط 3'],
                ],
            ], JSON_UNESCAPED_UNICODE);

            Http::fake([
                '*/models/gemini-3.5-flash-lite:generateContent*' => Http::sequence()
                    ->push(['error' => ['message' => 'This model is currently experiencing high demand.']], 503)
                    ->push(['error' => ['message' => 'This model is currently experiencing high demand.']], 503),
                '*/models/gemini-flash-lite-latest:generateContent*' => Http::response([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [['text' => $geminiPayload]],
                            ],
                        ],
                    ],
                ], 200),
            ]);

            $application = new Application(['id' => 8, 'work_faculty' => 'الطب البيطري']);
            $application->setRelation('candidate', null);
            $application->setRelation('educations', collect());

            $service = new GeminiEvaluatorRecommenderService($matcher);
            $result = $service->recommend($application, $members);

            $this->assertSame('gemini-flash-lite-latest', $result['model']);
            $this->assertTrue($result['pdf_sent_directly']);
            $this->assertTrue($result['pdf_used']);
            $this->assertSame('الطب البيطري', $result['detected_general_spec']);
            $this->assertSame('الأسماك وأمراضها', $result['detected_exact_spec']);
            $this->assertCount(3, $result['primary']);
            $this->assertCount(3, $result['reserve']);
            $this->assertSame('أنثى', $result['primary'][2]['gender']);
            $this->assertSame('السيدة الدكتورة ليلى حماة', $result['primary'][2]['name_with_title']);

            Http::assertSentCount(3);
            Http::assertSent(function (Request $req) {
                $parts = $req->data()['contents'][0]['parts'] ?? [];
                $hasPdf = isset($parts[0]['inline_data'])
                    && ($parts[0]['inline_data']['mime_type'] ?? '') === 'application/pdf'
                    && !empty($parts[0]['inline_data']['data']);
                $promptText = $parts[1]['text'] ?? '';
                $hasAllUnis = str_contains($promptText, 'جامعة دمشق')
                    && str_contains($promptText, 'جامعة حلب')
                    && str_contains($promptText, 'جامعة حماة')
                    && str_contains($promptText, 'جامعة طرطوس')
                    && str_contains($promptText, 'جامعة الفرات');

                return $req->hasHeader('x-goog-api-key', 'test-key-123') && $hasPdf && $hasAllUnis;
            });
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function test_fails_fast_on_invalid_api_key_without_cycling_fallback_models(): void
    {
        config([
            'services.gemini.api_key' => 'bad-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.fallback_models' => ['gemini-3.1-flash-lite', 'gemini-3.8-flash'],
        ]);

        $members = $this->makeSampleFacultyAcrossGovernorates();
        $scores = $members->mapWithKeys(fn($m) => [
            $m->id => ['raw_score' => 0, 'sort_score' => 10000, 'matched_terms' => [], 'active_assignments' => 0, 'total_evaluated' => 0, 'match_percent' => 0],
        ])->all();

        $matcher = Mockery::mock(LocalCommitteeMatcherService::class);
        $matcher->shouldReceive('analyzeForApplication')->once()->andReturn([
            'scores' => $scores,
            'keywords' => [],
            'pdf_source_name' => null,
            'pdf_text_snippet' => '',
            'pdf_extracted_chars' => 0,
        ]);
        $matcher->shouldReceive('resolveThesisSummaryFile')->once()->andReturn(null);

        Http::fake([
            '*' => Http::response(['error' => ['message' => 'API key not valid.']], 400),
        ]);

        $application = new Application(['id' => 8]);
        $application->setRelation('candidate', null);
        $application->setRelation('educations', collect());

        $service = new GeminiEvaluatorRecommenderService($matcher);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('API key not valid.');

        try {
            $service->recommend($application, $members);
        } finally {
            Http::assertSentCount(1);
        }
    }

    private function makeSampleFacultyAcrossGovernorates(): Collection
    {
        $rows = [
            ['id' => 1, 'full_name' => 'أحمد دمشق', 'university_name' => 'جامعة دمشق', 'faculty' => 'الطب البيطري', 'department' => 'أمراض الأسماك', 'specialization' => 'الأسماك', 'exact_specialization' => 'الأسماك وأمراضها', 'academic_rank' => 'أستاذ'],
            ['id' => 2, 'full_name' => 'سعيد حلب', 'university_name' => 'جامعة حلب', 'faculty' => 'الطب البيطري', 'department' => 'الأحياء المائية', 'specialization' => 'الأسماك', 'exact_specialization' => 'تربية الأسماك', 'academic_rank' => 'أستاذ مساعد'],
            ['id' => 3, 'full_name' => 'ليلى حماة', 'university_name' => 'جامعة حماة', 'faculty' => 'الطب البيطري', 'department' => 'الصحة العامة', 'specialization' => 'الأسماك وأمراضها', 'exact_specialization' => 'أمراض الأسماك', 'academic_rank' => 'أستاذ'],
            ['id' => 4, 'full_name' => 'كريم طرطوس', 'university_name' => 'جامعة طرطوس', 'faculty' => 'العلوم', 'department' => 'علم الحياة', 'specialization' => 'أحياء مائية', 'exact_specialization' => 'بيئة مائية', 'academic_rank' => 'أستاذ مساعد'],
            ['id' => 5, 'full_name' => 'ندى حمص', 'university_name' => 'جامعة حمص', 'faculty' => 'الطب البيطري', 'department' => 'الجراثيم', 'specialization' => 'جراثيم', 'exact_specialization' => 'أحياء دقيقة', 'academic_rank' => 'مدرس'],
            ['id' => 6, 'full_name' => 'عمر الفرات', 'university_name' => 'جامعة الفرات', 'faculty' => 'الزراعة', 'department' => 'الإنتاج الحيواني', 'specialization' => 'أحياء مائية', 'exact_specialization' => 'تغذية أسماك', 'academic_rank' => 'مدرس'],
        ];

        return collect($rows)->map(function ($r) {
            $m = new FacultyMember($r);
            $m->id = $r['id'];
            $m->is_active_for_evaluation = true;
            $m->gender = 'ذكر';
            return $m;
        });
    }
}

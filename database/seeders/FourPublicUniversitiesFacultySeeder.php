<?php

namespace Database\Seeders;

use App\Models\FacultyMember;
use App\Models\LookupUniversity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FourPublicUniversitiesFacultySeeder extends Seeder
{
    /**
     * استيراد قاعدة بيانات أعضاء الهيئة التدريسية للجامعات الحكومية الأربع (حمص، الفرات، حماة، طرطوس)
     * بنفس ترتيب ملف الإكسل وبنفس الرقم والـ ID (1..1199) مع الحفاظ التام على ربط اللجان والتقييمات القائمة.
     */
    public function run(): void
    {
        $xlsxPath = database_path('seeders/data/public_universities_faculty.xlsx');
        if (!file_exists($xlsxPath)) {
            throw new \RuntimeException('ملف الجامعات الأربع غير موجود: ' . $xlsxPath);
        }

        $rows = $this->parseXlsx($xlsxPath);
        if (count($rows) < 2) {
            throw new \RuntimeException('ملف الإكسل فارغ أو لا يحتوي على بيانات.');
        }

        // خريطة أسماء الجامعات إلى معرّفاتها في lookup_universities
        $uniCache = [];
        $resolveUni = function (string $uniName) use (&$uniCache): array {
            $clean = trim($uniName);
            if (isset($uniCache[$clean])) {
                return $uniCache[$clean];
            }
            $core = trim(preg_replace('/^(جامعة|الجامعة)\s+/u', '', $clean));
            $uni = LookupUniversity::where('name', $clean)
                ->orWhere('name', 'like', "%{$core}%")
                ->first();
            if (!$uni) {
                $uni = LookupUniversity::create([
                    'name' => $clean,
                    'country_id' => 1,
                    'type' => 'حكومية',
                ]);
            }
            return $uniCache[$clean] = [$uni->id, $uni->name];
        };

        // حفظ الروابط الحالية للجان والتقييمات حسب الرقم الوطني لإعادة ربطها بالـ IDs الجديدة بسلاسة
        $oldIdToNat = FacultyMember::pluck('national_id', 'id')->all();
        $oldEvalLinks = DB::table('scientific_production_evaluators')
            ->select('id', 'faculty_member_id')
            ->get()
            ->map(fn($r) => ['row_id' => $r->id, 'nat' => $oldIdToNat[$r->faculty_member_id] ?? null])
            ->filter(fn($r) => !empty($r['nat']))
            ->values()
            ->all();

        $oldAcmLinks = DB::table('application_committee_members')
            ->select('id', 'faculty_member_id')
            ->get()
            ->map(fn($r) => ['row_id' => $r->id, 'nat' => $oldIdToNat[$r->faculty_member_id] ?? null])
            ->filter(fn($r) => !empty($r['nat']))
            ->values()
            ->all();

        $now = now()->format('Y-m-d H:i:s');
        $records = [];
        $natToNewId = [];
        $maxId = 0;

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $id = (int) preg_replace('/\D+/', '', (string) ($r[0] ?? ''));
            $fullName = $this->cleanCell($r[6] ?? '');
            if ($id <= 0 || $fullName === '') {
                continue;
            }

            $faculty = $this->cleanCell($r[1] ?? '');
            $department = $this->cleanCell($r[2] ?? '');
            $genSpec = $this->cleanCell($r[3] ?? '');
            $exactSpec = $this->cleanCell($r[4] ?? '');
            $uniNameRaw = $this->cleanCell($r[5] ?? '');
            $rank = $this->cleanCell($r[7] ?? '') ?: 'مدرس';
            $status = $this->cleanCell($r[8] ?? '') ?: 'قائم على رأس عمله';
            $phoneRaw = $this->cleanCell($r[9] ?? '');
            $nationalId = $this->cleanNationalId($r[10] ?? '');
            $shamCash = preg_replace('/\s+/u', '', $this->cleanCell($r[11] ?? ''));

            [$uniId, $uniName] = $resolveUni($uniNameRaw);
            $gender = FacultyMember::guessGenderFromName($fullName);
            $isActive = FacultyMember::determineIsActiveFromStatus($status);
            $whatsapp = FacultyMember::normalizePhoneForWhatsapp($phoneRaw);

            $normalizedSearch = FacultyMember::normalizeArabicText(implode(' ', array_filter([
                $uniName,
                $fullName,
                $faculty,
                $department,
                $genSpec,
                $exactSpec,
                $rank,
                $status,
                $phoneRaw,
                $nationalId,
                $shamCash,
            ])));

            $records[] = [
                'id' => $id,
                'university_id' => $uniId,
                'university_name' => $uniName,
                'full_name' => $fullName,
                'gender' => $gender,
                'faculty' => $faculty ?: null,
                'department' => $department ?: null,
                'specialization' => $genSpec ?: null,
                'exact_specialization' => $exactSpec ?: null,
                'academic_rank' => $rank,
                'current_status' => $status,
                'is_active_for_evaluation' => $isActive ? 1 : 0,
                'phone_raw' => $phoneRaw ?: null,
                'whatsapp_phone' => $whatsapp,
                'national_id' => $nationalId ?: null,
                'sham_cash_account' => $shamCash ?: null,
                'notes' => null,
                'normalized_search_text' => $normalizedSearch,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($nationalId !== '') {
                $natToNewId[$nationalId] = $id;
            }
            if ($id > $maxId) {
                $maxId = $id;
            }
        }

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            DB::transaction(function () use ($records, $maxId, $oldEvalLinks, $oldAcmLinks, $natToNewId, $driver) {
                DB::table('faculty_members')->delete();

                foreach (array_chunk($records, 200) as $chunk) {
                    DB::table('faculty_members')->insert($chunk);
                }

                if ($driver === 'sqlite') {
                    DB::statement("DELETE FROM sqlite_sequence WHERE name = 'faculty_members'");
                    DB::statement("INSERT INTO sqlite_sequence (name, seq) VALUES ('faculty_members', ?)", [$maxId]);
                } else {
                    DB::statement('ALTER TABLE faculty_members AUTO_INCREMENT = ' . ($maxId + 1));
                }

                // إعادة ربط المقيمين وأعضاء اللجان القائمين بـ IDs الإكسل الجديدة
                foreach ($oldEvalLinks as $lnk) {
                    if (isset($natToNewId[$lnk['nat']])) {
                        DB::table('scientific_production_evaluators')
                            ->where('id', $lnk['row_id'])
                            ->update(['faculty_member_id' => $natToNewId[$lnk['nat']]]);
                    }
                }
                foreach ($oldAcmLinks as $lnk) {
                    if (isset($natToNewId[$lnk['nat']])) {
                        DB::table('application_committee_members')
                            ->where('id', $lnk['row_id'])
                            ->update(['faculty_member_id' => $natToNewId[$lnk['nat']]]);
                    }
                }
            });
        } finally {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $this->command?->info('تم استيراد ' . count($records) . ' عضواً من الجامعات الحكومية الأربع بالـ IDs الدقيقة (1..' . $maxId . ') وإعادة ربط اللجان القائمة بنجاح.');
    }

    private function parseXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('تعذر فتح ملف الإكسل: ' . $path);
        }

        try {
            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml !== false) {
                $d = new \DOMDocument();
                @$d->loadXML($ssXml);
                foreach ($d->getElementsByTagName('si') as $si) {
                    $txt = '';
                    foreach ($si->getElementsByTagName('t') as $t) {
                        $txt .= $t->nodeValue;
                    }
                    $sharedStrings[] = $txt;
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $dom = new \DOMDocument();
            @$dom->loadXML((string) $sheetXml);

            $rows = [];
            foreach ($dom->getElementsByTagName('row') as $rowNode) {
                $arr = [];
                foreach ($rowNode->getElementsByTagName('c') as $cellNode) {
                    $ref = $cellNode->getAttribute('r');
                    $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
                    $colIdx = $this->colToIndex($letters);
                    $type = $cellNode->getAttribute('t');

                    $val = '';
                    if ($type === 'inlineStr') {
                        foreach ($cellNode->getElementsByTagName('t') as $t) {
                            $val .= $t->nodeValue;
                        }
                    } else {
                        $vNode = $cellNode->getElementsByTagName('v')->item(0);
                        $rawV = $vNode ? $vNode->nodeValue : '';
                        $val = ($type === 's' && $rawV !== '') ? ($sharedStrings[(int) $rawV] ?? '') : $rawV;
                    }
                    $arr[$colIdx] = $val;
                }
                if (!empty($arr)) {
                    $max = max(array_keys($arr));
                    $norm = [];
                    for ($c = 0; $c <= $max; $c++) {
                        $norm[] = $arr[$c] ?? '';
                    }
                    $rows[] = $norm;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function colToIndex(string $letters): int
    {
        $n = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $n = $n * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $n - 1);
    }

    private function cleanCell($val): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim((string) $val));
    }

    private function cleanNationalId($val): string
    {
        $digits = (string) preg_replace('/\D+/', '', trim((string) $val));
        if (strlen($digits) === 10) {
            $digits = '0' . $digits;
        }
        return $digits;
    }
}

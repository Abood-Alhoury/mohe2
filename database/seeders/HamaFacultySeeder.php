<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\FacultyExcelImportService;
use App\Models\SiteSetting;

class HamaFacultySeeder extends Seeder
{
    public function run(): void
    {
        // ضبط الإعدادات الافتراضية للإنتاج العلمي
        if (!SiteSetting::get('scientific_production_reward_amount')) {
            SiteSetting::set('scientific_production_reward_amount', '300000');
        }
        if (!SiteSetting::get('higher_ed_secretary_name')) {
            SiteSetting::set('higher_ed_secretary_name', 'الدكتور علي الجاسم');
        }

        $xlsxPath = database_path('seeders/data/hama_faculty.xlsx');
        if (!file_exists($xlsxPath)) {
            $this->command?->warn("ملف جامعة حماة غير موجود في: $xlsxPath");
            return;
        }

        $importer = app(FacultyExcelImportService::class);
        $res = $importer->import($xlsxPath, 'xlsx', null);

        $this->command?->info("تم استيراد أعضاء الهيئة التدريسية لـ {$res['university_name']}: مضاف {$res['inserted']}، محدث {$res['updated']}.");
    }
}

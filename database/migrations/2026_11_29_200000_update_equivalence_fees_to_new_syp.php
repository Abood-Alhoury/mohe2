<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. تحديث أسماء أنواع مرفقات إيصالات الرسوم في جدول lookup_attachment_types
        DB::table('lookup_attachment_types')
            ->where('id', 16)
            ->update([
                'name' => 'إيصال تسديد رسم تعادل الماجستير (10,000 ل.س)',
                'updated_at' => now(),
            ]);

        DB::table('lookup_attachment_types')
            ->where('id', 17)
            ->update([
                'name' => 'إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س)',
                'updated_at' => now(),
            ]);

        // 2. تحديث ملاحظات ونوع إيصالات الرسوم الحالية في جدول education_attachments
        $feeRows = DB::table('education_attachments')
            ->whereIn('attachment_type_id', [10, 16, 17])
            ->orWhere('notes', 'like', '%100,000%')
            ->orWhere('notes', 'like', '%125,000%')
            ->orWhere('notes', 'like', '%100 ألف%')
            ->orWhere('notes', 'like', '%125 ألف%')
            ->get();

        foreach ($feeRows as $row) {
            $notes = (string) ($row->notes ?? '');
            $typeId = (int) $row->attachment_type_id;
            $newNotes = $notes;
            $newTypeId = $typeId;

            if (str_contains($notes, 'الماجستير') || $typeId === 16) {
                // الماجستير بجميع أنواعه (داخلي/خارجي، تطبيقي/نظري): 10,000 ل.س جديدة + type_id = 16
                $newNotes = str_replace(
                    ['125,000', '100,000', '125 ألف', '100 ألف'],
                    ['10,000', '10,000', '10,000 ل.س', '10,000 ل.س'],
                    $notes
                );
                if (str_contains($notes, 'إيصال') || $typeId === 16 || $typeId === 17) {
                    $newTypeId = 16;
                }
            } elseif (str_contains($notes, 'الدكتوراه') || str_contains($notes, 'السماح') || $typeId === 17) {
                // الدكتوراه (داخلي/خارجي) ومعاملة السماح: 20,000 ل.س جديدة
                $newNotes = str_replace(
                    ['إيصال الدفع 125 ألف (رسم تعادل الدكتوراه 125,000 ل.س)', '125,000', '125 ألف'],
                    ['إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س)', '20,000', '20,000 ل.س'],
                    $notes
                );
            }

            if ($newNotes !== $notes || $newTypeId !== $typeId) {
                DB::table('education_attachments')
                    ->where('id', $row->id)
                    ->update([
                        'attachment_type_id' => $newTypeId,
                        'notes' => $newNotes,
                        'updated_at' => now(),
                    ]);
            }
        }

        // 3. تصفير work_faculty و work_department في معاملات الماجستير الخارجي بعد إلغائها
        DB::table('applications')
            ->where(function ($q) {
                $q->whereIn('request_type', [5, 6, '5', '6', 'ماجستير خارجي - تطبيقي', 'ماجستير خارجي - نظري']);
            })
            ->update([
                'work_faculty' => null,
                'work_department' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('lookup_attachment_types')
            ->where('id', 16)
            ->update(['name' => 'إيصال تسديد رسم تعادل الماجستير (100,000 ل.س)', 'updated_at' => now()]);

        DB::table('lookup_attachment_types')
            ->where('id', 17)
            ->update(['name' => 'إيصال تسديد رسم تعادل الدكتوراه (125,000 ل.س)', 'updated_at' => now()]);
    }
};

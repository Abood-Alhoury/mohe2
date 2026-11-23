<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScientificProductionEvaluator extends Model
{
    protected $table = 'scientific_production_evaluators';

    protected $fillable = [
        'committee_id',
        'application_id',
        'faculty_member_id',
        'slot_order',
        'is_active_slot',
        'replaced_evaluator_id',
        'evaluator_name_snapshot',
        'evaluator_college_snapshot',
        'sent_at',
        'status',
        'evaluated_at',
        'deadline_exceeded',
        'evaluation_notes',
        'report_file_path',
        'reward_eligible',
        'reward_amount',
        'reward_month',
        'payout_status',
        'paid_at',
        'payout_reference',
    ];

    protected $casts = [
        'is_active_slot' => 'boolean',
        'sent_at' => 'date',
        'evaluated_at' => 'date',
        'deadline_exceeded' => 'boolean',
        'reward_eligible' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function committee()
    {
        return $this->belongsTo(ScientificProductionCommittee::class, 'committee_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function facultyMember()
    {
        return $this->belongsTo(FacultyMember::class, 'faculty_member_id');
    }

    public function replacedEvaluator()
    {
        return $this->belongsTo(self::class, 'replaced_evaluator_id');
    }

    /**
     * بناء نص رسالة الواتساب الرسمية للتكليف وتأكيد الاسم الثلاثي والرقم الوطني وحساب شام كاش
     */
    public function buildAssignmentWhatsappMessage(
        ?string $spec = null,
        ?string $decisionNo = null,
        ?string $decisionDate = null,
        ?string $candidateName = null,
        ?string $candidateGender = null,
        ?string $overrideDocName = null
    ): string {
        $member = $this->facultyMember;
        $committee = $this->committee;
        $candidate = $this->application?->candidate ?? $committee?->application?->candidate;

        $docDisplay = trim((string) ($overrideDocName ?: $this->evaluator_name_snapshot));
        $evalGender = FacultyMember::resolveGender($member?->gender, $docDisplay);
        $titledEvalName = FacultyMember::formatTitledName($evalGender, $docDisplay);
        $cleanTripleName = FacultyMember::stripHonorificPrefix($member?->full_name ?: $docDisplay);

        $candGender = $candidateGender ?: ($candidate?->gender ?? 'ذكر');
        $candTitleWord = ($candGender === 'أنثى') ? 'للدكتورة' : 'للدكتور';
        $candName = trim((string) ($candidateName ?: ($candidate?->full_name ?? '')));
        $specTxt = trim((string) ($spec ?? $committee?->candidate_specialization ?? ''));

        $decNoClean = trim((string) ($decisionNo ?? $committee?->decision_no ?? ''));
        $decDateClean = trim((string) ($decisionDate ?? ($committee?->decision_date?->format('Y-m-d') ?? '')));
        $decTxt = $decNoClean !== ''
            ? "بموجب القرار رقم ({$decNoClean})" . ($decDateClean !== '' ? " تاريخ ({$decDateClean})" : '')
            : ($decDateClean !== '' ? "تاريخ ({$decDateClean})" : '');

        $nationalIdTxt = trim((string) ($member?->national_id ?? '')) ?: 'غير مسجل';
        $shamCashTxt = trim((string) ($member?->sham_cash_account ?? '')) ?: 'غير مسجل';

        return "السلام عليكم {$titledEvalName}، تحية طيبة من مجلس التعليم العالي.\n"
            . "نود إعلامكم بتكليفكم ضمن لجنة فحص الإنتاج العلمي ({$candTitleWord} {$candName}) في اختصاص ({$specTxt})"
            . ($decTxt !== '' ? " {$decTxt}" : '') . ".\n"
            . "يرجى التفضل باستلام الملف وإفادتنا بالتقرير عند إنجاز التقييم.\n\n"
            . "يرجى تأكيد صحة المعلومات التالية الخاصة بكم قبل اعتمادها:\n"
            . "- الاسم الثلاثي: {$cleanTripleName}\n"
            . "- الرقم الوطني: {$nationalIdTxt}\n"
            . "- رقم حساب شام كاش: {$shamCashTxt}\n"
            . "يرجى الرد بتأكيد البيانات أو تزويدنا بأي تعديل لضمان دقة الصرف، ولكم جزيل الشكر.";
    }

    public function getAssignmentWhatsappUrl(
        ?string $spec = null,
        ?string $decisionNo = null,
        ?string $decisionDate = null,
        ?string $candidateName = null,
        ?string $candidateGender = null
    ): ?string {
        $phone = $this->facultyMember?->whatsapp_phone;
        if (!$phone) {
            return null;
        }
        $msg = $this->buildAssignmentWhatsappMessage($spec, $decisionNo, $decisionDate, $candidateName, $candidateGender);
        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg);
    }
}

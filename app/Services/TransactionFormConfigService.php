<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Education;
use App\Models\EducationAttachment;
use App\Models\LookupAttachmentType;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * الخدمة المركزية لإدارة إعدادات المعاملات الست بشكل ديناميكي بالكامل:
 * - تفعيل/إخفاء الحقول الأساسية وضبطها (إجباري / اختياري)
 * - إضافة/حذف حقول نصية إضافية مخصّصة لكل معاملة وفي أي مرحلة
 * - ضبط أحجام المرفقات (MB) وإلزاميتها وتفعيلها، مع إمكانية إضافة/حذف مرفقات إضافية
 * - ضبط اعتماد الذكاء الاصطناعي (AI) على مرفقات الدكتوراه (ملخص الأطروحة / الأطروحة كاملة) عند توليد لجنة الإنتاج العلمي
 */
class TransactionFormConfigService
{
    public const TRACKS = [
        'syrian_masters_applied' => [
            'key'             => 'syrian_masters_applied',
            'label'           => 'الماجستير الداخلي — تطبيقي',
            'short_label'     => 'ماجستير داخلي تطبيقي',
            'fee_syp'         => 10000,
            'supports_ai'     => false,
            'attachment_step' => 5,
            'review_step'     => 6,
            'steps'           => [
                1 => 'المرحلة 1: المعلومات الشخصية',
                2 => 'المرحلة 2: الشهادة الثانوية',
                3 => 'المرحلة 3: الإجازة الجامعية',
                4 => 'المرحلة 4: درجة الماجستير',
            ],
        ],
        'syrian_masters_theoretical' => [
            'key'             => 'syrian_masters_theoretical',
            'label'           => 'الماجستير الداخلي — نظري',
            'short_label'     => 'ماجستير داخلي نظري',
            'fee_syp'         => 10000,
            'supports_ai'     => false,
            'attachment_step' => 5,
            'review_step'     => 6,
            'steps'           => [
                1 => 'المرحلة 1: المعلومات الشخصية',
                2 => 'المرحلة 2: الشهادة الثانوية',
                3 => 'المرحلة 3: الإجازة الجامعية',
                4 => 'المرحلة 4: درجة الماجستير والخبرة',
            ],
        ],
        'foreign_masters_applied' => [
            'key'             => 'foreign_masters_applied',
            'label'           => 'الماجستير الخارجي — تطبيقي',
            'short_label'     => 'ماجستير خارجي تطبيقي',
            'fee_syp'         => 10000,
            'supports_ai'     => false,
            'attachment_step' => 6,
            'review_step'     => 7,
            'steps'           => [
                1 => 'المرحلة 1: المعلومات الشخصية',
                2 => 'المرحلة 2: الشهادة الثانوية',
                3 => 'المرحلة 3: الإجازة الجامعية',
                4 => 'المرحلة 4: درجة الماجستير الخارجية',
            ],
        ],
        'syrian_doctorate' => [
            'key'             => 'syrian_doctorate',
            'label'           => 'الدكتوراه السورية (الداخلية)',
            'short_label'     => 'دكتوراه داخلية',
            'fee_syp'         => 20000,
            'supports_ai'     => true,
            'attachment_step' => 6,
            'review_step'     => 7,
            'steps'           => [
                1 => 'المرحلة 1: المعلومات الشخصية',
                2 => 'المرحلة 2: الشهادة الثانوية',
                3 => 'المرحلة 3: الإجازة الجامعية',
                4 => 'المرحلة 4: درجة الماجستير',
                5 => 'المرحلة 5: شهادة الدكتوراه السورية',
            ],
        ],
        'foreign_doctorate' => [
            'key'             => 'foreign_doctorate',
            'label'           => 'الدكتوراه غير السورية (الخارجية)',
            'short_label'     => 'دكتوراه خارجية',
            'fee_syp'         => 20000,
            'supports_ai'     => true,
            'attachment_step' => 7,
            'review_step'     => 8,
            'steps'           => [
                1 => 'المرحلة 1: المعلومات الشخصية',
                2 => 'المرحلة 2: الشهادة الثانوية',
                3 => 'المرحلة 3: الإجازة الجامعية',
                4 => 'المرحلة 4: درجة الماجستير',
                5 => 'المرحلة 5: شهادة الدكتوراه الخارجية',
            ],
        ],
        'faculty_permission' => [
            'key'             => 'faculty_permission',
            'label'           => 'معاملة السماح بالتدريس',
            'short_label'     => 'سماح بالتدريس',
            'fee_syp'         => 20000,
            'supports_ai'     => false,
            'attachment_step' => 4,
            'review_step'     => 5,
            'steps'           => [
                1 => 'المرحلة 1: المعلومات الشخصية',
                2 => 'المرحلة 2: الجامعة الحكومية والرتبة',
                3 => 'المرحلة 3: الشهادات العلمية (الدكتوراه)',
            ],
        ],
    ];

    public const CUSTOM_FIELD_TYPES = [
        'text'     => 'نص قصير',
        'textarea' => 'نص متعدد الأسطر',
        'number'   => 'رقمي',
        'date'     => 'تاريخ',
    ];

    public static function tracks(): array
    {
        return self::TRACKS;
    }

    public static function isValidTrack(string $trackKey): bool
    {
        return array_key_exists($trackKey, self::TRACKS);
    }

    public static function settingKey(string $trackKey): string
    {
        return 'tx_form_config_' . $trackKey;
    }

    /**
     * تحديد مفتاح المعاملة الرسمي انطلاقاً من سجل Application.
     */
    public static function resolveTrackKeyForApplication(Application $application): string
    {
        $typeName = (string) ($application->request_type ?? $application->requestType?->name ?? '');
        $rawId = (int) $application->getRawOriginal('request_type');

        if ($rawId === 4 || str_contains($typeName, 'سماح') || str_contains($typeName, 'هيئة تدريسية')) {
            return 'faculty_permission';
        }
        if ($rawId === 7 || (str_contains($typeName, 'دكتور') && (str_contains($typeName, 'خارج') || str_contains($typeName, 'غير سور')))) {
            return 'foreign_doctorate';
        }
        if ($rawId === 3 || str_contains($typeName, 'دكتور')) {
            return 'syrian_doctorate';
        }
        if ($rawId === 5 || (str_contains($typeName, 'ماجستير') && (str_contains($typeName, 'خارج') || str_contains($typeName, 'غير سور')))) {
            return 'foreign_masters_applied';
        }
        if ($rawId === 2 || (str_contains($typeName, 'ماجستير') && str_contains($typeName, 'نظري'))) {
            return 'syrian_masters_theoretical';
        }

        return 'syrian_masters_applied';
    }

    /**
     * قراءة الإعدادات المدمجة الكاملة (افتراضية + تعديلات الأدمن) لمعاملة محددة.
     */
    public static function getConfig(string $trackKey): array
    {
        if (!self::isValidTrack($trackKey)) {
            $trackKey = 'syrian_masters_applied';
        }

        $meta = self::TRACKS[$trackKey];
        $defaultFields = self::defaultFields($trackKey);
        $defaultAttachments = self::defaultAttachments($trackKey);

        $raw = SiteSetting::get(self::settingKey($trackKey), '');
        $saved = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($saved)) {
            $saved = [];
        }

        $savedFields = is_array($saved['fields'] ?? null) ? $saved['fields'] : [];
        $savedAttachments = is_array($saved['attachments'] ?? null) ? $saved['attachments'] : [];
        $customFields = is_array($saved['custom_fields'] ?? null) ? $saved['custom_fields'] : [];
        $customAttachments = is_array($saved['custom_attachments'] ?? null) ? $saved['custom_attachments'] : [];

        // دمج إعدادات الحقول الأساسية مع ضمان بقاء الحقول الجوهرية (الاسم والرقم الوطني) ظاهرة
        $mergedFields = [];
        foreach ($defaultFields as $fld) {
            $name = $fld['name'];
            $ov = is_array($savedFields[$name] ?? null) ? $savedFields[$name] : [];
            $locked = !empty($fld['locked']);
            $mergedFields[] = [
                'name'     => $name,
                'label'    => $fld['label'],
                'step'     => (int) $fld['step'],
                'locked'   => $locked,
                'enabled'  => $locked ? true : (array_key_exists('enabled', $ov) ? (bool) $ov['enabled'] : (bool) $fld['enabled']),
                'required' => $locked ? true : (array_key_exists('required', $ov) ? (bool) $ov['required'] : (bool) $fld['required']),
                'note'     => $fld['note'] ?? '',
            ];
        }

        // دمج إعدادات المرفقات الأساسية (الحجم بالميغا، الإلزامية، التفعيل، واعتماد AI للدكتوراه)
        $mergedAttachments = [];
        foreach ($defaultAttachments as $att) {
            $name = $att['name'];
            $ov = is_array($savedAttachments[$name] ?? null) ? $savedAttachments[$name] : [];
            $maxMb = isset($ov['max_size_mb']) ? (int) $ov['max_size_mb'] : (int) $att['max_size_mb'];
            $maxMb = max(1, min(50, $maxMb));

            $useForAi = false;
            if (!empty($meta['supports_ai']) && !empty($att['ai_eligible'])) {
                $useForAi = array_key_exists('use_for_ai', $ov)
                    ? (bool) $ov['use_for_ai']
                    : !empty($att['use_for_ai']);
            }

            $mergedAttachments[] = [
                'name'               => $name,
                'label'              => $att['label'],
                'attachment_type_id' => (int) $att['attachment_type_id'],
                'max_size_mb'        => $maxMb,
                'enabled'            => array_key_exists('enabled', $ov) ? (bool) $ov['enabled'] : (bool) $att['enabled'],
                'required'           => array_key_exists('required', $ov) ? (bool) $ov['required'] : (bool) $att['required'],
                'ai_eligible'        => !empty($meta['supports_ai']) && !empty($att['ai_eligible']),
                'use_for_ai'         => $useForAi,
                'note'               => $att['note'] ?? '',
            ];
        }

        // تطبيع الحقول النصية الإضافية
        $cleanCustomFields = [];
        $validSteps = array_keys($meta['steps']);
        $defaultStep = $validSteps[0] ?? 1;
        foreach ($customFields as $cf) {
            if (!is_array($cf)) {
                continue;
            }
            $label = trim((string) ($cf['label'] ?? ''));
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($cf['key'] ?? ''));
            if ($label === '' || $key === '') {
                continue;
            }
            $step = (int) ($cf['step'] ?? $defaultStep);
            if (!in_array($step, $validSteps, true)) {
                $step = $defaultStep;
            }
            $type = array_key_exists((string) ($cf['type'] ?? 'text'), self::CUSTOM_FIELD_TYPES)
                ? (string) $cf['type']
                : 'text';
            $cleanCustomFields[] = [
                'key'         => $key,
                'label'       => $label,
                'step'        => $step,
                'type'        => $type,
                'required'    => !empty($cf['required']),
                'placeholder' => trim((string) ($cf['placeholder'] ?? '')),
            ];
        }

        // تطبيع المرفقات الإضافية المخصّصة
        $cleanCustomAttachments = [];
        foreach ($customAttachments as $ca) {
            if (!is_array($ca)) {
                continue;
            }
            $label = trim((string) ($ca['label'] ?? ''));
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($ca['key'] ?? ''));
            if ($label === '' || $key === '') {
                continue;
            }
            $maxMb = max(1, min(50, (int) ($ca['max_size_mb'] ?? 2)));
            $cleanCustomAttachments[] = [
                'key'         => $key,
                'label'       => $label,
                'max_size_mb' => $maxMb,
                'required'    => !empty($ca['required']),
                'use_for_ai'  => !empty($meta['supports_ai']) && !empty($ca['use_for_ai']),
            ];
        }

        return [
            'track'              => $trackKey,
            'meta'               => $meta,
            'fields'             => $mergedFields,
            'attachments'        => $mergedAttachments,
            'custom_fields'      => $cleanCustomFields,
            'custom_attachments' => $cleanCustomAttachments,
            'has_custom_override'=> !empty($saved),
        ];
    }

    /**
     * حفظ إعدادات معاملة كاملة من صفحة إعدادات الموقع.
     */
    public static function saveConfig(string $trackKey, array $input): array
    {
        if (!self::isValidTrack($trackKey)) {
            throw new \InvalidArgumentException('نوع المعاملة غير صالح.');
        }

        $meta = self::TRACKS[$trackKey];
        $defaultFields = self::defaultFields($trackKey);
        $defaultAttachments = self::defaultAttachments($trackKey);

        $fieldsIn = is_array($input['fields'] ?? null) ? $input['fields'] : [];
        $savedFields = [];
        foreach ($defaultFields as $fld) {
            $name = $fld['name'];
            $locked = !empty($fld['locked']);
            $row = is_array($fieldsIn[$name] ?? null) ? $fieldsIn[$name] : [];
            $enabled = $locked ? true : !empty($row['enabled']);
            $required = $locked ? true : ($enabled && !empty($row['required']));
            $savedFields[$name] = [
                'enabled'  => $enabled,
                'required' => $required,
            ];
        }

        $attsIn = is_array($input['attachments'] ?? null) ? $input['attachments'] : [];
        $savedAttachments = [];
        foreach ($defaultAttachments as $att) {
            $name = $att['name'];
            $row = is_array($attsIn[$name] ?? null) ? $attsIn[$name] : [];
            $enabled = !empty($row['enabled']);
            $required = $enabled && !empty($row['required']);
            $maxMb = max(1, min(50, (int) ($row['max_size_mb'] ?? $att['max_size_mb'])));
            $useForAi = (!empty($meta['supports_ai']) && !empty($att['ai_eligible']) && $enabled)
                ? !empty($row['use_for_ai'])
                : false;

            $savedAttachments[$name] = [
                'enabled'     => $enabled,
                'required'    => $required,
                'max_size_mb' => $maxMb,
                'use_for_ai'  => $useForAi,
            ];
        }

        $validSteps = array_keys($meta['steps']);
        $defaultStep = $validSteps[0] ?? 1;
        $customFieldsIn = is_array($input['custom_fields'] ?? null) ? $input['custom_fields'] : [];
        $savedCustomFields = [];
        $usedFieldKeys = [];
        foreach ($customFieldsIn as $cf) {
            if (!is_array($cf)) {
                continue;
            }
            $label = trim((string) ($cf['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($cf['key'] ?? ''));
            if ($key === '' || isset($usedFieldKeys[$key])) {
                $key = 'cf_' . Str::lower(Str::random(6));
            }
            $usedFieldKeys[$key] = true;

            $step = (int) ($cf['step'] ?? $defaultStep);
            if (!in_array($step, $validSteps, true)) {
                $step = $defaultStep;
            }
            $type = array_key_exists((string) ($cf['type'] ?? 'text'), self::CUSTOM_FIELD_TYPES)
                ? (string) $cf['type']
                : 'text';

            $savedCustomFields[] = [
                'key'         => $key,
                'label'       => mb_substr($label, 0, 140, 'UTF-8'),
                'step'        => $step,
                'type'        => $type,
                'required'    => !empty($cf['required']),
                'placeholder' => mb_substr(trim((string) ($cf['placeholder'] ?? '')), 0, 160, 'UTF-8'),
            ];
        }

        $customAttsIn = is_array($input['custom_attachments'] ?? null) ? $input['custom_attachments'] : [];
        $savedCustomAttachments = [];
        $usedAttKeys = [];
        foreach ($customAttsIn as $ca) {
            if (!is_array($ca)) {
                continue;
            }
            $label = trim((string) ($ca['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($ca['key'] ?? ''));
            if ($key === '' || isset($usedAttKeys[$key])) {
                $key = 'ca_' . Str::lower(Str::random(6));
            }
            $usedAttKeys[$key] = true;

            $savedCustomAttachments[] = [
                'key'         => $key,
                'label'       => mb_substr($label, 0, 160, 'UTF-8'),
                'max_size_mb' => max(1, min(50, (int) ($ca['max_size_mb'] ?? 2))),
                'required'    => !empty($ca['required']),
                'use_for_ai'  => !empty($meta['supports_ai']) && !empty($ca['use_for_ai']),
            ];
        }

        $payload = [
            'fields'             => $savedFields,
            'attachments'        => $savedAttachments,
            'custom_fields'      => $savedCustomFields,
            'custom_attachments' => $savedCustomAttachments,
            'updated_at'         => now()->toDateTimeString(),
        ];

        SiteSetting::set(
            self::settingKey($trackKey),
            json_encode($payload, JSON_UNESCAPED_UNICODE)
        );

        return self::getConfig($trackKey);
    }

    /**
     * استعادة الإعدادات الافتراضية المعتمدة لمعاملة محددة.
     */
    public static function resetConfig(string $trackKey): void
    {
        if (!self::isValidTrack($trackKey)) {
            return;
        }
        SiteSetting::where('key', self::settingKey($trackKey))->delete();
    }

    /**
     * إرجاع قائمة مصادر المرفقات المعتمدة لقراءة الذكاء الاصطناعي لطلب دكتوراه.
     */
    public static function getAiSourceConfigForApplication(Application $application): array
    {
        $trackKey = self::resolveTrackKeyForApplication($application);
        $cfg = self::getConfig($trackKey);

        $typeIds = [];
        $customLabels = [];
        $maxSizeMb = 14;

        foreach ($cfg['attachments'] as $att) {
            if (!empty($att['enabled']) && !empty($att['use_for_ai'])) {
                $typeIds[] = (int) $att['attachment_type_id'];
                if ((int) $att['max_size_mb'] > $maxSizeMb) {
                    $maxSizeMb = (int) $att['max_size_mb'];
                }
            }
        }

        foreach ($cfg['custom_attachments'] as $ca) {
            if (!empty($ca['use_for_ai'])) {
                $customLabels[] = trim((string) $ca['label']);
                if ((int) $ca['max_size_mb'] > $maxSizeMb) {
                    $maxSizeMb = (int) $ca['max_size_mb'];
                }
            }
        }

        return [
            'track'               => $trackKey,
            'attachment_type_ids' => array_values(array_unique($typeIds)),
            'custom_labels'       => array_values(array_unique(array_filter($customLabels))),
            'any_enabled'         => !empty($typeIds) || !empty($customLabels),
            'max_bytes'           => max(15, $maxSizeMb + 2) * 1024 * 1024,
        ];
    }

    /**
     * تكييف قواعد التحقق في Laravel ديناميكياً وفق إعدادات المعاملة (إلزامي/اختياري، أحجام الملفات، الحقول والمرفقات المخصّصة).
     */
    public static function applyToValidationRules(
        string $trackKey,
        array $rules,
        Request $request,
        ?Application $existingApp = null,
        bool $isDraftOrAdmin = false
    ): array {
        $cfg = self::getConfig($trackKey);

        $syriaId = (int) (\App\Models\LookupCountry::where('name', 'سوريا')->value('id') ?? 1);
        $isSyrianHs = !$request->filled('hs_country_id') || (int) $request->input('hs_country_id') === $syriaId;
        $isResidenceExempt = $request->boolean('is_residence_exempt');

        $conditionalHsFields = ['hs_decision_no', 'hs_decision_date'];
        $conditionalHsFiles = ['hs_decision_file', 'file_hs_decision'];
        $conditionalResFiles = ['file_passport', 'file_immigration_movement'];

        // 1. تكييف الحقول الأساسية
        if (!$isDraftOrAdmin) {
            foreach ($cfg['fields'] as $fld) {
                $name = $fld['name'];
                if (!array_key_exists($name, $rules)) {
                    continue;
                }
                $condSkipRequired = ($isSyrianHs && in_array($name, $conditionalHsFields, true));
                if (!$fld['enabled'] || !$fld['required'] || $condSkipRequired) {
                    $rules[$name] = self::makeRuleNullable($rules[$name]);
                } else {
                    $rules[$name] = self::makeRuleRequired($rules[$name]);
                }
            }
        }

        // 2. تكييف أحجام وإلزامية المرفقات الأساسية
        $existingTypeIds = [];
        if ($existingApp) {
            $existingApp->loadMissing('educations.attachments');
            $existingTypeIds = $existingApp->educations
                ->flatMap->attachments
                ->pluck('attachment_type_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();
        }

        foreach ($cfg['attachments'] as $att) {
            $name = $att['name'];
            $maxKb = ((int) $att['max_size_mb']) * 1024;

            if (array_key_exists($name, $rules)) {
                $rules[$name] = self::replaceMaxKbInRule($rules[$name], $maxKb);
                if (!$isDraftOrAdmin) {
                    $alreadyUploaded = in_array((int) $att['attachment_type_id'], $existingTypeIds, true);
                    $condSkipRequired = ($isSyrianHs && in_array($name, $conditionalHsFiles, true))
                        || ($isResidenceExempt && in_array($name, $conditionalResFiles, true));
                    if (!$att['enabled'] || !$att['required'] || $alreadyUploaded || $condSkipRequired) {
                        $rules[$name] = self::makeRuleNullable($rules[$name]);
                    } else {
                        $rules[$name] = self::makeRuleRequired($rules[$name]);
                    }
                }
            } elseif ($request->hasFile($name)) {
                $rules[$name] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxKb;
            }
        }

        // 3. قواعد الحقول النصية الإضافية المخصّصة
        foreach ($cfg['custom_fields'] as $cf) {
            $fieldPath = 'custom_fields.' . $cf['key'];
            $base = match ($cf['type']) {
                'number'   => 'numeric',
                'date'     => 'date',
                'textarea' => 'string|max:2000',
                default    => 'string|max:500',
            };
            $prefix = (!$isDraftOrAdmin && !empty($cf['required'])) ? 'required' : 'nullable';
            $rules[$fieldPath] = $prefix . '|' . $base;
        }

        // 4. قواعد المرفقات الإضافية المخصّصة
        $existingCustomNotes = [];
        if ($existingApp) {
            $existingCustomNotes = $existingApp->educations
                ->flatMap->attachments
                ->where('attachment_type_id', LookupAttachmentType::OTHER_ATTACHMENTS)
                ->pluck('notes')
                ->map(fn ($n) => trim((string) $n))
                ->filter()
                ->all();
        }

        foreach ($cfg['custom_attachments'] as $ca) {
            $inputName = 'custom_file_' . $ca['key'];
            $maxKb = ((int) $ca['max_size_mb']) * 1024;
            $hasExisting = in_array(trim($ca['label']), $existingCustomNotes, true);
            $prefix = (!$isDraftOrAdmin && !empty($ca['required']) && !$hasExisting) ? 'required' : 'nullable';
            $rules[$inputName] = $prefix . '|file|mimes:pdf,jpg,jpeg,png|max:' . $maxKb;
        }

        return $rules;
    }

    /**
     * توليد رسائل خطأ عربية دقيقة متوافقة مع الأحجام والإعدادات الديناميكية للمعاملة.
     */
    public static function dynamicValidationMessages(string $trackKey): array
    {
        $cfg = self::getConfig($trackKey);
        $messages = [];

        foreach ($cfg['attachments'] as $att) {
            $mb = (int) $att['max_size_mb'];
            $messages[$att['name'] . '.max'] = "حجم ملف ({$att['label']}) يجب ألا يتجاوز {$mb} ميغابايت.";
            $messages[$att['name'] . '.required'] = "يرجى إرفاق ({$att['label']}).";
        }

        foreach ($cfg['custom_fields'] as $cf) {
            $messages['custom_fields.' . $cf['key'] . '.required'] = "يرجى تعبئة حقل ({$cf['label']}).";
        }

        foreach ($cfg['custom_attachments'] as $ca) {
            $mb = (int) $ca['max_size_mb'];
            $messages['custom_file_' . $ca['key'] . '.required'] = "يرجى إرفاق ({$ca['label']}).";
            $messages['custom_file_' . $ca['key'] . '.max'] = "حجم ملف ({$ca['label']}) يجب ألا يتجاوز {$mb} ميغابايت.";
        }

        return $messages;
    }

    /**
     * حفظ قيم الحقول النصية المخصّصة وملفات المرفقات الإضافية المخصّصة بعد حفظ الطلب.
     */
    public static function persistCustomInputs(
        string $trackKey,
        Request $request,
        Application $application,
        ?Education $targetEducation = null
    ): void {
        $cfg = self::getConfig($trackKey);

        // 1. حفظ الحقول النصية المخصّصة في applications.custom_fields_data
        $existing = is_array($application->custom_fields_data) ? $application->custom_fields_data : [];
        $submitted = $request->input('custom_fields');

        if (!empty($cfg['custom_fields']) || is_array($submitted)) {
            $merged = $existing;
            foreach ($cfg['custom_fields'] as $cf) {
                $key = $cf['key'];
                if (is_array($submitted) && array_key_exists($key, $submitted)) {
                    $val = trim((string) ($submitted[$key] ?? ''));
                    if ($val === '') {
                        unset($merged[$key]);
                    } else {
                        $merged[$key] = [
                            'key'   => $key,
                            'label' => $cf['label'],
                            'step'  => $cf['step'],
                            'type'  => $cf['type'],
                            'value' => $val,
                        ];
                    }
                }
            }
            $application->custom_fields_data = !empty($merged) ? $merged : null;
            $application->save();
        }

        // 2. حفظ المرفقات الإضافية المخصّصة إن رُفع أي منها
        if (!empty($cfg['custom_attachments'])) {
            if (!$targetEducation) {
                $application->loadMissing('educations');
                $targetEducation = $application->educations->last();
            }

            if ($targetEducation) {
                foreach ($cfg['custom_attachments'] as $ca) {
                    $inputName = 'custom_file_' . $ca['key'];
                    if (!$request->hasFile($inputName)) {
                        continue;
                    }
                    $file = $request->file($inputName);
                    if (!$file || !$file->isValid()) {
                        continue;
                    }

                    $path = $file->store('attachments/' . $application->id, 'public');
                    EducationAttachment::updateOrCreate(
                        [
                            'education_id'       => $targetEducation->id,
                            'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS,
                            'notes'              => $ca['label'],
                        ],
                        [
                            'file_path' => $path,
                        ]
                    );
                }
            }
        }
    }

    private static function makeRuleNullable(string|array $rule): string|array
    {
        if (is_array($rule)) {
            $filtered = array_values(array_filter($rule, static function ($r) {
                return !is_string($r) || !in_array(strtolower($r), ['required', 'nullable'], true);
            }));
            array_unshift($filtered, 'nullable');
            return $filtered;
        }

        $parts = array_filter(explode('|', $rule), static fn ($p) => !in_array(strtolower($p), ['required', 'nullable'], true));
        return 'nullable|' . implode('|', $parts);
    }

    private static function makeRuleRequired(string|array $rule): string|array
    {
        if (is_array($rule)) {
            $filtered = array_values(array_filter($rule, static function ($r) {
                return !is_string($r) || !in_array(strtolower($r), ['required', 'nullable'], true);
            }));
            array_unshift($filtered, 'required');
            return $filtered;
        }

        $parts = array_filter(explode('|', $rule), static fn ($p) => !in_array(strtolower($p), ['required', 'nullable'], true));
        return 'required|' . implode('|', $parts);
    }

    private static function replaceMaxKbInRule(string|array $rule, int $maxKb): string|array
    {
        if (is_array($rule)) {
            $replaced = false;
            $out = [];
            foreach ($rule as $item) {
                if (is_string($item) && str_starts_with(strtolower($item), 'max:')) {
                    $out[] = 'max:' . $maxKb;
                    $replaced = true;
                } else {
                    $out[] = $item;
                }
            }
            if (!$replaced) {
                $out[] = 'max:' . $maxKb;
            }
            return $out;
        }

        if (preg_match('/\bmax:\d+/i', $rule)) {
            return (string) preg_replace('/\bmax:\d+/i', 'max:' . $maxKb, $rule);
        }
        return $rule . '|max:' . $maxKb;
    }

    /**
     * الكتالوج الافتراضي للحقول الأساسية لكل معاملة (مطابق تماماً للمواصفات الحكومية المعتمدة).
     */
    private static function defaultFields(string $trackKey): array
    {
        $personalCommon = [
            ['name' => 'full_name',      'label' => 'اسم المرشح (الاسم والكنية)', 'step' => 1, 'required' => true,  'enabled' => true, 'locked' => true],
            ['name' => 'father_name',    'label' => 'اسم الأب',                   'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'mother_name',    'label' => 'اسم الأم',                   'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'nationality_id', 'label' => 'الجنسية',                    'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'national_id',    'label' => 'الرقم الوطني أو رقم جواز السفر', 'step' => 1, 'required' => true, 'enabled' => true, 'locked' => true],
            ['name' => 'dob',            'label' => 'تاريخ الميلاد',              'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'gender',         'label' => 'الجنس',                      'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'email',          'label' => 'البريد الإلكتروني',          'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'mobile',         'label' => 'الهاتف المحمول (10 خانات)',  'step' => 1, 'required' => true,  'enabled' => true],
            ['name' => 'phone',          'label' => 'الهاتف الأرضي',              'step' => 1, 'required' => false, 'enabled' => true],
            ['name' => 'address',        'label' => 'عنوان الإقامة الحالي بالتفصيل', 'step' => 1, 'required' => true, 'enabled' => true],
            ['name' => 'req_no',         'label' => 'رقم كتاب طلب التقييم الصادر عن الجامعة', 'step' => 1, 'required' => true, 'enabled' => true],
            ['name' => 'req_date',       'label' => 'تاريخ كتاب طلب التقييم',     'step' => 1, 'required' => true,  'enabled' => true],
        ];

        if (in_array($trackKey, ['syrian_masters_applied', 'syrian_masters_theoretical', 'syrian_doctorate'], true)) {
            array_splice($personalCommon, 6, 0, [
                ['name' => 'job_title', 'label' => 'الوظيفة الحالية للمرشح', 'step' => 1, 'required' => true, 'enabled' => true],
            ]);
        }

        if ($trackKey === 'faculty_permission') {
            return array_merge($personalCommon, [
                // المرحلة 2: الجامعة الحكومية
                ['name' => 'gov_university_id',          'label' => 'الجامعة الحكومية السورية التابع لها', 'step' => 2, 'required' => true, 'enabled' => true],
                ['name' => 'academic_rank',              'label' => 'الرتبة / الصفة الأكاديمية',           'step' => 2, 'required' => true, 'enabled' => true],
                ['name' => 'gov_faculty',                'label' => 'الكلية التابع لها بالجامعة الحكومية', 'step' => 2, 'required' => true, 'enabled' => true],
                ['name' => 'gov_department',             'label' => 'القسم التابع له بالجامعة الحكومية',   'step' => 2, 'required' => true, 'enabled' => true],
                // المرحلة 3: الشهادات العلمية (الدكتوراه)
                ['name' => 'phd_country_id',             'label' => 'الدولة المانحة لشهادة الدكتوراه',     'step' => 3, 'required' => true, 'enabled' => true],
                ['name' => 'phd_faculty',                'label' => 'الكلية المانحة للدكتوراه',            'step' => 3, 'required' => true, 'enabled' => true],
                ['name' => 'phd_department',             'label' => 'القسم (الدكتوراه)',                   'step' => 3, 'required' => true, 'enabled' => true],
                ['name' => 'phd_general_specialization', 'label' => 'الاختصاص العام',                      'step' => 3, 'required' => true, 'enabled' => true],
                ['name' => 'phd_specialization',         'label' => 'الاختصاص الدقيق',                     'step' => 3, 'required' => true, 'enabled' => true],
                ['name' => 'phd_grant_date',             'label' => 'تاريخ / سنة منح شهادة الدكتوراه',     'step' => 3, 'required' => true, 'enabled' => true],
            ]);
        }

        $highSchool = [
            ['name' => 'hs_country_id', 'label' => 'دولة الحصول على الشهادة الثانوية', 'step' => 2, 'required' => true, 'enabled' => true],
            ['name' => 'hs_type',       'label' => 'نوع البكالوريا',                   'step' => 2, 'required' => true, 'enabled' => true],
            ['name' => 'hs_grant_date', 'label' => 'تاريخ الحصول على الشهادة (العام)', 'step' => 2, 'required' => true, 'enabled' => true],
        ];
        if (in_array($trackKey, ['syrian_masters_applied', 'syrian_masters_theoretical', 'foreign_masters_applied'], true)) {
            $highSchool[] = ['name' => 'hs_decision_no',   'label' => 'رقم قرار معادلة الشهادة الثانوية',   'step' => 2, 'required' => true, 'enabled' => true, 'note' => 'للثانوية غير السورية'];
            $highSchool[] = ['name' => 'hs_decision_date', 'label' => 'تاريخ قرار معادلة الشهادة الثانوية', 'step' => 2, 'required' => true, 'enabled' => true, 'note' => 'للثانوية غير السورية'];
        }

        $bachelorSpecName = in_array($trackKey, ['syrian_doctorate', 'foreign_doctorate'], true)
            ? 'ba_general_specialization'
            : 'ba_specialization';

        $bachelor = [
            ['name' => 'ba_country_id',   'label' => 'الدولة المانحة للإجازة', 'step' => 3, 'required' => true,  'enabled' => true],
            ['name' => 'ba_faculty',      'label' => 'الكلية (الإجازة)',       'step' => 3, 'required' => true,  'enabled' => true],
            ['name' => 'ba_department',   'label' => 'القسم (الإجازة)',        'step' => 3, 'required' => true,  'enabled' => true],
            ['name' => $bachelorSpecName, 'label' => 'الاختصاص (الإجازة)',     'step' => 3, 'required' => false, 'enabled' => true],
            ['name' => 'ba_rank',         'label' => 'التقدير (الإجازة)',      'step' => 3, 'required' => true,  'enabled' => true],
            ['name' => 'ba_grant_date',   'label' => 'تاريخ الحصول على الدرجة', 'step' => 3, 'required' => true, 'enabled' => true],
        ];

        if (in_array($trackKey, ['syrian_masters_applied', 'syrian_masters_theoretical'], true)) {
            $master = [
                ['name' => 'ma_university_id',          'label' => 'الجامعة المانحة للماجستير',         'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_faculty',                'label' => 'الكلية (الماجستير)',                 'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_department',             'label' => 'القسم (الماجستير)',                  'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_general_specialization', 'label' => 'الاختصاص العام (الماجستير)',         'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_specialization',         'label' => 'الاختصاص الدقيق (الماجستير)',        'step' => 4, 'required' => false, 'enabled' => true],
                ['name' => 'ma_supervisor',             'label' => 'اسم الأستاذ المشرف',                 'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_rank',                   'label' => 'التقدير (الماجستير)',                'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_registration_date',      'label' => 'تاريخ التسجيل بالدرجة',              'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_defense_date',           'label' => 'تاريخ المناقشة',                     'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_grant_date',             'label' => 'تاريخ منح الدرجة',                   'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_thesis_title',           'label' => 'عنوان رسالة الماجستير بالتفصيل',     'step' => 4, 'required' => true,  'enabled' => true],
            ];
            return array_merge($personalCommon, $highSchool, $bachelor, $master);
        }

        if ($trackKey === 'foreign_masters_applied') {
            $master = [
                ['name' => 'ma_country_id',             'label' => 'بلد الحصول على درجة الماجستير',      'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_university_other',       'label' => 'الجامعة المانحة للماجستير',          'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_faculty',                'label' => 'الكلية (الماجستير)',                 'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_department',             'label' => 'القسم (الماجستير)',                  'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_general_specialization', 'label' => 'الاختصاص العام (الماجستير)',         'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_specialization',         'label' => 'الاختصاص الدقيق (الماجستير)',        'step' => 4, 'required' => false, 'enabled' => true],
                ['name' => 'ma_supervisor',             'label' => 'اسم الأستاذ المشرف',                 'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_rank',                   'label' => 'التقدير (الماجستير)',                'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_registration_date',      'label' => 'تاريخ التسجيل بالدرجة',              'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_defense_date',           'label' => 'تاريخ المناقشة',                     'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_grant_date',             'label' => 'تاريخ منح الدرجة',                   'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_thesis_title',           'label' => 'عنوان رسالة الماجستير بالتفصيل',     'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_study_system',           'label' => 'نظام الدراسة بالماجستير',            'step' => 4, 'required' => false, 'enabled' => true],
                ['name' => 'ma_study_language',         'label' => 'لغة الدراسة',                        'step' => 4, 'required' => false, 'enabled' => true],
                ['name' => 'ma_duration_years',         'label' => 'المدة المقررة للدراسة (سنوات)',      'step' => 4, 'required' => false, 'enabled' => true],
            ];
            return array_merge($personalCommon, $highSchool, $bachelor, $master);
        }

        if ($trackKey === 'syrian_doctorate') {
            $master = [
                ['name' => 'ma_country_id',             'label' => 'دولة الماجستير',              'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_department',             'label' => 'القسم (الماجستير)',           'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_general_specialization', 'label' => 'الاختصاص العام (الماجستير)',  'step' => 4, 'required' => true,  'enabled' => true],
                ['name' => 'ma_specialization',         'label' => 'الاختصاص الدقيق (الماجستير)', 'step' => 4, 'required' => false, 'enabled' => true],
                ['name' => 'ma_grant_date',             'label' => 'تاريخ منح الماجستير',         'step' => 4, 'required' => true,  'enabled' => true],
            ];
            $phd = [
                ['name' => 'phd_university_id',          'label' => 'الجامعة السورية الحكومية المانحة للدكتوراه', 'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_faculty',                'label' => 'الكلية (الدكتوراه)',                         'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_department',             'label' => 'القسم (الدكتوراه)',                          'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_general_specialization', 'label' => 'الاختصاص العام (الدكتوراه)',                 'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_specialization',         'label' => 'الاختصاص الدقيق (الدكتوراه)',                'step' => 5, 'required' => false, 'enabled' => true],
                ['name' => 'phd_rank',                   'label' => 'التقدير (الدكتوراه)',                        'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_registration_date',      'label' => 'تاريخ التسجيل بالدكتوراه',                   'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_defense_date',           'label' => 'تاريخ المناقشة',                             'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_grant_date',             'label' => 'تاريخ منح الدرجة',                           'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_supervisor',             'label' => 'اسم الأستاذ المشرف على الدكتوراه',           'step' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'phd_thesis_title',           'label' => 'عنوان أطروحة الدكتوراه',                     'step' => 5, 'required' => true,  'enabled' => true],
            ];
            return array_merge($personalCommon, $highSchool, $bachelor, $master, $phd);
        }

        // foreign_doctorate
        $master = [
            ['name' => 'ma_country_id',             'label' => 'دولة الماجستير',              'step' => 4, 'required' => true,  'enabled' => true],
            ['name' => 'ma_faculty',                'label' => 'الكلية (الماجستير)',          'step' => 4, 'required' => true,  'enabled' => true],
            ['name' => 'ma_department',             'label' => 'القسم (الماجستير)',           'step' => 4, 'required' => true,  'enabled' => true],
            ['name' => 'ma_general_specialization', 'label' => 'الاختصاص العام (الماجستير)',  'step' => 4, 'required' => true,  'enabled' => true],
            ['name' => 'ma_specialization',         'label' => 'الاختصاص الدقيق (الماجستير)', 'step' => 4, 'required' => false, 'enabled' => true],
            ['name' => 'ma_rank',                   'label' => 'التقدير (الماجستير)',         'step' => 4, 'required' => true,  'enabled' => true],
            ['name' => 'ma_grant_date',             'label' => 'تاريخ منح الماجستير',         'step' => 4, 'required' => true,  'enabled' => true],
        ];
        $phd = [
            ['name' => 'phd_country_id',             'label' => 'بلد الحصول على الدكتوراه',          'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_university_other',       'label' => 'الجامعة المانحة للدكتوراه',         'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_faculty',                'label' => 'الكلية (الدكتوراه)',                'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_department',             'label' => 'القسم (الدكتوراه)',                 'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_general_specialization', 'label' => 'الاختصاص العام (الدكتوراه)',        'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_specialization',         'label' => 'الاختصاص الدقيق (الدكتوراه)',       'step' => 5, 'required' => false, 'enabled' => true],
            ['name' => 'phd_rank',                   'label' => 'التقدير (الدكتوراه)',               'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_registration_date',      'label' => 'تاريخ التسجيل بالدكتوراه',          'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_defense_date',           'label' => 'تاريخ المناقشة',                    'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_grant_date',             'label' => 'تاريخ منح الدرجة',                  'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_supervisor',             'label' => 'اسم الأستاذ المشرف على الدكتوراه',  'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_thesis_title',           'label' => 'عنوان أطروحة الدكتوراه',            'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_study_system',           'label' => 'نظام الدراسة بالدكتوراه',           'step' => 5, 'required' => true,  'enabled' => true],
            ['name' => 'phd_study_language',         'label' => 'لغة الدراسة',                       'step' => 5, 'required' => true,  'enabled' => true],
        ];
        return array_merge($personalCommon, $highSchool, $bachelor, $master, $phd);
    }

    /**
     * الكتالوج الافتراضي للمرفقات وأحجامها (MB) وإلزاميتها وإعداد الذكاء الاصطناعي لكل معاملة.
     */
    private static function defaultAttachments(string $trackKey): array
    {
        if ($trackKey === 'syrian_masters_applied' || $trackKey === 'syrian_masters_theoretical') {
            $base = [
                ['name' => 'file_national_id',          'label' => 'صورة عن الهوية الشخصية أو جواز السفر',                    'attachment_type_id' => LookupAttachmentType::ID_OR_PASSPORT,           'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_hs_cert',              'label' => 'نسخة مصدقة عن الشهادة الثانوية',                          'attachment_type_id' => LookupAttachmentType::HIGH_SCHOOL_CERT,         'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'hs_decision_file',          'label' => 'صورة عن قرار معادلة الشهادة الثانوية (إن كانت غير سورية)', 'attachment_type_id' => LookupAttachmentType::HIGH_SCHOOL_EQUIVALENCE,  'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_ba_cert',              'label' => 'مصدقة الإجازة الجامعية الأولى',                           'attachment_type_id' => LookupAttachmentType::BACHELOR_CERT,            'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_ma_cert',              'label' => 'نسخة مصدقة عن شهادة الماجستير',                           'attachment_type_id' => LookupAttachmentType::MASTER_CERT,              'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_ma_council_decisions', 'label' => 'صور عن قرارات مجلس الجامعة (التسجيل والمناقشة والمنح)',   'attachment_type_id' => LookupAttachmentType::MASTER_COUNCIL_DECISIONS, 'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_thesis_summary',       'label' => 'ملخص رسالة الماجستير باللغة العربية إلكترونياً',          'attachment_type_id' => LookupAttachmentType::MASTER_THESIS_SUMMARY,    'max_size_mb' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'file_payment',              'label' => 'إيصال تسديد رسم تعادل الماجستير (10,000 ل.س جديدة)',      'attachment_type_id' => LookupAttachmentType::MASTER_FEE_RECEIPT,       'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_cv',                   'label' => 'السيرة الذاتية للمرشح',                                   'attachment_type_id' => LookupAttachmentType::CANDIDATE_CV,             'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_uni_request',          'label' => 'طلب الجامعة للتعادل (كتاب طلب التقويم)',                  'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,       'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_icdl_cert',            'label' => 'شهادة ICDL',                                              'attachment_type_id' => LookupAttachmentType::ICDL_CERT,                'max_size_mb' => 2, 'required' => false, 'enabled' => true],
                ['name' => 'file_lang_cert',            'label' => 'شهادة اللغة الإنكليزية',                                  'attachment_type_id' => LookupAttachmentType::ENGLISH_CERT,             'max_size_mb' => 2, 'required' => false, 'enabled' => true],
                ['name' => 'file_nat_library_receipt',  'label' => 'إيصال المكتبة الوطنية لاستلام الرسالة',                   'attachment_type_id' => LookupAttachmentType::NATIONAL_LIBRARY_RECEIPT, 'max_size_mb' => 2, 'required' => false, 'enabled' => true],
            ];
            if ($trackKey === 'syrian_masters_theoretical') {
                $base[] = ['name' => 'file_contracts',    'label' => 'صور العقود التدريسية المصدقة (سنتان فأكثر)',       'attachment_type_id' => LookupAttachmentType::TEACHING_CONTRACTS,       'max_size_mb' => 2, 'required' => true, 'enabled' => true];
                $base[] = ['name' => 'file_salary_slips', 'label' => 'كشوفات الرواتب أو التحويلات البنكية المصدقة',      'attachment_type_id' => LookupAttachmentType::SALARY_SLIPS,             'max_size_mb' => 5, 'required' => true, 'enabled' => true];
                $base[] = ['name' => 'file_exp_cert',     'label' => 'وثائق وشهادات الخبرة التدريسية',                  'attachment_type_id' => LookupAttachmentType::TEACHING_EXPERIENCE_CERT, 'max_size_mb' => 2, 'required' => true, 'enabled' => true];
            }
            $base[] = ['name' => 'file_other_attachments', 'label' => 'مرفقات أخرى', 'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS, 'max_size_mb' => 2, 'required' => false, 'enabled' => true];
            return $base;
        }

        if ($trackKey === 'foreign_masters_applied') {
            return [
                ['name' => 'file_national_id',          'label' => 'صورة عن الهوية الشخصية أو جواز السفر',                    'attachment_type_id' => LookupAttachmentType::ID_OR_PASSPORT,           'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_secondary_cert',       'label' => 'نسخة مصدقة عن الشهادة الثانوية',                          'attachment_type_id' => LookupAttachmentType::HIGH_SCHOOL_CERT,         'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_hs_decision',          'label' => 'صورة عن قرار معادلة الشهادة الثانوية (إن كانت غير سورية)', 'attachment_type_id' => LookupAttachmentType::HIGH_SCHOOL_EQUIVALENCE,  'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_bachelor_cert',        'label' => 'مصدقة الإجازة الجامعية الأولى',                           'attachment_type_id' => LookupAttachmentType::BACHELOR_CERT,            'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_master_cert',          'label' => 'نسخة مصدقة عن شهادة الماجستير',                           'attachment_type_id' => LookupAttachmentType::MASTER_CERT,              'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_reg_defense_doc',      'label' => 'صور عن قرارات مجلس الجامعة (التسجيل والمناقشة والمنح)',   'attachment_type_id' => LookupAttachmentType::MASTER_COUNCIL_DECISIONS, 'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_thesis_abstract',      'label' => 'ملخص رسالة الماجستير باللغة العربية إلكترونياً',          'attachment_type_id' => LookupAttachmentType::MASTER_THESIS_SUMMARY,    'max_size_mb' => 5, 'required' => true,  'enabled' => true],
                ['name' => 'file_fees_receipt',         'label' => 'إيصال تسديد رسم تعادل الماجستير (10,000 ل.س جديدة)',      'attachment_type_id' => LookupAttachmentType::MASTER_FEE_RECEIPT,       'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_cv',                   'label' => 'السيرة الذاتية للمرشح',                                   'attachment_type_id' => LookupAttachmentType::CANDIDATE_CV,             'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_uni_request',          'label' => 'طلب الجامعة للتعادل (كتاب طلب التقويم)',                  'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,       'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_passport',             'label' => 'جواز السفر مع صفحات الأختام',                             'attachment_type_id' => LookupAttachmentType::PASSPORT_WITH_STAMPS,     'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_immigration_movement', 'label' => 'بيان حركة من الهجرة والجوازات',                           'attachment_type_id' => LookupAttachmentType::IMMIGRATION_MOVEMENT,     'max_size_mb' => 2, 'required' => true,  'enabled' => true],
                ['name' => 'file_icdl_cert',            'label' => 'شهادة ICDL',                                              'attachment_type_id' => LookupAttachmentType::ICDL_CERT,                'max_size_mb' => 2, 'required' => false, 'enabled' => true],
                ['name' => 'file_english_cert',         'label' => 'شهادة اللغة الإنكليزية',                                  'attachment_type_id' => LookupAttachmentType::ENGLISH_CERT,             'max_size_mb' => 2, 'required' => false, 'enabled' => true],
                ['name' => 'file_library_receipt',      'label' => 'إيصال المكتبة الوطنية لاستلام الرسالة',                   'attachment_type_id' => LookupAttachmentType::NATIONAL_LIBRARY_RECEIPT, 'max_size_mb' => 2, 'required' => false, 'enabled' => true],
                ['name' => 'file_other_attachments',    'label' => 'مرفقات أخرى',                                             'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS,        'max_size_mb' => 2, 'required' => false, 'enabled' => true],
            ];
        }

        if ($trackKey === 'syrian_doctorate') {
            return [
                ['name' => 'file_national_id',           'label' => 'صورة عن الهوية الشخصية أو جواز السفر',                    'attachment_type_id' => LookupAttachmentType::ID_OR_PASSPORT,           'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_hs_cert',               'label' => 'نسخة مصدقة عن الشهادة الثانوية',                          'attachment_type_id' => LookupAttachmentType::HIGH_SCHOOL_CERT,         'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_ba_cert',               'label' => 'مصدقة الإجازة الجامعية الأولى',                           'attachment_type_id' => LookupAttachmentType::BACHELOR_CERT,            'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_ma_cert',               'label' => 'نسخة مصدقة عن شهادة الماجستير',                           'attachment_type_id' => LookupAttachmentType::MASTER_CERT,              'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'ma_decision_file',           'label' => 'صورة عن قرار معادلة الماجستير (إن وُجد)',                 'attachment_type_id' => LookupAttachmentType::MASTER_EQUIVALENCE,       'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_phd_cert',              'label' => 'صورة عن شهادة الدكتوراه',                                 'attachment_type_id' => LookupAttachmentType::PHD_CERT,                 'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_phd_council_decisions', 'label' => 'صور عن قرارات مجلس الجامعة للدكتوراه (تسجيل/مناقشة/منح)', 'attachment_type_id' => LookupAttachmentType::PHD_COUNCIL_DECISIONS,    'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_thesis_summary',        'label' => 'ملخص أطروحة الدكتوراه',                                   'attachment_type_id' => LookupAttachmentType::PHD_THESIS_SUMMARY,       'max_size_mb' => 5,  'required' => true,  'enabled' => true, 'ai_eligible' => true, 'use_for_ai' => true],
                ['name' => 'file_phd_full_thesis',       'label' => 'أطروحة الدكتوراه كاملة',                                  'attachment_type_id' => LookupAttachmentType::PHD_FULL_THESIS,          'max_size_mb' => 10, 'required' => true,  'enabled' => true, 'ai_eligible' => true, 'use_for_ai' => false],
                ['name' => 'file_fees_receipt',          'label' => 'إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة)',      'attachment_type_id' => LookupAttachmentType::PHD_FEE_RECEIPT,          'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_cv',                    'label' => 'السيرة الذاتية للمرشح',                                   'attachment_type_id' => LookupAttachmentType::CANDIDATE_CV,             'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_uni_request',           'label' => 'طلب الجامعة للتعادل (كتاب طلب التقويم)',                  'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,       'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_icdl',                  'label' => 'شهادة ICDL',                                              'attachment_type_id' => LookupAttachmentType::ICDL_CERT,                'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_english_test',          'label' => 'شهادة اللغة الإنكليزية',                                  'attachment_type_id' => LookupAttachmentType::ENGLISH_CERT,             'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_library_receipt',       'label' => 'إيصال المكتبة الوطنية لاستلام الرسالة',                   'attachment_type_id' => LookupAttachmentType::NATIONAL_LIBRARY_RECEIPT, 'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_phd_transcript',        'label' => 'كشف علامات الدكتوراه',                                    'attachment_type_id' => LookupAttachmentType::PHD_TRANSCRIPT,           'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_other_attachments',     'label' => 'مرفقات أخرى',                                             'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS,        'max_size_mb' => 2,  'required' => false, 'enabled' => true],
            ];
        }

        if ($trackKey === 'foreign_doctorate') {
            return [
                ['name' => 'file_national_id',           'label' => 'صورة عن الهوية الشخصية أو جواز السفر',                    'attachment_type_id' => LookupAttachmentType::ID_OR_PASSPORT,           'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_secondary_cert',        'label' => 'نسخة مصدقة عن الشهادة الثانوية',                          'attachment_type_id' => LookupAttachmentType::HIGH_SCHOOL_CERT,         'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_bachelor_cert',         'label' => 'مصدقة الإجازة الجامعية الأولى',                           'attachment_type_id' => LookupAttachmentType::BACHELOR_CERT,            'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_master_cert',           'label' => 'نسخة مصدقة عن شهادة الماجستير',                           'attachment_type_id' => LookupAttachmentType::MASTER_CERT,              'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_ma_decision',           'label' => 'صورة عن قرار معادلة الماجستير (إن وُجد)',                 'attachment_type_id' => LookupAttachmentType::MASTER_EQUIVALENCE,       'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_phd_cert',              'label' => 'صورة عن شهادة الدكتوراه',                                 'attachment_type_id' => LookupAttachmentType::PHD_CERT,                 'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_phd_council_decisions', 'label' => 'صور عن قرارات مجلس الجامعة للدكتوراه (تسجيل/مناقشة/منح)', 'attachment_type_id' => LookupAttachmentType::PHD_COUNCIL_DECISIONS,    'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_thesis_summary',        'label' => 'ملخص أطروحة الدكتوراه',                                   'attachment_type_id' => LookupAttachmentType::PHD_THESIS_SUMMARY,       'max_size_mb' => 5,  'required' => true,  'enabled' => true, 'ai_eligible' => true, 'use_for_ai' => true],
                ['name' => 'file_phd_full_thesis',       'label' => 'أطروحة الدكتوراه كاملة',                                  'attachment_type_id' => LookupAttachmentType::PHD_FULL_THESIS,          'max_size_mb' => 10, 'required' => true,  'enabled' => true, 'ai_eligible' => true, 'use_for_ai' => false],
                ['name' => 'file_fees_receipt',          'label' => 'إيصال تسديد رسم تعادل الدكتوراه (20,000 ل.س جديدة)',      'attachment_type_id' => LookupAttachmentType::PHD_FEE_RECEIPT,          'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_cv',                    'label' => 'السيرة الذاتية للمرشح',                                   'attachment_type_id' => LookupAttachmentType::CANDIDATE_CV,             'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_uni_request',           'label' => 'طلب الجامعة للتعادل (كتاب طلب التقويم)',                  'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,       'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_passport',              'label' => 'جواز السفر مع صفحات الأختام',                             'attachment_type_id' => LookupAttachmentType::PASSPORT_WITH_STAMPS,     'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_immigration_movement',  'label' => 'بيان حركة من الهجرة والجوازات',                           'attachment_type_id' => LookupAttachmentType::IMMIGRATION_MOVEMENT,     'max_size_mb' => 2,  'required' => true,  'enabled' => true],
                ['name' => 'file_icdl_cert',             'label' => 'شهادة ICDL',                                              'attachment_type_id' => LookupAttachmentType::ICDL_CERT,                'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_english_cert',          'label' => 'شهادة اللغة الإنكليزية',                                  'attachment_type_id' => LookupAttachmentType::ENGLISH_CERT,             'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_library_receipt',       'label' => 'إيصال المكتبة الوطنية لاستلام الرسالة',                   'attachment_type_id' => LookupAttachmentType::NATIONAL_LIBRARY_RECEIPT, 'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_phd_transcript',        'label' => 'كشف علامات الدكتوراه',                                    'attachment_type_id' => LookupAttachmentType::PHD_TRANSCRIPT,           'max_size_mb' => 2,  'required' => false, 'enabled' => true],
                ['name' => 'file_other_attachments',     'label' => 'مرفقات أخرى',                                             'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS,        'max_size_mb' => 2,  'required' => false, 'enabled' => true],
            ];
        }

        // faculty_permission
        return [
            ['name' => 'file_id_card',           'label' => 'صورة عن الهوية الشخصية أو جواز السفر',                    'attachment_type_id' => LookupAttachmentType::ID_OR_PASSPORT,                   'max_size_mb' => 2, 'required' => true,  'enabled' => true],
            ['name' => 'file_phd_cert',          'label' => 'صورة عن شهادة الدكتوراه',                                 'attachment_type_id' => LookupAttachmentType::PHD_CERT,                         'max_size_mb' => 2, 'required' => true,  'enabled' => true],
            ['name' => 'file_ma_cert',           'label' => 'صورة عن شهادة الماجستير',                                 'attachment_type_id' => LookupAttachmentType::MASTER_CERT,                      'max_size_mb' => 2, 'required' => true,  'enabled' => true],
            ['name' => 'file_service_statement', 'label' => 'بيان وضع أو بطاقة ذاتية من الجامعة الحكومية',             'attachment_type_id' => LookupAttachmentType::GOV_UNIVERSITY_SERVICE_STATEMENT, 'max_size_mb' => 2, 'required' => true,  'enabled' => true],
            ['name' => 'file_payment',           'label' => 'إيصال تسديد رسم السماح بالتدريس (20,000 ل.س جديدة)',      'attachment_type_id' => LookupAttachmentType::FACULTY_PERMISSION_FEE_RECEIPT,   'max_size_mb' => 2, 'required' => true,  'enabled' => true],
            ['name' => 'file_uni_request',       'label' => 'طلب الجامعة للتعادل (كتاب طلب التقويم)',                  'attachment_type_id' => LookupAttachmentType::UNIVERSITY_REQUEST,               'max_size_mb' => 2, 'required' => true,  'enabled' => true],
            ['name' => 'file_other_attachments', 'label' => 'مرفقات أخرى',                                             'attachment_type_id' => LookupAttachmentType::OTHER_ATTACHMENTS,                'max_size_mb' => 2, 'required' => false, 'enabled' => true],
        ];
    }
}

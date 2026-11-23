<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScientificProductionCommittee extends Model
{
    protected $table = 'scientific_production_committees';

    protected $fillable = [
        'application_id',
        'round_number',
        'decision_no',
        'decision_date',
        'numeral_style',
        'candidate_specialization',
        'status',
        'appeal_request_no',
        'appeal_request_date',
        'appeal_file_path',
        'signed_decision_file_path',
        'generated_zip_path',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'decision_date' => 'date',
        'appeal_request_date' => 'date',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function evaluators()
    {
        return $this->hasMany(ScientificProductionEvaluator::class, 'committee_id')
            ->orderBy('slot_order')
            ->orderBy('id');
    }

    public function activeEvaluators()
    {
        return $this->hasMany(ScientificProductionEvaluator::class, 'committee_id')
            ->where('is_active_slot', true)
            ->orderBy('slot_order');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

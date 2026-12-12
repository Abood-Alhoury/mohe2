<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationCommitteeMember extends Model
{
    protected $table = 'application_committee_members';

    protected $fillable = [
        'application_id',
        'committee_id',
        'faculty_member_id',
        'evaluator_name_snapshot',
        'evaluator_college_snapshot',
        'slot_order',
        'role_type',
        'ai_reason',
        'apology_reason',
        'replaced_by_member_id',
        'replaced_by_name',
        'apologized_at',
        'recorded_by',
    ];

    protected $casts = [
        'apologized_at' => 'datetime',
        'slot_order'    => 'integer',
    ];

    public function replacedByMember()
    {
        return $this->belongsTo(FacultyMember::class, 'replaced_by_member_id');
    }

    public function recordedByUser()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function committee()
    {
        return $this->belongsTo(ScientificProductionCommittee::class, 'committee_id');
    }

    public function facultyMember()
    {
        return $this->belongsTo(FacultyMember::class, 'faculty_member_id');
    }
}

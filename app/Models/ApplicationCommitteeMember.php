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
        'role_type',
        'ai_reason',
        'apology_reason',
    ];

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

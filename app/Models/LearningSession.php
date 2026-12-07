<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LearningSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_code',
        'student_id',
        'question_id',
        'mode',
        'level',
        'total_questions',
        'current_question_index',
        'question_ids',
        'board_slots_state',
        'status',
        'score',
        'duration_seconds',
        'feedback_note',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'question_ids'      => 'array',
        'board_slots_state' => 'array',
        'started_at'        => 'datetime',
        'ended_at'          => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function logs()
    {
        return $this->hasMany(CardActivityLog::class);
    }
}
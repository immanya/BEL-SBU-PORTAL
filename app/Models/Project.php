<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sbu_id', 'department_id', 'project_manager_id', 'created_by',
        'code', 'name', 'description', 'status', 'priority',
        'progress_percent', 'start_date', 'target_end_date', 'actual_end_date',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_end_date' => 'date',
            'actual_end_date' => 'date',
            'progress_percent' => 'integer',
        ];
    }

    public function sbu(): BelongsTo { return $this->belongsTo(Sbu::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'project_manager_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function members(): BelongsToMany { return $this->belongsToMany(User::class, 'project_members')->withPivot('member_role', 'joined_at')->withTimestamps(); }
    public function milestones(): HasMany { return $this->hasMany(Milestone::class)->orderBy('sort_order'); }
    public function tasks(): HasMany { return $this->hasMany(Task::class); }
}

<?php

namespace App\Models;

use App\Enums\ApprovablesEnum;
use App\Enums\PermissionEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @mixin IdeHelperApproval
 */
class Approval extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'approvals';

    protected $guarded = ['id'];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return ['rejected_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Approving (by any route, including the bulk actions) supersedes an earlier rejection.
        static::saving(function (Approval $approval) {
            if ($approval->isDirty('approved_at') && $approval->approved_at) {
                $approval->rejected_at = null;
                $approval->rejected_by = null;
                $approval->rejection_reason = null;
            }
        });
    }

    public function scopeUnapproved(Builder $query): Builder
    {
        return $query->whereNull('approved_at');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('approved_at')->whereNull('rejected_at');
    }

    public function status(): string
    {
        return match (true) {
            (bool) $this->approved_at => self::STATUS_APPROVED,
            (bool) $this->rejected_at => self::STATUS_REJECTED,
            default => self::STATUS_PENDING,
        };
    }

    /** The `approve_<type>` / `publish_<type>` suffix, e.g. "season_page". */
    public function permissionName(): ?string
    {
        return $this->approvable ? PermissionEnum::modelPermissionName(get_class($this->approvable)) : null;
    }

    public function approvableTitle(): string
    {
        return (string) ($this->approvable->title ?? $this->approvable->name ?? '');
    }

    public function approvableType(): string
    {
        $type = $this->approvable ? ApprovablesEnum::fromClass(get_class($this->approvable)) : null;

        return $type?->label() ?? '';
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by', 'id');
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by', 'id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'id');
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function batches(): MorphToMany
    {
        return $this->morphedByMany(Batch::class, 'approvable', 'approvals');
    }

    public function pages(): MorphToMany
    {
        return $this->morphedByMany(Page::class, 'approvable', 'approvals');
    }

    public function indices(): MorphToMany
    {
        return $this->morphedByMany(Index::class, 'approvable', 'approvals');
    }

    public function schemes(): MorphToMany
    {
        return $this->morphedByMany(Scheme::class, 'approvable', 'approvals');
    }

    public function seasons(): MorphToMany
    {
        return $this->morphedByMany(Season::class, 'approvable', 'approvals');
    }

    public function sections(): MorphToMany
    {
        return $this->morphedByMany(Section::class, 'approvable', 'approvals');
    }

    public function strategies(): MorphToMany
    {
        return $this->morphedByMany(Strategy::class, 'approvable', 'approvals');
    }

    public function getActivityLogOptions(): LogOptions
    {
        return LogOptions::defaults();
    }
}

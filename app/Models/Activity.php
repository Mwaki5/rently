<?php

namespace App\Models;

use App\Enums\AuditAction;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function actorName(): string
    {
        $name = $this->getProperty('actor_name');

        return is_string($name) && $name !== '' ? $name : __('System');
    }

    public function actorRole(): ?string
    {
        $role = $this->getProperty('actor_role');

        return is_string($role) && $role !== '' ? $role : null;
    }

    public function actionLabel(): string
    {
        $action = is_string($this->event) ? AuditAction::tryFrom($this->event) : null;

        return $action?->label() ?? __('Activity');
    }
}

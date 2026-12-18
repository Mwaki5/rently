<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Models\Account;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Record one meaningful change in an account's audit log.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        AuditAction $action,
        Account|int $account,
        string $description,
        ?Model $subject = null,
        ?Model $actor = null,
        array $properties = [],
    ): ?Activity {
        $accountId = $account instanceof Account ? $account->getKey() : $account;

        if ($actor === null) {
            $user = Auth::user();
            $actor = $user instanceof Model ? $user : null;
        }

        $actorName = $actor?->getAttribute('name');
        $actorRole = $actor instanceof User ? $actor->role->label() : null;
        $ipAddress = request()?->ip();

        $pending = activity('account')
            ->event($action->value)
            ->tap(fn ($activity) => $activity->account_id = $accountId)
            ->withProperties(array_filter([
                ...$properties,
                'actor_name' => is_string($actorName) && $actorName !== '' ? $actorName : __('System'),
                'actor_role' => $actorRole,
                'ip_address' => $ipAddress,
            ], fn (mixed $value): bool => $value !== null));

        if ($subject !== null) {
            $pending->performedOn($subject);
        }

        if ($actor !== null) {
            $pending->causedBy($actor);
        } else {
            $pending->causedByAnonymous();
        }

        return $pending->log($description);
    }
}

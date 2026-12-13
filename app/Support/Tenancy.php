<?php

namespace App\Support;

use App\Exceptions\TenantNotResolvedException;
use App\Models\Account;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * Resolves the current account for tenant-owned models.
 *
 * Web requests resolve it from the authenticated user. Console commands,
 * seeders, queued jobs and tests must establish it explicitly with runFor().
 */
class Tenancy
{
    private ?Account $account = null;

    private bool $hasExplicitAccount = false;

    public function __construct(private readonly AuthFactory $auth) {}

    public function account(): ?Account
    {
        if ($this->hasExplicitAccount) {
            return $this->account;
        }

        $user = $this->auth->guard()->user();

        if ($user === null) {
            return null;
        }

        $user->loadMissing('account');

        return $user->account;
    }

    public function requireAccount(): Account
    {
        return $this->account() ?? throw new TenantNotResolvedException;
    }

    public function id(): ?int
    {
        return $this->account()?->getKey();
    }

    public function requireId(): int
    {
        return $this->id() ?? throw new TenantNotResolvedException;
    }

    public function set(Account $account): void
    {
        $this->account = $account;
        $this->hasExplicitAccount = true;
    }

    public function forget(): void
    {
        $this->account = null;
        $this->hasExplicitAccount = false;
    }

    /**
     * Run a callback with an explicit account context.
     *
     * The previous context is restored even when the callback throws.
     */
    public function runFor(Account $account, Closure $callback): mixed
    {
        $previousAccount = $this->account;
        $previousHadExplicitAccount = $this->hasExplicitAccount;

        $this->set($account);

        try {
            return $callback();
        } finally {
            $this->account = $previousAccount;
            $this->hasExplicitAccount = $previousHadExplicitAccount;
        }
    }
}

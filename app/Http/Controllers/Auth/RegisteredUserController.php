<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Account;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $attributes = $request->validated();

        $user = DB::transaction(function () use ($attributes): User {
            $account = Account::create([
                'type' => $attributes['account_type'],
                'name' => $attributes['name'],
                'currency' => config('app.currency', 'KES'),
                'status' => AccountStatus::Pending,
                'approved_at' => null,
            ]);

            $user = $account->users()->create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'],
                'role' => UserRole::Owner,
                'password' => $attributes['password'],
            ]);

            $this->audit->log(
                AuditAction::AccountRegistered,
                $account,
                "Registered account {$account->name}",
                subject: $account,
                actor: $user,
            );

            return $user;
        });

        event(new Registered($user));

        return redirect()
            ->route('login')
            ->with('status', 'Your account has been created and is awaiting approval by a platform administrator. You can sign in once it is approved.');
    }
}

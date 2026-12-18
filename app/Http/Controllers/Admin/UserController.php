<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display every user on the platform.
     */
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $searchPattern = '%'.mb_strtolower($search).'%';

        $users = User::query()
            ->with('account')
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(users.name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(users.email) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(users.phone) LIKE ?', [$searchPattern])
                        ->orWhereHas('account', fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', [$searchPattern]));
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }
}

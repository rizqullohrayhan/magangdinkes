<?php

namespace App\Http\Controllers\Hr;

use App\Actions\RestoreAccount;
use App\Enums\UserRole;
use App\Http\Requests\Hr\RestoreAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Lists archived accounts for explicit SDMK recovery. */
class ArchivedAccountController
{
    /** @return View Paginated archived accounts with available roles. */
    public function index(Request $request): View
    {
        Gate::authorize('restore', User::class);

        return view('hr.archived-accounts', [
            'accounts' => User::onlyTrashed()
                ->when($request->integer('account'), fn ($query, $id) => $query->whereKey($id))
                ->orderBy('email')->paginate(25),
            'roles' => UserRole::cases(),
        ]);
    }

    /** @return RedirectResponse Confirmation of account restoration and password setup. */
    public function restore(RestoreAccountRequest $request, int $account, RestoreAccount $action): RedirectResponse
    {
        $action->handle($account, $request->enum('role', UserRole::class), $request->boolean('is_active'));

        return to_route('hr.accounts.archived')->with('status', 'Akun dipulihkan. Tautan pengaturan kata sandi dijadwalkan untuk dikirim.');
    }
}

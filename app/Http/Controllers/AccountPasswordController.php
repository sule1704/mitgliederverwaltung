<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountPasswordController extends Controller
{
    public function edit(Request $request): View
    {
        abort_if($request->user()->password_locked, 403, 'Die Passwortänderung ist für dieses Konto gesperrt.');

        return view('account.password', ['erzwungen' => $request->user()->mustChangePassword()]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $warErzwungen = $request->user()->mustChangePassword();

        $request->user()->update(['password' => $request->validated('password'), 'must_change_password' => false]);

        return redirect()
            ->route($warErzwungen ? 'home' : 'account.password.edit')
            ->with('status', 'Das Passwort wurde geändert.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountEmailRequest;
use Illuminate\Http\RedirectResponse;

class AccountEmailController extends Controller
{
    public function update(UpdateAccountEmailRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->route('dashboard')->with('success', __('messages.account.email_updated'));
    }
}

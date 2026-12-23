<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    /** Works on the sign-in page too, so it is open to guests. */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(array_keys(User::LOCALES))]]);

        $request->user()?->forceFill($data)->save();

        return back()->withCookie(cookie()->forever('locale', $data['locale']));
    }
}

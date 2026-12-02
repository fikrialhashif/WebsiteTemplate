<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function security(Request $request): View
    {
        return view('account.security', ['user' => $request->user()]);
    }
}

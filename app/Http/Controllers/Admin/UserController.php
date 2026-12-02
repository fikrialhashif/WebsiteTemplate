<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->with('role')->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => $validated['role_id'],
            'is_active' => $request->boolean('is_active'),
            'must_change_password' => true,
        ]);

        return redirect()->route('admin.users.index')->with('status', __('Pengguna berhasil ditambahkan.'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        if ($request->user()->is($user) && ! $request->boolean('is_active')) {
            throw ValidationException::withMessages([
                'is_active' => __('Anda tidak dapat menonaktifkan akun sendiri.'),
            ]);
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
            $user->must_change_password = true;
        }

        $passwordChanged = $user->isDirty('password');

        try {
            $user->save();
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'role_id' => $exception->getMessage(),
            ]);
        }

        if ($passwordChanged) {
            $user->revokeOtherSessions($request->user()->is($user) ? $request->session()->getId() : null);
        }

        return redirect()->route('admin.users.index')->with('status', __('Pengguna berhasil diperbarui.'));
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_challenge_expires_at' => null,
            'two_factor_failed_attempts' => 0,
            'two_factor_last_code' => null,
            'two_factor_last_used_at' => null,
        ])->saveQuietly();

        Audit::log('2fa.reset', ['email' => $user->email], $request->user(), $request);

        return back()->with('status', __('2FA pengguna direset.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'user' => __('Anda tidak dapat menghapus akun sendiri.'),
            ]);
        }

        try {
            $user->delete();
        } catch (DomainException $exception) {
            return back()->withErrors(['user' => $exception->getMessage()]);
        }

        return redirect()->route('admin.users.index')->with('status', __('Pengguna berhasil dihapus.'));
    }
}

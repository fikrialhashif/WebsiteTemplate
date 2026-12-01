<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::query()->withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function edit(Role $role): View
    {
        abort_if($role->is_protected, 403);

        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => Permission::cases(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->is_protected, 403);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permission::values())],
        ]);

        $role->update([
            'permissions' => array_values($validated['permissions'] ?? []),
        ]);

        return redirect()->route('admin.roles.index')->with('status', __('Permission role berhasil diperbarui.'));
    }
}

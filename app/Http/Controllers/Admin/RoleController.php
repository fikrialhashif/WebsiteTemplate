<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::query()->withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', ['permissions' => Permission::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:100', Rule::unique('roles', 'name'),
                // Slug dibuat dari nama; tidak boleh kosong atau bentrok dengan peran yang ada (termasuk peran sistem).
                fn (string $attribute, mixed $value, \Closure $fail) => Str::slug((string) $value) === '' || Role::query()->where('slug', Str::slug((string) $value))->exists()
                    ? $fail(__('Nama peran ini sudah dipakai atau tidak valid.'))
                    : null,
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permission::values())],
        ]);

        Role::query()->create([
            'slug' => Str::slug($validated['name']),
            'name' => $validated['name'],
            'permissions' => array_values($validated['permissions'] ?? []),
            'is_protected' => false,
        ]);

        return redirect()->route('admin.roles.index')->with('status', __('Peran berhasil ditambahkan.'));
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

        return redirect()->route('admin.roles.index')->with('status', __('Izin peran berhasil diperbarui.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if($role->is_protected, 403);

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => __('Peran ini masih dipakai pengguna. Pindahkan penggunanya dulu sebelum menghapus.'),
            ]);
        }

        $role->delete();

        Audit::log('role.deleted', ['role' => $role->name, 'slug' => $role->slug]);

        return redirect()->route('admin.roles.index')->with('status', __('Peran berhasil dihapus.'));
    }
}

<x-layouts.app title="Role">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Role</h2>
            <p class="mt-1 text-sm text-muted-foreground">Role sistem dan permission yang melekat padanya.</p>
        </div>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs tracking-wide text-muted-foreground uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">Role</th>
                            <th class="px-6 py-3 font-medium">Pengguna</th>
                            <th class="px-6 py-3 font-medium">Permission</th>
                            <th class="px-6 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium">{{ $role->name }}</p>
                                        @if ($role->is_protected)
                                            <x-ui.badge variant="warning">Sistem</x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-muted-foreground">{{ $role->slug }}</p>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">{{ $role->users_count }}</td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $role->permissions ? count($role->permissions) : 0 }} permission
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end">
                                        @if (! $role->is_protected && auth()->user()->can(\App\Enums\Permission::RolesManage->value))
                                            <x-ui.button variant="outline" size="sm"
                                                :href="route('admin.roles.edit', $role)">Ubah permission</x-ui.button>
                                        @else
                                            <span class="text-xs text-muted-foreground">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>

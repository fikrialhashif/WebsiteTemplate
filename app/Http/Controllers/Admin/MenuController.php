<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('admin.menus.index', [
            'menus' => Menu::query()->ordered()->get(),
        ]);
    }

    public function move(Request $request, Menu $menu, string $direction): RedirectResponse
    {
        abort_unless(in_array($direction, ['up', 'down'], true), 404);

        $siblings = Menu::query()
            ->where('group_name', $menu->group_name)
            ->ordered()
            ->get();

        if ($siblings->duplicates('sort_order')->isNotEmpty()) {
            DB::transaction(function () use ($siblings): void {
                foreach ($siblings->values() as $index => $item) {
                    $item->update(['sort_order' => ($index + 1) * 10]);
                }
            });

            $siblings = Menu::query()
                ->where('group_name', $menu->group_name)
                ->ordered()
                ->get();
            $menu->refresh();
        }

        $index = $siblings->search(fn (Menu $item): bool => $item->is($menu));
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! $siblings->has($target)) {
            return $this->backTo($menu)->with('status', __('Menu sudah berada di urutan paling :direction dalam grup :group. Urutan hanya berpindah di dalam grupnya.', [
                'direction' => $direction === 'up' ? 'atas' : 'bawah',
                'group' => $menu->group_name,
            ]));
        }

        $neighbor = $siblings->get($target);

        DB::transaction(function () use ($menu, $neighbor): void {
            $menuOrder = $menu->sort_order;
            $menu->update(['sort_order' => $neighbor->sort_order]);
            $neighbor->update(['sort_order' => $menuOrder]);
        });

        Audit::log('menu.moved', [
            'menu' => $menu->slug,
            'direction' => $direction,
        ]);

        return $this->backTo($menu)->with('status', __('Urutan menu diperbarui.'));
    }

    /**
     * Menyimpan susunan hasil seret dan lepas: urutan induk (grup), urutan anak, dan perpindahan anak antar-grup.
     */
    public function order(Request $request): RedirectResponse
    {
        $layout = json_decode((string) $request->input('layout'), true);
        $error = $this->layoutError($layout);

        if ($error !== null) {
            return back()->withErrors(['layout' => $error]);
        }

        DB::transaction(function () use ($layout): void {
            $position = 0;

            foreach ($layout as $group) {
                foreach ($group['menus'] as $slug) {
                    Menu::query()->where('slug', $slug)->update([
                        'group_name' => $group['name'],
                        'sort_order' => ++$position * 10,
                    ]);
                }
            }
        });

        Audit::log('menu.reordered', ['groups' => collect($layout)->mapWithKeys(fn (array $group): array => [$group['name'] => $group['menus']])->all()]);

        return redirect()->route('admin.menus.index')->with('status', __('Susunan menu disimpan.'));
    }

    /**
     * Susunan harus memuat semua menu tepat sekali, memakai grup yang sudah ada, dan tidak mengosongkan grup.
     */
    private function layoutError(mixed $layout): ?string
    {
        if (! is_array($layout) || $layout === [] || ! array_is_list($layout)) {
            return __('Susunan menu tidak valid.');
        }

        $groups = Menu::query()->pluck('group_name')->unique()->all();
        $slugs = [];
        $names = [];

        foreach ($layout as $group) {
            if (! is_array($group) || ! is_string($group['name'] ?? null) || ! is_array($group['menus'] ?? null) || ! in_array($group['name'], $groups, true)) {
                return __('Susunan menu tidak valid.');
            }

            if ($group['menus'] === []) {
                return __('Setiap grup harus memiliki minimal satu menu.');
            }

            $names[] = $group['name'];

            foreach ($group['menus'] as $slug) {
                if (! is_string($slug)) {
                    return __('Susunan menu tidak valid.');
                }

                $slugs[] = $slug;
            }
        }

        $existing = Menu::query()->pluck('slug')->all();

        if (count($names) !== count(array_unique($names)) || count($slugs) !== count(array_unique($slugs)) || array_diff($existing, $slugs) !== [] || array_diff($slugs, $existing) !== []) {
            return __('Susunan menu tidak valid.');
        }

        return null;
    }

    public function toggle(Menu $menu): RedirectResponse
    {
        if ($menu->is_core) {
            return back()->withErrors([
                'menu' => __('Menu core tidak dapat disembunyikan.'),
            ]);
        }

        $menu->update(['is_visible' => ! $menu->is_visible]);

        Audit::log('menu.visibility_changed', [
            'menu' => $menu->slug,
            'is_visible' => $menu->is_visible,
        ]);

        return $this->backTo($menu)->with('status', __('Visibilitas menu diperbarui.'));
    }

    /** Kembali ke daftar tepat di baris menu yang diubah, supaya perpindahannya terlihat. */
    private function backTo(Menu $menu): RedirectResponse
    {
        return redirect()->to(route('admin.menus.index').'#menu-'.$menu->slug);
    }
}

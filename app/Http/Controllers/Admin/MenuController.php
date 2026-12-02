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

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Menu;
use App\Models\MenuLink;
use App\Models\MenuPost;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $menus = Menu::with(['children', 'post', 'link'])
            ->whereNull('parent_id')
            ->when($request->search, fn ($q) => $q
                ->where('label', 'like', '%'.$request->search.'%')
            )
            ->orderBy('order')
            ->get();

        $menusList = Menu::all();
        $posts = Post::orderBy('title')->get();

        return view('admin.menus.index', compact('menus', 'menusList', 'posts'));
    }

    public function store(StoreMenuRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $menu = Menu::create([
                    'label' => $request->label,
                    'parent_id' => $request->parent_id ?: null,
                    'order' => $request->order ?? 0,
                    'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                ]);

                if ($request->type === 'post') {
                    MenuPost::create([
                        'menu_id' => $menu->id,
                        'post_id' => $request->post_id,
                    ]);
                } else {
                    MenuLink::create([
                        'menu_id' => $menu->id,
                        'url' => $request->url,
                    ]);
                }
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan menu: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil ditambahkan');
    }

    public function update(UpdateMenuRequest $request, $id)
    {
        $menu = Menu::findOrFail($id);

        try {
            DB::transaction(function () use ($request, $menu) {
                $menu->update([
                    'label' => $request->label,
                    'parent_id' => $request->parent_id ?: null,
                    'order' => $request->order ?? 0,
                    'is_active' => $request->has('is_active')
                        ? $request->boolean('is_active')
                        : $menu->is_active,
                ]);

                if ($request->type === 'post') {
                    MenuPost::updateOrCreate(
                        ['menu_id' => $menu->id],
                        ['post_id' => $request->post_id]
                    );
                    MenuLink::where('menu_id', $menu->id)->delete();
                } else {
                    MenuLink::updateOrCreate(
                        ['menu_id' => $menu->id],
                        ['url' => $request->url]
                    );
                    MenuPost::where('menu_id', $menu->id)->delete();
                }
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update menu: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil diupdate');
    }

    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);

        try {
            DB::transaction(function () use ($menu) {
                // Soft delete recursive semua descendant
                $this->softDeleteRecursive($menu);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus menu: '.$e->getMessage());
        }

        return redirect()->route('admin.menus.index')
            ->with('success', 'Menu berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $menus = Menu::onlyTrashed()
            ->with(['post', 'link'])
            ->when($request->search, fn ($q) => $q
                ->where('label', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.menus.trash', compact('menus'));
    }

    public function restore($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $menu = Menu::onlyTrashed()->findOrFail($id);
                $this->restoreRecursive($menu);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan menu: '.$e->getMessage());
        }

        return back()->with('success', 'Menu dan submenu berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $menu = Menu::onlyTrashed()->findOrFail($id);

        try {
            DB::transaction(function () use ($menu) {
                // cascade: children (parent_id), menu_posts (menu_id), menu_links (menu_id)
                $menu->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Menu dan submenu berhasil dihapus permanen.');
    }

    /**
     * Soft delete menu + seluruh descendant-nya secara recursive.
     */
    private function softDeleteRecursive(Menu $menu): void
    {
        $children = Menu::where('parent_id', $menu->id)->get();

        foreach ($children as $child) {
            $this->softDeleteRecursive($child);
        }

        $menu->delete();
    }

    /**
     * Restore menu + seluruh descendant-nya secara recursive.
     */
    private function restoreRecursive(Menu $menu): void
    {
        $menu->restore();

        $children = Menu::onlyTrashed()
            ->where('parent_id', $menu->id)
            ->get();

        foreach ($children as $child) {
            $this->restoreRecursive($child);
        }
    }
}

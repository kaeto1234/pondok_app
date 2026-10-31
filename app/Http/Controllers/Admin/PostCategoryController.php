<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostCategoryRequest;
use App\Http\Requests\UpdatePostCategoryRequest;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = PostCategory::when($request->search, fn ($q) => $q
            ->where('name', 'like', '%'.$request->search.'%')
        )
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(StorePostCategoryRequest $request)
    {
        try {
            PostCategory::create([
                'name' => $request->name,
                'slug' => $this->generateUniqueSlug($request->name),
                'description' => $request->description,
                'icon' => $request->icon ?? 'file',
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan kategori: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan');
    }

    public function update(UpdatePostCategoryRequest $request, $id)
    {
        $category = PostCategory::findOrFail($id);

        try {
            $category->update([
                'name' => $request->name,
                // slug TIDAK diubah — biar link lama tetap valid
                'description' => $request->description,
                'icon' => $request->icon ?? $category->icon,
            ]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update kategori: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diupdate');
    }

    public function destroy($id)
    {
        $category = PostCategory::findOrFail($id);

        try {
            DB::transaction(function () use ($category) {
                $category->posts()->delete();
                $category->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus kategori: '.$e->getMessage());
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $categories = PostCategory::onlyTrashed()
            ->when($request->search, fn ($q) => $q
                ->where('name', 'like', '%'.$request->search.'%')
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.trash', compact('categories'));
    }

    public function restore($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $category = PostCategory::onlyTrashed()->findOrFail($id);
                $category->restore();

                Post::onlyTrashed()
                    ->where('post_category_id', $id)
                    ->restore();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan kategori: '.$e->getMessage());
        }

        return back()->with('success', 'Kategori dan semua post di dalamnya berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        $category = PostCategory::onlyTrashed()->findOrFail($id);

        try {
            DB::transaction(function () use ($category) {
                // Ambil semua post ter-soft-delete di kategori ini
                $posts = Post::onlyTrashed()
                    ->where('post_category_id', $category->id)
                    ->get();

                foreach ($posts as $post) {
                    // Hapus featured image dari storage
                    if ($post->featured_image) {
                        Storage::disk('public')->delete($post->featured_image);
                    }

                    // Hapus gallery images (kalau ada relasi galleries)
                    if (method_exists($post, 'galleries')) {
                        foreach ($post->galleries as $gallery) {
                            if ($gallery->image_path) {
                                Storage::disk('public')->delete($gallery->image_path);
                            }
                            $gallery->delete();
                        }
                    }

                    $post->forceDelete();
                }

                // Setelah semua post terhapus, baru hapus kategori
                $category->forceDelete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Kategori dan semua post di dalamnya berhasil dihapus permanen.');
    }

    /**
     * Generate slug unik. Kalau sudah ada, tambahkan suffix -1, -2, dst.
     * Pakai withTrashed() supaya tidak bentrok dengan kategori yang di-trash.
     */
    private function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;

        while (PostCategory::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $originalSlug.'-'.$count++;
        }

        return $slug;
    }
}

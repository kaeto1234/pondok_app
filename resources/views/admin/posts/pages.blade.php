@extends('layouts.admin')
@section('title', 'Halaman Statis')
@section('content')

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Halaman Statis</h1>
            <p class="text-sm text-gray-500 mt-1">Profil, fasilitas, kontak, dan halaman lainnya</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.posts.trash', ['type' => 'page']) }}"
                class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm">
                <i class="fas fa-trash mr-1"></i> Lihat Trash
            </a>
            <a href="{{ route('admin.posts.create', ['type' => 'page']) }}"
                class="bg-[#1e3a5f] text-white px-4 py-2 rounded-lg hover:bg-[#2a4a7a] transition text-sm">
                <i class="fas fa-plus mr-1"></i> Tambah Halaman
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">{{ session('error') }}</div>
    @endif

    {{-- Search & Filter --}}
    <div class="mb-6 flex gap-3">
        <div class="flex-1">
            <x-search-bar placeholder="Cari judul halaman..." />
        </div>
        <select onchange="window.location.href=updateQueryParam('status', this.value)"
            class="border rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>Published</option>
            <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
        </select>
    </div>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Judul</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Slug</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Urutan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($posts as $post)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-sm">{{ $post->title }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                <a href="{{ url('/page/' . $post->slug) }}" target="_blank"
                                    class="text-blue-600 hover:underline">
                                    /page/{{ $post->slug }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $post->menu_order }}</td>
                            <td class="px-4 py-3">
                                @if ($post->published_at)
                                    <span
                                        class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full font-semibold">Published</span>
                                @else
                                    <span
                                        class="text-xs bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full font-semibold">Draft</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-3 flex-wrap">
                                    <a href="{{ route('admin.posts.edit', $post->id) }}"
                                        class="text-yellow-600 hover:text-yellow-800 text-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('admin.posts.destroy', $post->id) }}" method="POST"
                                        class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                            onclick="return confirm('Yakin hapus halaman ini? Data masih bisa dipulihkan di Trash.')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-file-alt text-3xl text-gray-300 mb-2 block"></i>
                                @if (request('search') || request('status'))
                                    Tidak ada halaman yang cocok dengan filter.
                                @else
                                    Belum ada halaman statis.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($posts->hasPages())
            <div class="px-6 py-4 border-t bg-gray-50">{{ $posts->links() }}</div>
        @endif
    </div>

    <script>
        function updateQueryParam(key, value) {
            const url = new URL(window.location.href);
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
            url.searchParams.delete('page');
            return url.toString();
        }
    </script>
@endsection

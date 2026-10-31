@extends('layouts.admin')
@section('title', 'Post Terhapus')
@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Post Terhapus</h1>
            <p class="text-sm text-gray-500 mt-1">
                <i class="fas fa-info-circle mr-1"></i>
                Data artikel dan halaman yang terhapus
            </p>
        </div>
        <a href="{{ route('admin.posts.index') }}"
            class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>

    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif

    {{-- Search & Filter --}}
    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul..."
            class="border rounded-lg px-4 py-2 text-sm flex-1 sm:max-w-sm">
        <select name="type" class="border rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">Semua Tipe</option>
            <option value="post" {{ request('type') == 'post' ? 'selected' : '' }}>Artikel</option>
            <option value="page" {{ request('type') == 'page' ? 'selected' : '' }}>Halaman</option>
        </select>
        <button type="submit" class="bg-[#1e3a5f] text-white px-4 py-2 rounded-lg text-sm hover:bg-[#2a4a7a] transition">
            <i class="fas fa-search mr-1"></i> Cari
        </button>
        @if (request('search') || request('type'))
            <a href="{{ route('admin.posts.trash') }}"
                class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-300 transition">
                <i class="fas fa-times mr-1"></i> Reset
            </a>
        @endif
    </form>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Judul</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tipe</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Kategori</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Dihapus</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-sm">{{ $post->title }}</td>
                            <td class="px-4 py-3">
                                @if ($post->post_type == 'page')
                                    <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">Halaman</span>
                                @else
                                    <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">Artikel</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $post->category->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $post->deleted_at->format('d M Y, H:i') }}
                                <br>
                                <span class="text-xs text-gray-400">{{ $post->deleted_at->diffForHumans() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2 justify-center flex-wrap">
                                    <form action="{{ route('admin.posts.restore', $post->id) }}" method="POST"
                                        class="inline">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:text-green-800 text-sm"
                                            onclick="return confirm('Pulihkan post ini?')" title="Restore">
                                            <i class="fas fa-undo"></i> Pulihkan
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.posts.force-delete', $post->id) }}" method="POST"
                                        class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                            onclick="return confirm('HAPUS PERMANEN? Data dan gambar akan hilang selamanya!')"
                                            title="Force Delete">
                                            <i class="fas fa-trash"></i> Hapus Permanen
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-newspaper text-3xl text-gray-300 mb-2 block"></i>
                                @if (request('search') || request('type'))
                                    Tidak ada post yang cocok dengan filter.
                                @else
                                    Tidak ada post yang terhapus.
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
@endsection

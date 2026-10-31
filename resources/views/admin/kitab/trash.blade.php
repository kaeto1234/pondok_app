@extends('layouts.admin')
@section('title', 'Data Kitab Terhapus')
@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Data Kitab Terhapus</h1>
            <p class="text-sm text-gray-500 mt-1">
                <i class="fas fa-info-circle mr-1"></i>
                Data yang dihapus masih bisa dipulihkan
            </p>
        </div>
        <a href="{{ route('admin.kitab.index') }}"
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

    {{-- Search --}}
    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kitab atau pengarang..."
            class="border rounded-lg px-4 py-2 text-sm flex-1 sm:max-w-sm">
        <button type="submit" class="bg-[#1e3a5f] text-white px-4 py-2 rounded-lg text-sm hover:bg-[#2a4a7a] transition">
            <i class="fas fa-search mr-1"></i> Cari
        </button>
        @if (request('search'))
            <a href="{{ route('admin.kitab.trash') }}"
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
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nama Kitab</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Pengarang</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tahun</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Mapel</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Dihapus</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kitab as $k)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-sm">{{ $k->nama_kitab }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $k->pengarang ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $k->tahun_terbit ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($k->mataPelajaran as $m)
                                        <span
                                            class="px-2 py-0.5 text-xs bg-blue-100 text-blue-700 rounded-full">{{ $m->nama_mapel }}</span>
                                    @empty
                                        <span class="text-xs text-gray-400 italic">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $k->deleted_at->format('d M Y, H:i') }}
                                <br>
                                <span class="text-xs text-gray-400">{{ $k->deleted_at->diffForHumans() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2 justify-center flex-wrap">
                                    <form action="{{ route('admin.kitab.restore', $k->id) }}" method="POST"
                                        class="inline">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:text-green-800 text-sm"
                                            onclick="return confirm('Pulihkan data kitab ini?')" title="Restore">
                                            <i class="fas fa-undo"></i> Pulihkan
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.kitab.force-delete', $k->id) }}" method="POST"
                                        class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                            onclick="return confirm('HAPUS PERMANEN? Data tidak bisa dikembalikan lagi!')"
                                            title="Force Delete">
                                            <i class="fas fa-trash"></i> Hapus Permanen
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-book-open text-3xl text-gray-300 mb-2 block"></i>
                                @if (request('search'))
                                    Tidak ada data yang cocok dengan pencarian "{{ request('search') }}".
                                @else
                                    Tidak ada data kitab yang terhapus.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($kitab->hasPages())
            <div class="px-6 py-4 border-t bg-gray-50">{{ $kitab->links() }}</div>
        @endif
    </div>
@endsection

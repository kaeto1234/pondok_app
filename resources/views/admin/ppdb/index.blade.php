@extends('layouts.admin')

@section('title', 'Manajemen PPDB')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <h1 class="text-2xl font-bold text-gray-800">Daftar Pendaftar Baru (PPDB)</h1>
        <a href="{{ route('admin.ppdb.trash') }}"
            class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm">
            <i class="fas fa-trash mr-1"></i> Lihat Trash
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
    <div class="mb-6 flex flex-col sm:flex-row gap-3">
        <div class="flex-1">
            <x-search-bar placeholder="Cari nama atau no. pendaftaran..." />
        </div>
        <select
            onchange="window.location.href='{{ route('admin.ppdb.index') }}?status='+this.value+'&search={{ request('search') }}'"
            class="border rounded-lg px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="diverifikasi" {{ request('status') == 'diverifikasi' ? 'selected' : '' }}>Diverifikasi</option>
            <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
        </select>
    </div>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">No. Pendaftaran</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nama Lengkap</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Periode</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tanggal Daftar</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($pendaftarans as $pendaftaran)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3 font-medium text-sm text-navy-primary">{{ $pendaftaran->no_pendaftaran }}
                            </td>
                            <td class="px-4 py-3 text-sm">{{ $pendaftaran->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $pendaftaran->tahunAjaran->nama_tahun ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $pendaftaran->tanggal_daftar->format('d M Y H:i') }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($pendaftaran->status == 'pending')
                                    <span
                                        class="px-2 py-1 text-xs font-semibold bg-yellow-100 text-yellow-700 rounded-full">Pending</span>
                                @elseif($pendaftaran->status == 'diverifikasi')
                                    <span
                                        class="px-2 py-1 text-xs font-semibold bg-green-100 text-green-700 rounded-full">Diverifikasi</span>
                                @else
                                    <span
                                        class="px-2 py-1 text-xs font-semibold bg-red-100 text-red-700 rounded-full">Ditolak</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex gap-3 justify-end flex-wrap">
                                    <a href="{{ route('admin.ppdb.show', $pendaftaran->id) }}"
                                        class="text-navy-primary hover:text-navy-hover font-medium text-sm inline-flex items-center">
                                        <i class="fas fa-eye mr-1"></i> Detail
                                    </a>
                                    @if ($pendaftaran->status !== 'diverifikasi')
                                        <form action="{{ route('admin.ppdb.destroy', $pendaftaran->id) }}" method="POST"
                                            class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="text-red-600 hover:text-red-800 font-medium text-sm inline-flex items-center"
                                                onclick="return confirm('Yakin hapus pendaftaran ini? Data masih bisa dipulihkan di Trash.')">
                                                <i class="fas fa-trash mr-1"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-500">
                                <i class="fas fa-user-plus text-3xl text-gray-300 mb-2 block"></i>
                                @if (request('search') || request('status'))
                                    Tidak ada pendaftaran yang cocok dengan filter.
                                @else
                                    Belum ada data pendaftaran.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pendaftarans->hasPages())
            <div class="px-6 py-4 border-t bg-gray-50">
                {{ $pendaftarans->links() }}
            </div>
        @endif
    </div>
@endsection

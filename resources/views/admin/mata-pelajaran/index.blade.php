@extends('layouts.admin')
@section('title', 'Mata Pelajaran')
@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Mata Pelajaran</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola data mata pelajaran</p>
        </div>
        <a href="{{ route('admin.mata-pelajaran.trash') }}"
            class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm">
            <i class="fas fa-trash mr-1"></i> Lihat Trash
        </a>
    </div>

    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Tambah --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4 border-b pb-2">Tambah Mata Pelajaran</h2>
                <form method="POST" action="{{ route('admin.mata-pelajaran.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Mapel</label>
                        <input type="text" name="nama_mapel" value="{{ old('nama_mapel') }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Contoh: Fiqih" required>
                        @error('nama_mapel')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                    </div>
                    <button type="submit"
                        class="w-full bg-navy-primary text-white py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                        <i class="fas fa-plus mr-1"></i> Tambahkan
                    </button>
                </form>
            </div>
        </div>

        {{-- Daftar --}}
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b bg-gray-50 flex justify-between items-center">
                <h2 class="font-semibold text-gray-700">
                    <i class="fas fa-book text-navy-primary mr-2"></i> Daftar Mata Pelajaran
                </h2>
                <span class="text-xs text-gray-500">Total: {{ $mapel->count() }} mapel</span>
            </div>

            {{-- Search --}}
            <div class="px-4 py-3 border-b bg-white">
                <form method="GET" action="{{ route('admin.mata-pelajaran.index') }}" class="flex gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama mata pelajaran..." class="flex-1 border rounded-lg px-3 py-2 text-sm">
                    <button type="submit"
                        class="bg-navy-primary text-white px-4 py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                        <i class="fas fa-search"></i>
                    </button>
                    @if (request('search'))
                        <a href="{{ route('admin.mata-pelajaran.index') }}"
                            class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nama Mapel</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Deskripsi</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mapel as $m)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-sm">{{ $m->nama_mapel }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $m->deskripsi ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($m->is_active)
                                        <span
                                            class="px-2 py-1 text-xs bg-green-100 text-green-700 rounded-full">Aktif</span>
                                    @else
                                        <span
                                            class="px-2 py-1 text-xs bg-gray-100 text-gray-500 rounded-full">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-3 flex-wrap">
                                        <button type="button"
                                            onclick="openEditMapel({{ $m->id }}, '{{ addslashes($m->nama_mapel) }}', '{{ addslashes($m->deskripsi) }}', {{ $m->is_active ? 1 : 0 }})"
                                            class="text-yellow-600 hover:text-yellow-800 text-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form action="{{ route('admin.mata-pelajaran.destroy', $m->id) }}" method="POST"
                                            class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                                onclick="return confirm('Yakin hapus mapel ini? Data masih bisa dipulihkan di Trash.')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                    <i class="fas fa-book text-3xl text-gray-300 mb-2 block"></i>
                                    @if (request('search'))
                                        Tidak ada mata pelajaran yang cocok dengan pencarian "{{ request('search') }}".
                                    @else
                                        Belum ada data.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div id="editMapelModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
            {{-- Header dengan tombol X --}}
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="font-bold text-lg text-gray-800">
                    <i class="fas fa-book text-navy-primary mr-2"></i> Edit Mata Pelajaran
                </h3>
                <button type="button" onclick="closeEditMapel()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            {{-- Form --}}
            <form id="editMapelForm" method="POST" class="p-6">
                @csrf @method('PUT')

                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Mapel</label>
                    <input type="text" name="nama_mapel" id="edit_nama_mapel"
                        class="w-full border rounded-lg px-3 py-2 text-sm" required>
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="deskripsi" id="edit_deskripsi" rows="3" class="w-full border rounded-lg px-3 py-2 text-sm"></textarea>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="is_active" id="edit_is_active" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                        class="flex-1 bg-navy-primary text-white px-4 py-2 rounded-lg hover:bg-navy-hover text-sm">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                    <button type="button" onclick="closeEditMapel()"
                        class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditMapel(id, nama, deskripsi, isActive) {
            document.getElementById('editMapelForm').action = `/admin/mata-pelajaran/${id}`;
            document.getElementById('edit_nama_mapel').value = nama;
            document.getElementById('edit_deskripsi').value = deskripsi ?? '';
            document.getElementById('edit_is_active').value = isActive;
            const modal = document.getElementById('editMapelModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeEditMapel() {
            const modal = document.getElementById('editMapelModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.getElementById('editMapelModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditMapel();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeEditMapel();
        });
    </script>
@endsection

@extends('layouts.admin')

@section('title', 'Jenis Berkas')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Jenis Berkas</h1>
            <p class="text-sm text-gray-500 mt-1">
                <i class="fas fa-info-circle mr-1"></i>
                Kelola master jenis berkas untuk keperluan PPDB
            </p>
        </div>
        <a href="{{ route('admin.jenis-berkas.trash') }}"
            class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm">
            <i class="fas fa-trash mr-1"></i> Lihat Trash
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- KIRI: FORM TAMBAH --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-md p-6">
                <h2 class="text-lg font-bold text-gray-800 mb-4">
                    <i class="fas fa-plus-circle text-navy-primary mr-2"></i> Tambah Jenis Berkas
                </h2>

                <form action="{{ route('admin.jenis-berkas.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Nama Berkas <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama" value="{{ old('nama') }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Contoh: Ijazah, Akta Kelahiran"
                            required>
                        @error('nama')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipe File</label>
                        <input type="text" name="tipe_file" value="{{ old('tipe_file') }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="pdf,jpg,png">
                        <p class="text-xs text-gray-400 mt-1">Pisahkan dengan koma. Default: pdf,jpg,png</p>
                        @error('tipe_file')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ukuran Maksimal (KB)</label>
                        <input type="number" name="ukuran_maksimal" value="{{ old('ukuran_maksimal') }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="2048">
                        <p class="text-xs text-gray-400 mt-1">Default: 2048 KB (2 MB)</p>
                        @error('ukuran_maksimal')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex gap-2">
                        <button type="submit"
                            class="flex-1 bg-navy-primary text-white px-4 py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                        <button type="reset"
                            class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm">
                            Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- KANAN: TABEL DAFTAR --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-50 flex justify-between items-center">
                    <h2 class="font-semibold text-gray-700">
                        <i class="fas fa-file-alt text-navy-primary mr-2"></i> Daftar Jenis Berkas
                    </h2>
                    <span class="text-xs text-gray-500">Total: {{ $jenisBerkas->count() }} jenis berkas</span>
                </div>

                {{-- Search --}}
                <div class="px-4 py-3 border-b bg-white">
                    <form method="GET" action="{{ route('admin.jenis-berkas.index') }}" class="flex gap-2">
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari nama jenis berkas..." class="flex-1 border rounded-lg px-3 py-2 text-sm">
                        <button type="submit"
                            class="bg-navy-primary text-white px-4 py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                            <i class="fas fa-search"></i>
                        </button>
                        @if (request('search'))
                            <a href="{{ route('admin.jenis-berkas.index') }}"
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
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nama Berkas
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tipe File</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Ukuran Maks
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($jenisBerkas as $jb)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-sm">{{ $jb->nama }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">{{ $jb->tipe_file }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-500">
                                        {{ number_format($jb->ukuran_maksimal / 1024, 2) }} MB
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex gap-3 flex-wrap">
                                            <button type="button"
                                                onclick="openEditModal(
                                                    {{ $jb->id }},
                                                    '{{ addslashes($jb->nama) }}',
                                                    '{{ addslashes($jb->tipe_file) }}',
                                                    {{ $jb->ukuran_maksimal }}
                                                )"
                                                class="text-yellow-600 hover:text-yellow-800 text-sm" title="Edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form action="{{ route('admin.jenis-berkas.destroy', $jb->id) }}"
                                                method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                                    onclick="return confirm('Yakin hapus jenis berkas ini? Data masih bisa dipulihkan di Trash.')"
                                                    title="Hapus">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                        <i class="fas fa-file text-3xl text-gray-300 mb-2 block"></i>
                                        @if (request('search'))
                                            Tidak ada jenis berkas yang cocok dengan pencarian "{{ request('search') }}".
                                        @else
                                            Belum ada data jenis berkas.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    {{-- ==================== MODAL EDIT ==================== --}}
    <div id="editModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-lg">
            <div class="flex justify-between items-center p-4 border-b">
                <h3 class="font-bold text-lg text-gray-800">
                    <i class="fas fa-file-alt text-navy-primary mr-2"></i> Edit Jenis Berkas
                </h3>
                <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <form id="editForm" method="POST" class="p-6">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Berkas <span
                            class="text-red-500">*</span></label>
                    <input type="text" name="nama" id="editNama"
                        class="w-full border rounded-lg px-3 py-2 text-sm" required>
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipe File</label>
                    <input type="text" name="tipe_file" id="editTipeFile"
                        class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="pdf,jpg,png">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ukuran Maksimal (KB)</label>
                    <input type="number" name="ukuran_maksimal" id="editUkuran"
                        class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="2048">
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                        class="bg-navy-primary text-white px-6 py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                    <button type="button" onclick="closeEditModal()"
                        class="bg-gray-200 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-300 transition text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, nama, tipeFile, ukuran) {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editForm');
            form.action = `/admin/jenis-berkas/${id}`;

            document.getElementById('editNama').value = nama;
            document.getElementById('editTipeFile').value = tipeFile || '';
            document.getElementById('editUkuran').value = ukuran || '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeEditModal();
        });
    </script>
@endsection

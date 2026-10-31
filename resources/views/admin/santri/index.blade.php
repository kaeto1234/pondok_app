@extends('layouts.admin')
@section('title', 'Manajemen Santri')
@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Manajemen Santri</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola data santri</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.santri.trash') }}"
                class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm">
                <i class="fas fa-trash mr-1"></i> Lihat Trash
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
    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIS..."
            class="border rounded-lg px-4 py-2 text-sm flex-1 sm:max-w-sm">
        <div class="flex gap-2">
            <select name="status" onchange="this.form.submit()"
                class="border rounded-lg px-3 py-2 text-sm flex-1 sm:flex-none">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="lulus" {{ request('status') == 'lulus' ? 'selected' : '' }}>Lulus</option>
                <option value="keluar" {{ request('status') == 'keluar' ? 'selected' : '' }}>Keluar</option>
            </select>
            <button type="submit"
                class="bg-[#1e3a5f] text-white px-4 py-2 rounded-lg text-sm hover:bg-[#2a4a7a] transition">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </form>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nama Santri</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">NIS</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tingkat</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($santri as $s)
                        @php
                            $tingkat = $s->santriTingkat->where('status', 'aktif')->first();
                            $tingkatId = $tingkat?->tingkat_id;
                        @endphp
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-sm">{{ $s->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $s->nis }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $tingkat?->tingkat->nama_tingkat ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="px-2 py-1 text-xs rounded-full font-semibold
                                    {{ $s->status == 'aktif'
                                        ? 'bg-green-100 text-green-700'
                                        : ($s->status == 'lulus'
                                            ? 'bg-blue-100 text-blue-700'
                                            : 'bg-red-100 text-red-700') }}">
                                    {{ ucfirst($s->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-3 flex-wrap">
                                    <a href="{{ route('admin.santri.show', $s->id) }}"
                                        class="text-blue-600 hover:text-blue-800 text-sm" title="Detail">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                    <button type="button"
                                        onclick="openEditModal(
                                            {{ $s->id }},
                                            '{{ addslashes($s->nis) }}',
                                            '{{ addslashes($s->nama_lengkap) }}',
                                            '{{ addslashes($s->tempat_lahir) }}',
                                            '{{ $s->tanggal_lahir?->format('Y-m-d') }}',
                                            '{{ $s->jenis_kelamin }}',
                                            '{{ addslashes($s->telepon) }}',
                                            '{{ $s->status }}',
                                            '{{ $tingkatId ?? '' }}',
                                            '{{ addslashes($s->alamat) }}'
                                        )"
                                        class="text-yellow-600 hover:text-yellow-800 text-sm" title="Edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    @if ($s->status !== 'aktif')
                                        <form action="{{ route('admin.santri.destroy', $s->id) }}" method="POST"
                                            class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                                onclick="return confirm('Yakin hapus data santri ini? Data masih bisa dipulihkan di halaman Trash.')"
                                                title="Hapus">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-user-graduate text-3xl text-gray-300 mb-2 block"></i>
                                Belum ada data santri.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($santri->hasPages())
            <div class="px-6 py-4 border-t bg-gray-50">{{ $santri->links() }}</div>
        @endif
    </div>

    {{-- ==================== MODAL EDIT SANTRI ==================== --}}
    <div id="editModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-3xl max-h-[90vh] overflow-y-auto">
            {{-- Header --}}
            <div class="flex justify-between items-center p-4 border-b sticky top-0 bg-white z-10 rounded-t-xl">
                <h3 class="font-bold text-lg text-gray-800">
                    <i class="fas fa-user-edit text-navy-primary mr-2"></i> Edit Santri
                </h3>
                <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            {{-- Form --}}
            <form id="editForm" method="POST" class="p-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- NIS --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            NIS <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nis" id="editNis"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary"
                            required>
                    </div>

                    {{-- Nama Lengkap --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" id="editNama"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary"
                            required>
                    </div>

                    {{-- Tempat Lahir --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" id="editTempatLahir"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary">
                    </div>

                    {{-- Tanggal Lahir --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="editTanggalLahir"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary">
                    </div>

                    {{-- Jenis Kelamin --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="editJenisKelamin"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary"
                            required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>

                    {{-- Telepon --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">No. Telepon</label>
                        <input type="text" name="telepon" id="editTelepon"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary">
                    </div>

                    {{-- Status --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" id="editStatus"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary"
                            required>
                            <option value="aktif">Aktif</option>
                            <option value="lulus">Lulus</option>
                            <option value="keluar">Keluar</option>
                        </select>
                    </div>

                    {{-- Tingkat --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tingkat Saat Ini</label>
                        <select name="tingkat_id" id="editTingkatId"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary">
                            <option value="">Tidak Diubah</option>
                            @foreach ($tingkatList ?? [] as $t)
                                <option value="{{ $t->id }}">{{ $t->nama_tingkat }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Alamat --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea name="alamat" id="editAlamat" rows="2"
                            class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-navy-primary focus:border-navy-primary"></textarea>
                    </div>
                </div>

                {{-- Tombol --}}
                <div class="flex gap-3 mt-6">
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

    {{-- ==================== JAVASCRIPT ==================== --}}
    <script>
        function openEditModal(id, nis, nama, tempatLahir, tanggalLahir, jenisKelamin, telepon, status, tingkatId, alamat) {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editForm');

            // Set action URL
            form.action = `/admin/santri/${id}`;

            // Isi field
            document.getElementById('editNis').value = nis;
            document.getElementById('editNama').value = nama;
            document.getElementById('editTempatLahir').value = tempatLahir || '';
            document.getElementById('editTanggalLahir').value = tanggalLahir || '';
            document.getElementById('editJenisKelamin').value = jenisKelamin;
            document.getElementById('editTelepon').value = telepon || '';
            document.getElementById('editStatus').value = status;
            document.getElementById('editTingkatId').value = tingkatId || '';
            document.getElementById('editAlamat').value = alamat || '';

            // Tampilkan modal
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

        // Tutup modal saat klik overlay
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });

        // Tutup modal saat tekan Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
@endsection

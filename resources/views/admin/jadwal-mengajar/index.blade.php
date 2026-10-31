@extends('layouts.admin')
@section('title', 'Jadwal Mengajar')
@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Jadwal Mengajar</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola jadwal mengajar guru</p>
        </div>
        <a href="{{ route('admin.jadwal-mengajar.trash') }}"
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

    {{-- Filter Tahun Ajaran & Search --}}
    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <div class="flex items-center gap-3">
            <label class="text-sm font-medium text-gray-700 whitespace-nowrap">Tahun Ajaran:</label>
            <select name="tahun_ajaran_id" class="border rounded-lg px-3 py-2 text-sm">
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahun == $ta->id ? 'selected' : '' }}>
                        {{ $ta->nama_tahun }} {{ $ta->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex-1 flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}"
                placeholder="Cari guru, tingkat, atau mapel..." class="flex-1 border rounded-lg px-3 py-2 text-sm">
            <button type="submit"
                class="bg-navy-primary text-white px-4 py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                <i class="fas fa-search mr-1"></i> Cari
            </button>
            @if (request('search'))
                <a href="{{ route('admin.jadwal-mengajar.index', ['tahun_ajaran_id' => $selectedTahun]) }}"
                    class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm">
                    <i class="fas fa-times mr-1"></i> Reset
                </a>
            @endif
        </div>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Tambah --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold mb-4 border-b pb-2">Tambah Jadwal</h2>
                <form method="POST" action="{{ route('admin.jadwal-mengajar.store') }}">
                    @csrf
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahun }}">
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Guru</label>
                        <select name="guru_id" class="w-full border rounded-lg px-3 py-2 text-sm" required>
                            <option value="">Pilih Guru</option>
                            @foreach ($guruList as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kurikulum (Tingkat - Mapel)</label>
                        <select name="kurikulum_id" class="w-full border rounded-lg px-3 py-2 text-sm" required>
                            <option value="">Pilih Kurikulum</option>
                            @foreach ($kurikulumList as $k)
                                <option value="{{ $k->id }}">
                                    {{ $k->tingkatDiniyah->nama_tingkat }} - {{ $k->mataPelajaran->nama_mapel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Hari</label>
                        <select name="hari" class="w-full border rounded-lg px-3 py-2 text-sm" required>
                            <option value="">Pilih Hari</option>
                            @foreach ($hariList as $h)
                                <option value="{{ $h }}">{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3 grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" class="w-full border rounded-lg px-3 py-2 text-sm"
                                required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" class="w-full border rounded-lg px-3 py-2 text-sm"
                                required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ruangan</label>
                        <input type="text" name="ruangan" class="w-full border rounded-lg px-3 py-2 text-sm"
                            placeholder="Contoh: Kelas A">
                    </div>
                    <button type="submit"
                        class="w-full bg-navy-primary text-white py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                        <i class="fas fa-plus mr-1"></i> Tambahkan
                    </button>
                </form>
            </div>
        </div>

        {{-- Daftar Jadwal --}}
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b bg-gray-50 flex justify-between items-center">
                <h2 class="font-semibold text-gray-700">
                    <i class="fas fa-calendar-check text-navy-primary mr-2"></i> Daftar Jadwal
                </h2>
                <span class="text-xs text-gray-500">Total: {{ $jadwal->count() }} jadwal</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Hari</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Jam</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tingkat - Mapel
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Guru</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Ruangan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwal as $j)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium">{{ $j->hari }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">
                                    {{ \Carbon\Carbon::parse($j->jam_mulai)->format('H:i') }} -
                                    {{ \Carbon\Carbon::parse($j->jam_selesai)->format('H:i') }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="font-medium">{{ $j->kurikulum->tingkatDiniyah->nama_tingkat }}</span>
                                    <span class="text-gray-500">- {{ $j->kurikulum->mataPelajaran->nama_mapel }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $j->guru->nama_lengkap }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $j->ruangan ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-3 flex-wrap">
                                        <button type="button"
                                            onclick="openEditModal(
                                                {{ $j->id }},
                                                {{ $j->guru_id }},
                                                {{ $j->kurikulum_id }},
                                                '{{ $j->hari }}',
                                                '{{ $j->jam_mulai }}',
                                                '{{ $j->jam_selesai }}',
                                                '{{ addslashes($j->ruangan) }}'
                                            )"
                                            class="text-yellow-600 hover:text-yellow-800 text-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form action="{{ route('admin.jadwal-mengajar.destroy', $j->id) }}"
                                            method="POST" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                                onclick="return confirm('Yakin hapus jadwal ini? Data masih bisa dipulihkan di Trash.')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    <i class="fas fa-calendar-check text-3xl text-gray-300 mb-2 block"></i>
                                    @if (request('search'))
                                        Tidak ada jadwal yang cocok dengan pencarian "{{ request('search') }}".
                                    @else
                                        Belum ada jadwal mengajar.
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
    <div id="editModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-4 border-b sticky top-0 bg-white z-10 rounded-t-xl">
                <h3 class="font-bold text-lg text-gray-800">
                    <i class="fas fa-calendar-check text-navy-primary mr-2"></i> Edit Jadwal Mengajar
                </h3>
                <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <form id="editForm" method="POST" class="p-6">
                @csrf
                @method('PUT')

                <input type="hidden" name="tahun_ajaran_id" id="editTahunAjaranId" value="{{ $selectedTahun }}">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Guru</label>
                        <select name="guru_id" id="editGuruId" class="w-full border rounded-lg px-3 py-2 text-sm"
                            required>
                            <option value="">Pilih Guru</option>
                            @foreach ($guruList as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kurikulum (Tingkat - Mapel)</label>
                        <select name="kurikulum_id" id="editKurikulumId"
                            class="w-full border rounded-lg px-3 py-2 text-sm" required>
                            <option value="">Pilih Kurikulum</option>
                            @foreach ($kurikulumList as $k)
                                <option value="{{ $k->id }}">
                                    {{ $k->tingkatDiniyah->nama_tingkat }} - {{ $k->mataPelajaran->nama_mapel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Hari</label>
                        <select name="hari" id="editHari" class="w-full border rounded-lg px-3 py-2 text-sm"
                            required>
                            <option value="">Pilih Hari</option>
                            @foreach ($hariList as $h)
                                <option value="{{ $h }}">{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ruangan</label>
                        <input type="text" name="ruangan" id="editRuangan"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Contoh: Kelas A">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai</label>
                        <input type="time" name="jam_mulai" id="editJamMulai"
                            class="w-full border rounded-lg px-3 py-2 text-sm" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jam Selesai</label>
                        <input type="time" name="jam_selesai" id="editJamSelesai"
                            class="w-full border rounded-lg px-3 py-2 text-sm" required>
                    </div>
                </div>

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

    <script>
        function openEditModal(id, guruId, kurikulumId, hari, jamMulai, jamSelesai, ruangan) {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editForm');
            form.action = `/admin/jadwal-mengajar/${id}`;

            document.getElementById('editGuruId').value = guruId;
            document.getElementById('editKurikulumId').value = kurikulumId;
            document.getElementById('editHari').value = hari;
            document.getElementById('editJamMulai').value = jamMulai;
            document.getElementById('editJamSelesai').value = jamSelesai;
            document.getElementById('editRuangan').value = ruangan || '';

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

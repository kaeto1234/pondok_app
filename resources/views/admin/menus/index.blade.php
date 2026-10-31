@extends('layouts.admin')
@section('title', 'Menu Navigasi')
@section('content')

    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Menu Navigasi</h1>
            <p class="text-sm text-gray-500 mt-1">
                <i class="fas fa-info-circle mr-1"></i>
                Kelola menu navigasi website, termasuk submenu
            </p>
        </div>
        <a href="{{ route('admin.menus.trash') }}"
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
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- KIRI: FORM TAMBAH MENU --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-md p-6">
                <h2 class="text-lg font-bold text-gray-800 mb-4">
                    <i class="fas fa-plus-circle text-navy-primary mr-2"></i> Tambah Menu
                </h2>

                <form action="{{ route('admin.menus.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Label Menu <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="label" value="{{ old('label') }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Contoh: Profil" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Parent Menu</label>
                        <select name="parent_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">Tanpa Parent (Menu Utama)</option>
                            @foreach ($menusList as $m)
                                <option value="{{ $m->id }}" {{ old('parent_id') == $m->id ? 'selected' : '' }}>
                                    {{ $m->label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Menu</label>
                        <div class="flex gap-3">
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="type" value="post" checked class="mr-1"
                                    onclick="toggleCreateType('post')">
                                Halaman
                            </label>
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="type" value="link" class="mr-1"
                                    onclick="toggleCreateType('link')">
                                Link
                            </label>
                        </div>
                    </div>

                    <div id="create_post_select" class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Halaman</label>
                        <select name="post_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">-- Pilih Halaman --</option>
                            @foreach ($posts as $post)
                                <option value="{{ $post->id }}">{{ $post->title }} ({{ $post->post_type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="create_link_input" class="mb-3 hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-1">URL / Link</label>
                        <input type="text" name="url" value="{{ old('url') }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="https://... atau /kontak">
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Urutan</label>
                        <input type="number" name="order" value="{{ old('order', 0) }}"
                            class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>

                    <div class="mb-4">
                        <label class="inline-flex items-center text-sm">
                            <input type="checkbox" name="is_active" value="1" checked class="mr-2 rounded">
                            <span class="text-gray-700">Aktif</span>
                        </label>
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

        {{-- KANAN: TABEL DAFTAR MENU --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-50 flex justify-between items-center">
                    <h2 class="font-semibold text-gray-700">
                        <i class="fas fa-bars text-navy-primary mr-2"></i> Daftar Menu
                    </h2>
                    <span class="text-xs text-gray-500">Total: {{ $menus->count() }} menu utama</span>
                </div>

                {{-- Search --}}
                <div class="px-4 py-3 border-b bg-white">
                    <form method="GET" action="{{ route('admin.menus.index') }}" class="flex gap-2">
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari label menu..." class="flex-1 border rounded-lg px-3 py-2 text-sm">
                        <button type="submit"
                            class="bg-navy-primary text-white px-4 py-2 rounded-lg hover:bg-navy-hover transition text-sm">
                            <i class="fas fa-search"></i>
                        </button>
                        @if (request('search'))
                            <a href="{{ route('admin.menus.index') }}"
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
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Label</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tipe</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">URL / Halaman
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Urutan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($menus as $menu)
                                {{-- Menu Utama --}}
                                <tr class="border-b bg-gray-50">
                                    <td class="px-4 py-3 font-semibold text-gray-800 text-sm">{{ $menu->label }}</td>
                                    <td class="px-4 py-3">
                                        @if ($menu->post)
                                            <span
                                                class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">Halaman</span>
                                        @elseif($menu->link)
                                            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">Link</span>
                                        @else
                                            <span class="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded">Grup</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        @if ($menu->post)
                                            {{ $menu->post->post->title ?? '-' }}
                                        @elseif($menu->link)
                                            {{ $menu->link->url ?? '-' }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">{{ $menu->order }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex gap-3 flex-wrap">
                                            <button type="button"
                                                onclick="openEditModal(
                                                    {{ $menu->id }},
                                                    '{{ addslashes($menu->label) }}',
                                                    '{{ $menu->parent_id }}',
                                                    '{{ $menu->post ? 'post' : 'link' }}',
                                                    '{{ $menu->post->post_id ?? '' }}',
                                                    '{{ addslashes($menu->link->url ?? '') }}',
                                                    {{ $menu->order }},
                                                    {{ $menu->is_active ? 1 : 0 }}
                                                )"
                                                class="text-yellow-600 hover:text-yellow-800 text-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form action="{{ route('admin.menus.destroy', $menu->id) }}" method="POST"
                                                class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                                    onclick="return confirm('Yakin hapus menu ini? Data masih bisa dipulihkan di Trash.')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                {{-- Submenu --}}
                                @foreach ($menu->children as $child)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm text-gray-600 pl-8">
                                            <span class="text-gray-400 mr-1">↳</span> {{ $child->label }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($child->post)
                                                <span
                                                    class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">Halaman</span>
                                            @elseif($child->link)
                                                <span
                                                    class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">Link</span>
                                            @else
                                                <span class="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            @if ($child->post)
                                                {{ $child->post->post->title ?? '-' }}
                                            @elseif($child->link)
                                                {{ $child->link->url ?? '-' }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm">{{ $child->order }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex gap-3 flex-wrap">
                                                <button type="button"
                                                    onclick="openEditModal(
                                                        {{ $child->id }},
                                                        '{{ addslashes($child->label) }}',
                                                        '{{ $child->parent_id }}',
                                                        '{{ $child->post ? 'post' : 'link' }}',
                                                        '{{ $child->post->post_id ?? '' }}',
                                                        '{{ addslashes($child->link->url ?? '') }}',
                                                        {{ $child->order }},
                                                        {{ $child->is_active ? 1 : 0 }}
                                                    )"
                                                    class="text-yellow-600 hover:text-yellow-800 text-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <form action="{{ route('admin.menus.destroy', $child->id) }}"
                                                    method="POST" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm"
                                                        onclick="return confirm('Yakin hapus submenu ini? Data masih bisa dipulihkan di Trash.')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                        <i class="fas fa-bars text-3xl text-gray-300 mb-2 block"></i>
                                        @if (request('search'))
                                            Tidak ada menu yang cocok dengan pencarian "{{ request('search') }}".
                                        @else
                                            Belum ada menu.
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

    {{-- ==================== MODAL EDIT MENU ==================== --}}
    <div id="editModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            {{-- Header --}}
            <div class="flex justify-between items-center p-4 border-b sticky top-0 bg-white z-10 rounded-t-xl">
                <h3 class="font-bold text-lg text-gray-800">
                    <i class="fas fa-bars text-navy-primary mr-2"></i> Edit Menu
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
                    {{-- Label --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Label Menu <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="label" id="editLabel"
                            class="w-full border rounded-lg px-3 py-2 text-sm" required>
                    </div>

                    {{-- Parent --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Parent Menu</label>
                        <select name="parent_id" id="editParentId" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">Tanpa Parent (Menu Utama)</option>
                            @foreach ($menusList as $m)
                                <option value="{{ $m->id }}">{{ $m->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tipe --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Menu</label>
                        <div class="flex gap-3">
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="type" value="post" class="mr-1 edit-type-radio"
                                    onclick="toggleEditType('post')">
                                Halaman
                            </label>
                            <label class="inline-flex items-center text-sm">
                                <input type="radio" name="type" value="link" class="mr-1 edit-type-radio"
                                    onclick="toggleEditType('link')">
                                Link
                            </label>
                        </div>
                    </div>

                    {{-- Post Select --}}
                    <div id="edit_post_select" class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Halaman</label>
                        <select name="post_id" id="editPostId" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">-- Pilih Halaman --</option>
                            @foreach ($posts as $post)
                                <option value="{{ $post->id }}">{{ $post->title }} ({{ $post->post_type }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Link Input --}}
                    <div id="edit_link_input" class="md:col-span-2 hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-1">URL / Link</label>
                        <input type="text" name="url" id="editUrl"
                            class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="https://... atau /kontak">
                    </div>

                    {{-- Urutan --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Urutan</label>
                        <input type="number" name="order" id="editOrder"
                            class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>

                    {{-- Status --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="is_active" id="editIsActive" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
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

    <script>
        // === TOGGLE TYPE DI FORM TAMBAH ===
        function toggleCreateType(type) {
            if (type === 'post') {
                document.getElementById('create_post_select').classList.remove('hidden');
                document.getElementById('create_link_input').classList.add('hidden');
            } else {
                document.getElementById('create_post_select').classList.add('hidden');
                document.getElementById('create_link_input').classList.remove('hidden');
            }
        }

        // === TOGGLE TYPE DI MODAL EDIT ===
        function toggleEditType(type) {
            if (type === 'post') {
                document.getElementById('edit_post_select').classList.remove('hidden');
                document.getElementById('edit_link_input').classList.add('hidden');
            } else {
                document.getElementById('edit_post_select').classList.add('hidden');
                document.getElementById('edit_link_input').classList.remove('hidden');
            }
        }

        // === BUKA MODAL EDIT ===
        function openEditModal(id, label, parentId, type, postId, url, order, isActive) {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editForm');
            form.action = `/admin/menus/${id}`;

            document.getElementById('editLabel').value = label;
            document.getElementById('editParentId').value = parentId || '';
            document.getElementById('editOrder').value = order;
            document.getElementById('editIsActive').value = isActive;

            // Set tipe radio
            document.querySelectorAll('.edit-type-radio').forEach(r => {
                r.checked = (r.value === type);
            });

            // Set field post/link
            document.getElementById('editPostId').value = postId || '';
            document.getElementById('editUrl').value = url || '';

            // Toggle visibility
            toggleEditType(type);

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        // === TUTUP MODAL ===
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

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGuruRequest;
use App\Http\Requests\UpdateGuruRequest;
use App\Models\Guru;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $gurus = Guru::with('user')
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_lengkap', 'like', '%'.$request->search.'%')
                        ->orWhere('nip', 'like', '%'.$request->search.'%')
                        ->orWhere('email', 'like', '%'.$request->search.'%');
                })
            )
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('admin.guru.index', compact('gurus'));
    }

    public function store(StoreGuruRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $guruRoleId = Role::where('name', 'guru')->value('id');

                if (! $guruRoleId) {
                    throw new \RuntimeException("Role 'guru' tidak ditemukan di database.");
                }

                $user = User::create([
                    'username' => $request->username,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'full_name' => $request->nama_lengkap,
                    'is_active' => true,
                    'role_id' => $guruRoleId,
                ]);

                Guru::create([
                    'user_id' => $user->id,
                    'nip' => $request->nip,
                    'nama_lengkap' => $request->nama_lengkap,
                    'email' => $request->email,
                    'telepon' => $request->telepon,
                    'keahlian' => $request->keahlian,
                    'tanggal_masuk' => $request->tanggal_masuk,
                    'is_active' => true,
                ]);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal menambahkan guru: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.guru.index')
            ->with('success', 'Guru berhasil ditambahkan dan akun login telah dibuat.');
    }

    public function edit($id)
    {
        $guru = Guru::with('user')->findOrFail($id);

        return view('admin.guru.edit', compact('guru'));
    }

    public function update(UpdateGuruRequest $request, $id)
    {
        $guru = Guru::with('user')->findOrFail($id);

        try {
            DB::transaction(function () use ($request, $guru) {
                $userData = [
                    'username' => $request->username,
                    'email' => $request->email,
                    'full_name' => $request->nama_lengkap,
                    'is_active' => $request->boolean('is_active', true),
                ];

                if ($request->filled('password')) {
                    $userData['password'] = Hash::make($request->password);
                }

                $guru->user->update($userData);

                $guru->update([
                    'nip' => $request->nip,
                    'nama_lengkap' => $request->nama_lengkap,
                    'email' => $request->email,
                    'telepon' => $request->telepon,
                    'keahlian' => $request->keahlian,
                    'tanggal_masuk' => $request->tanggal_masuk,
                    'is_active' => $request->boolean('is_active', true),
                ]);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update guru: '.$e->getMessage())
                ->withInput();
        }

        return redirect()->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $guru = Guru::with('user')->findOrFail($id);

        try {
            DB::transaction(function () use ($guru) {
                $user = $guru->user;
                $guru->delete();
                if ($user) {
                    $user->delete();
                }
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus guru: '.$e->getMessage());
        }

        return redirect()->route('admin.guru.index')
            ->with('success', 'Guru berhasil dihapus. Data masih bisa dipulihkan di halaman Trash.');
    }

    public function trash(Request $request)
    {
        $gurus = Guru::onlyTrashed()
            ->with('user')
            ->when($request->search, fn ($q) => $q
                ->where(function ($sub) use ($request) {
                    $sub->where('nama_lengkap', 'like', '%'.$request->search.'%')
                        ->orWhere('nip', 'like', '%'.$request->search.'%')
                        ->orWhere('email', 'like', '%'.$request->search.'%');
                })
            )
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.guru.trash', compact('gurus'));
    }

    public function restore($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $guru = Guru::onlyTrashed()->findOrFail($id);
                $guru->restore();

                if ($guru->user_id) {
                    $user = User::onlyTrashed()->find($guru->user_id);
                    if ($user) {
                        $user->restore();
                    }
                }
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan guru: '.$e->getMessage());
        }

        return back()->with('success', 'Data guru berhasil dipulihkan.');
    }

    public function forceDelete($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $guru = Guru::onlyTrashed()->findOrFail($id);
                $userId = $guru->user_id;

                $guru->forceDelete();

                if ($userId) {
                    $user = User::onlyTrashed()->find($userId);
                    if ($user) {
                        $user->forceDelete();
                    }
                }
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: '.$e->getMessage());
        }

        return back()->with('success', 'Data guru berhasil dihapus permanen.');
    }
}
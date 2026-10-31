<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\UpdatePasswordRequest;
use App\Http\Requests\Guru\UpdateProfileRequest;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function index()
    {
        $user = User::findOrFail(session('user_id'));

        $guru = Guru::firstOrCreate(
            ['user_id' => $user->id],
            ['nama_lengkap' => $user->full_name]
        );

        return view('guru.dashboard', compact('user', 'guru'));
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = User::findOrFail(session('user_id'));

        try {
            DB::transaction(function () use ($request, $user) {
                $user->update($request->only(['full_name', 'email', 'username']));

                Guru::where('user_id', $user->id)->update([
                    'nama_lengkap' => $request->full_name,
                    'email' => $request->email,
                    'telepon' => $request->telepon,
                    'keahlian' => $request->keahlian,
                ]);
            });
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update profil: '.$e->getMessage())
                ->withInput();
        }

        session([
            'user_name' => $request->full_name,
            'user_email' => $request->email,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = User::findOrFail(session('user_id'));

        try {
            $user->update(['password' => Hash::make($request->password_baru)]);
        } catch (\Exception $e) {
            return back()
                ->with('error', 'Gagal update password: '.$e->getMessage())
                ->with('tab', 'password');
        }

        return back()
            ->with('success', 'Password berhasil diperbarui.')
            ->with('tab', 'password');
    }
}

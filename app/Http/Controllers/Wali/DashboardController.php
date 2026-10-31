<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\UpdatePasswordRequest;
use App\Http\Requests\Wali\UpdateProfileRequest;
use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function index()
    {
        $user = User::findOrFail(session('user_id'));
        $orangTua = OrangTua::where('user_id', $user->id)->with('santri')->first();
        $santri = $orangTua?->santri;

        return view('wali.dashboard', compact('user', 'orangTua', 'santri'));
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = User::findOrFail(session('user_id'));

        try {
            DB::transaction(function () use ($request, $user) {
                $user->update($request->only(['full_name', 'email', 'username']));

                $orangTua = OrangTua::where('user_id', $user->id)->first();

                if ($orangTua) {
                    $orangTua->update($request->only([
                        'telepon_ayah', 'telepon_ibu', 'alamat',
                    ]));
                }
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

<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Admin;
use App\Models\Pengajar;
use App\Models\Siswa;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $loginInput = trim($request->input('login') ?? $request->input('email') ?? $request->input('username') ?? '');

        $validator = Validator::make([
            'login' => $loginInput,
            'password' => $request->input('password')
        ], [
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Admin::where('email', $loginInput)->orWhere('name', $loginInput)->first()
             ?? Pengajar::where('email', $loginInput)->orWhere('name', $loginInput)->first()
             ?? Siswa::where('email', $loginInput)->orWhere('name', $loginInput)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email/Username atau password salah'
            ], 401);
        }

        if (!($user instanceof Admin) && !$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.'
            ], 403);
        }

        $token = $user->createToken('btqr_auth_token')->plainTextToken;

        $role = match(true) {
            $user instanceof Admin   => 'admin',
            $user instanceof Pengajar => 'pengajar',
            $user instanceof Siswa   => 'siswa',
        };

        $user->role = $role;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'user' => $user,
                'token' => $token,
                'role' => $role
            ]
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar'
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', strtolower($credentials['email']))->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Email atau password salah.']]);
        }

        $token = $user->createToken($credentials['device_name'] ?? 'nuxt-client')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'data' => ['token' => $token, 'token_type' => 'Bearer', 'user' => $user],
        ]);
    }

    public function logout(Request $request)
    {
        // Bearer token logout; cookie-session Sanctum tidak memiliki currentAccessToken yang persisten.
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['status' => 'success', 'message' => 'Logout berhasil']);
    }
}

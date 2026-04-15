<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = JWTAuth::fromUser($user);

        return $this->success([
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'status' => $user->status,
            ],
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], '注册成功', 201);
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('username', $request->username)
            ->orWhere('email', $request->username)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->error('用户名或密码错误', 'INVALID_CREDENTIALS', 401);
        }

        if (!$user->is_active) {
            return $this->error('账号已被禁用', 'ACCOUNT_DISABLED', 403);
        }

        $token = JWTAuth::fromUser($user);

        $user->update([
            'status' => 'online',
            'last_login_at' => now(),
        ]);

        return $this->success([
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'status' => $user->status,
                'is_admin' => $user->is_admin,
            ],
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], '登录成功');
    }

    public function logout()
    {
        $user = auth()->user();
        $user->update(['status' => 'offline']);
        
        JWTAuth::invalidate(JWTAuth::getToken());

        return $this->success(null, '退出成功');
    }

    public function refresh()
    {
        $token = JWTAuth::refresh(JWTAuth::getToken());

        return $this->success([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], '刷新成功');
    }

    public function me()
    {
        $user = auth()->user();

        return $this->success([
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'status' => $user->status,
            'is_admin' => $user->is_admin,
            'created_at' => $user->created_at,
        ]);
    }
}

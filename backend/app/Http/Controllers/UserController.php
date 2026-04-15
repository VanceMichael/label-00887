<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function search(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:50',
        ]);

        $keyword = $request->keyword;
        $currentUserId = auth()->id();

        $users = User::where('id', '!=', $currentUserId)
            ->where('is_active', true)
            ->where(function ($query) use ($keyword) {
                $query->where('username', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            })
            ->select('id', 'username', 'email', 'avatar', 'status')
            ->limit(20)
            ->get();

        return $this->success($users);
    }

    public function show($id)
    {
        $user = User::where('is_active', true)
            ->select('id', 'username', 'email', 'avatar', 'status', 'created_at')
            ->findOrFail($id);

        return $this->success($user);
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'username' => 'sometimes|string|min:2|max:36',
            'email' => 'sometimes|email|max:100',
            'signature' => 'nullable|string|max:80',
            'gender' => 'nullable|in:male,female,other',
            'birthday' => 'nullable|date',
            'avatar' => 'nullable|image|max:2048',
        ]);

        $user = auth()->user();
        
        if ($request->has('username') && $request->username) {
            $exists = User::where('username', $request->username)
                ->where('id', '!=', $user->id)
                ->exists();
            if ($exists) {
                return $this->error('用户名已被使用', 'USERNAME_EXISTS', 400);
            }
            $user->username = $request->username;
        }
        
        if ($request->has('email') && $request->email) {
            $exists = User::where('email', $request->email)
                ->where('id', '!=', $user->id)
                ->exists();
            if ($exists) {
                return $this->error('邮箱已被使用', 'EMAIL_EXISTS', 400);
            }
            $user->email = $request->email;
        }
        
        if ($request->has('signature')) {
            $user->signature = $request->signature;
        }
        
        if ($request->has('gender')) {
            $user->gender = $request->gender;
        }
        
        if ($request->has('birthday')) {
            $user->birthday = $request->birthday;
        }
        
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = '/storage/' . $path;
        }

        $user->save();

        return $this->success([
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'signature' => $user->signature,
            'gender' => $user->gender,
            'birthday' => $user->birthday,
            'status' => $user->status,
        ], '更新成功');
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'status' => 'required|in:online,offline,busy',
        ]);

        $user = auth()->user();
        $user->update(['status' => $request->status]);

        return $this->success([
            'status' => $user->status,
        ], '状态更新成功');
    }
}

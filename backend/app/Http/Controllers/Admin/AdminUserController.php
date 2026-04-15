<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Message;
use App\Models\OperationLog;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function dashboard()
    {
        $totalUsers = User::where('is_admin', false)->count();
        $onlineUsers = User::where('is_admin', false)->where('status', 'online')->count();
        $totalMessages = Message::count();
        $todayMessages = Message::whereDate('created_at', today())->count();

        return $this->success([
            'total_users' => $totalUsers,
            'online_users' => $onlineUsers,
            'total_messages' => $totalMessages,
            'today_messages' => $todayMessages,
        ]);
    }

    public function index(Request $request)
    {
        $request->validate([
            'keyword' => 'sometimes|string|max:50',
            'status' => 'sometimes|in:online,offline,busy',
            'is_active' => 'sometimes|boolean',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $query = User::query();

        if ($request->has('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = $request->get('per_page', 20);
        
        $users = $query->select('id', 'username', 'email', 'avatar', 'status', 'is_active', 'is_admin', 'last_login_at', 'created_at')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return $this->paginate($users);
    }

    public function show($id)
    {
        $user = User::findOrFail($id);

        $messageCount = Message::where('sender_id', $id)->count();
        $loginCount = OperationLog::where('user_id', $id)
            ->where('action', 'user.login')
            ->count();

        return $this->success([
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'status' => $user->status,
            'is_active' => $user->is_active,
            'is_admin' => $user->is_admin,
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
            'statistics' => [
                'message_count' => $messageCount,
                'login_count' => $loginCount,
            ],
        ]);
    }

    public function disable($id)
    {
        $user = User::findOrFail($id);

        if ($user->is_admin) {
            return $this->error('不能禁用管理员账号', 'CANNOT_DISABLE_ADMIN', 403);
        }

        $user->update([
            'is_active' => false,
            'status' => 'offline',
        ]);

        return $this->success(null, '账号已禁用');
    }

    public function enable($id)
    {
        $user = User::findOrFail($id);

        $user->update(['is_active' => true]);

        return $this->success(null, '账号已启用');
    }
}

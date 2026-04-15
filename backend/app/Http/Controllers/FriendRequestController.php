<?php

namespace App\Http\Controllers;

use App\Models\FriendRequest;
use App\Models\Contact;
use App\Models\User;
use App\Exceptions\BusinessException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendRequestController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        $requests = FriendRequest::with(['sender:id,username,avatar,status'])
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($request) {
                return [
                    'id' => $request->id,
                    'sender' => $request->sender,
                    'message' => $request->message,
                    'status' => $request->status,
                    'created_at' => $request->created_at,
                ];
            });

        return $this->success($requests);
    }

    public function store(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'message' => 'nullable|string|max:200',
        ]);

        $user = auth()->user();
        $receiverId = $request->receiver_id;

        if ($user->id === $receiverId) {
            return $this->error('不能添加自己为好友', 'CANNOT_ADD_SELF', 400);
        }

        $receiver = User::find($receiverId);
        if (!$receiver || !$receiver->is_active) {
            return $this->error('该用户不存在', 'USER_NOT_FOUND', 404);
        }

        $existingContact = Contact::where('user_id', $user->id)
            ->where('contact_id', $receiverId)
            ->exists();

        if ($existingContact) {
            return $this->error('已经是好友了', 'ALREADY_FRIENDS', 400);
        }

        $existingRequest = FriendRequest::where('status', 'pending')
            ->where(function ($query) use ($user, $receiverId) {
                $query->where(function ($q) use ($user, $receiverId) {
                    $q->where('sender_id', $user->id)->where('receiver_id', $receiverId);
                })->orWhere(function ($q) use ($user, $receiverId) {
                    $q->where('sender_id', $receiverId)->where('receiver_id', $user->id);
                });
            })->first();

        if ($existingRequest) {
            return $this->error('已有待处理的好友请求', 'REQUEST_EXISTS', 400);
        }

        // 删除所有旧的好友请求记录（无论状态）
        FriendRequest::where(function ($query) use ($user, $receiverId) {
            $query->where(function ($q) use ($user, $receiverId) {
                $q->where('sender_id', $user->id)->where('receiver_id', $receiverId);
            })->orWhere(function ($q) use ($user, $receiverId) {
                $q->where('sender_id', $receiverId)->where('receiver_id', $user->id);
            });
        })->delete();

        $friendRequest = FriendRequest::create([
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'message' => $request->message,
            'status' => 'pending',
        ]);

        return $this->success([
            'id' => $friendRequest->id,
            'receiver_id' => $receiverId,
            'status' => 'pending',
        ], '好友请求已发送', 201);
    }

    public function accept($id)
    {
        $user = auth()->user();
        
        $friendRequest = FriendRequest::where('id', $id)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $friendRequest->update(['status' => 'accepted']);

        Contact::create([
            'user_id' => $user->id,
            'contact_id' => $friendRequest->sender_id,
        ]);

        Contact::create([
            'user_id' => $friendRequest->sender_id,
            'contact_id' => $user->id,
        ]);

        return $this->success(null, '已添加好友');
    }

    public function reject($id)
    {
        $user = auth()->user();
        
        $friendRequest = FriendRequest::where('id', $id)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $friendRequest->update(['status' => 'rejected']);

        return $this->success(null, '已拒绝好友请求');
    }
}

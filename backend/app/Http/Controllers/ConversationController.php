<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Contact;
use App\Exceptions\BusinessException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $contactIds = Contact::where('user_id', $user->id)->pluck('contact_id')->toArray();
        
        $conversations = $user->conversations()
            ->with(['latestMessage.sender:id,username,avatar', 'members:id,username,avatar,status'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->filter(function ($conversation) use ($user, $contactIds) {
                if ($conversation->isPrivate()) {
                    $otherMember = $conversation->members->firstWhere('id', '!=', $user->id);
                    return $otherMember && in_array($otherMember->id, $contactIds);
                }
                return true;
            })
            ->map(function ($conversation) use ($user) {
                $data = [
                    'id' => $conversation->id,
                    'type' => $conversation->type,
                    'name' => $conversation->name,
                    'avatar' => $conversation->avatar,
                    'latest_message' => $conversation->latestMessage,
                    'updated_at' => $conversation->updated_at,
                ];

                if ($conversation->isPrivate()) {
                    $otherMember = $conversation->members->firstWhere('id', '!=', $user->id);
                    if ($otherMember) {
                        $data['name'] = $otherMember->username;
                        $data['avatar'] = $otherMember->avatar;
                        $data['other_user'] = [
                            'id' => $otherMember->id,
                            'username' => $otherMember->username,
                            'avatar' => $otherMember->avatar,
                            'status' => $otherMember->status,
                        ];
                    }
                } else {
                    $data['member_count'] = $conversation->members->count();
                    $data['owner_id'] = $conversation->owner_id;
                }

                return $data;
            })
            ->values();

        return $this->success($conversations);
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = auth()->user();
        $targetUserId = $request->user_id;

        if ($user->id === $targetUserId) {
            return $this->error('不能与自己创建会话', 'CANNOT_CHAT_SELF', 400);
        }

        $isContact = Contact::where('user_id', $user->id)
            ->where('contact_id', $targetUserId)
            ->exists();

        if (!$isContact) {
            return $this->error('只能与好友创建会话', 'NOT_FRIENDS', 400);
        }

        $existingConversation = Conversation::where('type', 'private')
            ->whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->whereHas('members', function ($query) use ($targetUserId) {
                $query->where('user_id', $targetUserId);
            })
            ->first();

        if ($existingConversation) {
            return $this->success([
                'id' => $existingConversation->id,
                'type' => 'private',
                'is_new' => false,
            ]);
        }

        $conversation = DB::transaction(function () use ($user, $targetUserId) {
            $conversation = Conversation::create([
                'type' => 'private',
            ]);

            ConversationMember::create([
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'role' => 'member',
            ]);

            ConversationMember::create([
                'conversation_id' => $conversation->id,
                'user_id' => $targetUserId,
                'role' => 'member',
            ]);

            return $conversation;
        });

        return $this->success([
            'id' => $conversation->id,
            'type' => 'private',
            'is_new' => true,
        ], '会话创建成功', 201);
    }

    public function show($id)
    {
        $user = auth()->user();
        
        $conversation = Conversation::with(['members:id,username,avatar,status'])
            ->whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->findOrFail($id);

        $data = [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'name' => $conversation->name,
            'avatar' => $conversation->avatar,
            'members' => $conversation->members,
            'created_at' => $conversation->created_at,
        ];

        if ($conversation->isPrivate()) {
            $otherMember = $conversation->members->firstWhere('id', '!=', $user->id);
            if ($otherMember) {
                $data['name'] = $otherMember->username;
                $data['avatar'] = $otherMember->avatar;
            }
        }

        return $this->success($data);
    }
}

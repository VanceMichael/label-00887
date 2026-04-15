<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Conversation;
use App\Models\Contact;
use App\Exceptions\BusinessException;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, $conversationId)
    {
        $user = auth()->user();
        
        $conversation = Conversation::findOrFail($conversationId);

        $perPage = min($request->get('per_page', 50), 100);
        
        $messages = Message::with(['sender:id,username,avatar'])
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $items = collect($messages->items())->reverse()->values();

        return $this->success([
            'items' => $items,
            'pagination' => [
                'current_page' => $messages->currentPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
                'last_page' => $messages->lastPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|integer|exists:conversations,id',
            'content' => 'required|string|max:5000',
            'type' => 'sometimes|in:text,image,file',
        ]);

        $user = auth()->user();
        $conversationId = $request->conversation_id;

        $conversation = Conversation::with('members')
            ->whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->find($conversationId);

        if (!$conversation) {
            return $this->error('无权发送消息到此会话', 'FORBIDDEN', 403);
        }

        if ($conversation->type === 'private') {
            $otherMember = $conversation->members->where('id', '!=', $user->id)->first();
            if ($otherMember) {
                $isFriend = Contact::where('user_id', $user->id)
                    ->where('contact_id', $otherMember->id)
                    ->exists();
                if (!$isFriend) {
                    return $this->error('对方不是你的好友，无法发送消息', 'NOT_FRIEND', 403);
                }
            }
        }

        $message = Message::create([
            'conversation_id' => $conversationId,
            'sender_id' => $user->id,
            'content' => $request->content,
            'type' => $request->get('type', 'text'),
            'status' => 'sent',
        ]);

        $conversation->touch();

        $message->load('sender:id,username,avatar');

        return $this->success([
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'sender' => $message->sender,
            'content' => $message->content,
            'type' => $message->type,
            'status' => $message->status,
            'created_at' => $message->created_at,
        ], '发送成功', 201);
    }

    public function markAsRead($id)
    {
        $user = auth()->user();
        
        $message = Message::whereHas('conversation.members', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->findOrFail($id);

        if ($message->sender_id !== $user->id) {
            $message->markAsRead();
        }

        return $this->success(null, '已标记为已读');
    }

    public function search(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:100',
            'conversation_id' => 'sometimes|integer|exists:conversations,id',
        ]);

        $user = auth()->user();
        $keyword = $request->keyword;

        $query = Message::with(['sender:id,username,avatar', 'conversation:id,type,name'])
            ->whereHas('conversation.members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->where('content', 'like', "%{$keyword}%");

        if ($request->has('conversation_id')) {
            $query->where('conversation_id', $request->conversation_id);
        }

        $messages = $query->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return $this->success($messages);
    }
}

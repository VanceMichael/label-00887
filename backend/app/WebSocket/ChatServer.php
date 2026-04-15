<?php

namespace App\WebSocket;

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use App\Models\User;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\Contact;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;

class ChatServer implements MessageComponentInterface
{
    protected $clients;
    protected $userConnections;

    public function __construct()
    {
        $this->clients = new \SplObjectStorage;
        $this->userConnections = [];
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients->attach($conn);
        $conn->userId = null;
        Log::info('[WebSocket] 新连接建立', ['resourceId' => $conn->resourceId]);
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        $data = json_decode($msg, true);
        if (!$data || !isset($data['type'])) return;

        switch ($data['type']) {
            case 'auth':
                $this->handleAuth($from, $data);
                break;
            case 'message':
                $this->handleMessage($from, $data);
                break;
            case 'notify_message':
                $this->handleNotifyMessage($from, $data);
                break;
            case 'notify_friend_request':
                $this->handleNotifyFriendRequest($from, $data);
                break;
            case 'notify_group_request':
                $this->handleNotifyGroupRequest($from, $data);
                break;
            case 'ping':
                $from->send(json_encode(['type' => 'pong']));
                break;
        }
    }

    protected function handleAuth(ConnectionInterface $conn, array $data)
    {
        try {
            $token = $data['token'] ?? '';
            JWTAuth::setToken($token);
            $user = JWTAuth::authenticate();
            
            if ($user) {
                $conn->userId = $user->id;
                $this->userConnections[$user->id] = $conn;
                
                // 更新用户状态为在线
                $user->update(['status' => 'online']);
                
                $conn->send(json_encode([
                    'type' => 'auth_success',
                    'user_id' => $user->id
                ]));
                
                Log::info('[WebSocket] 用户认证成功', ['userId' => $user->id, 'username' => $user->username]);
                
                // 通知好友该用户上线
                $this->broadcastStatusChange($user->id, 'online');
            } else {
                Log::warning('[WebSocket] 认证失败: 无效的token');
                $conn->send(json_encode([
                    'type' => 'auth_error',
                    'message' => '认证失败'
                ]));
            }
        } catch (\Exception $e) {
            Log::error('[WebSocket] 认证异常', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            $conn->send(json_encode([
                'type' => 'auth_error',
                'message' => '认证失败'
            ]));
        }
    }

    protected function handleMessage(ConnectionInterface $from, array $data)
    {
        try {
            if (!$from->userId) {
                $from->send(json_encode(['type' => 'error', 'message' => '未认证']));
                return;
            }

            $conversationId = $data['conversation_id'] ?? null;
            $content = $data['content'] ?? '';

            if (!$conversationId || !$content) return;

            $conversation = Conversation::with('members')->find($conversationId);

            if (!$conversation) return;

            if ($conversation->type === 'private') {
                $otherMember = $conversation->members->where('id', '!=', $from->userId)->first();
                if ($otherMember) {
                    $isFriend = Contact::where('user_id', $from->userId)
                        ->where('contact_id', $otherMember->id)
                        ->exists();
                    if (!$isFriend) {
                        $from->send(json_encode([
                            'type' => 'error',
                            'message' => '对方不是你的好友，无法发送消息'
                        ]));
                        return;
                    }
                }
            }

            $message = Message::create([
                'conversation_id' => $conversationId,
                'sender_id' => $from->userId,
                'content' => $content,
                'type' => 'text',
                'status' => 'sent',
            ]);

            $message->load('sender:id,username,avatar');
            $conversation->touch();

            $messageData = [
                'type' => 'new_message',
                'data' => [
                    'id' => $message->id,
                    'conversation_id' => $message->conversation_id,
                    'sender' => $message->sender,
                    'content' => $message->content,
                    'type' => $message->type,
                    'status' => $message->status,
                    'created_at' => $message->created_at->toISOString(),
                ]
            ];

            $memberIds = $conversation->members()->pluck('users.id')->toArray();
            foreach ($memberIds as $memberId) {
                if (isset($this->userConnections[$memberId])) {
                    $this->userConnections[$memberId]->send(json_encode($messageData));
                }
            }
        } catch (\Exception $e) {
            Log::error('[WebSocket] 消息处理异常', [
                'userId' => $from->userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            $from->send(json_encode(['type' => 'error', 'message' => '消息发送失败']));
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);
        if ($conn->userId && isset($this->userConnections[$conn->userId])) {
            Log::info('[WebSocket] 用户断开连接', ['userId' => $conn->userId]);
            
            // 更新用户状态为离线
            try {
                $user = User::find($conn->userId);
                if ($user) {
                    $user->update(['status' => 'offline']);
                    // 通知好友该用户下线
                    $this->broadcastStatusChange($conn->userId, 'offline');
                }
            } catch (\Exception $e) {
                Log::error('[WebSocket] 更新用户离线状态失败', [
                    'userId' => $conn->userId,
                    'error' => $e->getMessage()
                ]);
            }
            unset($this->userConnections[$conn->userId]);
        }
    }

    /**
     * 广播用户状态变化给所有好友
     */
    protected function broadcastStatusChange($userId, $status)
    {
        try {
            // 获取该用户的所有好友
            $friendIds = Contact::where('contact_id', $userId)->pluck('user_id')->toArray();
            
            $statusData = [
                'type' => 'user_status',
                'data' => [
                    'user_id' => $userId,
                    'status' => $status
                ]
            ];
            
            foreach ($friendIds as $friendId) {
                if (isset($this->userConnections[$friendId])) {
                    $this->userConnections[$friendId]->send(json_encode($statusData));
                }
            }
        } catch (\Exception $e) {
            Log::error('[WebSocket] 广播状态变化失败', [
                'userId' => $userId,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function handleNotifyMessage(ConnectionInterface $from, array $data)
    {
        try {
            if (!$from->userId) return;

            $messageId = $data['message_id'] ?? null;
            $conversationId = $data['conversation_id'] ?? null;

            if (!$messageId || !$conversationId) return;

            $message = Message::with('sender:id,username,avatar')->find($messageId);
            if (!$message || $message->conversation_id != $conversationId) return;

            $conversation = Conversation::with('members')->find($conversationId);
            if (!$conversation) return;

            $messageData = [
                'type' => 'new_message',
                'data' => [
                    'id' => $message->id,
                    'conversation_id' => $message->conversation_id,
                    'sender' => $message->sender,
                    'content' => $message->content,
                    'type' => $message->type,
                    'status' => $message->status,
                    'created_at' => $message->created_at->toISOString(),
                ]
            ];

            $memberIds = $conversation->members()->pluck('users.id')->toArray();
            foreach ($memberIds as $memberId) {
                if ($memberId != $from->userId && isset($this->userConnections[$memberId])) {
                    $this->userConnections[$memberId]->send(json_encode($messageData));
                }
            }
        } catch (\Exception $e) {
            Log::error('[WebSocket] 通知消息处理异常', [
                'userId' => $from->userId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * 通知好友请求
     */
    protected function handleNotifyFriendRequest(ConnectionInterface $from, array $data)
    {
        try {
            if (!$from->userId) return;
            $receiverId = $data['receiver_id'] ?? null;
            if (!$receiverId) return;

            if (isset($this->userConnections[$receiverId])) {
                $this->userConnections[$receiverId]->send(json_encode([
                    'type' => 'friend_request',
                    'data' => ['sender_id' => $from->userId]
                ]));
            }
        } catch (\Exception $e) {
            Log::error('[WebSocket] 好友请求通知异常', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 通知群申请
     */
    protected function handleNotifyGroupRequest(ConnectionInterface $from, array $data)
    {
        try {
            if (!$from->userId) return;
            $groupId = $data['group_id'] ?? null;
            if (!$groupId) return;

            $group = Conversation::where('type', 'group')->find($groupId);
            if (!$group || !$group->owner_id) return;

            if (isset($this->userConnections[$group->owner_id])) {
                $this->userConnections[$group->owner_id]->send(json_encode([
                    'type' => 'group_request',
                    'data' => ['group_id' => $groupId, 'sender_id' => $from->userId]
                ]));
            }
        } catch (\Exception $e) {
            Log::error('[WebSocket] 群申请通知异常', ['error' => $e->getMessage()]);
        }
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        Log::error('[WebSocket] 连接错误', [
            'resourceId' => $conn->resourceId,
            'userId' => $conn->userId ?? null,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        $conn->close();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\GroupRequest;
use App\Exceptions\BusinessException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:2|max:50',
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        $user = auth()->user();
        $memberIds = array_unique($request->member_ids);
        $memberIds = array_filter($memberIds, fn($id) => $id !== $user->id);

        $group = DB::transaction(function () use ($user, $request, $memberIds) {
            $group = Conversation::create([
                'type' => 'group',
                'name' => $request->name,
                'owner_id' => $user->id,
            ]);

            ConversationMember::create([
                'conversation_id' => $group->id,
                'user_id' => $user->id,
                'role' => 'owner',
            ]);

            foreach ($memberIds as $memberId) {
                ConversationMember::create([
                    'conversation_id' => $group->id,
                    'user_id' => $memberId,
                    'role' => 'member',
                ]);
            }

            return $group;
        });

        return $this->success([
            'id' => $group->id,
            'name' => $group->name,
            'type' => 'group',
            'member_count' => count($memberIds) + 1,
        ], '群组创建成功', 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|string|min:2|max:50',
            'avatar' => 'sometimes|string|max:255',
        ]);

        $user = auth()->user();
        
        $group = Conversation::where('type', 'group')
            ->where('owner_id', $user->id)
            ->findOrFail($id);

        $group->update($request->only(['name', 'avatar']));

        return $this->success([
            'id' => $group->id,
            'name' => $group->name,
            'avatar' => $group->avatar,
        ], '更新成功');
    }

    public function addMembers(Request $request, $id)
    {
        $request->validate([
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        $user = auth()->user();
        
        $group = Conversation::where('type', 'group')
            ->whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->whereIn('role', ['owner', 'admin']);
            })
            ->findOrFail($id);

        $existingMemberIds = $group->members()->pluck('users.id')->toArray();
        $newMemberIds = array_diff($request->member_ids, $existingMemberIds);

        if (empty($newMemberIds)) {
            return $this->error('所选用户已在群组中', 'MEMBERS_EXIST', 400);
        }

        DB::transaction(function () use ($group, $newMemberIds) {
            foreach ($newMemberIds as $memberId) {
                ConversationMember::create([
                    'conversation_id' => $group->id,
                    'user_id' => $memberId,
                    'role' => 'member',
                ]);
            }
        });

        return $this->success([
            'added_count' => count($newMemberIds),
        ], '成员添加成功');
    }

    public function removeMember($id, $userId)
    {
        $user = auth()->user();
        
        $group = Conversation::where('type', 'group')->findOrFail($id);

        if ($user->id === (int) $userId) {
            return $this->error('不能移除自己', 'CANNOT_REMOVE_SELF', 400);
        }

        $member = ConversationMember::where('conversation_id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$member) {
            return $this->error('该用户不在群组中', 'MEMBER_NOT_FOUND', 404);
        }

        $member->delete();

        return $this->success(null, '成员已移除');
    }

    public function leave($id)
    {
        $user = auth()->user();
        $groupId = (int) $id;
        
        $group = Conversation::where('type', 'group')->find($groupId);

        if (!$group) {
            return $this->error('群组不存在', 'GROUP_NOT_FOUND', 404);
        }

        $member = ConversationMember::where('conversation_id', $groupId)
            ->where('user_id', $user->id)
            ->first();

        if (!$member) {
            return $this->error('你不是该群成员', 'NOT_MEMBER', 404);
        }

        if ($group->owner_id === $user->id) {
            return $this->error('群主不能退出群组', 'OWNER_CANNOT_LEAVE', 400);
        }

        $member->delete();

        return $this->success(null, '已退出群组');
    }

    /**
     * 获取群成员列表
     */
    public function members($id)
    {
        $user = auth()->user();
        $groupId = (int) $id;

        $group = Conversation::where('type', 'group')
            ->whereHas('members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->find($groupId);

        if (!$group) {
            return $this->error('群组不存在或你不是成员', 'NOT_MEMBER', 404);
        }

        $members = ConversationMember::with('user:id,username,avatar,status')
            ->where('conversation_id', $groupId)
            ->orderByRaw("FIELD(role, 'owner', 'admin', 'member')")
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->user->id,
                    'username' => $m->user->username,
                    'avatar' => $m->user->avatar,
                    'status' => $m->user->status,
                    'role' => $m->role,
                ];
            });

        return $this->success($members);
    }

    /**
     * 解散群聊（仅群主）
     */
    public function dissolve($id)
    {
        $user = auth()->user();
        $groupId = (int) $id;

        $group = Conversation::where('type', 'group')->find($groupId);

        if (!$group) {
            return $this->error('群组不存在', 'GROUP_NOT_FOUND', 404);
        }

        if ($group->owner_id !== $user->id) {
            return $this->error('只有群主才能解散群聊', 'NOT_OWNER', 403);
        }

        DB::transaction(function () use ($group) {
            // 删除群成员
            ConversationMember::where('conversation_id', $group->id)->delete();
            // 删除群申请
            GroupRequest::where('conversation_id', $group->id)->delete();
            // 删除群消息
            $group->messages()->delete();
            // 删除群
            $group->delete();
        });

        return $this->success(null, '群聊已解散');
    }

    /**
     * 搜索群聊
     */
    public function search(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:50',
        ]);

        $keyword = $request->keyword;
        $userId = auth()->id();

        // 搜索用户未加入的群聊
        $groups = Conversation::where('type', 'group')
            ->where('name', 'like', "%{$keyword}%")
            ->whereDoesntHave('members', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->withCount('members as member_count')
            ->select('id', 'name', 'avatar', 'owner_id', 'created_at')
            ->limit(20)
            ->get()
            ->map(function ($group) {
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'avatar' => $group->avatar,
                    'member_count' => $group->member_count,
                    'type' => 'group',
                ];
            });

        return $this->success($groups);
    }

    /**
     * 申请加入群聊
     */
    public function join(Request $request, $id)
    {
        $request->validate([
            'message' => 'nullable|string|max:100',
        ]);

        $user = auth()->user();
        
        $group = Conversation::where('type', 'group')->findOrFail($id);

        // 检查是否已是成员
        $isMember = ConversationMember::where('conversation_id', $id)
            ->where('user_id', $user->id)
            ->exists();

        if ($isMember) {
            return $this->error('你已经在该群组中', 'ALREADY_MEMBER', 400);
        }

        // 检查是否有待处理的申请
        $pendingRequest = GroupRequest::where('conversation_id', $id)
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($pendingRequest) {
            return $this->error('你已提交过申请，请等待审核', 'REQUEST_PENDING', 400);
        }

        GroupRequest::create([
            'conversation_id' => $id,
            'user_id' => $user->id,
            'message' => $request->message,
            'status' => 'pending',
        ]);

        return $this->success([
            'id' => $group->id,
            'name' => $group->name,
        ], '申请已提交，等待群主审核');
    }

    /**
     * 获取群申请列表（群主/管理员）
     */
    public function requests()
    {
        $user = auth()->user();

        // 获取用户管理的群
        $managedGroupIds = ConversationMember::where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->pluck('conversation_id');

        $requests = GroupRequest::with(['user:id,username,avatar', 'conversation:id,name'])
            ->whereIn('conversation_id', $managedGroupIds)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($req) {
                return [
                    'id' => $req->id,
                    'user' => $req->user,
                    'group' => $req->conversation,
                    'message' => $req->message,
                    'created_at' => $req->created_at,
                ];
            });

        return $this->success($requests);
    }

    /**
     * 同意群申请
     */
    public function acceptRequest($requestId)
    {
        $user = auth()->user();

        $request = GroupRequest::with('conversation')->findOrFail($requestId);

        // 检查权限
        $hasPermission = ConversationMember::where('conversation_id', $request->conversation_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        if (!$hasPermission) {
            return $this->error('无权操作', 'NO_PERMISSION', 403);
        }

        if (!$request->isPending()) {
            return $this->error('该申请已处理', 'ALREADY_HANDLED', 400);
        }

        DB::transaction(function () use ($request, $user) {
            $request->update([
                'status' => 'accepted',
                'handled_by' => $user->id,
                'handled_at' => now(),
            ]);

            ConversationMember::create([
                'conversation_id' => $request->conversation_id,
                'user_id' => $request->user_id,
                'role' => 'member',
            ]);
        });

        return $this->success(null, '已同意申请');
    }

    /**
     * 拒绝群申请
     */
    public function rejectRequest($requestId)
    {
        $user = auth()->user();

        $request = GroupRequest::findOrFail($requestId);

        // 检查权限
        $hasPermission = ConversationMember::where('conversation_id', $request->conversation_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        if (!$hasPermission) {
            return $this->error('无权操作', 'NO_PERMISSION', 403);
        }

        if (!$request->isPending()) {
            return $this->error('该申请已处理', 'ALREADY_HANDLED', 400);
        }

        $request->update([
            'status' => 'rejected',
            'handled_by' => $user->id,
            'handled_at' => now(),
        ]);

        return $this->success(null, '已拒绝申请');
    }
}

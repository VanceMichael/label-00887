# IM Chat - 即时通讯系统

仿 QQ 桌面端样式的 Web 即时通讯应用，包含用户聊天端和管理后台。

## How to Run

```bash
# 一键启动
docker-compose up -d --build

# 停止服务
docker-compose down

# 清空数据重新开始
docker-compose down -v
```

首次启动会自动完成 MySQL 初始化、数据库迁移和测试数据填充。

## Services

| 服务 | 地址 |
|------|------|
| 用户端 | http://localhost:8081 |
| 管理后台 | http://localhost:8082 |
| 后端 API | http://localhost:8000 |
| WebSocket | ws://localhost:8080 |
| MySQL | localhost:3307 |

## 测试账号

| 用户名 | 密码 | 角色 |
|--------|------|------|
| admin | admin123 | 管理员（仅限管理后台登录） |
| user1 | 123456 | 普通用户（仅限用户端登录） |
| user2 | 123456 | 普通用户（仅限用户端登录） |

> 管理员账号与普通用户账号已做登录隔离，admin 只能登录管理后台，普通用户只能登录用户端。

## 题目内容

### 题目要求
写一个im即时通讯工具的web端 有后台管理 用户登录与聊天 仿照qq桌面端的样式 需部署到服务器 用php 别写或少量注释

### 功能要求

#### 用户端
1. 用户注册与登录
2. 好友管理（搜索、添加、删除好友）
3. 私聊功能（一对一聊天）
4. 群聊功能（创建群、加入群、退出群、解散群）
5. 实时消息推送（WebSocket）
6. 消息历史记录
7. 用户在线状态显示

#### 管理后台
1. 数据统计仪表盘
2. 用户管理（查看、禁用、启用用户）
3. 操作日志（查询、筛选、导出）

### 技术要求
1. 前端：Vue 3 + Vite
2. 后端：Laravel / Node.js / Go 任选
3. 数据库：MySQL
4. 实时通讯：WebSocket
5. 容器化：Docker + Docker Compose 一键部署
6. 关键业务操作需有日志记录

---

## 项目结构

```
├── backend/              # Laravel 10 后端 API
├── frontend-user/        # Vue 3 用户聊天端
├── frontend-admin/       # Vue 3 管理后台
├── docker-compose.yml    # Docker 编排配置
└── README.md
```

## 技术栈

- 后端：Laravel 10 + PHP 8.2 + MySQL 8.0
- 前端：Vue 3 + Vite + Pinia
- 实时通讯：Ratchet WebSocket
- 认证：JWT (tymon/jwt-auth)
- 容器：Docker + Docker Compose

## 功能特性

### 用户端
- 用户注册/登录
- 好友管理（搜索、添加、删除）
- 私聊消息
- 群聊功能
  - 创建群聊（选择好友直接加入）
  - 搜索群聊
  - 申请加入（需群主/管理员审核）
  - 群成员列表（网格布局，显示群主标识）
  - 退出群聊（普通成员）
  - 解散群聊（群主）
- WebSocket 实时消息推送
- 用户在线状态显示
- 未读消息红点提醒
- 消息历史记录
- QQ 风格三栏布局界面

### 管理后台
- 数据统计仪表盘
- 用户管理（查看、禁用、启用）
- 操作日志（查询、筛选、导出）

## 本地开发

### 后端

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan db:seed
php artisan serve
```

### 前端

```bash
# 用户端
cd frontend-user
npm install
npm run dev

# 管理后台
cd frontend-admin
npm install
npm run dev
```

## API 接口

### 认证
- `POST /api/auth/register` - 注册
- `POST /api/auth/login` - 登录
- `POST /api/auth/logout` - 登出
- `POST /api/auth/refresh` - 刷新Token
- `GET /api/auth/me` - 当前用户信息

### 用户
- `GET /api/users/search` - 搜索用户
- `GET /api/users/{id}` - 用户详情
- `POST /api/user/profile` - 更新资料
- `PUT /api/user/status` - 更新状态

### 联系人
- `GET /api/contacts` - 联系人列表
- `DELETE /api/contacts/{id}` - 删除联系人

### 好友请求
- `GET /api/friend-requests` - 请求列表
- `POST /api/friend-requests` - 发送请求
- `PUT /api/friend-requests/{id}/accept` - 接受
- `PUT /api/friend-requests/{id}/reject` - 拒绝

### 会话
- `GET /api/conversations` - 会话列表
- `POST /api/conversations` - 创建私聊会话
- `GET /api/conversations/{id}` - 会话详情

### 群聊
- `POST /api/groups` - 创建群聊
- `PUT /api/groups/{id}` - 更新群信息
- `DELETE /api/groups/{id}` - 解散群聊
- `GET /api/groups/search` - 搜索群聊
- `POST /api/groups/{id}/join` - 申请加入群聊
- `POST /api/groups/{id}/leave` - 退出群聊
- `GET /api/groups/{id}/members` - 获取群成员
- `POST /api/groups/{id}/members` - 添加群成员
- `DELETE /api/groups/{id}/members/{userId}` - 移除群成员
- `GET /api/groups/requests` - 入群申请列表
- `PUT /api/groups/requests/{requestId}/accept` - 同意入群
- `PUT /api/groups/requests/{requestId}/reject` - 拒绝入群

### 消息
- `GET /api/messages/conversation/{conversationId}` - 获取消息
- `POST /api/messages` - 发送消息
- `PUT /api/messages/{id}/read` - 标记已读
- `GET /api/messages/search` - 搜索消息

### 管理后台
- `GET /api/admin/dashboard` - 仪表盘统计数据
- `GET /api/admin/users` - 用户列表
- `GET /api/admin/users/{id}` - 用户详情
- `PUT /api/admin/users/{id}/disable` - 禁用用户
- `PUT /api/admin/users/{id}/enable` - 启用用户
- `GET /api/admin/logs` - 操作日志
- `GET /api/admin/logs/export` - 导出日志
- `DELETE /api/admin/logs/{id}` - 删除日志
- `POST /api/admin/logs/batch-delete` - 批量删除
- `POST /api/admin/logs/clear` - 清空日志

## License

MIT
# label-00887

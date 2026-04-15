<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\OperationLog;

class OperationLogMiddleware
{
    protected array $logActions = [
        'POST' => [
            'api/auth/login' => 'user.login',
            'api/auth/logout' => 'user.logout',
            'api/auth/register' => 'user.register',
            'api/messages' => 'message.send',
            'api/friend-requests' => 'friend.request',
            'api/groups' => 'group.create',
            'api/conversations' => 'conversation.create',
        ],
        'PUT' => [
            'api/friend-requests/*/accept' => 'friend.accept',
            'api/friend-requests/*/reject' => 'friend.reject',
            'api/admin/users/*/disable' => 'admin.user.disable',
            'api/admin/users/*/enable' => 'admin.user.enable',
        ],
        'DELETE' => [
            'api/contacts/*' => 'contact.remove',
            'api/groups/*/members/*' => 'group.member.remove',
        ],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isSuccessful()) {
            $this->logOperation($request, $response);
        }

        return $response;
    }

    protected function logOperation(Request $request, Response $response): void
    {
        $action = $this->matchAction($request);
        if (!$action) {
            return;
        }

        $user = auth()->user();
        
        OperationLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'target_type' => $this->getTargetType($action),
            'target_id' => $this->getTargetId($request),
            'details' => $this->getDetails($request, $response),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    protected function matchAction(Request $request): ?string
    {
        $method = $request->method();
        $path = $request->path();

        if (!isset($this->logActions[$method])) {
            return null;
        }

        foreach ($this->logActions[$method] as $pattern => $action) {
            $regex = str_replace(['/', '*'], ['\/', '[^\/]+'], $pattern);
            if (preg_match('/^' . $regex . '$/', $path)) {
                return $action;
            }
        }

        return null;
    }

    protected function getTargetType(string $action): ?string
    {
        $parts = explode('.', $action);
        return $parts[0] ?? null;
    }

    protected function getTargetId(Request $request): ?int
    {
        $segments = $request->segments();
        foreach (array_reverse($segments) as $segment) {
            if (is_numeric($segment)) {
                return (int) $segment;
            }
        }
        return null;
    }

    protected function getDetails(Request $request, Response $response): array
    {
        return [
            'method' => $request->method(),
            'path' => $request->path(),
            'input' => $request->except(['password', 'password_confirmation']),
        ];
    }
}

<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => '参数验证失败',
                'errors' => $e->errors(),
                'code' => 'VALIDATION_ERROR'
            ], 422);
        });

        $this->renderable(function (AuthenticationException $e) {
            return response()->json([
                'success' => false,
                'message' => '请先登录',
                'code' => 'UNAUTHENTICATED'
            ], 401);
        });

        $this->renderable(function (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => '无权限执行此操作',
                'code' => 'FORBIDDEN'
            ], 403);
        });

        $this->renderable(function (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => '资源不存在',
                'code' => 'NOT_FOUND'
            ], 404);
        });

        $this->renderable(function (NotFoundHttpException $e) {
            return response()->json([
                'success' => false,
                'message' => '接口不存在',
                'code' => 'NOT_FOUND'
            ], 404);
        });

        $this->renderable(function (MethodNotAllowedHttpException $e) {
            return response()->json([
                'success' => false,
                'message' => '请求方法不允许',
                'code' => 'METHOD_NOT_ALLOWED'
            ], 405);
        });

        $this->renderable(function (BusinessException $e) {
            return $e->render();
        });

        $this->renderable(function (Throwable $e) {
            if (config('app.debug')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'code' => 'SERVER_ERROR',
                    'trace' => $e->getTraceAsString()
                ], 500);
            }
            return response()->json([
                'success' => false,
                'message' => '服务器内部错误',
                'code' => 'SERVER_ERROR'
            ], 500);
        });
    }
}

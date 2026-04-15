<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OperationLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationLogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'user_id' => 'sometimes|integer|exists:users,id',
            'action' => 'sometimes|string|max:50',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $query = OperationLog::with('user:id,username');

        if ($request->has('user_id')) {
            $query->byUser($request->user_id);
        }

        if ($request->has('action')) {
            $query->byAction($request->action);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->byDateRange(
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            );
        }

        $perPage = $request->get('per_page', 20);
        
        $logs = $query->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return $this->paginate($logs);
    }

    public function export(Request $request): StreamedResponse
    {
        $request->validate([
            'user_id' => 'sometimes|integer|exists:users,id',
            'action' => 'sometimes|string|max:50',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
        ]);

        $query = OperationLog::with('user:id,username');

        if ($request->has('user_id')) {
            $query->byUser($request->user_id);
        }

        if ($request->has('action')) {
            $query->byAction($request->action);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->byDateRange(
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            );
        }

        $logs = $query->orderBy('created_at', 'desc')
            ->limit(10000)
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="operation_logs_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            
            fputcsv($handle, ['ID', '用户', '操作', '目标类型', '目标ID', 'IP地址', '时间']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id,
                    $log->user?->username ?? '-',
                    $log->action,
                    $log->target_type ?? '-',
                    $log->target_id ?? '-',
                    $log->ip_address,
                    $log->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function destroy($id)
    {
        $log = OperationLog::findOrFail($id);
        $log->delete();

        return $this->success(null, '删除成功');
    }

    public function batchDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:operation_logs,id',
        ]);

        OperationLog::whereIn('id', $request->ids)->delete();

        return $this->success(null, '批量删除成功');
    }

    public function clear(Request $request)
    {
        $request->validate([
            'before_date' => 'required|date',
        ]);

        $count = OperationLog::where('created_at', '<', $request->before_date . ' 00:00:00')->delete();

        return $this->success(['deleted_count' => $count], "已清理 {$count} 条日志");
    }
}

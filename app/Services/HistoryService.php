<?php

namespace App\Services;

use App\Models\User;
use App\Models\ActionLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Pagination\Paginator;

class HistoryService
{
    public function __construct() {}

    /**
     * Get user's points history with pagination
     */
    public function getPointsHistory(User $user, int $perPage = 20): LengthAwarePaginator
    {
        $actionTypes = ['points_granted', 'redeem', 'achievement_unlocked'];
        $page = request('page', 1);
        $offset = ($page - 1) * $perPage;
        
        $query = ActionLog::where('user_id', $user->id)
            ->whereIn('action_type', $actionTypes)
            ->orderBy('created_at', 'desc');
            
        $total = $query->count();
        $logs = $query->offset($offset)->limit($perPage)->get();
        
        // Transform the raw log data into a user-friendly format
        $items = $logs->map(function ($log) {
            $meta = is_string($log->meta_data) ? json_decode($log->meta_data, true) : $log->meta_data;
            
            return [
                'id' => $log->log_id,
                'date' => $log->created_at,
                'action_type' => $log->action_type,
                'description' => $meta['description'] ?? ucfirst(str_replace('_', ' ', $log->action_type)),
                'points_change' => $meta['points_change'] ?? 0,
            ];
        });
        
        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );
    }

    /**
     * Get user's recent activity
     */
    public function getRecentActivity(User $user, int $limit = 5): Collection
    {
        $actionTypes = ['points_granted', 'redeem', 'achievement_unlocked'];
        
        // Query using Eloquent
        $logs = ActionLog::where('user_id', $user->id)
            ->whereIn('action_type', $actionTypes)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
        
        // Transform the raw log data into a user-friendly format
        return $logs->map(function ($log) {
            $meta = is_string($log->meta_data) ? json_decode($log->meta_data, true) : $log->meta_data;
            
            return [
                'id' => $log->log_id,
                'date' => $log->created_at,
                'action_type' => $log->action_type,
                'description' => $meta['description'] ?? ucfirst(str_replace('_', ' ', $log->action_type)),
                'points_change' => $meta['points_change'] ?? 0,
            ];
        });
    }
}
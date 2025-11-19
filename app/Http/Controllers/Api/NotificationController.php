<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationManagerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function __construct(private NotificationManagerService $notificationManager)
    {
    }

    /**
     * Get paginated notifications for the authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()->paginate(20);
        
        return response()->json([
            'success' => true,
            'data' => $notifications,
            'message' => 'Notifications retrieved successfully'
        ]);
    }

    /**
     * Get notification settings for the authenticated user
     */
    public function getSettings(Request $request): JsonResponse
    {
        $preferences = $this->notificationManager->getPreferencesForUser($request->user());
        
        return response()->json([
            'success' => true,
            'data' => $preferences,
            'message' => 'Notification settings retrieved successfully'
        ]);
    }

    /**
     * Update notification settings for the authenticated user
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.type' => 'required|string',
            'settings.*.email_enabled' => 'boolean',
            'settings.*.push_enabled' => 'boolean',
        ]);

        $this->notificationManager->updatePreferencesForUser(
            $request->user(),
            $request->validated()['settings']
        );

        return response()->json([
            'success' => true,
            'message' => 'Notification settings updated successfully'
        ]);
    }

    /**
     * Mark a single notification as read
     */
    public function markAsRead(Request $request, DatabaseNotification $notification): JsonResponse
    {
        // Ensure the user owns the notification
        if ($notification->notifiable_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: You cannot access this notification'
            ], 403);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read successfully',
            'data' => $notification
        ]);
    }

    /**
     * Mark all notifications as read for the authenticated user
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read successfully'
        ]);
    }
}
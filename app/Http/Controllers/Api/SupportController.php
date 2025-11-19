<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SubmitSupportRequest;
use App\Models\SupportTicket;
use App\Notifications\AdminSupportTicketNotification;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Notification;

class SupportController extends Controller
{
    /**
     * Handle the submission of a support ticket.
     */
    public function submit(SubmitSupportRequest $request, GeneralSettings $settings)
    {
        $user = $request->user();
        $data = $request->validated();

        // Create the support ticket
        $ticket = SupportTicket::create([
            'user_id' => $user?->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'reason' => $data['reason'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        // Send notification to admin if support email is configured
        if ($settings->supportEmail) {
            Notification::route('mail', $settings->supportEmail)
                ->notify(new AdminSupportTicketNotification($ticket));
        }

        return response()->json([
            'success' => true,
            'message' => 'Support ticket submitted successfully.',
        ]);
    }
}
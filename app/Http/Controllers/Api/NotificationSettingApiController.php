<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use Illuminate\Http\Request;


class NotificationSettingApiController extends Controller
{
    
    public function getNotificationSettings(Request $request)
    {
        $user = $request->user();
    
        $settings = NotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'notifications_enabled' => 1,
                'reminder_days' => [7,14,30],
                'expired_warranty_alert' => 1,
                'renewal_reminder' => 1,
            ]
        );
    
        return response()->json([
            'code' => 200,
            'data' => $settings,
        ]);
    }
    
    public function updateNotificationSettings(Request $request)
    {
        $user = $request->user();
    
        $request->validate([
            'notifications_enabled' => 'required|boolean',
            'reminder_days' => 'array',
            'reminder_days.*' => 'integer|in:7,14,30,60,90',
            'expired_warranty_alert' => 'boolean',
            'renewal_reminder' => 'boolean',
        ]);
    
        NotificationSetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'notifications_enabled' => $request->notifications_enabled,
                'reminder_days' => $request->reminder_days,
                'expired_warranty_alert' => $request->expired_warranty_alert,
                'renewal_reminder' => $request->renewal_reminder,
            ]
        );
    
        return response()->json([
            'code' => 200,
            'message' => 'Notification settings updated successfully',
        ]);
    }



}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\UserAppliance;
use App\Models\NotificationSetting;


class NotificationsApiController extends Controller
{
    
 
    public function generateWarrantyNotifications()
        {
            $today = Carbon::today();
            $renewalFollowUpDays = [3, 7, 15]; 
            
            $appliances = UserAppliance::with(['warranty', 'user'])
                ->whereNotNull('purchase_date')
                ->get();
        
            foreach ($appliances as $ua) {
        
                if (!$ua->warranty || !$ua->warranty->months) {
                    continue;
                }
        
                // Calculate expiry
                $expiry = Carbon::parse($ua->purchase_date)
                    ->addMonths($ua->warranty->months)
                    ->startOfDay();
        
                $daysLeft = $today->diffInDays($expiry, false);
                
        
                // Ignore past expiry here
                if ($daysLeft < 0) {
                    continue;
                }
        
                // Get user notification settings
                $settings = NotificationSetting::where('user_id', $ua->user_id)->first();
        
                if (
                    !$settings ||
                    !$settings->notifications_enabled ||
                    !in_array($daysLeft, $settings->reminder_days ?? [])
                ) {
                    continue;
                }
        
                // Prevent duplicate notifications
                $alreadySent = Notification::where([
                    'user_id' => $ua->user_id,
                    'type' => 'expiry',
                ])
                ->whereDate('created_at', $today)
                ->where('message', 'like', "%{$ua->modelname}%")
                ->exists();
        
                if ($alreadySent) {
                    continue;
                }
        
                // Create notification
                Notification::create([
                    'user_id' => $ua->user_id,
                    'appliance_id'  => $ua->id,
                    'title' => 'Warranty Expiry Reminder',
                    'message' => "Your {$ua->modelname} warranty expires in {$daysLeft} days.",
                    'type' => 'expiry',
                ]);
            }
            
            $appliances = UserAppliance::with(['warranty'])
                ->whereNotNull('purchase_date')
                ->get();
            
            foreach ($appliances as $ua) {
            
                if (!$ua->warranty || !$ua->warranty->months) {
                    continue;
                }
            
                $expiryDate = Carbon::parse($ua->purchase_date)
                    ->addMonths($ua->warranty->months)
                    ->startOfDay();
            
                // Days after expiry
                $daysAfterExpiry = $expiryDate->diffInDays($today, false);
            
                // Only AFTER expiry
                if ($daysAfterExpiry <= 0) {
                    continue;
                }
            
                // Only specific follow-up days
                if (!in_array($daysAfterExpiry, $renewalFollowUpDays)) {
                    continue;
                }
            
                // User notification settings
                $settings = NotificationSetting::where('user_id', $ua->user_id)->first();
            
                if (
                    !$settings ||
                    !$settings->notifications_enabled ||
                    !$settings->renewal_reminder
                ) {
                    continue;
                }
            
                // Prevent duplicate follow-up notifications
                $alreadySent = Notification::where([
                    'user_id' => $ua->user_id,
                    'type' => 'renewal_followup',
                ])
                ->where('message', 'like', "%{$ua->modelname}%")
                ->whereDate('created_at', $today)
                ->exists();
            
                if ($alreadySent) {
                    continue;
                }
            
                // Create renewal follow-up notification
                Notification::create([
                    'user_id' => $ua->user_id,
                    'appliance_id'  => $ua->id,
                    'title' => 'Renew Your Warranty',
                    'message' => "Your {$ua->modelname} warranty expired {$daysAfterExpiry} days ago. Renew now to stay protected.",
                    'type' => 'renewal_followup',
                    'is_read' => 0,
                ]);
                
            }
            
                    return response()->json([
                        'code' => 200,
                        'message' => 'Warranty notifications generated'
                    ]);
            
                
            
        }
        
        public function getNotifications(Request $request)
        {
            $user = $request->user();
            $today = Carbon::today();
        
            $notifications = Notification::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($n) use ($today) {
        
                    $data = [
                        'id'         => $n->id,
                        'title'      => $n->title,
                        'message'    => $n->message,
                        'type'       => $n->type,              // expiry | renewal_followup | system
                        'is_read'    => (bool) $n->is_read,
                        'created_at' => $n->created_at->toDateTimeString(),
                    ];
        
                    // 🔥 Add appliance details for BOTH expiry & renewal_followup
                    if (in_array($n->type, ['expiry', 'renewal_followup']) && $n->appliance_id) {
        
                        $ua = UserAppliance::with(['brand', 'itemType', 'warranty'])
                            ->find($n->appliance_id);
        
                        if ($ua && $ua->purchase_date && $ua->warranty?->months) {
        
                            $expiry = Carbon::parse($ua->purchase_date)
                                ->addMonths($ua->warranty->months)
                                ->startOfDay();
        
                            $daysLeft = $today->diffInDays($expiry, false);
        
                            $data['appliance'] = [
                                'brand'        => $ua->brand?->name,          // Bosch
                                'model'        => $ua->modelname,             // Front Load 8kg
                                'item_type'    => $ua->itemType?->name,       // Washing Machine
                                'expiry_date'  => $expiry->format('d/m/y'),   // 10/03/26
                                'days_left'    => $daysLeft,                  // 46
                            ];
                        }
                    }
        
                    return $data;
                })
                ->groupBy('type');
        
            return response()->json([
                'code' => 200,
                'data' => [
                    'expiry'            => $notifications['expiry'] ?? [],
                    'renewal_followup'  => $notifications['renewal_followup'] ?? [],
                    'system'            => $notifications['system'] ?? [],
                ],
            ]);
        }


        
        public function markAsRead(Request $request, $id)
        {
            Notification::where('id', $id)
                ->where('user_id', $request->user()->id)
                ->update(['is_read' => 1]);
        
            return response()->json([
                'code' => 200,
                'message' => 'Notification marked as read'
            ]);
        }
        
        public function unreadCount(Request $request)
        {
            $count = Notification::where('user_id', $request->user()->id)
                ->where('is_read', 0)
                ->count();
        
            return response()->json([
                'code' => 200,
                'unread_count' => $count,
            ]);
        }

    public function register(Request $request)
    {
        $request->validate([
            'fcm_token'  => 'required|string|max:255',
            'device_type'=> 'required|in:android,ios,web'
        ]);

        $userId = $request->user()->id;

        DB::statement("
            INSERT INTO user_devices
              (user_id, fcm_token, device_type, last_used_at, created_at, updated_at)
            VALUES
              (?, ?, ?, NOW(), NOW(), NOW())
            ON DUPLICATE KEY UPDATE
              user_id = VALUES(user_id),
              device_type = VALUES(device_type),
              last_used_at = NOW(),
              updated_at = NOW()
        ", [
            $userId,
            $request->fcm_token,
            $request->device_type
        ]);

        return response()->json([
            'code' => 200,
            'status' => true,
            'message' => 'Device registered successfully'
        ]);
    }

}
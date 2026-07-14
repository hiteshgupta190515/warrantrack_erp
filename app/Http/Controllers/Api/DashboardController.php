<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserAppliance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * GET /api/dashboard
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Load all appliances for this user with their relations
        $appliances = UserAppliance::with(['itemType','warranty'])
            ->where('user_id', $user->id)
            ->get();

        // Total added
        $total = $appliances->count();

        // Compute expiry date for each item
        $now = Carbon::now();
        $appliances->each(function($ua) {
            $ua->expiry = Carbon::parse($ua->purchase_date)
                ->addMonths($ua->warranty->months);
        });

        // Out‑of‑warranty: expiry < today
        $outOfWarranty = $appliances
            ->filter(fn($ua) => $ua->expiry->lt($now))
            ->count();

        // Due for renewal: expiry within next 15 days
        $dueForRenewal = $appliances
            ->filter(fn($ua) => $ua->expiry->between($now, $now->copy()->addDays(30)))
            ->count();

                


        $now = Carbon::now()->startOfDay();
        
        $list = UserAppliance::select([
                    'id',
                    'user_id',
                    'category_id',
                    'item_type_id',
                    'brand_id',
                    'warranty_id',
                    'modelname',
                    'purchase_date',
                ])
                ->with([
                    'itemType:id,name,icon_path',
                    'warranty:id,months',
                ])
                ->where('user_id', $user->id)
                ->get()
                ->map(function ($ua) use ($now) {
        
                    $expiryDate = null;
                    $daysLeft   = null;
        
                    if ($ua->purchase_date && $ua->warranty?->months) {
                        $expiry = Carbon::parse($ua->purchase_date)
                            ->addMonths($ua->warranty->months)
                            ->startOfDay();
        
                        $expiryDate = $expiry->toDateString();
        
                        if ($expiry->lt($now)) {
                            $daysLeft = 'expired';
                        } else {
                            $daysLeft = $now->diffInDays($expiry);
                        }
                    }
        
                    return [
                        'id'              => $ua->id,
                        'modelname'       => $ua->modelname,
                        'icon_path'       => $ua->itemType->icon_path,
                        'item_type'       => $ua->itemType?->name,
                        'purchase_date'   =>  $ua->purchase_date ,
                        'warranty_months' => $ua->warranty?->months,
                        'expiry_date'     => $expiryDate,
                        'days_left'       => $daysLeft,
                    ];
                });

 
         $reminders = $appliances
            ->filter(fn ($ua) =>
                $ua->expiry->gte($now) &&
                $ua->expiry->lte($now->copy()->addDays(30))
            )
            ->map(function ($ua) use ($now) {
                $daysLeft = $now->copy()->startOfDay()
                    ->diffInDays($ua->expiry->copy()->startOfDay());
        
                return [
                     'id'        => $ua->id,
                    'modelname' => $ua->modelname,
                    'item_type' => $ua->itemType->name,
                    'icon_path' => $ua->itemType->icon_path,
                    'due_at'    => $ua->expiry->toDateString(),
                    'days_left' => $daysLeft,
                ];
            })
            ->values();





        return response()->json([
            'code'=> 200,
                'status'  => 'success',
                'message' => 'success',
            'user' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'avatar'=> null, // or URL if you store one
            ],
            'stats' => [
                'devices_added'   => $total,
                'out_of_warranty' => $outOfWarranty,
                'due_for_renewal' => $dueForRenewal,
            ],
            'device_groups' => $list,
            'reminders'     => $reminders,
        ], 200);
    }
}

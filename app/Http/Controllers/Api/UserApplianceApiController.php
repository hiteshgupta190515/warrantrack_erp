<?php
// app/Http/Controllers/Api/UserApplianceApiController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserAppliance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class UserApplianceApiController extends Controller
{
    public function index(Request $r)
    {
          $now = Carbon::now()->startOfDay();
         $user = $r->user();

        // Load all appliances for this user with their relations
        $appliances = UserAppliance::with(['itemType','warranty'])
            ->where('user_id', $user->id)
            ->get();
            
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

 
        // 2. If empty, return 404 with error message
        if ($list->isEmpty()) {
            return response()->json([
                'code'   => 405,
                 'status'  => 'error',
                'message' => 'No appliances found for this user.',
            ], 405);
        }

        // 3. Otherwise return success payload
  
        return response()->json([
                'code'=> 200,
                'status'  => 'success',
                'message' => 'success',
                'list' => $list
            ], 200);


    }

    public function store(Request $r)
    {
        // 1. Validate input (accept integer for IDs, handle conditional 'other_' strings)
        $validator = Validator::make($r->all(), [
            'category_id'             => 'required|integer',
            'item_type_id'            => 'required|integer',
            'brand_id'                => 'required|integer',
            'modelname'               => 'required',
            'warranty_id'             => 'required|integer',
            'purchase_date'           => 'required|date',
            'remarks'                 => 'nullable',
            'service_interval_months' => 'nullable',
            'next_service_date'       => 'nullable|date',

            'other_category_name'     => 'required_if:category_id,-1|nullable|string',
            'other_item_type_name'    => 'required_if:item_type_id,-1|nullable|string',
            'other_brand_name'        => 'required_if:brand_id,-1|nullable|string',
            'other_warranty_months'   => 'required_if:warranty_id,-1|nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code'    => 405,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 405);
        }

        $data = $validator->validated();

        // Validate existence only for valid positive IDs
        if ($data['category_id'] < 0 && empty($r->other_category_name)) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Category name is required.'], 405);
        }
        if ($data['item_type_id'] < 0 && empty($r->other_item_type_name)) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Device type name is required.'], 405);
        }
        if ($data['brand_id'] < 0 && empty($r->other_brand_name)) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Brand name is required.'], 405);
        }

        if ($data['category_id'] >= 0 && !\App\Models\Category::where('id', $data['category_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Category not found.'], 405);
        }
        if ($data['item_type_id'] >= 0 && !\App\Models\ItemType::where('id', $data['item_type_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Device type not found.'], 405);
        }
        if ($data['brand_id'] >= 0 && !\App\Models\Brand::where('id', $data['brand_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Brand not found.'], 405);
        }
        if ($data['warranty_id'] >= 0 && !\App\Models\Warranty::where('id', $data['warranty_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Warranty option not found.'], 405);
        }

        // 2. Resolve dynamic creation of other options
        $this->resolveOtherOptions($data, $r);

        $data['user_id'] = $r->user()->id;

        $ua = UserAppliance::create($data);

        return response()->json([
            'code'           => 200,
            'status'         => 'success',
            'message'        => 'success',
            'user_appliance' => $ua
        ], 200);
    }
    
     

    public function show($id)
    {
        $user = auth()->user();
    
        $ua = UserAppliance::with([
                'category:id,name',
                'itemType:id,name',
                'brand:id,name',
                'warranty:id,months'
            ])
            ->where('user_id', $user->id) // IMPORTANT security
            ->find($id);
    
        if (!$ua) {
            return response()->json([
                'code' => 404,
                'message' => 'Appliance not found'
            ], 404);
        }
    
        // calculate expiry
        $expiryDate = null;
        $daysLeft = null;
        $status = null;
    
        if ($ua->purchase_date && $ua->warranty?->months) {
    
            $expiry = Carbon::parse($ua->purchase_date)
                ->addMonths($ua->warranty->months)
                ->startOfDay();
    
            $expiryDate = $expiry->format('d M Y');
    
            $daysLeft = Carbon::today()->diffInDays($expiry, false);
    
            $status = $daysLeft >= 0 ? 'active' : 'expired';
        }
    
        return response()->json([
            'code' => 200,
            'data' => [
                'id'                      => $ua->id,
                'category'                => $ua->category?->name,
                'item_type'               => $ua->itemType?->name,
                'brand'                   => $ua->brand?->name,
                'model_name'              => $ua->modelname,
                'purchase_date'           => $ua->purchase_date,
                'warranty_months'         => $ua->warranty?->months,
                'expiry_date'             => $expiryDate,
                'days_left'               => $daysLeft,
                'status'                  => $status, // active / expired
                'category_id'             => $ua->category_id,
                'item_type_id'            => $ua->item_type_id,
                'brand_id'                => $ua->brand_id,
                'warranty_id'             => $ua->warranty_id,
                'remarks'                 => $ua->remarks,
                'service_interval_months' => $ua->service_interval_months,
                'next_service_date'       => $ua->next_service_date,
            ]
        ]);
    }

    public function update(Request $r, $id)
    {
        $user = $r->user();
        $ua = UserAppliance::where('user_id', $user->id)->find($id);

        if (!$ua) {
            return response()->json([
                'code'    => 404,
                'status'  => 'error',
                'message' => 'Appliance not found'
            ], 404);
        }

        $validator = Validator::make($r->all(), [
            'category_id'             => 'sometimes|required|integer',
            'item_type_id'            => 'sometimes|required|integer',
            'brand_id'                => 'sometimes|required|integer',
            'modelname'               => 'sometimes|required',
            'warranty_id'             => 'sometimes|required|integer',
            'purchase_date'           => 'sometimes|required|date',
            'remarks'                 => 'nullable',
            'service_interval_months' => 'nullable',
            'next_service_date'       => 'nullable|date',

            'other_category_name'     => 'required_if:category_id,-1|nullable|string',
            'other_item_type_name'    => 'required_if:item_type_id,-1|nullable|string',
            'other_brand_name'        => 'required_if:brand_id,-1|nullable|string',
            'other_warranty_months'   => 'required_if:warranty_id,-1|nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code'    => 405,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 405);
        }

        $data = $validator->validated();

        // Validate existence only for valid positive IDs
        if (isset($data['category_id']) && $data['category_id'] < 0 && empty($r->other_category_name)) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Category name is required.'], 405);
        }
        if (isset($data['item_type_id']) && $data['item_type_id'] < 0 && empty($r->other_item_type_name)) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Device type name is required.'], 405);
        }
        if (isset($data['brand_id']) && $data['brand_id'] < 0 && empty($r->other_brand_name)) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Brand name is required.'], 405);
        }

        if (isset($data['category_id']) && $data['category_id'] >= 0 && !\App\Models\Category::where('id', $data['category_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Category not found.'], 405);
        }
        if (isset($data['item_type_id']) && $data['item_type_id'] >= 0 && !\App\Models\ItemType::where('id', $data['item_type_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Device type not found.'], 405);
        }
        if (isset($data['brand_id']) && $data['brand_id'] >= 0 && !\App\Models\Brand::where('id', $data['brand_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Brand not found.'], 405);
        }
        if (isset($data['warranty_id']) && $data['warranty_id'] >= 0 && !\App\Models\Warranty::where('id', $data['warranty_id'])->exists()) {
            return response()->json(['code' => 405, 'status' => 'error', 'message' => 'Warranty option not found.'], 405);
        }

        // Resolve other options dynamically
        $this->resolveOtherOptions($data, $r);

        $ua->update($data);

        return response()->json([
            'code'           => 200,
            'status'         => 'success',
            'message'        => 'Appliance updated successfully',
            'user_appliance' => $ua
        ], 200);
    }

    public function destroy($id)
    {
        $user = auth()->user();
        $ua = UserAppliance::where('user_id', $user->id)->find($id);

        if (!$ua) {
            return response()->json([
                'code'    => 404,
                'status'  => 'error',
                'message' => 'Appliance not found'
            ], 404);
        }

        // Standard delete() uses SoftDeletes trait on the model
        $ua->delete();

        return response()->json([
            'code'    => 200,
            'status'  => 'success',
            'message' => 'Appliance deleted successfully'
        ], 200);
    }

    private function resolveOtherOptions(&$data, Request $r)
    {
        // 1. Resolve Category and Item Type
        if (isset($data['category_id']) && $data['category_id'] == -1) {
            $catName = trim($r->other_category_name);
            $category = \App\Models\Category::whereRaw('LOWER(name) = ?', [strtolower($catName)])->first();
            if (!$category) {
                $category = \App\Models\Category::create(['name' => $catName]);
            }
            $data['category_id'] = $category->id;

            $typeName = trim($r->other_item_type_name);
            $itemType = \App\Models\ItemType::where('category_id', $category->id)
                ->whereRaw('LOWER(name) = ?', [strtolower($typeName)])
                ->first();

            if (!$itemType) {
                $itemType = \App\Models\ItemType::create([
                    'name'        => $typeName,
                    'category_id' => $category->id,
                    'icon_path'   => 'assets/icons/default.png'
                ]);

                // Seed standard warranty options for this new item type
                $standards = [6, 12, 18, 24, 36, 60];
                foreach ($standards as $months) {
                    \App\Models\Warranty::create([
                        'months'       => $months,
                        'label'        => "$months Months",
                        'item_type_id' => $itemType->id
                    ]);
                }
            }
            $data['item_type_id'] = $itemType->id;
        }

        // 2. Resolve Brand
        if (isset($data['brand_id']) && $data['brand_id'] < 0) {
            $brandName = trim($r->other_brand_name);
            $brand = \App\Models\Brand::where('item_type_id', $data['item_type_id'])
                ->whereRaw('LOWER(name) = ?', [strtolower($brandName)])
                ->first();

            if (!$brand) {
                $brand = \App\Models\Brand::create([
                    'name'         => $brandName,
                    'item_type_id' => $data['item_type_id']
                ]);
            }
            $data['brand_id'] = $brand->id;
        }

        // 3. Resolve Warranty
        if (isset($data['warranty_id']) && $data['warranty_id'] < 0 && $r->has('other_warranty_months')) {
            $months = intval($r->other_warranty_months);
            $warranty = \App\Models\Warranty::where('item_type_id', $data['item_type_id'])
                ->where('months', $months)
                ->first();

            if (!$warranty) {
                $warranty = \App\Models\Warranty::create([
                    'months'       => $months,
                    'label'        => "$months Months",
                    'item_type_id' => $data['item_type_id']
                ]);
            }
            $data['warranty_id'] = $warranty->id;
        }
    }
}

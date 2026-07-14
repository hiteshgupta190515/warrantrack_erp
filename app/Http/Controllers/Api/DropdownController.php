<?php
// app/Http/Controllers/Api/DropdownController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ItemType;
use App\Models\Brand;
use App\Models\Warranty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DropdownController extends Controller
{
    // GET /api/dropdowns/categories
    public function categories()
    {
        $categories = Category::all(['id', 'name']);

        if ($categories->isEmpty()) {
            return response()->json([
                'code'    => 404,
                'status'  => 'error',
                'message' => 'No categories found.',
            ], 404);
        }

        return response()->json([
            'code'       => 200,
            'status'     => 'success',
            'message'    => 'success',
            'categories' => $categories, // each has id and name
        ], 200);
    }

    // GET /api/dropdowns/items?category_id=#
    public function items(Request $request)
    {
        if ($request->category_id < 0 || !$request->has('category_id')) {
            // Return all distinct item type names
            $items = ItemType::select('name')->distinct()->get()->map(function($item, $index) {
                return ['id' => -$index - 2, 'name' => $item->name]; // assign negative temporary IDs
            });
            return response()->json([
                'code'    => 200,
                'status'  => 'success',
                'message' => 'success',
                'items'   => $items,
            ], 200);
        }

        $validator = Validator::make($request->only('category_id'), [
            'category_id' => 'required|exists:categories,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code'    => 422,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $items = ItemType::where('category_id', $request->category_id)
                         ->get(['id', 'name' , 'icon_path']);

        if ($items->isEmpty()) {
            return response()->json([
                'code'    => 404,
                'status'  => 'error',
                'message' => 'No item types found for this category.',
            ], 404);
        }

        return response()->json([
            'code'    => 200,
            'status'  => 'success',
            'message' => 'success',
            'items'   => $items,
        ], 200);
    }

    // GET /api/dropdowns/brands?item_type_id=#
    public function brands(Request $request)
    {
        if ($request->item_type_id < 0 || !$request->has('item_type_id')) {
            // Return all distinct brand names
            $brands = Brand::select('name')->distinct()->get()->map(function($brand, $index) {
                return ['id' => -$index - 2, 'name' => $brand->name]; // assign negative temporary IDs
            });
            return response()->json([
                'code'   => 200,
                'status' => 'success',
                'message'=> 'success',
                'brands' => $brands,
            ], 200);
        }

        $validator = Validator::make($request->only('item_type_id'), [
            'item_type_id' => 'required|exists:item_types,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code'    => 422,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $brands = Brand::where('item_type_id', $request->item_type_id)
                       ->get(['id', 'name']);

        if ($brands->isEmpty()) {
            return response()->json([
                'code'    => 404,
                'status'  => 'error',
                'message' => 'No brands found for the specified item type.',
            ], 404);
        }

        return response()->json([
            'code'   => 200,
            'status' => 'success',
            'message'=> 'success',
            'brands' => $brands,
        ], 200);
    }

    // GET /api/dropdowns/warranties?item_type_id=#
    public function warranties(Request $request)
    {
        if ($request->item_type_id < 0 || !$request->has('item_type_id')) {
            $warranties = [
                ['id' => -1, 'label' => '6 Months', 'months' => 6],
                ['id' => -2, 'label' => '12 Months', 'months' => 12],
                ['id' => -3, 'label' => '18 Months', 'months' => 18],
                ['id' => -4, 'label' => '24 Months', 'months' => 24],
                ['id' => -5, 'label' => '36 Months', 'months' => 36],
                ['id' => -6, 'label' => '60 Months', 'months' => 60],
            ];
            return response()->json([
                'code'        => 200,
                'status'      => 'success',
                'message'     => 'success',
                'warranties'  => $warranties,
            ], 200);
        }

        $validator = Validator::make($request->only('item_type_id'), [
            'item_type_id' => 'required|exists:item_types,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code'    => 422,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $warranties = Warranty::where('item_type_id', $request->item_type_id)
                              ->get(['id', 'label', 'months']);

        if ($warranties->isEmpty()) {
            return response()->json([
                'code'    => 404,
                'status'  => 'error',
                'message' => 'No warranties found for the specified item type.',
            ], 404);
        }

        return response()->json([
            'code'        => 200,
            'status'      => 'success',
            'message'     => 'success',
            'warranties'  => $warranties, // each has id, label, months
        ], 200);
    }
}

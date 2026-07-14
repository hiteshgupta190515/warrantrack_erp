<?php
// app/Models/UserAppliance.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserAppliance extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'item_type_id',
        'brand_id',
        'modelname',
        'warranty_id',
        'purchase_date',
        'next_service_date',
        'service_interval_months', 
        'location',
        'remarks'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function itemType()
    {
        return $this->belongsTo(ItemType::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    
    public function warranty()
    {
        return $this->belongsTo(Warranty::class);
    }
}

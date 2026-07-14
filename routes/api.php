<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{
    CategoryApiController,
    ItemTypeApiController,
    BrandApiController,
    ModelEntryApiController,
    WarrantyApiController,
    UserApplianceApiController,
    AuthController,
    DropdownController,
    ProfileController,
    NotificationSettingApiController,
    NotificationsApiController
};
use App\Http\Controllers\Api\DashboardController;

// Public auth
Route::post('register', [AuthController::class,'register']);
Route::post('login',    [AuthController::class,'login']);

Route::post('forgot-password',    [AuthController::class,'forgotPassword']);
Route::get('generate-notification',    [NotificationsApiController::class,'generateWarrantyNotifications']);

Route::middleware('auth:sanctum')->group(function(){

    Route::get('dashboard', [DashboardController::class, 'index'])
     ->middleware('auth:sanctum');

     
    // Mobile dropdowns & appliances
    Route::get('dropdowns/categories',     [DropdownController::class,'categories']);
    Route::get('dropdowns/item-types',     [DropdownController::class,'items']);
    Route::get('dropdowns/brands',         [DropdownController::class,'brands']);
    Route::get('dropdowns/warranties',     [DropdownController::class,'warranties']);

   
         Route::apiResource('appliances', UserApplianceApiController::class)
      ->only(['index','store','show','update','destroy']);

    // Admin CRUD APIs
    Route::apiResource('categories',       CategoryApiController::class);
    Route::apiResource('item-types',       ItemTypeApiController::class);
    Route::apiResource('brands',           BrandApiController::class);
    Route::apiResource('model-entries',    ModelEntryApiController::class);
    Route::apiResource('warranties',       WarrantyApiController::class);


    //Profile
    Route::get('/profile', [ProfileController::class, 'profile']);
    Route::post('/profile', [ProfileController::class, 'updateProfile']);
    Route::post('/change-password', [ProfileController::class, 'changePassword']);
    Route::post('/profile-picture', [ProfileController::class, 'uploadProfilePicture']);
    
    Route::get('/faq', [ProfileController::class, 'faq']);
    Route::get('/privacy_policy', [ProfileController::class, 'privacyPolicy']);
    Route::get('/about_us', [ProfileController::class, 'about_us']);
    
    Route::get('/notification-settings', [NotificationSettingApiController::class, 'getNotificationSettings']);
    Route::post('/update-notification-settings', [NotificationSettingApiController::class, 'updateNotificationSettings']);
    
    Route::get('/notifications', [NotificationsApiController::class, 'getNotifications']);
    
    Route::post('/notifications/{id}/read', [NotificationsApiController::class, 'markAsRead']);
    Route::get('/notifications/unread-count', [NotificationsApiController::class, 'unreadCount']);
    
    Route::post('/device/register', [NotificationsApiController::class, 'register']);
    
    
    // Logout
    Route::post('logout', [AuthController::class,'logout']);
});

 

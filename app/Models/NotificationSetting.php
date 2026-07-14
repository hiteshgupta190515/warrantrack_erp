<?php
 
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NotificationSetting extends Model
{
    protected $fillable = [
        'user_id',
        'notifications_enabled',
        'reminder_days',
        'expired_warranty_alert',
        'renewal_reminder',
    ];

    protected $casts = [
        'notifications_enabled' => 'boolean',
        'expired_warranty_alert' => 'boolean',
        'renewal_reminder' => 'boolean',
        'reminder_days' => 'array',
    ];
}

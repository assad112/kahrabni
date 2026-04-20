<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'name',
        'phone',
        'access_token',
        'used',
        'max_use',
        'can_more_use',
        'more_use',
        'member_notes', 
        'view_count',
        'link_password',
        'expires_at',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
 

    protected $casts = [
        'expires_at' => 'datetime',
    ];
    
}

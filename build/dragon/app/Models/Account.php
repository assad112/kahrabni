<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; 
use Illuminate\Database\Eloquent\Model;


class Account extends Model
{
      use HasFactory;
      protected $fillable = [
        'user_id',
        'email',
        'password',
        'otp_secret',
        'recovery_code',   
    ];

   
public function members()
{
    return $this->hasMany(Member::class);
}
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

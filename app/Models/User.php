<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'role', 'person_id', 'active'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['active' => 'boolean', 'password' => 'hashed'];
}

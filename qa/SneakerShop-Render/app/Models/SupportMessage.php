<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['sender_id', 'role', 'body'];
}

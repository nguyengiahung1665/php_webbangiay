<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_id', 'source', 'action', 'from_status', 'to_status'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

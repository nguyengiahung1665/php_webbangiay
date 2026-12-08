<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportConversation extends Model
{
    protected $fillable = ['code', 'user_id', 'guest_key'];
    protected $hidden = ['guest_key'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function latestSupportMessage()
    {
        return $this->hasOne(SupportMessage::class)->latestOfMany();
    }

    public function messages()
    {
        return $this->hasMany(SupportMessage::class);
    }
}

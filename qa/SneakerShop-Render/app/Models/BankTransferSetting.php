<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTransferSetting extends Model
{
    public $incrementing = false;

    protected $fillable = ['enabled', 'bank_name', 'account_name', 'account_number', 'hold_minutes', 'vietqr_bin'];
    protected $hidden = ['account_name', 'account_number'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'hold_minutes' => 'integer', 'account_name' => 'encrypted', 'account_number' => 'encrypted'];
    }

    public static function available(): ?self
    {
        $settings = static::find(1);

        return $settings?->enabled && filled($settings->bank_name) && filled($settings->account_name)
            && filled($settings->account_number) && $settings->hold_minutes > 0 ? $settings : null;
    }
}

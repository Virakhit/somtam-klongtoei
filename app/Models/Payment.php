<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public $timestamps = false;

    protected $fillable = ['table_session_id', 'net_satang', 'discount_satang', 'confirmed_by', 'confirmed_at'];

    protected function casts(): array
    {
        return [
            'net_satang' => 'integer',
            'discount_satang' => 'integer',
            'confirmed_at' => 'immutable_datetime',
        ];
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}

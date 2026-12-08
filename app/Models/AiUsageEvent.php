<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsageEvent extends Model
{
    protected $fillable = [
        'store_id', 'user_id', 'feature', 'provider', 'model', 'status',
        'idempotency_key', 'request_hash', 'provider_request_id', 'credits_reserved',
        'credits_charged', 'input_tokens', 'output_tokens', 'total_tokens',
        'estimated_cost_micros', 'currency', 'period_start', 'period_end',
        'response_payload', 'error_code', 'completed_at',
    ];

    protected $casts = [
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'completed_at' => 'datetime',
        'response_payload' => 'array',
    ];
}

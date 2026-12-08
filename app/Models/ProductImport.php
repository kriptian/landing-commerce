<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImport extends Model
{
    protected $fillable = ['store_id', 'user_id', 'idempotency_key', 'request_hash', 'status', 'products_count'];
}

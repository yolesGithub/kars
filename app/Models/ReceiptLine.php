<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptLine extends Model
{
    protected $fillable = ['receipt_id', 'item', 'quantity', 'unit_price'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }
}

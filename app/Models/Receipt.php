<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $fillable = ['code', 'student', 'staff', 'total'];

    public function lines(): HasMany
    {
        return $this->hasMany(ReceiptLine::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ninja extends Model
{
    use HasFactory;

    // We'll treat 'skill' as the selling price for compatibility with existing DB.
    protected $fillable = ['name', 'skill', 'bio', 'dojo_id', 'image'];

    public function dojo() {
        return $this->belongsTo(Dojo::class);
    }
}

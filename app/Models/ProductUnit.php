<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    protected $fillable = ['product_id', 'name', 'conversion_factor', 'is_base'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

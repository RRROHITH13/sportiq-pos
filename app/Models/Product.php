<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    // 1️⃣ Fillable fields – these can be mass-assigned via Product::create()
    protected $fillable = [
        'name',
        'sku',       // auto-generated or manually entered
        'barcode',   // auto-generated 12-digit barcode
        'price',
        'stock',
        'category_id',
        'description',
    ];

    // 2️⃣ Optional: define relationship with Category (if exists)
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}

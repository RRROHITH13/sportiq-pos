<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\SaleItem;

class Sale extends Model
{
    protected $fillable = [
        'user_id',
        'total',
        'discount',
        'payment_method',
        'amount_tendered',
        'change'
    ];

    /**
     * A sale belongs to a user (cashier)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A sale has many sale items
     */
    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }
}

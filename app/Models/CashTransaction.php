<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Orchid\Screen\AsSource;

class CashTransaction extends Model
{
    use AsSource, SoftDeletes;
    protected $fillable = [
        'cash_register_id',
        'user_id',
        'type',
        'category_id',
        'amount',
        'reference_id',
        'description'
    ];

    public function register()
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    public function category()
    {
        return $this->belongsTo(TransactionCategory::class, 'category_id');
    }
}

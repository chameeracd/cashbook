<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Screen\AsSource;
use Illuminate\Database\Eloquent\Casts\Attribute;

class CashRegister extends Model
{
    use AsSource;

    protected $fillable = [
        'user_id',
        'opening_balance',
        'opened_at',
        'expected_closing_balance',
        'actual_closing_balance',
        'difference',
        'closed_at',
        'status',
        'closing_notes'
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function transactions()
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function totalIn(): float
    {
        return $this->transactions()->where('type', 'in')->sum('amount');
    }

    public function totalOut(): float
    {
        return $this->transactions()->where('type', 'out')->sum('amount');
    }

    // Helper to calculate expected balance dynamically
    public function calculateExpectedBalance(): float
    {
        $cashIn = $this->totalIn();
        $cashOut = $this->totalOut();

        return (float) ($this->opening_balance + $cashIn - $cashOut);
    }

    protected function openedAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->opened_at->format('Y-m-d H:i:s'),
        );
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Screen\AsSource;
use Orchid\Attachment\Attachable;
use Orchid\Filters\Filterable;

class TransactionCategory extends Model
{
    use AsSource, Attachable, Filterable;

     protected $fillable = [
        'type',
        'name',
    ];
}

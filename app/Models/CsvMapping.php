<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CsvMapping extends Model
{
    protected $fillable = ['signature', 'name', 'headers', 'columns', 'default_unit'];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'columns' => 'array',
        ];
    }
}

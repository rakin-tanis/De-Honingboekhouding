<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Harvest extends Model
{
    protected $fillable = [
        'date',
        'member_id',
        'apiary_id',
        'colony',
        'weight_in_grams',
        'nectar',
        'notes',
        'quality',
        'source_file',
        'signature',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'weight_in_grams' => 'integer',
        ];
    }

    public function apiary(): BelongsTo
    {
        return $this->belongsTo(Apiary::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}

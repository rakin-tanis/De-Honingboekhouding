<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiaryAlias extends Model
{
    protected $fillable = ['name'];

    public function apiary(): BelongsTo
    {
        return $this->belongsTo(Apiary::class);
    }
}

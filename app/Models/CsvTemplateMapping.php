<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Dto\CsvTemplate;

class CsvTemplateMapping extends Model
{
    protected $fillable = ['signature', 'name', 'headers', 'columns', 'default_unit'];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'columns' => 'array',
        ];
    }

    public function toTemplate(): CsvTemplate
    {
        return new CsvTemplate($this->name, $this->columns, $this->default_unit);
    }
}

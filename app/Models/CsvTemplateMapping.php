<?php

namespace App\Models;

use App\Dto\CsvTemplateDto;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, string> $columns
 * @property list<string> $headers
 */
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

    public function toTemplate(): CsvTemplateDto
    {
        return new CsvTemplateDto($this->name, $this->columns, $this->default_unit);
    }
}

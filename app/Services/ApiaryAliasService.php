<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Apiary;
use App\Models\ApiaryAlias;
use App\Utils\Utils;
use InvalidArgumentException;

class ApiaryAliasService
{
    private ?array $aliases = null;

    public function resolveApiary(string $aliasName): ?Apiary
    {
        if ($this->aliases === null) {
            $apiaryAliases = ApiaryAlias::with('apiary')->get();
            foreach ($apiaryAliases as $alias) {
                $this->aliases[Utils::normalizeStr($alias->name)] = $alias->apiary;
            }
        }
        $normalized = Utils::normalizeStr($aliasName);

        if (! isset($this->aliases[$normalized])) {
            throw new InvalidArgumentException('No apiary found with name: '.$aliasName);
        }

        return $this->aliases[$normalized];
    }
}

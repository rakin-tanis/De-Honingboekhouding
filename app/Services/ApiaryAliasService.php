<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Apiary;
use App\Models\ApiaryAlias;

class ApiaryAliasService
{

  private ?array $aliases = null;

  public function resolveApiary(string $aliasName): Apiary
  {
    if ($this->aliases === null) {
      $apiaryAliases = ApiaryAlias::with('apiary')->get();
      foreach ($apiaryAliases as $alias) {
        $this->aliases[$alias->name] = $alias->apiary;
      }
    }
    return $this->aliases[$this->normalize($aliasName)];
  }

  public function normalize(string $alias)
  {
    return preg_replace('/\s+/', ' ', mb_strtolower(trim($alias)));
  }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Apiary;
use App\Services\ApiaryAliasService;

class ApiarySeeder extends Seeder
{
  private const ALIASES = [
    "Achter de Kerk" => [
      'Achter de Kerk',
      'achter d kerk',
      'A. de Kerk',
      'AdK, Kerk',
      'Kerkhof'
    ],
    'Bosrand' => [
      'Bosrand',
      'De Bosrand',
      'Bosrand Noord',
      'Bosrand Zuid'
    ],
    'Heideveld' => [
      'Heideveld',
      'HV',
      'Heideveld Zuid',
      'De Heide'
    ],
    'Klaproos' => [
      'Klaproos',
      'Klaproosweg',
      'Klaproosplein',
      'Klaasveld'
    ],
    'Molenstraat' => [
      'Molenstraat',
      'Molen',
      'Molenpad',
      'Molenweide'
    ],
    'Zonneweide' => [
      'Zonneweide',
      'Zonne weide',
      'ZW',
      'ZW-1',
      'Zonneweide West'
    ]
  ];

  public function run(ApiaryAliasService $apiaryAliasService): void
  {

    foreach (self::ALIASES as $apiary => $aliases) {

      $apiary = Apiary::updateOrCreate(
        ['name' => $apiary]
      );

      foreach ($aliases as $alias) {
        $normalizedAlias = $apiaryAliasService->normalize($alias);
        $apiary->aliases()->updateOrCreate(
          ['name' => $normalizedAlias]
        );
      }
    }
  }
}

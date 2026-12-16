<?php

namespace Database\Seeders;

use App\Models\Apiary;
use App\Utils\Utils;
use Illuminate\Database\Seeder;

class ApiarySeeder extends Seeder
{
    private const ALIASES = [
        'Achter de Kerk' => [
            'Achter de Kerk',
            'achter d kerk',
            'A. de Kerk',
            'AdK, Kerk',
            'Kerkhof',
            'Kerk',
            'AdK',
        ],
        'Bosrand' => [
            'Bosrand',
            'De Bosrand',
            'Bosrand Noord',
            'Bosrand Zuid',
        ],
        'Heideveld' => [
            'Heideveld',
            'HV',
            'Heideveld Zuid',
            'De Heide',
        ],
        'Klaproos' => [
            'Klaproos',
            'Klaproosweg',
            'Klaproosplein',
            'Klaasveld',
        ],
        'Molenstraat' => [
            'Molenstraat',
            'Molen',
            'Molenpad',
            'Molenweide',
        ],
        'Zonneweide' => [
            'Zonneweide',
            'Zonne weide',
            'ZW',
            'ZW-1',
            'Zonneweide West',
        ],
    ];

    public function run(): void
    {

        foreach (self::ALIASES as $apiary => $aliases) {

            $apiary = Apiary::updateOrCreate(
                ['name' => $apiary]
            );

            foreach ($aliases as $alias) {
                $normalizedAlias = Utils::normalizeStr($alias);
                $apiary->aliases()->updateOrCreate(
                    ['name' => $normalizedAlias]
                );
            }
        }
    }
}

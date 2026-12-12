<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Import\HeaderSignature;
use App\Models\CsvMapping;

class CsvMappingSeeder extends Seeder
{
    /**
     * Known templates found in the dataset.
     * 'headers' = full header row (incl. ignored columns), used for the signature.
     * 'columns' = canonical field => column name in the file.
     */
    private const MAPPINGS = [
        'standaard_export' => [
            'headers' => ['Datum', 'Lidnummer', 'Naam', 'Bijenstand', 'VolkID', 'Oogst_KG', 'Dracht', 'Kwaliteit', 'Notities'],
            'columns' => [
                'Datum'     => 'date',
                'Naam'      => 'member',
                'Bijenstand' => 'apiary',
                'VolkID'    => 'colony',
                'Oogst_KG'  => 'weight',
                'Dracht'    => 'nectar',
                'Notities'  => 'notes',

                'Kwaliteit' => 'quality',
                'Lidnumber' => 'memberId'
            ],
            'default_unit' => 'kg',
        ],
        'oude_stempel' => [
            'headers' => ['Bijenstand', 'VolkNaam', 'Imker', 'OogstDatum', 'Gewicht', 'Eenheid', 'Bloemsoort', 'Bijzonderheden'],
            'columns' => [
                'OogstDatum'     => 'date',
                'Imker'          => 'member',
                'Bijenstand'     => 'apiary',
                'VolkNaam'       => 'colony',
                'Gewicht'        => 'weight',
                'Bloemsoort'     => 'nectar',
                'Bijzonderheden' => 'notes',

                'Eenheid'        => 'unit',
            ],
            'default_unit' => null,
        ],
        'chaoot_oogst' => [
            'headers' => ['id_volk', 'imker_naam', 'locatie', 'datum_oogst', 'opbrengst', 'honing_type', 'rating', 'opmerking'],
            'columns' => [
                'datum_oogst' => 'date',
                'imker_naam'  => 'member',
                'locatie'     => 'apiary',
                'id_volk'     => 'colony',
                'opbrengst'   => 'weight',
                'honing_type' => 'nectar',
                'opmerking'   => 'notes',

                'rating'      => 'quality',
            ],
            'default_unit' => 'kg', // assumption: whole numbers 2–35, no unit given
        ],
        'export_app' => [
            'headers' => ['MemberName', 'MemberID', 'Apiary', 'HiveIdentifier', 'HarvestDate', 'YieldAmount', 'Unit', 'NectarSource', 'InspectorNotes'],
            'columns' => [
                'HarvestDate'    => 'date',
                'MemberName'     => 'member',
                'Apiary'         => 'apiary',
                'HiveIdentifier' => 'colony',
                'YieldAmount'    => 'weight',
                'NectarSource'   => 'nectar',
                'InspectorNotes' => 'notes',

                'Unit'     => 'unit',
                'MemberID' => 'memberId'
            ],
            'default_unit' => null,
        ],
        'backup_tab' => [
            'headers' => ['Lid', 'Stand', 'Volk', 'Datum', 'Kilo', 'Soort', 'Cijfer', 'Extra'],
            'columns' => [
                'Datum'  => 'date',
                'Lid'    => 'member',
                'Stand'  => 'apiary',
                'Volk'   => 'colony',
                'Kilo'   => 'weight',
                'Soort'  => 'nectar',
                'Extra'  => 'notes',

                'Cijfer' => 'quality',
            ],
            'default_unit' => 'kg',
        ],
        'kladblok_mess' => [
            'headers' => ['volk_id', 'standplaats', 'gewicht', 'wanneer', 'wie', 'bloem', 'smaak_score', 'notitie', 'verwerkt_door'],
            'columns' => [
                'wanneer'       => 'date',
                'wie'           => 'member',
                'standplaats'   => 'apiary',
                'volk_id'       => 'colony',
                'gewicht'       => 'weight',
                'bloem'         => 'nectar',
                'notitie'       => 'notes',

                'smaak_score'   => 'quality',
                'verwerkt_door' => 'processed by'
            ],
            'default_unit' => null, // unit inside the value ("21700g", "13 kg"); bare "14,4" → kg in WeightParser
        ],
    ];

    public function run(HeaderSignature $signature): void
    {
        foreach (self::MAPPINGS as $name => $mapping) {
            CsvMapping::updateOrCreate(
                ['signature' => $signature->fromHeaders($mapping['headers'])],
                [
                    'name'         => $name,
                    'headers'      => array_map('strtolower', $mapping['headers']),
                    'columns'      => array_change_key_case($mapping['columns'], CASE_LOWER),
                    'default_unit' => $mapping['default_unit'],
                ],
            );
        }
    }
}

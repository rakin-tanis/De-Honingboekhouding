<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\TemplateService;
use App\Models\CsvTemplateMapping;

class CsvTemplateMappingSeeder extends Seeder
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
                'date'     => 'Datum',
                'member'   => 'Naam',
                'apiary'   => 'Bijenstand',
                'colony'   => 'VolkID',
                'weight'   => 'Oogst_KG',
                'nectar'   => 'Dracht',
                'notes'    => 'Notities',

                'quality'  => 'Kwaliteit',
                'memberId' => 'Lidnummer',
            ],
            'default_unit' => 'kg',
        ],
        'oude_stempel' => [
            'headers' => ['Bijenstand', 'VolkNaam', 'Imker', 'OogstDatum', 'Gewicht', 'Eenheid', 'Bloemsoort', 'Bijzonderheden'],
            'columns' => [
                'date'    => 'OogstDatum',
                'member'  => 'Imker',
                'apiary'  => 'Bijenstand',
                'colony'  => 'VolkNaam',
                'weight'  => 'Gewicht',
                'nectar'  => 'Bloemsoort',
                'notes'   => 'Bijzonderheden',

                'unit'    => 'Eenheid',
            ],
            'default_unit' => null,
        ],
        'chaoot_oogst' => [
            'headers' => ['id_volk', 'imker_naam', 'locatie', 'datum_oogst', 'opbrengst', 'honing_type', 'rating', 'opmerking'],
            'columns' => [
                'date'    => 'datum_oogst',
                'member'  => 'imker_naam',
                'apiary'  => 'locatie',
                'colony'  => 'id_volk',
                'weight'  => 'opbrengst',
                'nectar'  => 'honing_type',
                'notes'   => 'opmerking',

                'quality' => 'rating',
            ],
            'default_unit' => 'kg',
        ],
        'export_app' => [
            'headers' => ['MemberName', 'MemberID', 'Apiary', 'HiveIdentifier', 'HarvestDate', 'YieldAmount', 'Unit', 'NectarSource', 'InspectorNotes'],
            'columns' => [
                'date'       => 'HarvestDate',
                'member'     => 'MemberName',
                'apiary'     => 'Apiary',
                'colony'     => 'HiveIdentifier',
                'weight'     => 'YieldAmount',
                'nectar'     => 'NectarSource',
                'notes'      => 'InspectorNotes',

                'unit'       => 'Unit',
                'memberId'   => 'MemberID',
            ],
            'default_unit' => null,
        ],
        'backup_tab' => [
            'headers' => ['Lid', 'Stand', 'Volk', 'Datum', 'Kilo', 'Soort', 'Cijfer', 'Extra'],
            'columns' => [
                'date'    => 'Datum',
                'member'  => 'Lid',
                'apiary'  => 'Stand',
                'colony'  => 'Volk',
                'weight'  => 'Kilo',
                'nectar'  => 'Soort',
                'notes'   => 'Extra',

                'quality' => 'Cijfer',
            ],
            'default_unit' => 'kg',
        ],
        'kladblok_mess' => [
            'headers' => ['volk_id', 'standplaats', 'gewicht', 'wanneer', 'wie', 'bloem', 'smaak_score', 'notitie', 'verwerkt_door'],
            'columns' => [
                'date'        => 'wanneer',
                'member'      => 'wie',
                'apiary'      => 'standplaats',
                'colony'      => 'volk_id',
                'weight'      => 'gewicht',
                'nectar'      => 'bloem',
                'notes'       => 'notitie',

                'quality'     => 'smaak_score',
                'processedBy' => 'verwerkt_door',
            ],
            'default_unit' => null,
        ],
    ];

    public function run(TemplateService $templateService): void
    {
        foreach (self::MAPPINGS as $name => $mapping) {
            CsvTemplateMapping::updateOrCreate(
                ['signature' => $templateService->generateSignature($mapping['headers'])],
                [
                    'name'         => $name,
                    'headers'      => array_map('mb_strtolower', $mapping['headers']),
                    'columns'      => array_map('mb_strtolower', $mapping['columns']),
                    'default_unit' => $mapping['default_unit'],
                ],
            );
        }
    }
}

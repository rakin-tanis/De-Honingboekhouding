<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ReportService
{
    /** @return list<array{year: string, apiary: string, total_grams: int}> */
    public function getTotalHarvestWeightPerApiaryPerYear(): array
    {
        return DB::table('harvests')
            ->join('apiaries', 'apiaries.id', '=', 'harvests.apiary_id')
            ->selectRaw("strftime('%Y', harvests.date) AS year")
            ->addSelect('apiaries.name AS apiary')
            ->selectRaw('SUM(harvests.weight_in_grams) AS total_grams')
            ->groupBy('year', 'apiaries.name')
            ->orderByDesc('total_grams')
            ->orderBy('apiary')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function latestYear(): ?int
    {
        $maxYear = DB::table('harvests')
            ->selectRaw("MAX(strftime('%Y', date)) AS year")
            ->value('year');

        return $maxYear === null ? null : (int) $maxYear;
    }

    public function getTopColonies(int $year, int $limit = 5): array
    {
        return DB::table('harvests')
            ->join('members', 'members.id', '=', 'harvests.member_id')
            ->select('members.name AS member', 'colony')
            ->selectRaw('COUNT(*) AS harvests, SUM(weight_in_grams) AS total_grams')
            ->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])
            ->groupBy('members.id', 'members.name', 'colony')
            ->orderByDesc('total_grams')
            ->orderBy('member')
            ->orderBy('colony')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function getMembersWithoutHarvests(int $year): array
    {
        return DB::table('members')
            ->whereNotExists(function ($q) use ($year) {
                $q->selectRaw('*')
                    ->from('harvests')
                    ->whereColumn('harvests.member_id', 'members.id')
                    ->whereBetween('harvests.date', ["{$year}-01-01", "{$year}-12-31"]);
            })
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /** @return list<int> */
    public function availableYears(): array
    {
        return DB::table('harvests')
            ->selectRaw("DISTINCT CAST(strftime('%Y', date) AS INTEGER) AS year")
            ->orderByDesc('year')
            ->pluck('year')
            ->all();
    }
}

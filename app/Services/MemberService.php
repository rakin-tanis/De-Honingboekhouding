<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Utils\Utils;

final class MemberService
{
    /**
     * @var array<string, int>
     */
    private array $ids = [];

    public function idFor(string $displayName): int
    {
        $key = Utils::normalizeStr($displayName);

        if (isset($this->ids[$key])) {
            return $this->ids[$key];
        }

        $member = Member::firstOrCreate(
            ['name_key' => $key],
            ['name' => Utils::cleanStr($displayName)]
        );
        $this->ids[$key] = $member->id;

        return $member->id;
    }
}

<?php

declare(strict_types=1);

namespace App\Dto;

use App\Models\Apiary;
use App\Utils\Utils;
use DateTimeImmutable;

final readonly class HarvestDto
{
    public function __construct(
        public DateTimeImmutable $date,
        public string $member,
        public Apiary $apiary,
        public string $colony,
        public int $weightInGrams,
        public ?string $nectar,
        public ?string $quality,
        public ?string $notes
    ) {}

    public function getSignature(): string
    {
        return hash('sha256', json_encode([
            Utils::normalizeStr($this->member),
            $this->colony,
            $this->apiary->id,
            $this->date->format('Y-m-d'),
            $this->weightInGrams,
        ], JSON_THROW_ON_ERROR));
    }
}

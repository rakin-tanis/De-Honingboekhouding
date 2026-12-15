<?php

declare(strict_types=1);

namespace App\Dto;

use DateTimeImmutable;
use App\Models\Apiary;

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
            $this->member,
            $this->colony,
            $this->apiary->id,
            $this->date->format('Y-m-d'),
            $this->weightInGrams,
        ], JSON_THROW_ON_ERROR));
    }

    public function toArray(): array
    {
        return [
            'date' => $this->date->format('Y-m-d'),
            'member' => $this->member,
            'apiary' => $this->apiary->name,
            'colony' => $this->colony,
            'weightInGrams' => $this->weightInGrams,
            'nectar' => $this->nectar,
            'quality' => $this->quality,
            'notes' => $this->notes,
        ];
    }
}

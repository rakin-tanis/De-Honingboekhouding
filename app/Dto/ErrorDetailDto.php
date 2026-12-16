<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class ErrorDetailDto
{
    public function __construct(
        public string $file,
        public int $line,
        public string $msg
    ) {}

    public function toArray(): array
    {
        return [$this->file, $this->line, $this->msg];
    }
}

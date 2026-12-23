<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\ListCatalogRaces;

use App\Domain\Shared\Bus\QueryInterface;

final readonly class ListCatalogRacesQuery implements QueryInterface
{
    public function __construct(
        public string $runnerId,
        public string $search = '',
        public ?int $distance = null,
        public mixed $page = 1,
        public ?\DateTimeImmutable $now = null,
    ) {
    }
}

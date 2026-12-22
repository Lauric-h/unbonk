<?php

namespace App\Application\Race\UseCase\GetMyRaces;

use App\Domain\Shared\Bus\QueryInterface;

final readonly class GetMyRacesQuery implements QueryInterface
{
    public function __construct(
        public string $runnerId,
        public RacePeriodFilter $filter = RacePeriodFilter::Upcoming,
        public string $search = '',
        public RaceSort $sort = RaceSort::DateAsc,
        public ?\DateTimeImmutable $now = null,
        public int $page = 1,
        public RacePlanFilter $planFilter = RacePlanFilter::All,
    ) {
    }
}

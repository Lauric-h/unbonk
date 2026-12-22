<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\GetMyRaces\ReadModel;

final readonly class MyRacesListReadModel
{
    /** @param RunnerRaceSummaryReadModel[] $races */
    public function __construct(
        public array $races,
        public int $upcomingCount,
        public int $pastCount,
        public int $totalCount,
    ) {
    }
}

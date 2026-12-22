<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\GetMyRaces;

enum RacePeriodFilter: string
{
    case Upcoming = 'upcoming';
    case Past = 'past';
    case All = 'all';
}

<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\GetMyRaces;

enum RacePlanFilter: string
{
    case All = 'all';
    case Validated = 'validated';
    case InProgress = 'draft';
    case None = 'none';
}

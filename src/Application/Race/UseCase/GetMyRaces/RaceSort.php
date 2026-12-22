<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\GetMyRaces;

enum RaceSort: string
{
    case DateAsc = 'date_asc';
    case DateDesc = 'date_desc';
    case NameAsc = 'name_asc';
    case NameDesc = 'name_desc';
}

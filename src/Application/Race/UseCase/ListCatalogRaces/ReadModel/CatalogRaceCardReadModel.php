<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\ListCatalogRaces\ReadModel;

use App\Application\Race\ReadModel\CatalogRaceReadModel;

final readonly class CatalogRaceCardReadModel
{
    public function __construct(public CatalogRaceReadModel $race, public bool $imported)
    {
    }
}

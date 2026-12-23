<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\ListCatalogRaces\ReadModel;

use App\Application\Shared\Pagination;

final readonly class CatalogRacesReadModel
{
    /**
     * @param CatalogRaceCardReadModel[] $races
     * @param int[] $distances
     */
    public function __construct(public array $races, public array $distances, public Pagination $pagination)
    {
    }
}

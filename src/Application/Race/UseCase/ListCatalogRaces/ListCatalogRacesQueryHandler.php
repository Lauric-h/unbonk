<?php

declare(strict_types=1);

namespace App\Application\Race\UseCase\ListCatalogRaces;

use App\Application\Race\Port\RaceCatalogPort;
use App\Application\Race\ReadModel\CatalogRaceReadModel;
use App\Application\Race\UseCase\ListCatalogRaces\ReadModel\CatalogRaceCardReadModel;
use App\Application\Race\UseCase\ListCatalogRaces\ReadModel\CatalogRacesReadModel;
use App\Application\Shared\Pagination;
use App\Domain\Race\Repository\RunnerRaceRepositoryInterface;
use App\Domain\Shared\Bus\QueryHandlerInterface;

final readonly class ListCatalogRacesQueryHandler implements QueryHandlerInterface
{
    public function __construct(private RaceCatalogPort $catalog, private RunnerRaceRepositoryInterface $races)
    {
    }

    public function __invoke(ListCatalogRacesQuery $query): CatalogRacesReadModel
    {
        $now = $query->now ?? new \DateTimeImmutable();
        $search = trim($query->search);
        $events = $this->catalog->listAllEvents();
        $distances = [];
        foreach ($events as $event) {
            foreach ($event->races as $race) {
                if ($race->startDateTime >= $now) {
                    $distances[$race->distanceInMeters] = $race->distanceInMeters;
                }
            }
        }
        sort($distances, SORT_NUMERIC);
        $distance = null !== $query->distance && in_array($query->distance, $distances, true) ? $query->distance : null;
        $matching = [];
        foreach ($events as $event) {
            foreach ($event->races as $race) {
                if ($race->startDateTime < $now || (null !== $distance && $distance !== $race->distanceInMeters)) {
                    continue;
                }
                if ('' !== $search && false === mb_stripos($race->name, $search) && false === mb_stripos($race->startLocation, $search)) {
                    continue;
                }
                $matching[] = $race;
            }
        }
        usort($matching, static fn (CatalogRaceReadModel $a, CatalogRaceReadModel $b): int => $a->startDateTime <=> $b->startDateTime ?: $a->name <=> $b->name ?: $a->eventId <=> $b->eventId ?: $a->id <=> $b->id);
        $pagination = new Pagination(count($matching), $query->page);
        $imported = [];
        foreach ($this->races->findByRunnerId($query->runnerId) as $race) {
            $imported[$race->getSourceRaceId()] = true;
        }

        return new CatalogRacesReadModel(
            array_map(static fn (CatalogRaceReadModel $race): CatalogRaceCardReadModel => new CatalogRaceCardReadModel($race, isset($imported[$race->id])), array_slice($matching, $pagination->offset, Pagination::PAGE_SIZE)),
            $distances,
            $pagination,
        );
    }
}

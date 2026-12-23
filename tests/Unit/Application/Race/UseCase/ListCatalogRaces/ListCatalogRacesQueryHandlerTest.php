<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Race\UseCase\ListCatalogRaces;

use App\Application\Race\Port\RaceCatalogPort;
use App\Application\Race\ReadModel\CatalogEventReadModel;
use App\Application\Race\ReadModel\CatalogRaceReadModel;
use App\Application\Race\UseCase\ListCatalogRaces\ListCatalogRacesQuery;
use App\Application\Race\UseCase\ListCatalogRaces\ListCatalogRacesQueryHandler;
use App\Domain\Race\Entity\RunnerRace;
use App\Domain\Race\Repository\RunnerRaceRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ListCatalogRacesQueryHandlerTest extends TestCase
{
    public function testFlattensUpcomingRacesAndScopesImportedStatusToRunner(): void
    {
        $now = new \DateTimeImmutable('2026-06-01 12:00:00');
        $catalog = $this->createMock(RaceCatalogPort::class);
        $catalog->method('listAllEvents')->willReturn([
            $this->event('event-1', [$this->race('past', 'event-1', 'Past', 'Paris', 10000, '2026-05-01'), $this->race('imported', 'event-1', 'Trail', 'Lyon', 20000, '2026-06-01 12:00:00')]),
            $this->event('event-2', [$this->race('other', 'event-2', 'Summit', 'Nice', 10000, '2026-07-01')]),
        ]);
        $imported = $this->createMock(RunnerRace::class);
        $imported->method('getSourceRaceId')->willReturn('imported');
        $repository = $this->createMock(RunnerRaceRepositoryInterface::class);
        $repository->expects(self::once())->method('findByRunnerId')->with('runner-1')->willReturn([$imported]);
        $repository->expects(self::never())->method('existsForRunner');

        $result = (new ListCatalogRacesQueryHandler($catalog, $repository))(new ListCatalogRacesQuery('runner-1', now: $now));

        self::assertSame(['imported', 'other'], array_map(static fn ($card): string => $card->race->id, $result->races));
        self::assertSame([true, false], array_map(static fn ($card): bool => $card->imported, $result->races));
        self::assertSame([10000, 20000], $result->distances);
    }

    public function testFiltersAndPaginatesMatchingRaces(): void
    {
        $races = [];
        for ($i = 0; $i < 51; ++$i) {
            $races[] = $this->race((string) $i, 'event', 'Course '.$i, 'Chamonix', 10000, '2027-01-01');
        }
        $races[] = $this->race('different-distance', 'event', 'Course', 'Chamonix', 20000, '2027-01-01');
        $races[] = $this->race('different-location', 'event', 'Other', 'Lyon', 10000, '2027-01-01');
        $catalog = $this->createMock(RaceCatalogPort::class);
        $catalog->method('listAllEvents')->willReturn([$this->event('event', $races)]);
        $repository = $this->createMock(RunnerRaceRepositoryInterface::class);
        $repository->method('findByRunnerId')->with('runner-1')->willReturn([]);
        $handler = new ListCatalogRacesQueryHandler($catalog, $repository);

        $result = $handler(new ListCatalogRacesQuery('runner-1', '  CHAMONIX ', 10000, 2, new \DateTimeImmutable('2026-01-01')));
        self::assertSame(51, $result->pagination->total);
        self::assertSame(2, $result->pagination->page);
        self::assertCount(1, $result->races);
        self::assertSame([10000, 20000], $result->distances);

        $result = $handler(new ListCatalogRacesQuery('runner-1', 'other', now: new \DateTimeImmutable('2026-01-01')));
        self::assertSame('different-location', $result->races[0]->race->id);
    }

    public function testUnknownDistanceIsIgnored(): void
    {
        $catalog = $this->createMock(RaceCatalogPort::class);
        $catalog->method('listAllEvents')->willReturn([$this->event('event', [$this->race('race-1', 'event', 'Course', 'Chamonix', 10000, '2027-01-01')])]);
        $repository = $this->createMock(RunnerRaceRepositoryInterface::class);
        $repository->method('findByRunnerId')->with('runner-1')->willReturn([]);

        $result = (new ListCatalogRacesQueryHandler($catalog, $repository))(new ListCatalogRacesQuery('runner-1', distance: 20000, now: new \DateTimeImmutable('2026-01-01')));

        self::assertSame(1, $result->pagination->total);
        self::assertSame('race-1', $result->races[0]->race->id);
    }

    /** @param CatalogRaceReadModel[] $races */
    private function event(string $id, array $races): CatalogEventReadModel
    {
        return new CatalogEventReadModel($id, 'Event', 'France', new \DateTimeImmutable('2027-01-01'), null, $races);
    }

    private function race(string $id, string $eventId, string $name, string $location, int $distance, string $date): CatalogRaceReadModel
    {
        return new CatalogRaceReadModel($id, $eventId, 'Event', $name, $distance, 500, 500, new \DateTimeImmutable($date), null, null, $location, $location);
    }
}

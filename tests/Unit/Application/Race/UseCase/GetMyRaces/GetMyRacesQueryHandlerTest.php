<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Race\UseCase\GetMyRaces;

use App\Application\Race\UseCase\GetMyRaces\GetMyRacesQuery;
use App\Application\Race\UseCase\GetMyRaces\GetMyRacesQueryHandler;
use App\Application\Race\UseCase\GetMyRaces\RacePeriodFilter;
use App\Application\Race\UseCase\GetMyRaces\RacePlanFilter;
use App\Application\Race\UseCase\GetMyRaces\RaceSort;
use App\Application\Race\UseCase\GetMyRaces\ReadModel\MyRacesListReadModel;
use App\Application\Race\UseCase\GetMyRaces\ReadModel\RunnerRaceSummaryReadModel;
use App\Application\Shared\Pagination;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use App\Domain\Race\Entity\Checkpoint;
use App\Domain\Race\Entity\CheckpointType;
use App\Domain\Race\Entity\Cutoff;
use App\Domain\Race\Entity\RunnerRace;
use App\Domain\Race\Repository\RunnerRaceRepositoryInterface;
use App\Domain\User\Entity\User;
use App\Infrastructure\Shared\Bus\QueryBus;
use App\Infrastructure\User\Security\UserAdapter;
use App\UI\Http\Web\Race\GetMyRacesController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

final class GetMyRacesQueryHandlerTest extends TestCase
{
    public function testDefaultFilterIncludesBoundaryAndCountsAllRaces(): void
    {
        $result = $this->query(new GetMyRacesQuery('runner-id', now: $this->now()));

        $this->assertSame(['boundary', 'alpha', 'eclair-early', 'eclair-late', 'trail-future'], $this->ids($result));
        $this->assertSame(5, $result->upcomingCount);
        $this->assertSame(2, $result->pastCount);
        $this->assertSame(7, $result->totalCount);
        $this->assertSame('Beta', $result->races[0]->name);
        $this->assertSame(100, $result->races[0]->distance);
    }

    public function testPastAndAllFilters(): void
    {
        $past = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::Past, now: $this->now()));
        $all = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, now: $this->now()));

        $this->assertSame(['trail-past', 'past'], $this->ids($past));
        $this->assertSame(['trail-past', 'past', 'boundary', 'alpha', 'eclair-early', 'eclair-late', 'trail-future'], $this->ids($all));
    }

    public function testSearchIsTrimmedCaseInsensitiveAndDoesNotChangeCounts(): void
    {
        $result = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, '  clarée  ', now: $this->now()));
        $this->assertSame(['trail-past', 'trail-future'], $this->ids($result));
        $this->assertSame(5, $result->upcomingCount);
        $this->assertSame(2, $result->pastCount);
        $this->assertSame(7, $result->totalCount);

        $noMatch = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, 'no match', now: $this->now()));
        $this->assertSame([], $noMatch->races);
        $this->assertSame(7, $noMatch->totalCount);
        $eventOnly = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, 'event only', now: $this->now()));
        $this->assertSame([], $eventOnly->races);
    }

    public function testSortsWithTieBreakers(): void
    {
        $expected = [
            'date_asc' => ['trail-past', 'past', 'boundary', 'alpha', 'eclair-early', 'eclair-late', 'trail-future'],
            'date_desc' => ['trail-future', 'eclair-late', 'alpha', 'eclair-early', 'boundary', 'past', 'trail-past'],
            'name_asc' => ['alpha', 'boundary', 'trail-past', 'trail-future', 'past', 'eclair-early', 'eclair-late'],
            'name_desc' => ['eclair-early', 'eclair-late', 'past', 'trail-past', 'trail-future', 'boundary', 'alpha'],
        ];

        foreach (RaceSort::cases() as $sort) {
            $result = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, sort: $sort, now: $this->now()));
            $this->assertSame($expected[$sort->value], $this->ids($result), $sort->value);
        }
    }

    public function testCombinedFilterSearchAndSort(): void
    {
        $result = $this->query(new GetMyRacesQuery('runner-id', RacePeriodFilter::Upcoming, 'ÉCLAIR', RaceSort::DateDesc, $this->now()));
        $this->assertSame(['eclair-late', 'eclair-early'], $this->ids($result));
    }

    public function testControllerFallsBackForArrayQueryParameters(): void
    {
        $result = new MyRacesListReadModel([], 0, 0, 0, new Pagination(0));
        $bus = $this->createMock(QueryBus::class);
        $bus->expects($this->once())->method('query')->with(self::callback(
            static fn (GetMyRacesQuery $query): bool => 'runner-id' === $query->runnerId
            && RacePeriodFilter::Upcoming === $query->filter
            && '' === $query->search
            && RaceSort::DateAsc === $query->sort
            && RacePlanFilter::All === $query->planFilter
        ))->willReturn($result);
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())->method('render')->with('race/my_races_list.html.twig', [
            'result' => $result,
            'filter' => 'upcoming',
            'search' => '',
            'sort' => 'date_asc',
            'planFilter' => 'all',
        ])->willReturn('');
        $container = new Container();
        $container->set('twig', $twig);
        $controller = new GetMyRacesController($bus);
        $controller->setContainer($container);

        $response = $controller(
            new Request(['filter' => ['past'], 'q' => ['trail'], 'sort' => ['name_desc']]),
            new UserAdapter(new User('runner-id', 'runner', 'runner@example.com', 'password')),
        );

        $this->assertSame(\Symfony\Component\HttpFoundation\Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
    }

    public function testPagesKeepGlobalAndMatchingCountsAndOnlyLoadDisplayedPlans(): void
    {
        $races = [];
        for ($i = 0; $i < 52; ++$i) {
            $races[] = $this->race(sprintf('race-%02d', $i), sprintf('Match %02d', $i), '2026-06-02');
        }
        $races[] = $this->race('past', 'Other', '2026-05-01');
        $repository = $this->createStub(RunnerRaceRepositoryInterface::class);
        $repository->method('findByRunnerId')->willReturn($races);
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->expects($this->exactly(52))->method('findByRunnerRaceId')->willReturn(null);
        $handler = new GetMyRacesQueryHandler($repository, $plans);

        $first = $handler(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, 'match', now: $this->now(), page: 1));
        $second = $handler(new GetMyRacesQuery('runner-id', RacePeriodFilter::All, 'match', now: $this->now(), page: 2));
        $this->assertCount(50, $first->races);
        $this->assertSame(['race-50', 'race-51'], $this->ids($second));
        foreach ([$first, $second] as $result) {
            $this->assertSame(52, $result->upcomingCount);
            $this->assertSame(1, $result->pastCount);
            $this->assertSame(53, $result->totalCount);
            $this->assertSame(52, $result->pagination->total);
            $this->assertSame(2, $result->pagination->totalPages);
        }
        $this->assertSame(1, $first->pagination->page);
        $this->assertSame(2, $second->pagination->page);
    }

    public function testEqualRacesHaveStablePageBoundaries(): void
    {
        $races = [];
        for ($i = 50; $i >= 0; --$i) {
            $races[] = $this->race(sprintf('race-%02d', $i), 'Same', '2026-06-02');
        }
        $repository = $this->createStub(RunnerRaceRepositoryInterface::class);
        $repository->method('findByRunnerId')->willReturn($races);
        $plans = $this->createStub(NutritionPlanRepositoryInterface::class);
        $handler = new GetMyRacesQueryHandler($repository, $plans);

        foreach (RaceSort::cases() as $sort) {
            $result = $handler(new GetMyRacesQuery('runner-id', sort: $sort, now: $this->now(), page: 2));
            $this->assertSame(['race-50'], $this->ids($result));
        }
    }

    public function testNutritionPlanStatuses(): void
    {
        $repository = $this->createStub(RunnerRaceRepositoryInterface::class);
        $repository->method('findByRunnerId')->willReturn([
            $this->race('none', 'A', '2026-06-02'),
            $this->race('pending', 'B', '2026-06-02'),
            $this->race('validated', 'C', '2026-06-02'),
        ]);
        $pending = NutritionPlan::create('pending-plan', 'pending', ['segment'], static fn (int $position): string => (string) $position, 'Pending');
        $validated = NutritionPlan::create('validated-plan', 'validated', ['segment'], static fn (int $position): string => (string) $position, 'Validated');
        $validated->validate();
        $plans = $this->createStub(NutritionPlanRepositoryInterface::class);
        $plans->method('findByRunnerRaceId')->willReturnMap([
            ['none', null],
            ['pending', $pending],
            ['validated', $validated],
        ]);

        $result = (new GetMyRacesQueryHandler($repository, $plans))(new GetMyRacesQuery('runner-id', now: $this->now()));

        $this->assertSame([null, false, true], array_map(static fn (RunnerRaceSummaryReadModel $race): ?bool => $race->nutritionPlanValidated, $result->races));
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-06-01 12:00:00');
    }

    private function query(GetMyRacesQuery $query): MyRacesListReadModel
    {
        $repository = $this->createMock(RunnerRaceRepositoryInterface::class);
        $repository->expects($this->once())->method('findByRunnerId')->with('runner-id')->willReturn([
            $this->race('eclair-late', 'éclair', '2026-06-03 12:00:00'),
            $this->race('past', 'Zèbre', '2026-06-01 11:59:59'),
            $this->race('eclair-early', 'Éclair', '2026-06-02 12:00:00'),
            $this->race('trail-future', 'Trail de la Clarée', '2026-06-04 12:00:00'),
            $this->race('boundary', 'Beta', '2026-06-01 12:00:00'),
            $this->race('trail-past', 'trail DE LA CLARÉE', '2026-05-30 12:00:00'),
            $this->race('alpha', 'Alpha', '2026-06-02 12:00:00'),
        ]);

        return (new GetMyRacesQueryHandler($repository, $this->createStub(NutritionPlanRepositoryInterface::class)))($query);
    }

    /** @return string[] */
    private function ids(MyRacesListReadModel $result): array
    {
        return array_map(static fn (RunnerRaceSummaryReadModel $race): string => $race->id, $result->races);
    }

    private function race(string $id, string $name, string $date): RunnerRace
    {
        return RunnerRace::import(
            id: $id,
            runnerId: 'runner-id',
            sourceRaceId: 'source-'.$id,
            eventId: 'event-id',
            eventName: 'Event only',
            name: $name,
            distance: 100,
            ascent: 100,
            descent: 100,
            startDateTime: new \DateTimeImmutable($date),
            location: 'France',
            checkpoints: [
                new Checkpoint('start', 'Départ', 'France', 0, 0, 0, new Cutoff(60), true, CheckpointType::Start),
                new Checkpoint('finish', 'Arrivée', 'France', 100, 100, 100, new Cutoff(60), true, CheckpointType::Finish),
            ],
            segmentIdGenerator: static fn (int $position): string => 'segment-'.$position,
        );
    }
}

<?php

namespace App\Application\Race\UseCase\GetMyRaces;

use App\Application\Race\UseCase\GetMyRaces\ReadModel\MyRacesListReadModel;
use App\Application\Race\UseCase\GetMyRaces\ReadModel\RunnerRaceSummaryReadModel;
use App\Application\Shared\Pagination;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use App\Domain\Race\Entity\RunnerRace;
use App\Domain\Race\Repository\RunnerRaceRepositoryInterface;
use App\Domain\Shared\Bus\QueryHandlerInterface;

final readonly class GetMyRacesQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private RunnerRaceRepositoryInterface $raceRepository,
        private NutritionPlanRepositoryInterface $nutritionPlanRepository,
    ) {
    }

    public function __invoke(GetMyRacesQuery $query): MyRacesListReadModel
    {
        // ponytail: in-memory filter/sort over runner's races; push to SQL if a runner ever imports hundreds+ races
        $allRaces = $this->raceRepository->findByRunnerId($query->runnerId);
        $now = $query->now ?? new \DateTimeImmutable();
        $upcomingCount = count(array_filter($allRaces, static fn (RunnerRace $race): bool => $race->getStartDateTime() >= $now));
        $totalCount = count($allRaces);
        $search = trim($query->search);

        $races = array_filter($allRaces, static fn (RunnerRace $race): bool => (match ($query->filter) {
            RacePeriodFilter::Upcoming => $race->getStartDateTime() >= $now,
            RacePeriodFilter::Past => $race->getStartDateTime() < $now,
            RacePeriodFilter::All => true,
        }) && ('' === $search || false !== mb_stripos($race->getName(), $search)));

        usort($races, static fn (RunnerRace $a, RunnerRace $b): int => (match ($query->sort) {
            RaceSort::DateAsc => $a->getStartDateTime() <=> $b->getStartDateTime() ?: mb_strtolower($a->getName()) <=> mb_strtolower($b->getName()),
            RaceSort::DateDesc => $b->getStartDateTime() <=> $a->getStartDateTime() ?: mb_strtolower($a->getName()) <=> mb_strtolower($b->getName()),
            RaceSort::NameAsc => mb_strtolower($a->getName()) <=> mb_strtolower($b->getName()) ?: $a->getStartDateTime() <=> $b->getStartDateTime(),
            RaceSort::NameDesc => mb_strtolower($b->getName()) <=> mb_strtolower($a->getName()) ?: $a->getStartDateTime() <=> $b->getStartDateTime(),
        }) ?: $a->getId() <=> $b->getId());

        $pagination = new Pagination(count($races), $query->page);
        $races = array_slice($races, $pagination->offset, Pagination::PAGE_SIZE);

        return new MyRacesListReadModel(
            races: array_map(
                fn (RunnerRace $runnerRace) => new RunnerRaceSummaryReadModel(
                    id: $runnerRace->getId(),
                    name: $runnerRace->getName(),
                    eventName: $runnerRace->getEventName(),
                    startDateTime: $runnerRace->getStartDateTime(),
                    distance: $runnerRace->getDistance(),
                    ascent: $runnerRace->getAscent(),
                    descent: $runnerRace->getDescent(),
                    nutritionPlanValidated: $this->nutritionPlanRepository->findByRunnerRaceId($runnerRace->getId())?->isValidated(),
                ),
                $races,
            ),
            upcomingCount: $upcomingCount,
            pastCount: $totalCount - $upcomingCount,
            totalCount: $totalCount,
            pagination: $pagination,
        );
    }
}


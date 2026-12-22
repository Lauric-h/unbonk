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
        // ponytail: filter/sort races in memory and load plan status per race; use a joined read query if users import hundreds+ races
        $allRaces = $this->raceRepository->findByRunnerId($query->runnerId);
        $now = $query->now ?? new \DateTimeImmutable();
        $upcomingCount = 0;
        $nextRace = null;
        foreach ($allRaces as $race) {
            if ($race->getStartDateTime() >= $now) {
                ++$upcomingCount;
                if (null === $nextRace || $race->getStartDateTime() < $nextRace->getStartDateTime()) {
                    $nextRace = $race;
                }
            }
        }
        $totalCount = count($allRaces);
        $search = trim($query->search);
        $candidates = array_filter($allRaces, static fn (RunnerRace $race): bool => (match ($query->filter) {
            RacePeriodFilter::Upcoming => $race->getStartDateTime() >= $now,
            RacePeriodFilter::Past => $race->getStartDateTime() < $now,
            RacePeriodFilter::All => true,
        }) && ('' === $search || false !== mb_stripos($race->getName(), $search)));
        $planStatuses = [];
        if (RacePlanFilter::All !== $query->planFilter) {
            foreach ($candidates as $race) {
                $planStatuses[$race->getId()] = $this->nutritionPlanRepository->findByRunnerRaceId($race->getId())?->isValidated();
            }
        }

        $races = array_filter($candidates, static fn (RunnerRace $race): bool => match ($query->planFilter) {
            RacePlanFilter::All => true,
            RacePlanFilter::Validated => true === $planStatuses[$race->getId()],
            RacePlanFilter::InProgress => false === $planStatuses[$race->getId()],
            RacePlanFilter::None => null === $planStatuses[$race->getId()],
        });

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
                    location: $runnerRace->getLocation(),
                    startDateTime: $runnerRace->getStartDateTime(),
                    distance: $runnerRace->getDistance(),
                    ascent: $runnerRace->getAscent(),
                    descent: $runnerRace->getDescent(),
                    nutritionPlanValidated: RacePlanFilter::All === $query->planFilter
                        ? $this->nutritionPlanRepository->findByRunnerRaceId($runnerRace->getId())?->isValidated()
                        : $planStatuses[$runnerRace->getId()],
                ),
                $races,
            ),
            upcomingCount: $upcomingCount,
            pastCount: $totalCount - $upcomingCount,
            totalCount: $totalCount,
            pagination: $pagination,
            nextRace: null === $nextRace ? null : new RunnerRaceSummaryReadModel(
                id: $nextRace->getId(),
                name: $nextRace->getName(),
                eventName: $nextRace->getEventName(),
                location: $nextRace->getLocation(),
                startDateTime: $nextRace->getStartDateTime(),
                distance: $nextRace->getDistance(),
                ascent: $nextRace->getAscent(),
                descent: $nextRace->getDescent(),
            ),
        );
    }
}


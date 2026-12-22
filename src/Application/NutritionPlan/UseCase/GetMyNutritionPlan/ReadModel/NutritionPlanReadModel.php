<?php

namespace App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\ReadModel;

final class NutritionPlanReadModel
{
    /**
     * @param SegmentNutritionPlanReadModel[]                                  $segmentPlans
     * @param list<array{name: string, quantity: int, totalCarbsInGrams: int}> $foodRecap
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public string $raceName,
        public string $eventName,
        public \DateTimeImmutable $raceStartDateTime,
        public string $location,
        public int $distance,
        public int $ascent,
        public int $descent,
        public int $totalCarbsInGrams,
        public array $segmentPlans,
        public bool $validated,
        public array $foodRecap,
    ) {
    }
}

<?php

namespace App\Application\NutritionPlan\UseCase\GetMyNutritionPlan;

use App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\ReadModel\NutritionItemReadModel;
use App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\ReadModel\NutritionPlanReadModel;
use App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\ReadModel\SegmentNutritionPlanReadModel;
use App\Application\Race\UseCase\GetMyRace\ReadModel\RunnerRaceDetailReadModel;
use App\Application\Race\UseCase\GetMyRace\ReadModel\SegmentReadModel;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use App\Domain\NutritionPlan\Entity\SegmentNutritionPlan;

final class NutritionPlanReadModelAssembler
{
    public function assemble(NutritionPlan $plan, RunnerRaceDetailReadModel $race): NutritionPlanReadModel
    {
        $segmentsById = [];
        foreach ($race->segments as $segment) {
            $segmentsById[$segment->id] = $segment;
        }

        $cumulativeDistanceInMeters = 0;
        $cumulativeAscent = 0;
        $cumulativeDescent = 0;
        $segmentPlans = [];
        $foodRecap = [];
        foreach ($plan->getSegmentPlans() as $segmentPlan) {
            $segment = $segmentsById[$segmentPlan->getSegmentId()]
                ?? throw new \RuntimeException(sprintf(
                    'Segment "%s" referenced by nutrition plan not found in race.',
                    $segmentPlan->getSegmentId(),
                ));
            foreach ($segmentPlan->getNutritionItems() as $item) {
                $foodId = $item->getFoodCatalogId();
                if (!isset($foodRecap[$foodId])) {
                    $foodRecap[$foodId] = [
                        'name' => $item->getName(),
                        'quantity' => 0,
                        'totalCarbsInGrams' => 0,
                    ];
                }
                $foodRecap[$foodId]['quantity'] += $item->getQuantity();
                $foodRecap[$foodId]['totalCarbsInGrams'] += $item->totalCarbs()->grams;
            }
            $cumulativeDistanceInMeters += $segment->distanceInMeters;
            $cumulativeAscent += $segment->ascent;
            $cumulativeDescent += $segment->descent;
            $segmentPlans[] = $this->assembleSegment(
                $segmentPlan,
                $segment,
                $cumulativeDistanceInMeters,
                $cumulativeAscent,
                $cumulativeDescent,
            );
        }

        return new NutritionPlanReadModel(
            id: $plan->getId(),
            name: $plan->getName(),
            raceName: $race->name,
            eventName: $race->eventName,
            raceStartDateTime: $race->startDateTime,
            location: $race->location,
            distance: $race->distance,
            ascent: $race->ascent,
            descent: $race->descent,
            totalCarbsInGrams: $plan->totalCarbs()->grams,
            validated: $plan->isValidated(),
            segmentPlans: $segmentPlans,
            foodRecap: array_values($foodRecap),
        );
    }

    private function assembleSegment(
        SegmentNutritionPlan $segmentPlan,
        SegmentReadModel $segment,
        int $cumulativeDistanceInMeters,
        int $cumulativeAscent,
        int $cumulativeDescent,
    ): SegmentNutritionPlanReadModel {
        return new SegmentNutritionPlanReadModel(
            segmentId: $segment->id,
            position: $segmentPlan->getPosition(),
            fromCheckpointName: $segment->fromCheckpoint->name,
            fromCheckpointLocation: $segment->fromCheckpoint->location,
            toCheckpointName: $segment->toCheckpoint->name,
            distanceInMeters: $segment->distanceInMeters,
            ascent: $segment->ascent,
            descent: $segment->descent,
            cutoffAt: $segment->toCheckpoint->cutoffAt,
            targetCarbsInGrams: $segmentPlan->getTargetCarbs()?->grams,
            totalCarbsInGrams: $segmentPlan->totalCarbs()->grams,
            nutritionItems: array_map(
                static fn (NutritionItem $item) => new NutritionItemReadModel(
                    id: $item->getId(),
                    name: $item->getName(),
                    quantity: $item->getQuantity(),
                    totalCarbsInGrams: $item->totalCarbs()->grams,
                ),
                $segmentPlan->getNutritionItems(),
            ),
            cumulativeDistanceInMeters: $cumulativeDistanceInMeters,
            cumulativeAscent: $cumulativeAscent,
            cumulativeDescent: $cumulativeDescent,
        );
    }
}
<?php

namespace App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\ReadModel;

final class SegmentNutritionPlanReadModel
{
    /**
     * @param NutritionItemReadModel[] $nutritionItems
     */
    public function __construct(
        public string              $segmentId,
        public int                 $position,
        public string              $fromCheckpointName,
        public string              $fromCheckpointLocation,
        public string              $toCheckpointName,
        public int                 $distanceInMeters,
        public int                 $ascent,
        public int                 $descent,
        public ?\DateTimeImmutable $cutoffAt,
        public ?int                $targetCarbsInGrams,
        public int                 $totalCarbsInGrams,
        public array               $nutritionItems,
        public int                 $cumulativeDistanceInMeters,
        public int                 $cumulativeAscent,
        public int                 $cumulativeDescent,
    ) {
    }
}
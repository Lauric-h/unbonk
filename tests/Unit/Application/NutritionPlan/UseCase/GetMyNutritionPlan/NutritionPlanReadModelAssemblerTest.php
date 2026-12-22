<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\NutritionPlan\UseCase\GetMyNutritionPlan;

use App\Application\NutritionPlan\UseCase\GetMyNutritionPlan\NutritionPlanReadModelAssembler;
use App\Application\Race\UseCase\GetMyRace\ReadModel\CheckpointReadModel;
use App\Application\Race\UseCase\GetMyRace\ReadModel\RunnerRaceDetailReadModel;
use App\Application\Race\UseCase\GetMyRace\ReadModel\SegmentReadModel;
use App\Domain\NutritionPlan\Entity\Carbs;
use App\Domain\NutritionPlan\Entity\NutritionItem;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use PHPUnit\Framework\TestCase;

final class NutritionPlanReadModelAssemblerTest extends TestCase
{
    public function testAssemblesRaceMetricsSegmentsAndCarbs(): void
    {
        $race = new RunnerRaceDetailReadModel(
            id: 'race-id',
            runnerId: 'runner-id',
            name: 'Trail',
            eventName: 'Ultra Event',
            startDateTime: new \DateTimeImmutable('2026-06-20 07:00:00'),
            location: 'Annecy',
            distance: 12000,
            ascent: 800,
            descent: 700,
            segments: [
                new SegmentReadModel(
                    id: 'segment-1',
                    position: 1,
                    fromCheckpoint: $this->checkpoint('start', 'Départ', null),
                    toCheckpoint: $this->checkpoint('cp-1', 'CP1', null),
                    distanceInMeters: 6000,
                    ascent: 400,
                    descent: 200,
                ),
                new SegmentReadModel(
                    id: 'segment-2',
                    position: 2,
                    fromCheckpoint: $this->checkpoint('cp-1', 'CP1', null),
                    toCheckpoint: $this->checkpoint('finish', 'Arrivée', new \DateTimeImmutable('2026-06-20 12:00:00')),
                    distanceInMeters: 6000,
                    ascent: 400,
                    descent: 500,
                ),
            ],
        );
        $plan = NutritionPlan::create(
            id: 'plan-id',
            runnerRaceId: 'race-id',
            orderedSegmentIds: ['segment-1', 'segment-2'],
            idGenerator: static fn (int $position): string => 'segment-plan-'.$position,
            name: 'Nutrition plan',
        );
        $plan->addNutritionItem(
            'segment-1',
            new NutritionItem('item-1', 'food-1', 'Gel', Carbs::fromGrams(20), 2),
        );
        $plan->addNutritionItem(
            'segment-2',
            new NutritionItem('item-2', 'food-2', 'Barre', Carbs::fromGrams(15), 1),
        );

        $plan->addNutritionItem('segment-2', new NutritionItem('item-3', 'food-1', 'Gel', Carbs::fromGrams(20), 3));

        $assembler = new NutritionPlanReadModelAssembler();
        $this->assertFalse($assembler->assemble($plan, $race)->validated);
        $plan->validate();
        $readModel = $assembler->assemble($plan, $race);
        $this->assertTrue($readModel->validated);

        $this->assertSame('Annecy', $readModel->location);
        $this->assertSame(12000, $readModel->distance);
        $this->assertSame(800, $readModel->ascent);
        $this->assertSame(700, $readModel->descent);
        $this->assertSame(115, $readModel->totalCarbsInGrams);
        $this->assertCount(2, $readModel->foodRecap);
        $this->assertSame('Gel', $readModel->foodRecap[0]['name']);
        $this->assertSame(5, $readModel->foodRecap[0]['quantity']);
        $this->assertSame(100, $readModel->foodRecap[0]['totalCarbsInGrams']);
        $this->assertSame(['segment-1', 'segment-2'], array_map(
            static fn ($segment): string => $segment->segmentId,
            $readModel->segmentPlans,
        ));
        $this->assertSame('Départ', $readModel->segmentPlans[0]->fromCheckpointName);
        $this->assertSame('CP1', $readModel->segmentPlans[0]->toCheckpointName);
        $this->assertSame(6000, $readModel->segmentPlans[0]->distanceInMeters);
        $this->assertSame(40, $readModel->segmentPlans[0]->totalCarbsInGrams);
        $this->assertSame(2, $readModel->segmentPlans[0]->nutritionItems[0]->quantity);
        $this->assertNotInstanceOf(\DateTimeImmutable::class, $readModel->segmentPlans[0]->cutoffAt);
        $this->assertSame('Arrivée', $readModel->segmentPlans[1]->toCheckpointName);
        $this->assertSame(75, $readModel->segmentPlans[1]->totalCarbsInGrams);
    }

    private function checkpoint(string $id, string $name, ?\DateTimeImmutable $cutoffAt): CheckpointReadModel
    {
        return new CheckpointReadModel(
            id: $id,
            name: $name,
            location: 'Annecy',
            distanceFromStart: 0,
            assistanceAllowed: true,
            cutoffAt: $cutoffAt,
        );
    }
}

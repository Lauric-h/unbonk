<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\NutritionPlan\UseCase;

use App\Application\NutritionPlan\Exception\NutritionPlanAlreadyExistsException;
use App\Application\NutritionPlan\UseCase\CreateNutritionPlan\CreateNutritionPlanCommand;
use App\Application\NutritionPlan\UseCase\CreateNutritionPlan\CreateNutritionPlanCommandHandler;
use App\Application\Race\Exception\RunnerRaceAccessDeniedException;
use App\Application\Race\Port\RunnerRaceReaderInterface;
use App\Application\Race\UseCase\GetMyRace\ReadModel\CheckpointReadModel;
use App\Application\Race\UseCase\GetMyRace\ReadModel\RunnerRaceDetailReadModel;
use App\Application\Race\UseCase\GetMyRace\ReadModel\SegmentReadModel;
use App\Application\Shared\IdGeneratorInterface;
use App\Domain\NutritionPlan\Entity\NutritionPlan;
use App\Domain\NutritionPlan\Repository\NutritionPlanRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class CreateNutritionPlanCommandHandlerTest extends TestCase
{
    public function testCreatesPlanWithOrderedSegmentPlansAndCommandId(): void
    {
        $race = $this->race('runner-id', [
            new SegmentReadModel('segment-1', 1, $this->checkpoint('from-1'), $this->checkpoint('to-1'), 100, 1, 0),
            new SegmentReadModel('segment-2', 2, $this->checkpoint('from-2'), $this->checkpoint('to-2'), 100, 1, 0),
        ]);
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->expects($this->once())->method('get')->with('race-id')->willReturn($race);
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->expects($this->once())->method('existsForRunnerRace')->with('race-id')->willReturn(false);
        $plans->expects($this->once())->method('add')->with(self::callback(function (NutritionPlan $plan): bool {
            $this->assertSame('plan-id', $plan->getId());
            $this->assertSame('Nutrition Plan for Event - Race', $plan->getName());
            $this->assertSame(['segment-1', 'segment-2'], array_map(
                static fn ($segment): string => $segment->getSegmentId(),
                $plan->getSegmentPlans(),
            ));
            $this->assertSame(['segment-plan-1', 'segment-plan-2'], array_map(
                static fn ($segment): string => $segment->getId(),
                $plan->getSegmentPlans(),
            ));
            $this->assertSame([1, 2], array_map(
                static fn ($segment): int => $segment->getPosition(),
                $plan->getSegmentPlans(),
            ));

            return true;
        }));
        $ids = $this->createMock(IdGeneratorInterface::class);
        $ids->expects($this->exactly(2))->method('generate')->willReturnOnConsecutiveCalls('segment-plan-1', 'segment-plan-2');

        (new CreateNutritionPlanCommandHandler($races, $plans, $ids))(
            new CreateNutritionPlanCommand('runner-id', 'race-id', 'plan-id'),
        );
    }

    public function testRejectsRaceOwnedByAnotherRunner(): void
    {
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->expects($this->once())->method('get')->with('race-id')->willReturn($this->race('other-runner', []));
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $ids = $this->createMock(IdGeneratorInterface::class);

        $this->expectException(RunnerRaceAccessDeniedException::class);
        (new CreateNutritionPlanCommandHandler($races, $plans, $ids))(
            new CreateNutritionPlanCommand('runner-id', 'race-id', 'plan-id'),
        );
    }

    public function testRejectsDuplicatePlan(): void
    {
        $races = $this->createMock(RunnerRaceReaderInterface::class);
        $races->expects($this->once())->method('get')->with('race-id')->willReturn($this->race('runner-id', []));
        $plans = $this->createMock(NutritionPlanRepositoryInterface::class);
        $plans->expects($this->once())->method('existsForRunnerRace')->with('race-id')->willReturn(true);
        $ids = $this->createMock(IdGeneratorInterface::class);

        $this->expectException(NutritionPlanAlreadyExistsException::class);
        (new CreateNutritionPlanCommandHandler($races, $plans, $ids))(
            new CreateNutritionPlanCommand('runner-id', 'race-id', 'plan-id'),
        );
    }

    private function race(string $runnerId, array $segments): RunnerRaceDetailReadModel
    {
        return new RunnerRaceDetailReadModel(
            'race-id',
            $runnerId,
            'Race',
            'Event',
            new \DateTimeImmutable(),
            'Location',
            1000,
            10,
            5,
            $segments,
        );
    }

    private function checkpoint(string $id): CheckpointReadModel
    {
        return new CheckpointReadModel($id, $id, 'Location', 0, true, null);
    }
}

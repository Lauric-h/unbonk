<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Race;

use App\Domain\Race\Entity\Checkpoint;
use App\Domain\Race\Entity\CheckpointType;
use App\Domain\Race\Entity\Cutoff;
use App\Domain\Race\Entity\RunnerRace;
use PHPUnit\Framework\TestCase;

final class RunnerRaceTest extends TestCase
{
    public function testImportOrdersCheckpointsByDistance(): void
    {
        $finish = $this->checkpoint('finish', 'Arrivée', 100, 100, 1, CheckpointType::Finish);
        $start = $this->checkpoint('start', 'Départ', 0, 0, 0, CheckpointType::Start);
        $aidStation = $this->checkpoint('aid', 'Ravitaillement', 50, 40, 1, CheckpointType::Intermediate);

        $race = RunnerRace::import(
            id: 'race-id',
            runnerId: 'runner-id',
            sourceRaceId: 'source-id',
            eventId: 'event-id',
            eventName: 'Event',
            name: 'Race',
            distance: 100,
            ascent: 100,
            descent: 100,
            startDateTime: new \DateTimeImmutable(),
            location: 'France',
            checkpoints: [$finish, $start, $aidStation],
            segmentIdGenerator: static fn (int $position): string => 'segment-'.$position,
        );

        $this->assertSame(['start', 'aid', 'finish'], array_map(
            static fn (Checkpoint $checkpoint): string => $checkpoint->getId(),
            $race->checkpoints(),
        ));
        $this->assertSame(50, $race->segments()[0]->distanceInMeters());
    }

    private function checkpoint(
        string $id,
        string $name,
        int $distance,
        int $ascent,
        int $descent,
        CheckpointType $type,
    ): Checkpoint {
        return new Checkpoint(
            id: $id,
            name: $name,
            location: 'France',
            distanceFromStart: $distance,
            ascentFromStart: $ascent,
            descentFromStart: $descent,
            cutoff: new Cutoff(60),
            assistanceAllowed: true,
            type: $type,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Race\Entity;

class Segment
{
    /** Doctrine association; assigned during import and hydration. */
    // @phpstan-ignore-next-line property.onlyWritten
    private RunnerRace $runnerRace;

    public function __construct(
        private readonly string $id,
        private readonly Checkpoint $fromCheckpoint,
        private readonly Checkpoint $toCheckpoint,
        private readonly int $position,
    ) {
    }

    /** @internal */
    public function attachToRace(RunnerRace $runnerRace): void
    {
        $this->runnerRace = $runnerRace;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function fromCheckpoint(): Checkpoint
    {
        return $this->fromCheckpoint;
    }

    public function toCheckpoint(): Checkpoint
    {
        return $this->toCheckpoint;
    }

    public function position(): int
    {
        return $this->position;
    }

    public function distanceInMeters(): int
    {
        return $this->toCheckpoint->getDistanceFromStart() - $this->fromCheckpoint->getDistanceFromStart();
    }

    public function ascent(): int
    {
        return $this->toCheckpoint->getAscentFromStart() - $this->fromCheckpoint->getAscentFromStart();
    }

    public function descent(): int
    {
        return $this->toCheckpoint->getDescentFromStart() - $this->fromCheckpoint->getDescentFromStart();
    }

    public function cutoff(): ?Cutoff
    {
        return $this->toCheckpoint->getCutoff();
    }
}

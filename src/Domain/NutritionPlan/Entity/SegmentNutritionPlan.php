<?php

declare(strict_types=1);

namespace App\Domain\NutritionPlan\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final class SegmentNutritionPlan
{
    /**
     * @var Collection<int, NutritionItem>
     */
    private Collection $nutritionItems;

    /** Doctrine owning association; assigned during aggregate construction and hydration. */
    // @phpstan-ignore-next-line property.onlyWritten
    private NutritionPlan $nutritionPlan;

    public function __construct(
        private readonly string $id,
        private readonly string $segmentId,
        private readonly int    $position,
        ?Carbs $targetCarbs = null,
    ) {
        $this->targetCarbsGrams = $targetCarbs?->grams;
        $this->nutritionItems = new ArrayCollection();
    }

    private ?int $targetCarbsGrams = null;

    public function getId(): string
    {
        return $this->id;
    }

    public function getSegmentId(): string
    {
        return $this->segmentId;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getTargetCarbs(): ?Carbs
    {
        return null === $this->targetCarbsGrams
            ? null
            : Carbs::fromGrams($this->targetCarbsGrams);
    }

    /** @internal Appelé uniquement par NutritionPlan::create(). */
    public function attachToPlan(NutritionPlan $nutritionPlan): void
    {
        $this->nutritionPlan = $nutritionPlan;
    }

    public function setTargetCarbs(?Carbs $targetCarbs): void
    {
        $this->targetCarbsGrams = $targetCarbs?->grams;
    }

    /**
     * @return NutritionItem[]
     */
    public function getNutritionItems(): array
    {
        return $this->nutritionItems->toArray();
    }

    public function addNutritionItem(NutritionItem $nutritionItem): void
    {
        $retained = null;
        $duplicates = [];
        $quantity = $nutritionItem->getQuantity();
        foreach ($this->nutritionItems as $item) {
            if ($item->getFoodCatalogId() !== $nutritionItem->getFoodCatalogId()) {
                continue;
            }
            if ($item->getQuantity() > NutritionItem::MAX_QUANTITY - $quantity) {
                throw new \DomainException(sprintf('Combined food quantity cannot exceed %d.', NutritionItem::MAX_QUANTITY));
            }
            $quantity += $item->getQuantity();
            if (null === $retained) {
                $retained = $item;
            } else {
                $duplicates[] = $item;
            }
        }
        foreach ($duplicates as $duplicate) {
            $this->nutritionItems->removeElement($duplicate);
        }
        if (null !== $retained) {
            $retained->changeQuantity($quantity);

            return;
        }
        $nutritionItem->attachToSegmentPlan($this);
        $this->nutritionItems->add($nutritionItem);
    }

    public function changeNutritionItemQuantity(string $itemId, int $quantity): void
    {
        $item = $this->nutritionItems->findFirst(
            static fn (int $key, NutritionItem $item): bool => $item->getId() === $itemId
        );
        if (null === $item) {
            throw new \DomainException(sprintf('Food item "%s" not found.', $itemId));
        }
        $item->changeQuantity($quantity);
    }

    public function removeNutritionItem(string $NutritionItemId): void
    {
        $NutritionItem = $this->nutritionItems->findFirst(
            static fn (int $key, NutritionItem $item): bool => $item->getId() === $NutritionItemId
        );

        if (null === $NutritionItem) {
            throw new \DomainException(sprintf('Food item "%s" not found.', $NutritionItemId));
        }

        $this->nutritionItems->removeElement($NutritionItem);
    }

    public function totalCarbs(): Carbs
    {
        return array_reduce(
            $this->nutritionItems->toArray(),
            static fn (Carbs $total, NutritionItem $item): Carbs => $total->add($item->totalCarbs()),
            Carbs::zero(),
        );
    }
}

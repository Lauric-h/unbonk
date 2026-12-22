<?php

namespace App\Domain\NutritionPlan\Entity;

final class NutritionItem
{
    public const int MAX_QUANTITY = 2_147_483_647;
    /** Doctrine owning association; assigned during aggregate mutation and hydration. */
    // @phpstan-ignore-next-line property.onlyWritten
    private SegmentNutritionPlan $segmentNutritionPlan;

    public function __construct(
        private readonly string $id,
        private readonly string $foodCatalogId,
        private readonly string $name,
        private readonly Carbs $carbsPerUnit,
        private int $quantity,
    ) {
        self::assertValidQuantity($this->quantity);
    }

    /** @internal Appelé uniquement par SegmentNutritionPlan::addFoodItem(). */
    public function attachToSegmentPlan(SegmentNutritionPlan $segmentNutritionPlan): void
    {
        $this->segmentNutritionPlan = $segmentNutritionPlan;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getFoodCatalogId(): string
    {
        return $this->foodCatalogId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCarbsPerUnit(): Carbs
    {
        return $this->carbsPerUnit;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function changeQuantity(int $quantity): void
    {
        self::assertValidQuantity($quantity);
        $this->quantity = $quantity;
    }

    private static function assertValidQuantity(int $quantity): void
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \DomainException(sprintf('Quantity must be between 1 and %d.', self::MAX_QUANTITY));
        }
    }

    public function totalCarbs(): Carbs
    {
        return $this->carbsPerUnit->multiply($this->quantity);
    }
}

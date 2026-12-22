<?php

namespace App\Application\Food\ReadModel;

use App\Application\Shared\Pagination;
use App\Domain\Food\Entity\Food;

final readonly class ListFoodReadModel implements \JsonSerializable
{
    /**
     * @param FoodReadModel[] $foods
     */
    public function __construct(public array $foods, public ?Pagination $pagination = null)
    {
    }

    /** @return array{foods: FoodReadModel[]} */
    public function jsonSerialize(): array
    {
        return ['foods' => $this->foods];
    }

    /**
     * @param Food[] $foods
     */
    public static function fromFoods(array $foods, ?Pagination $pagination = null): self
    {
        return new self(
            foods: array_map(
                static fn ($food) => FoodReadModel::fromFood($food),
                $foods
            ),
            pagination: $pagination,
        );
    }
}

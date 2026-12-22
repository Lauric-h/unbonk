<?php

namespace App\Domain\Food\Repository;

use App\Domain\Food\Entity\Food;
use App\Domain\Food\Entity\IngestionType;

interface FoodsCatalog
{
    public function add(Food $food): void;

    public function get(string $id): Food;

    public function remove(Food $food): void;

    /**
     * @return Food[]
     */
    public function getAll(?string $brandId, ?string $name, ?IngestionType $ingestionType, ?int $limit = null, int $offset = 0): array;

    public function count(?string $brandId, ?string $name, ?IngestionType $ingestionType): int;
}

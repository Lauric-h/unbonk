<?php

namespace App\Application\Food\UseCase\ListFood;

use App\Application\Food\ReadModel\ListFoodReadModel;
use App\Application\Shared\Pagination;
use App\Domain\Food\Repository\FoodsCatalog;
use App\Domain\Shared\Bus\QueryHandlerInterface;

final readonly class ListFoodQueryHandler implements QueryHandlerInterface
{
    public function __construct(private FoodsCatalog $foodsCatalog)
    {
    }

    public function __invoke(ListFoodQuery $query): ListFoodReadModel
    {
        $pagination = null === $query->page ? null : new Pagination(
            $this->foodsCatalog->count($query->brandId, $query->name, $query->ingestionType),
            $query->page,
        );
        $foods = $this->foodsCatalog->getAll(
            $query->brandId,
            $query->name,
            $query->ingestionType,
            $pagination ? Pagination::PAGE_SIZE : null,
            $pagination->offset ?? 0,
        );

        return ListFoodReadModel::fromFoods($foods, $pagination);
    }
}

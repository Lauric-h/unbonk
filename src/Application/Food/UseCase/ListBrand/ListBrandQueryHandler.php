<?php

namespace App\Application\Food\UseCase\ListBrand;

use App\Application\Food\ReadModel\ListBrandReadModel;
use App\Application\Shared\Pagination;
use App\Domain\Food\Repository\BrandsCatalog;
use App\Domain\Shared\Bus\QueryHandlerInterface;

final readonly class ListBrandQueryHandler implements QueryHandlerInterface
{
    public function __construct(private BrandsCatalog $brandsCatalog)
    {
    }

    public function __invoke(ListBrandQuery $query): ListBrandReadModel
    {
        $pagination = null === $query->page ? null : new Pagination($this->brandsCatalog->countAll(), $query->page);
        $brands = $this->brandsCatalog->getAll($pagination ? Pagination::PAGE_SIZE : null, $pagination->offset ?? 0);

        return ListBrandReadModel::fromBrands($brands, $pagination);
    }
}

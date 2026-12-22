<?php

namespace App\Application\Food\ReadModel;

use App\Application\Shared\Pagination;
use App\Domain\Food\Entity\Brand;

final class ListBrandReadModel implements \JsonSerializable
{
    /**
     * @param BrandReadModel[] $brands
     */
    public function __construct(public array $brands, public ?Pagination $pagination = null)
    {
    }

    /** @return array{brands: BrandReadModel[]} */
    public function jsonSerialize(): array
    {
        return ['brands' => $this->brands];
    }

    /**
     * @param Brand[] $brands
     */
    public static function fromBrands(array $brands, ?Pagination $pagination = null): self
    {
        return new self(
            brands: array_map(
                static fn ($brand) => BrandReadModel::fromBrand($brand),
                $brands
            ),
            pagination: $pagination,
        );
    }
}

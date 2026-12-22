<?php

namespace App\Application\Food\UseCase\ListBrand;

use App\Domain\Shared\Bus\QueryInterface;

final class ListBrandQuery implements QueryInterface
{
    public function __construct(public ?int $page = null)
    {
    }
}

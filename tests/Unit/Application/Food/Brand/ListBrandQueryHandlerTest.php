<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Food\Brand;

use App\Application\Food\ReadModel\BrandReadModel;
use App\Application\Food\ReadModel\ListBrandReadModel;
use App\Application\Food\UseCase\ListBrand\ListBrandQuery;
use App\Application\Food\UseCase\ListBrand\ListBrandQueryHandler;
use App\Domain\Food\Entity\Brand;
use App\Domain\Food\Repository\BrandsCatalog;
use PHPUnit\Framework\TestCase;

final class ListBrandQueryHandlerTest extends TestCase
{
    public function testPaginatedBrands(): void
    {
        $repository = $this->createMock(BrandsCatalog::class);
        $repository->expects($this->once())->method('countAll')->willReturn(101);
        $repository->expects($this->once())->method('getAll')->with(50, 50)->willReturn([]);

        $result = (new ListBrandQueryHandler($repository))(new ListBrandQuery(2));
        $this->assertInstanceOf(\App\Application\Shared\Pagination::class, $result->pagination);
        $this->assertSame(101, $result->pagination->total);
        $this->assertSame(2, $result->pagination->page);
        $this->assertSame(3, $result->pagination->totalPages);
        $this->assertSame(50, $result->pagination->offset);
    }

    public function testListBrand(): void
    {
        $repository = $this->createMock(BrandsCatalog::class);
        $handler = new ListBrandQueryHandler($repository);

        $brands = [];
        for ($i = 0; $i < 5; ++$i) {
            $brands[] = new Brand('id'.$i, 'name'.$i);
        }

        $repository->expects($this->once())
            ->method('getAll')
            ->with(null, 0)
            ->willReturn($brands);
        $repository->expects($this->never())->method('countAll');

        $expected = new ListBrandReadModel([]);
        for ($i = 0; $i < 5; ++$i) {
            $expected->brands[] = new BrandReadModel('id'.$i, 'name'.$i);
        }

        $actual = ($handler)(new ListBrandQuery());

        $this->assertCount(5, $actual->brands);
        $this->assertContainsOnlyInstancesOf(BrandReadModel::class, $actual->brands);

        foreach ($actual->brands as $key => $brand) {
            $this->assertSame($expected->brands[$key]->id, $brand->id);
            $this->assertSame($expected->brands[$key]->name, $brand->name);
        }
    }
}

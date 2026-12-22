<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared;

use App\Application\Shared\Pagination;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
    public function testBoundsAndInvalidPages(): void
    {
        foreach ([null, '', 'abc', '-1', '0', 0, -1, [], '1.5'] as $page) {
            $pagination = new Pagination(101, $page);
            self::assertSame(1, $pagination->page);
            self::assertSame(0, $pagination->offset);
            self::assertSame(3, $pagination->totalPages);
        }

        foreach ([[0, 100, 1, 1, 0], [50, 2, 1, 1, 0], [51, 2, 2, 2, 50], [101, '999999999999999999999999', 3, 3, 100]] as [$total, $page, $expectedPage, $pages, $offset]) {
            $pagination = new Pagination($total, $page);
            self::assertSame($expectedPage, $pagination->page);
            self::assertSame($pages, $pagination->totalPages);
            self::assertSame($offset, $pagination->offset);
            self::assertSame($total, $pagination->total);
        }
    }
}

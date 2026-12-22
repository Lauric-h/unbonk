<?php

declare(strict_types=1);

namespace App\Application\Shared;

final readonly class Pagination
{
    public const int PAGE_SIZE = 50;

    public int $page;
    public int $totalPages;
    public int $offset;

    public function __construct(public int $total, mixed $page = 1)
    {
        $this->totalPages = $total > 0 ? intdiv($total - 1, self::PAGE_SIZE) + 1 : 1;
        $this->page = min(self::normalizePage($page), $this->totalPages);
        $this->offset = ($this->page - 1) * self::PAGE_SIZE;
    }

    public static function normalizePage(mixed $page): int
    {
        if ((!is_string($page) && !is_int($page)) || !preg_match('/^[0-9]+$/D', (string) $page)) {
            return 1;
        }

        $value = ltrim((string) $page, '0');
        if ('' === $value) {
            return 1;
        }

        return strlen($value) > strlen((string) PHP_INT_MAX) || (strlen($value) === strlen((string) PHP_INT_MAX) && strcmp($value, (string) PHP_INT_MAX) > 0)
            ? PHP_INT_MAX
            : (int) $value;
    }
}

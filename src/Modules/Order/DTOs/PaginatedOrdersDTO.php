<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

final readonly class PaginatedOrdersDTO
{
    /**
     * @param  list<OrderDTO>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $currentPage,
        public int $lastPage,
    ) {}
}

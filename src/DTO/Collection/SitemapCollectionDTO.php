<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTO\Collection;

use LuckedMe\CmsClientBundle\DTO\Data\SitemapItemDTO;

final readonly class SitemapCollectionDTO
{
    public function __construct(
        /** @var SitemapItemDTO[] */
        public array $items = [],
    ) {
    }
}

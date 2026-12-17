<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTO\Data;

use DateTimeImmutable;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapChangeFrequency;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapPriority;

final readonly class SitemapItemDTO
{
    public function __construct(
        public string $id,
        public ?string $slug = null,
        public bool $isHomepage = false,
        public bool $indexed = true,
        public PageSitemapChangeFrequency $sitemapChangeFrequency = PageSitemapChangeFrequency::DEFAULT,
        public PageSitemapPriority $sitemapPriority = PageSitemapPriority::DEFAULT,
        public ?DateTimeImmutable $updatedAt = null,

        /** @var SitemapItemDTO[] filled only for the tree sitemap */
        public array $children = [],
    ) {
    }
}

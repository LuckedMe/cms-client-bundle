<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTOFactory\Data;

use DateTimeImmutable;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapChangeFrequency;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapPriority;
use LuckedMe\CmsClientBundle\DTO\Data\SitemapItemDTO;

use function array_map;

readonly class SitemapItemDTOFactory
{
    public function fromAPI(array $data): SitemapItemDTO
    {
        return new SitemapItemDTO(
            id: $data['id'] ?? '',
            slug: $data['slug'] ?? null,
            isHomepage: $data['is_homepage'] ?? false,
            indexed: $data['indexed'] ?? true,
            sitemapChangeFrequency: PageSitemapChangeFrequency::tryFrom((string) ($data['sitemap_change_frequency'] ?? '')) ?? PageSitemapChangeFrequency::DEFAULT,
            sitemapPriority: PageSitemapPriority::fromAPI($data['sitemap_priority'] ?? null),
            updatedAt: isset($data['updated_at']) ? new DateTimeImmutable($data['updated_at']) : null,
            children: array_map($this->fromAPI(...), $data['children'] ?? []),
        );
    }
}

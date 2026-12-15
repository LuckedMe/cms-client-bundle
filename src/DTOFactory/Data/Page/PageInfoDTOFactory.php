<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTOFactory\Data\Page;

use LuckedMe\CmsClientBundle\Contract\Dictionary\PageType;
use LuckedMe\CmsClientBundle\DTO\Data\Page\PageInfoDTO;

readonly class PageInfoDTOFactory
{
    public function fromAPICollection(array $collection): array
    {
        $result = [];

        foreach ($collection as $item) {
            $result[] = $this->fromAPI($item);
        }

        return $result;
    }

    public function fromAPI(array $data): PageInfoDTO
    {
        return new PageInfoDTO(
            id: $data['id'] ?? '',
            slug: $data['slug'] ?? '',
            type: PageType::Page,
            isHomepage: $data['is_homepage'] ?? false,
            title: $data['title'] ?? null,
            subTitle: $data['sub_title'] ?? null,
            description: $data['description'] ?? null,
            content: $data['content'] ?? null,
            subContent: $data['sub_content'] ?? null,
        );
    }
}

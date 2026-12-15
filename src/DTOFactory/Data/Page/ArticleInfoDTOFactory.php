<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTOFactory\Data\Page;

use LuckedMe\CmsClientBundle\Contract\Dictionary\PageType;
use LuckedMe\CmsClientBundle\DTO\Data\Page\ArticleInfoDTO;

readonly class ArticleInfoDTOFactory
{
    public function fromAPICollection(array $collection): array
    {
        $result = [];

        foreach ($collection as $item) {
            $result[] = $this->fromAPI($item);
        }

        return $result;
    }

    public function fromAPI(array $data): ArticleInfoDTO
    {
        return new ArticleInfoDTO(
            id: $data['id'] ?? '',
            slug: $data['slug'] ?? '',
            type: PageType::Article,
            title: $data['title'] ?? null,
            subTitle: $data['sub_title'] ?? null,
            imageAlt: $data['image_alt'] ?? null,
            image: $data['image'] ?? null,
            description: $data['description'] ?? null,
            content: $data['content'] ?? null,
            subContent: $data['sub_content'] ?? null,
        );
    }
}

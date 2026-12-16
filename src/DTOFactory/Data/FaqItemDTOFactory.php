<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTOFactory\Data;

use LuckedMe\CmsClientBundle\DTO\Data\FaqItemDTO;

readonly class FaqItemDTOFactory
{
    public function fromAPI(array $data): FaqItemDTO
    {
        return new FaqItemDTO(
            title: $data['title'] ?? null,
            content: $data['content'] ?? null,
        );
    }
}

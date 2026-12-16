<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTOFactory\Data;

use LuckedMe\CmsClientBundle\DTO\Data\FaqDTO;

use function array_map;

readonly class FaqDTOFactory
{
    public function __construct(
        private FaqItemDTOFactory $faqItemDTOFactory,
    ) {
    }

    public function fromAPI(array $data): FaqDTO
    {
        $items = ($data['items'] ?? [])
            ? array_map(fn (array $item) => $this->faqItemDTOFactory->fromAPI($item), $data['items'])
            : [];

        return new FaqDTO(
            title: $data['title'] ?? null,
            items: $items,
        );
    }
}

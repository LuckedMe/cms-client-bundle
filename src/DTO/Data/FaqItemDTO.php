<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTO\Data;

use LuckedMe\CmsClientBundle\DTOFactory\Data\FaqItemDTOFactory;

/**
 * @see FaqItemDTOFactory
 */
readonly class FaqItemDTO
{
    public function __construct(
        public ?string $title,
        public ?string $content,
    ) {
    }
}

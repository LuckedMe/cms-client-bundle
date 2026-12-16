<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTO\Data;

use LuckedMe\CmsClientBundle\DTOFactory\Data\FaqDTOFactory;

/**
 * @see FaqDTOFactory
 */
readonly class FaqDTO
{
    public function __construct(
        public ?string $title,
        public ?array $items,
    ) {
    }
}

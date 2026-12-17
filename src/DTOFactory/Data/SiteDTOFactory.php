<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\DTOFactory\Data;

use LuckedMe\CmsClientBundle\DTO\Data\SiteDTO;

readonly class SiteDTOFactory
{
    public function __construct(
        private NavigationDTOFactory $navigationDTOFactory,
    ) {
    }

    public function fromAPI(array $data): SiteDTO
    {
        $mainNavigation = $data['main_navigation'] ?? null
            ? $this->navigationDTOFactory->fromAPICollection($data['main_navigation'])
            : null;

        return new SiteDTO(
            domain: $data['domain'] ?? null,
            title: $data['title'] ?? null,
            description: $data['description'] ?? null,
            homepage: $data['homepage'] ?? null,
            mainNavigation: $mainNavigation,
            codeBlockHeader: $data['code_block_header'] ?? null,
            codeBlockContent: $data['code_block_content'] ?? null,
            codeBlockBottom: $data['code_block_bottom'] ?? null,
        );
    }
}

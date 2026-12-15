<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Locale;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class ConfiguredLocaleProvider implements LocaleProviderInterface
{
    public function __construct(
        #[Autowire(param: 'lucked_me_cms_client.locale')]
        private string $locale,
    ) {
    }

    public function getLocale(): string
    {
        return $this->locale;
    }
}

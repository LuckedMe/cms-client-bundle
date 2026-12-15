<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Locale;

/**
 * The language CMS content is asked for. An application with more than one language aliases this interface
 * to its own service; by default it is the configured `locale`.
 */
interface LocaleProviderInterface
{
    public function getLocale(): string;
}

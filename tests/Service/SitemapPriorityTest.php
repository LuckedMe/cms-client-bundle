<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Tests\Service;

use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapPriority;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageDetailsDTOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SitemapPriorityTest extends TestCase
{
    /** @return iterable<string, array{mixed, PageSitemapPriority}> */
    public static function priorities(): iterable
    {
        yield 'whole float' => [1.0, PageSitemapPriority::Priority10];
        yield 'integer' => [1, PageSitemapPriority::Priority10];
        yield 'float' => [0.8, PageSitemapPriority::Priority08];
        yield 'string' => ['0.3', PageSitemapPriority::Priority03];
        yield 'missing' => [null, PageSitemapPriority::DEFAULT];
        yield 'unknown' => [7, PageSitemapPriority::DEFAULT];
    }

    #[DataProvider('priorities')]
    public function testThePriorityOfAPageAndOfAnArticle(mixed $value, PageSitemapPriority $expected): void
    {
        $data = ['sitemap_priority' => $value];

        self::assertSame($expected, (new PageDetailsDTOFactory(new ArticleInfoDTOFactory()))->fromAPI($data)->sitemapPriority);
        self::assertSame($expected, (new ArticleDetailsDTOFactory())->fromAPI($data)->sitemapPriority);
    }
}

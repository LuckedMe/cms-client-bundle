<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Tests\Service;

use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapChangeFrequency;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageSitemapPriority;
use LuckedMe\CmsClientBundle\DTOFactory\Data\LinkDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\NavigationDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SiteDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SitemapItemDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Locale\ConfiguredLocaleProvider;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\SiteService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SitemapTest extends TestCase
{
    /** @var list<string> */
    private array $urls = [];

    public function testTheSitemapIsReadIntoItems(): void
    {
        $item = $this->service([
            'id'                       => 'a',
            'slug'                     => 'about',
            'is_homepage'              => true,
            'indexed'                  => false,
            'sitemap_change_frequency' => 'daily',
            'sitemap_priority'         => 0.8,
            'updated_at'               => '2026-12-01T10:00:00+00:00',
        ])->getSitemap()->items[0];

        self::assertSame(['a', 'about', true, false], [$item->id, $item->slug, $item->isHomepage, $item->indexed]);
        self::assertSame(PageSitemapChangeFrequency::Daily, $item->sitemapChangeFrequency);
        self::assertSame(PageSitemapPriority::Priority08, $item->sitemapPriority);
        self::assertSame('2026-12-01T10:00:00+00:00', $item->updatedAt?->format(DATE_ATOM));
        self::assertSame([], $item->children);
        self::assertSame(['https://cms.test/site/sitemap'], $this->urls);
    }

    public function testAWholePriorityIsNotLost(): void
    {
        $item = $this->service(['id' => 'a', 'sitemap_priority' => 1])->getSitemap()->items[0];

        self::assertSame(PageSitemapPriority::Priority10, $item->sitemapPriority);
    }

    public function testTheTreeIsAskedForAndCachedApart(): void
    {
        $service = $this->service(['id' => 'a', 'children' => [['id' => 'b']]]);

        $service->getSitemap();
        $tree = $service->getSitemap(isTree: true);
        $service->getSitemap(isTree: true);

        self::assertSame('b', $tree->items[0]->children[0]->id);
        self::assertSame(['https://cms.test/site/sitemap', 'https://cms.test/site/sitemap?is_tree=1'], $this->urls);
    }

    private function service(array $item): SiteService
    {
        $content = new MockHttpClient(function (string $method, string $url) use ($item): JsonMockResponse {
            $this->urls[] = $url;

            return new JsonMockResponse(['items' => [$item]]);
        }, 'https://cms.test/site/');
        $tokens  = new MockHttpClient(static fn () => new JsonMockResponse(['token' => 't', 'refresh_token' => 'r', 'refresh_token_expiration' => 1893456000]), 'https://cms.test/auth/');
        $links   = new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class));

        return new SiteService(
            new AuthService($tokens, 'user', 'secret', new TokenDTOFactory()),
            new SiteDTOFactory(new NavigationDTOFactory($links)),
            new SitemapItemDTOFactory(),
            true,
            new ArrayAdapter(),
            $content,
            new ConfiguredLocaleProvider('en_GB'),
        );
    }
}

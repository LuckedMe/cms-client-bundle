<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Tests\Service;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use LuckedMe\CmsClientBundle\DTOFactory\Data\BannerDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\FaqDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\FaqItemDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\LinkDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\NavigationDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SiteDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SitemapItemDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Locale\ConfiguredLocaleProvider;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\BannerService;
use LuckedMe\CmsClientBundle\Service\FaqService;
use LuckedMe\CmsClientBundle\Service\PageService;
use LuckedMe\CmsClientBundle\Service\SiteService;

/**
 * A CMS that does not answer must be asked again: only what it did answer may be kept in the cache.
 */
final class FailureCachingTest extends TestCase
{
    private const array TOKENS = [
        'token'                    => 'jwt',
        'refresh_token'            => 'refresh',
        'refresh_token_expiration' => 1893456000,
    ];

    /** @return iterable<string, array{string}> */
    public static function reads(): iterable
    {
        foreach (['site', 'sitemap', 'page', 'pages', 'banner', 'faq'] as $read) {
            yield $read => [$read];
        }
    }

    /** @return iterable<string, array{string}> */
    public static function singleItemReads(): iterable
    {
        foreach (['page', 'banner', 'faq'] as $read) {
            yield $read => [$read];
        }
    }

    #[DataProvider('reads')]
    public function testAServerErrorIsNotCached(string $read): void
    {
        $this->assertAskedAgainAfter($read, new JsonMockResponse(['message' => 'Down'], ['http_code' => 500]));
    }

    #[DataProvider('reads')]
    public function testATransportFailureIsNotCached(string $read): void
    {
        $this->assertAskedAgainAfter($read, new MockResponse(info: ['error' => 'Connection refused']));
    }

    #[DataProvider('reads')]
    public function testAFailedLoginIsNotCached(string $read): void
    {
        $cms = new MockHttpClient([new JsonMockResponse(self::page())], 'https://cms.test/');
        $ask = $this->reader($read, $cms, new MockHttpClient([
            new JsonMockResponse(['message' => 'Down'], ['http_code' => 404]),
            new JsonMockResponse(self::TOKENS),
        ], 'https://cms.test/'));

        self::assertNull($ask());
        self::assertNotNull($ask());
    }

    public function testAMissingSiteIsNotCached(): void
    {
        // the site is the root of the content API: its 404 is a wrong configuration, not an answer
        $this->assertAskedAgainAfter('site', new JsonMockResponse(['message' => 'Not Found'], ['http_code' => 404]));
    }

    #[DataProvider('singleItemReads')]
    public function testAnItemTheCmsDoesNotHaveIsCached(string $read): void
    {
        $cms = new MockHttpClient([
            new JsonMockResponse(['message' => 'Not Found'], ['http_code' => 404]),
        ], 'https://cms.test/');
        $ask = $this->reader($read, $cms);

        self::assertNull($ask());
        self::assertNull($ask());
        self::assertSame(1, $cms->getRequestsCount());
    }

    #[DataProvider('reads')]
    public function testAnAnswerIsCached(string $read): void
    {
        $cms = new MockHttpClient([new JsonMockResponse(self::page())], 'https://cms.test/');
        $ask = $this->reader($read, $cms);

        self::assertNotNull($ask());
        self::assertNotNull($ask());
        self::assertSame(1, $cms->getRequestsCount());
    }

    private function assertAskedAgainAfter(string $read, MockResponse $failure): void
    {
        $ask = $this->reader($read, new MockHttpClient([$failure, new JsonMockResponse(self::page())], 'https://cms.test/'));

        self::assertNull($ask());
        self::assertNotNull($ask());
    }

    /** An answer every read can be built from. */
    private static function page(): array
    {
        return ['type' => 'page', 'domain' => 'cms.test', 'title' => 'Title', 'items' => [['type' => 'page', 'title' => 'Item']]];
    }

    /** One call of the service; null when it has nothing to show. */
    private function reader(string $read, MockHttpClient $cms, ?MockHttpClient $login = null): Closure
    {
        $login ??= new MockHttpClient(static fn (): JsonMockResponse => new JsonMockResponse(self::TOKENS), 'https://cms.test/');
        $auth   = new AuthService($login, 'user', 'secret', new TokenDTOFactory());
        $cache  = new ArrayAdapter();
        $locale = new ConfiguredLocaleProvider('en_GB');
        $info   = new ArticleInfoDTOFactory();

        $pages = static fn (): PageService => new PageService($auth, new PageInfoDTOFactory(), new PageDetailsDTOFactory($info), $info, new ArticleDetailsDTOFactory(), true, $cache, $cms, $locale);

        return match ($read) {
            'site'   => fn () => (new SiteService($auth, new SiteDTOFactory(new NavigationDTOFactory(new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class)))), new SitemapItemDTOFactory(), true, $cache, $cms, $locale))->getSite(),
            'sitemap' => fn () => (new SiteService($auth, new SiteDTOFactory(new NavigationDTOFactory(new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class)))), new SitemapItemDTOFactory(), true, $cache, $cms, $locale))->getSitemap()->items ?: null,
            'page'   => fn () => $pages()->getPage('about'),
            'pages'  => fn () => $pages()->getPages()->items ?: null,
            'banner' => fn () => (new BannerService($auth, new BannerDTOFactory(new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class))), true, $cache, $cms, $locale))->getBanner(),
            'faq'    => fn () => (new FaqService($auth, new FaqDTOFactory(new FaqItemDTOFactory()), true, $cache, $cms, $locale))->getFaq('general'),
        };
    }
}

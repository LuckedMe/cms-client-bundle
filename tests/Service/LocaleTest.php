<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Tests\Service;

use LuckedMe\CmsClientBundle\DTOFactory\Data\BannerDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\LinkDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\NavigationDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SiteDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SitemapItemDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\BannerService;
use LuckedMe\CmsClientBundle\Service\ContactsService;
use LuckedMe\CmsClientBundle\Service\PageService;
use LuckedMe\CmsClientBundle\Service\SiteService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class LocaleTest extends TestCase
{
    /** @var list<string> the Accept-Language of every content request */
    private array $requested = [];

    private LocaleProviderInterface $locale;

    protected function setUp(): void
    {
        $this->locale = new class implements LocaleProviderInterface {
            public string $current = 'en_GB';

            public function getLocale(): string
            {
                return $this->current;
            }
        };
    }

    public function testTheSiteIsFetchedAndCachedPerLocale(): void
    {
        $links   = new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class));
        $service = new SiteService($this->auth(), new SiteDTOFactory(new NavigationDTOFactory($links)), new SitemapItemDTOFactory(), true, new ArrayAdapter(), $this->content(['domain' => 'cms.test', 'title' => '%s']), $this->locale);

        $this->assertPerLocale(static fn () => $service->getSite()?->title);
    }

    public function testAPageIsFetchedAndCachedPerLocale(): void
    {
        $service = $this->pageService(['type' => 'page', 'id' => '1', 'slug' => 'about', 'title' => '%s']);

        $this->assertPerLocale(static fn () => $service->getPage('about')?->title);
    }

    public function testPageListsAreCachedPerLocale(): void
    {
        $service = $this->pageService(['items' => [['type' => 'page', 'id' => '1', 'slug' => 'about', 'title' => '%s']]]);

        $this->assertPerLocale(static fn () => [...$service->getPages()->items][0]->title ?? null);
    }

    public function testTheBannerIsCachedPerLocale(): void
    {
        $links   = new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class));
        $service = new BannerService($this->auth(), new BannerDTOFactory($links), true, new ArrayAdapter(), $this->content(['domain' => 'cms.test', 'title' => '%s']), $this->locale);

        $this->assertPerLocale(static fn () => $service->getBanner()?->title);
    }

    public function testContactsAreSentInTheCurrentLocale(): void
    {
        $this->locale->current = 'uk_UA';

        (new ContactsService($this->auth(), $this->content([]), $this->locale))->postContacts(['name' => 'Ann']);

        self::assertSame(['uk_UA'], $this->requested);
    }

    private function assertPerLocale(callable $title): void
    {
        foreach (['en_GB', 'uk_UA', 'en_GB', 'uk_UA'] as $locale) {
            $this->locale->current = $locale;
            self::assertSame($locale, $title());
        }

        // the second round came from the cache
        self::assertSame(['en_GB', 'uk_UA'], $this->requested);
    }

    private function pageService(array $body): PageService
    {
        $articles = new ArticleInfoDTOFactory();

        return new PageService(
            $this->auth(),
            new PageInfoDTOFactory(),
            new PageDetailsDTOFactory($articles),
            $articles,
            new ArticleDetailsDTOFactory(),
            true,
            new ArrayAdapter(),
            $this->content($body),
            $this->locale,
        );
    }

    /**
     * Answers with the body, "%s" replaced by the requested language.
     */
    private function content(array $body): MockHttpClient
    {
        return new MockHttpClient(function (string $method, string $url, array $options) use ($body): JsonMockResponse {
            $locale = substr((string) ($options['normalized_headers']['accept-language'][0] ?? 'Accept-Language: none'), 17);

            $this->requested[] = $locale;
            array_walk_recursive($body, static fn (mixed &$value) => $value = $value === '%s' ? $locale : $value);

            return new JsonMockResponse($body);
        }, 'https://cms.test/');
    }

    private function auth(): AuthService
    {
        $tokens = new MockHttpClient(static fn () => new JsonMockResponse(['token' => 't', 'refresh_token' => 'r', 'refresh_token_expiration' => 1893456000]), 'https://cms.test/auth/');

        return new AuthService($tokens, 'user', 'secret', new TokenDTOFactory());
    }
}

<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Service;

use LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use LuckedMe\CmsClientBundle\DTO\Collection\SitemapCollectionDTO;
use LuckedMe\CmsClientBundle\DTO\Data\SiteDTO;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SiteDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SitemapItemDTOFactory;
use LuckedMe\CmsClientBundle\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\Service\Traits\ResolveErrorsDetailsTrait;

use function array_map;
use function sha1;

final readonly class SiteService
{
    use ResolveErrorsDetailsTrait;

    public function __construct(
        private AuthService $auth,
        private SiteDTOFactory $siteDTOFactory,
        private SitemapItemDTOFactory $sitemapItemDTOFactory,

        #[Autowire(param: 'lucked_me_cms_client.caching')]
        private bool $caching,

        #[Autowire(service: 'lucked_me_cms_client.cache')]
        private CacheInterface $cache,

        #[Autowire(service: 'lucked_me_cms_client.content.http_client')]
        private HttpClientInterface $httpClient,
        private LocaleProviderInterface $localeProvider,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getSite(?bool $throwException = false): ?SiteDTO
    {
        $locale = $this->localeProvider->getLocale();
        $key    = sha1('site-' . $locale);

        if (!$this->caching) {
            $this->cache->delete($key);
        }

        return $this->cache->get($key, function (ItemInterface $cacheItem, bool &$save) use ($locale, $throwException): ?SiteDTO {
            try {
                $token   = $this->auth->login($throwException) ?? throw new CommunicationException('Authentication failed');
                $request = $this->httpClient->request('GET', '', [
                    'auth_bearer' => $token->token,
                    'headers'     => ['Accept-Language' => $locale],
                ]);

                $response = $request->toArray();
            } catch (HttpExceptionInterface|TransportExceptionInterface|DecodingExceptionInterface|Throwable $e) {
                $response = $e instanceof HttpExceptionInterface ? $e->getResponse() : null;
                $code     = $e instanceof HttpExceptionInterface ? $response->getStatusCode() : 0;
                $errors   = $response ? $this->errorsDetailsAsString($response) : null;

                // a failure is not an answer of the CMS: it is asked again next time
                $save = false;

                if ($throwException) {
                    throw new CommunicationException($errors ?? $e->getMessage(), $code, $e);
                }

                return null;
            }

            return $this->siteDTOFactory->fromAPI($response);
        });
    }

    /**
     * @param bool $isTree nest the related articles of a page in its "children"
     *
     * @throws InvalidArgumentException
     */
    public function getSitemap(bool $isTree = false, ?bool $throwException = false): SitemapCollectionDTO
    {
        $locale = $this->localeProvider->getLocale();
        $key    = sha1('site-sitemap-' . $locale . ($isTree ? '-tree' : ''));

        if (!$this->caching) {
            $this->cache->delete($key);
        }

        return $this->cache->get($key, function (ItemInterface $cacheItem, bool &$save) use ($isTree, $locale, $throwException): SitemapCollectionDTO {
            try {
                $token   = $this->auth->login($throwException) ?? throw new CommunicationException('Authentication failed');
                $request = $this->httpClient->request('GET', 'sitemap', [
                    'auth_bearer' => $token->token,
                    'headers'     => ['Accept-Language' => $locale],
                    'query'       => $isTree ? ['is_tree' => 1] : [],
                ]);

                $response = $request->toArray();
            } catch (HttpExceptionInterface|TransportExceptionInterface|DecodingExceptionInterface|Throwable $e) {
                $response = $e instanceof HttpExceptionInterface ? $e->getResponse() : null;
                $code     = $e instanceof HttpExceptionInterface ? $response->getStatusCode() : 0;
                $errors   = $response ? $this->errorsDetailsAsString($response) : null;

                // a failure is not an answer of the CMS: it is asked again next time
                $save = false;

                if ($throwException) {
                    throw new CommunicationException($errors ?? $e->getMessage(), $code, $e);
                }

                return new SitemapCollectionDTO();
            }

            return new SitemapCollectionDTO(array_map($this->sitemapItemDTOFactory->fromAPI(...), $response['items'] ?? []));
        });
    }
}

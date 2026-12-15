<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Service;

use LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageType;
use LuckedMe\CmsClientBundle\DTO\Collection\PageInfoCollectionDTO;
use LuckedMe\CmsClientBundle\DTO\Data\Page\ArticleDetailsDTO;
use LuckedMe\CmsClientBundle\DTO\Data\Page\PageDetailsDTO;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageInfoDTOFactory;
use LuckedMe\CmsClientBundle\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\Service\Traits\ResolveErrorsDetailsTrait;

final readonly class PageService
{
    use ResolveErrorsDetailsTrait;

    public function __construct(
        private AuthService $auth,
        private PageInfoDTOFactory $pageInfoDTOFactory,
        private PageDetailsDTOFactory $pageDetailsDTOFactory,
        private ArticleInfoDTOFactory $articleInfoDTOFactory,
        private ArticleDetailsDTOFactory $articleDetailsDTOFactory,

        #[Autowire(param: 'lucked_me_cms_client.caching')]
        private bool $caching,

        #[Autowire(service: 'lucked_me_cms_client.cache')]
        private CacheInterface $cache,

        #[Autowire(service: 'lucked_me_cms_client.content.http_client')]
        private HttpClientInterface $httpClient,
        private LocaleProviderInterface $localeProvider,
    ) {
    }

    public function getArticles(array $query = [], ?bool $throwException = false): PageInfoCollectionDTO
    {
        $query['type'] = PageType::Article->value;

        return $this->getPages($query, $throwException);
    }

    public function getPages(array $query = [], ?bool $throwException = false): PageInfoCollectionDTO
    {
        $locale = $this->localeProvider->getLocale();
        $key    = sha1('site-pages-' . $locale . ($query ? '-' . json_encode($query) : ''));

        if (!$this->caching) {
            $this->cache->delete($key);
        }

        return $this->cache->get($key, function () use ($query, $locale, $throwException): PageInfoCollectionDTO {
            try {
                $token   = $this->auth->login($throwException) ?? throw new CommunicationException('Authentication failed');
                $request = $this->httpClient->request('GET', 'pages', [
                    'auth_bearer' => $token->token,
                    'headers'     => ['Accept-Language' => $locale],
                    'query'       => $query,
                ]);

                $response = $request->toArray();
            } catch (HttpExceptionInterface|TransportExceptionInterface|DecodingExceptionInterface|Throwable $e) {
                $response = $e instanceof HttpExceptionInterface ? $e->getResponse() : null;
                $code     = $e instanceof HttpExceptionInterface ? $response->getStatusCode() : 0;
                $errors   = $response ? $this->errorsDetailsAsString($response) : null;

                if ($throwException) {
                    throw new CommunicationException($errors ?? $e->getMessage(), $code, $e);
                }

                return PageInfoCollectionDTO::fromArray([]);
            }

            $items = [];

            foreach ($response['items'] ?? [] as $item) {
                $items[] = match ($item['type']) {
                    PageType::Article->value => $this->articleInfoDTOFactory->fromAPI($item),
                    default                  => $this->pageInfoDTOFactory->fromAPI($item),
                };
            }

            return PageInfoCollectionDTO::fromArray(
                items: $items,
                paginator: $response['meta']['paginator'] ?? [],
                filters: $response['meta']['filters'] ?? [],
            );
        });
    }

    public function getPage(string $slug, ?bool $throwException = false): PageDetailsDTO|ArticleDetailsDTO|null
    {
        $locale = $this->localeProvider->getLocale();
        $key    = sha1('site-page-slug-' . $locale . '-' . $slug);

        if (!$this->caching) {
            $this->cache->delete($key);
        }

        return $this->cache->get($key, function () use ($slug, $locale, $throwException): PageDetailsDTO|ArticleDetailsDTO|null {
            try {
                $token   = $this->auth->login($throwException) ?? throw new CommunicationException('Authentication failed');
                $request = $this->httpClient->request('GET', "pages/{$slug}", [
                    'auth_bearer' => $token->token,
                    'headers'     => ['Accept-Language' => $locale],
                ]);

                $response = $request->toArray();
            } catch (HttpExceptionInterface|TransportExceptionInterface|DecodingExceptionInterface|Throwable $e) {
                $response = $e instanceof HttpExceptionInterface ? $e->getResponse() : null;
                $code     = $e instanceof HttpExceptionInterface ? $response->getStatusCode() : 0;
                $errors   = $response ? $this->errorsDetailsAsString($response) : null;

                if ($throwException) {
                    throw new CommunicationException($errors ?? $e->getMessage(), $code, $e);
                }

                return null;
            }

            return match ($response['type'] ?? null) {
                PageType::Page->value    => $this->pageDetailsDTOFactory->fromAPI($response),
                PageType::Article->value => $this->articleDetailsDTOFactory->fromAPI($response),
                default                  => null,
            };
        });
    }
}

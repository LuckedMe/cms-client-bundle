<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Service;

use LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use LuckedMe\CmsClientBundle\DTO\Data\BannerDTO;
use LuckedMe\CmsClientBundle\DTOFactory\Data\BannerDTOFactory;
use LuckedMe\CmsClientBundle\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\Service\Traits\ResolveErrorsDetailsTrait;

final readonly class BannerService
{
    use ResolveErrorsDetailsTrait;

    public function __construct(
        private AuthService $auth,
        private BannerDTOFactory $bannerDTOFactory,

        #[Autowire(param: 'lucked_me_cms_client.caching')]
        private bool $caching,

        #[Autowire(service: 'lucked_me_cms_client.banner.cache')]
        private CacheInterface $cache,

        #[Autowire(service: 'lucked_me_cms_client.content.http_client')]
        private HttpClientInterface $httpClient,
        private LocaleProviderInterface $localeProvider,
    ) {
    }

    public function getBanner(?bool $throwException = false): ?BannerDTO
    {
        $locale = $this->localeProvider->getLocale();
        $key    = sha1('site-banners-random-' . $locale);

        if (!$this->caching) {
            $this->cache->delete($key);
        }

        return $this->cache->get($key, function (ItemInterface $cacheItem, bool &$save) use ($locale, $throwException): ?BannerDTO {
            try {
                $token   = $this->auth->login($throwException) ?? throw new CommunicationException('Authentication failed');
                $request = $this->httpClient->request('GET', 'banners/random', [
                    'auth_bearer' => $token->token,
                    'headers'     => ['Accept-Language' => $locale],
                ]);

                $response = $request->toArray();
            } catch (HttpExceptionInterface|TransportExceptionInterface|DecodingExceptionInterface|Throwable $e) {
                $response = $e instanceof HttpExceptionInterface ? $e->getResponse() : null;
                $code     = $e instanceof HttpExceptionInterface ? $response->getStatusCode() : 0;
                $errors   = $response ? $this->errorsDetailsAsString($response) : null;

                // only an answer of the CMS is kept: that it has no such item is one, a failure to ask is not
                $save = $e instanceof HttpExceptionInterface && $code === 404;

                if ($throwException) {
                    throw new CommunicationException($errors ?? $e->getMessage(), $code, $e);
                }

                return null;
            }

            return $this->bannerDTOFactory->fromAPI($response);
        });
    }
}

<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Service;

use LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use LuckedMe\CmsClientBundle\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\Service\Traits\ResolveErrorsDetailsTrait;

final readonly class ContactsService
{
    use ResolveErrorsDetailsTrait;

    public function __construct(
        private AuthService $auth,

        #[Autowire(service: 'lucked_me_cms_client.content.http_client')]
        private HttpClientInterface $httpClient,
        private LocaleProviderInterface $localeProvider,
    ) {
    }

    public function postContacts(
        array $fields   = [],
        array $required = [],
        array $context  = [],
        ?bool $throwException = false
    ): void {
        try {
            $token   = $this->auth->login($throwException) ?? throw new CommunicationException('Authentication failed');
            $request = $this->httpClient->request('POST', 'contacts', [
                'auth_bearer' => $token->token,
                'headers'     => ['Accept-Language' => $this->localeProvider->getLocale()],
                'json' => [
                    'fields'   => $fields,
                    'required' => $required,
                    'context'  => $context,
                ],
            ]);

            $response = $request->getContent();
        } catch (HttpExceptionInterface|TransportExceptionInterface|DecodingExceptionInterface|Throwable $e) {
            $response = $e instanceof HttpExceptionInterface ? $e->getResponse() : null;
            $code     = $e instanceof HttpExceptionInterface ? $response->getStatusCode() : 0;
            $errors   = $response ? $this->errorsDetailsAsString($response) : null;

            if ($throwException) {
                throw new CommunicationException($errors ?? $e->getMessage(), $code, $e);
            }
        }
    }
}

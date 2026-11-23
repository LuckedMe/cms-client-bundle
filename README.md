# CMS Client Bundle

Symfony bundle (`lucked-me/cms-client-bundle`) that lets a Symfony site render content from the CMS admin API: it authenticates against the API, fetches the site, pages, articles and banners, caches them, and ships ready-made Twig templates and a cache-clear endpoint.

![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.4-777BB4?style=flat-square&logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-8.1-000000?style=flat-square&logo=symfony&logoColor=white)
![Twig](https://img.shields.io/badge/Twig-templates-BACF29?style=flat-square&logo=twig&logoColor=black)
![PHPUnit](https://img.shields.io/badge/PHPUnit-tests-366488?style=flat-square&logo=php&logoColor=white)
![Composer](https://img.shields.io/badge/Composer-bundle-885630?style=flat-square&logo=composer&logoColor=white)

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Quick start](#quick-start)
- [Configuration](#configuration)
- [Usage](#usage)
- [Testing](#testing)
- [Architecture](#architecture)
- [Cache clearing endpoint](#cache-clearing-endpoint)
- [License](#license)

## Features

- JWT login against the CMS auth API (`POST login`) with the site id/token headers.
- Services for the site (`SiteService`), pages and articles (`PageService`) and random banners (`BannerService`).
- Typed DTOs and DTO factories for every API payload.
- Two PSR-6 cache pools (content and banners) with configurable lifetimes; caching can be switched off.
- `CmsService::handleRequest()` resolves a slug to a page, handles redirects and renders the Twig template.
- Default Twig templates (`@LuckedMeCmsClient/...`) for pages and articles.
- Protected HTTP endpoint that clears the application and bundle caches.

## Tech stack

| Layer | Technology | Version | Purpose |
|-------|------------|---------|---------|
| Language | PHP | `>=8.4` | Runtime |
| Framework | `symfony/framework-bundle` | `^8.1` | Bundle host, DI, routing, cache |
| HTTP | `symfony/http-client` | `^8.1` | Calls to the CMS API |
| Templates | `symfony/twig-bundle` | `^8.1` | Default page/article templates |
| Process | `symfony/process` | `^8.1` | Runs console commands in the cache-clear endpoint |
| Strings | `symfony/string` | `8.1.*` | Output cleanup |
| Config | `symfony/yaml` | `^8.1` | YAML config and translations |

## Quick start

Prerequisites: PHP 8.4+, Composer, a Symfony 8.1 application, access to the CMS auth and content APIs.

1. The package is not on Packagist; add the repository to the host application's `composer.json`:

   ```json
   "repositories": [
       { "type": "vcs", "url": "https://github.com/LuckedMe/cms-client-bundle" }
   ]
   ```

2. Install it from the host application directory:

   ```bash
   composer require lucked-me/cms-client-bundle:dev-main
   ```

3. Register the bundle in `config/bundles.php` if Flex did not do it:

   ```php
   LuckedMe\CmsClientBundle\LuckedMeCmsClientBundle::class => ['all' => true],
   ```

4. Import the bundle routes in `config/routes.yaml`:

   ```yaml
   lucked_me_cms_client:
       resource: '@LuckedMeCmsClient/config/routes.yaml'
   ```

5. Create `config/packages/lucked_me_cms_client.yaml` (see [Configuration](#configuration)) and set the environment variables.

## Configuration

The bundle alias is `lucked_me_cms_client`.

| Option | Default | Meaning |
|--------|---------|---------|
| `api_auth_url` | required | Base URL of the CMS auth API |
| `api_content_url` | required | Base URL of the CMS content API |
| `locale` | `en_GB` | Sent as `Accept-Language` |
| `site_id` | required | Sent as `X-Site-Id` |
| `site_token` | required, **secret** | Sent as `X-Site-Token`; also the `X-API-KEY` for the cache-clear endpoint |
| `client_username` | required, **secret** | API login |
| `client_password` | required, **secret** | API password |
| `caching` | `true` | Enable the cache pools |
| `cache_default_lifetime` | `86400` | Lifetime in seconds of the content pool |
| `cache_banner_lifetime` | `3600` | Lifetime in seconds of the banner pool |
| `cache_clear_pools` | `[]` | Extra cache pools cleared by the cache-clear endpoint |

Example wiring through environment variables (values come from `.env.local` or the server environment; never commit secrets):

```yaml
lucked_me_cms_client:
    api_auth_url: '%env(resolve:LUCKED_ME_CMS_CLIENT_API_AUTH_URL)%'
    api_content_url: '%env(resolve:LUCKED_ME_CMS_CLIENT_API_CONTENT_URL)%'
    locale: '%env(resolve:LUCKED_ME_CMS_CLIENT_LOCALE)%'
    site_id: '%env(resolve:LUCKED_ME_CMS_CLIENT_SITE_ID)%'
    site_token: '%env(resolve:LUCKED_ME_CMS_CLIENT_SITE_TOKEN)%'
    client_username: '%env(LUCKED_ME_CMS_CLIENT_CLIENT_USERNAME)%'
    client_password: '%env(LUCKED_ME_CMS_CLIENT_CLIENT_PASSWORD)%'
    caching: '%env(bool:LUCKED_ME_CMS_CLIENT_CACHING)%'
    cache_default_lifetime: '%env(int:LUCKED_ME_CMS_CLIENT_CACHE_DEFAULT_LIFETIME)%'
    cache_banner_lifetime: '%env(int:LUCKED_ME_CMS_CLIENT_CACHE_BANNER_LIFETIME)%'
    cache_clear_pools: []
```

The bundle prepends two scoped HTTP clients (`lucked_me_cms_client.auth.http_client`, `lucked_me_cms_client.content.http_client`) and two cache pools (`lucked_me_cms_client.cache`, `lucked_me_cms_client.banner.cache`) to the `framework` configuration. Both HTTP clients are created with `verify_peer: false`.

## Usage

The bundle does not define the public site route itself. The host application owns it and delegates to `CmsService`:

```php
#[Route(path: '', name: 'web.homepage', methods: ['GET'])]
#[Route(path: '/{slug}', name: 'web.cms', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['GET', 'POST'])]
public function __invoke(?string $slug, Request $request, CmsService $cmsService): Response
{
    return $cmsService->handleRequest($slug, $request);
}
```

`handleRequest()`:

- redirects `?page=1` to the URL without `page`;
- returns 404 when the site or the page is missing;
- redirects the homepage slug to the route `web.homepage` (301) and pages with a `redirect` target (301);
- renders `@LuckedMeCmsClient/web/default/article.html.twig` for articles and `.../page.html.twig` for everything else.

The route name `web.homepage` is required: the bundle generates it for redirects. Templates can be overridden in the host application under `templates/bundles/LuckedMeCmsClientBundle/`.

## Testing

The repository contains one PHPUnit test, `tests/Service/AuthServiceTest.php`. The bundle does not declare PHPUnit as a dev dependency and has no `phpunit.xml`, so tests are run with the PHPUnit of an environment that has it installed:

```bash
composer require --dev phpunit/phpunit
vendor/bin/phpunit tests
```

Not verified in this repository: no `vendor/` directory is present here, so the commands above were not executed.

## Architecture

```text
config/         definition.php (options), services.yaml, routes.yaml
src/
  Contract/     enums: page, navigation, link types, sitemap values
  Controller/   CacheClearController
  DTO/          data and collection DTOs (incl. pagination meta)
  DTOFactory/   builds DTOs from API arrays
  Exception/    AppException, CommunicationException
  Service/      AuthService, SiteService, PageService, BannerService, CmsService
  translations/ messages.en_GB.yaml
templates/      base + web/default (page, article, unavailable), layouts, navigation macro
tests/          PHPUnit tests
```

Flow: `CmsService` -> `SiteService` / `PageService` -> `AuthService` (token) + content HTTP client -> cache pool -> DTO factory -> DTO -> Twig. API failures are wrapped in `CommunicationException`.

## Cache clearing endpoint

`/lucked-me-cms-client/cache-clear` (route `lucked_me_cms_client.cache.clear`) requires the header `X-API-KEY` equal to `site_token`; otherwise it responds `403`. It runs `cache:clear` and `cache:pool:clear` (for the two bundle pools plus `cache_clear_pools`, only pools that exist) as separate processes and returns a JSON list of `{code, command, output, errors}`. Status is `200`, or `207` when any command failed. The host application must provide `bin/console`.

```bash
curl -H "X-API-KEY: $LUCKED_ME_CMS_CLIENT_SITE_TOKEN" https://example.com/lucked-me-cms-client/cache-clear
```

## License

Proprietary (`composer.json`).

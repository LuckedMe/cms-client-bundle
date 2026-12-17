# CMS Client Bundle

Symfony bundle (`lucked-me/cms-client-bundle`) that lets a Symfony site render content from the CMS admin API: it authenticates against the API, fetches the site, sitemap, pages, articles, banners and FAQs, caches them, submits contact forms, and ships ready-made Twig templates and a cache-clear endpoint.

**Backend**
[![PHP >= 8.4](https://img.shields.io/badge/PHP-%E2%89%A5%208.4-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Symfony ^8.2](https://img.shields.io/badge/Symfony-%5E8.2-000000?style=flat-square&logo=symfony&logoColor=white)](https://symfony.com/)
[![Twig templates](https://img.shields.io/badge/Twig-templates-BACF29?style=flat-square&logo=twig&logoColor=black)](https://twig.symfony.com/)

**Tooling**
[![Composer bundle](https://img.shields.io/badge/Composer-bundle-885630?style=flat-square&logo=composer&logoColor=white)](https://getcomposer.org/)
[![PHPUnit tests](https://img.shields.io/badge/PHPUnit-tests-366488?style=flat-square&logo=php&logoColor=white)](https://phpunit.de/)

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Quick start](#quick-start)
- [Configuration](#configuration)
- [Usage](#usage)
- [Testing](#testing)
- [Architecture](#architecture)
- [Deployment](#deployment)
- [Troubleshooting](#troubleshooting)
- [License](#license)

## Features

- JWT login against the CMS auth API (`POST login`) with the site id/token headers.
- Services for the site (`SiteService`), pages and articles (`PageService`), random banners (`BannerService`) and FAQs (`FaqService`).
- Sitemap of the site as a flat list or a tree, with change frequency, priority and last update per page (`SiteService::getSitemap()`).
- Contact form submission to the CMS (`ContactsService`).
- Typed DTOs and DTO factories for the content and token payloads.
- Two cache pools (content, and banners with FAQs) with configurable lifetimes; caching can be switched off.
- Failed requests are not cached, so content comes back as soon as the CMS does. A missing page, banner or FAQ (404) is an answer and is cached.
- `CmsService::handleRequest()` resolves a slug to a page, handles redirects and renders the Twig template.
- Default Twig templates (`@LuckedMeCmsClient/...`) for pages and articles.
- Protected HTTP endpoint that clears the application and bundle caches.

## Tech stack

| Layer | Technology | Version | Purpose |
|-------|------------|---------|---------|
| Language | PHP | `>=8.4` | Runtime |
| Framework | `symfony/framework-bundle` | `^8.2` | Bundle host, DI, routing, cache |
| HTTP | `symfony/http-client` | `^8.2` | Calls to the CMS API |
| Templates | `symfony/twig-bundle` | `^8.2` | Default page/article templates |
| Process | `symfony/process` | `^8.2` | Runs console commands in the cache-clear endpoint |
| Strings | `symfony/string` | `^8.2` | Output cleanup |
| Config | `symfony/yaml` | `^8.2` | YAML config and translations |

## Quick start

Prerequisites: PHP 8.4+, Composer, a Symfony 8.2 application, access to the CMS auth and content APIs.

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

| Option | Environment variable (as in the example) | Default | Meaning |
|--------|------------------------------------------|---------|---------|
| `api_auth_url` | `LUCKED_ME_CMS_CLIENT_API_AUTH_URL` | required | Base URL of the CMS auth API |
| `api_content_url` | `LUCKED_ME_CMS_CLIENT_API_CONTENT_URL` | required | Base URL of the CMS content API |
| `locale` | `LUCKED_ME_CMS_CLIENT_LOCALE` | `en_GB` | Sent as `Accept-Language` |
| `site_id` | `LUCKED_ME_CMS_CLIENT_SITE_ID` | required | Sent as `X-Site-Id` |
| `site_token` | `LUCKED_ME_CMS_CLIENT_SITE_TOKEN` | required, **secret** | Sent as `X-Site-Token`; also the `X-API-KEY` for the cache-clear endpoint |
| `client_username` | `LUCKED_ME_CMS_CLIENT_CLIENT_USERNAME` | required, **secret** | API login |
| `client_password` | `LUCKED_ME_CMS_CLIENT_CLIENT_PASSWORD` | required, **secret** | API password |
| `caching` | `LUCKED_ME_CMS_CLIENT_CACHING` | `true` | Enable the cache pools |
| `cache_default_lifetime` | `LUCKED_ME_CMS_CLIENT_CACHE_DEFAULT_LIFETIME` | `86400` | Lifetime in seconds of the content pool |
| `cache_banner_lifetime` | `LUCKED_ME_CMS_CLIENT_CACHE_BANNER_LIFETIME` | `3600` | Lifetime in seconds of the banner pool (banners and FAQs) |
| `cache_clear_pools` | none | `[]` | Extra cache pools cleared by the cache-clear endpoint |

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

The bundle does not define the public site route itself. The host application owns it and delegates to `CmsService`. `handleRequest()` needs a slug, so the homepage route passes the homepage slug of the site:

```php
#[Route(path: '', name: 'web.homepage', methods: ['GET'])]
#[Route(path: '/{slug}', name: 'web.cms', requirements: ['slug' => Requirement::ASCII_SLUG], methods: ['GET', 'POST'])]
public function __invoke(Request $request, CmsService $cmsService, SiteService $siteService, ?string $slug = null): Response
{
    if ($slug !== null) {
        return $cmsService->handleRequest($slug, $request);
    }

    $homepage = $siteService->getSite()?->homepage ?? throw new NotFoundHttpException('Homepage Not Found');

    return $cmsService->handleRequest($homepage, $request, ignoreHomepageRedirect: true);
}
```

`handleRequest()`:

- redirects `?page=1` to the URL without `page`;
- returns 404 when the site or the page is missing;
- redirects the homepage slug to the route `web.homepage` (301), unless `ignoreHomepageRedirect` is `true`;
- redirects a page with a `redirect` target (301), except the page flagged as homepage;
- renders `@LuckedMeCmsClient/web/default/article.html.twig` for articles and `.../page.html.twig` for everything else.

The route name `web.homepage` is required: the bundle generates it for redirects. Templates can be overridden in the host application under `templates/bundles/LuckedMeCmsClientBundle/`.

### Services

All services can be autowired. Each method takes an optional `throwException` argument (default `false`).

| Call | API request | Returns | On failure (default) |
|------|-------------|---------|----------------------|
| `SiteService::getSite()` | `GET` content base URL | `?SiteDTO` | `null` |
| `SiteService::getSitemap($isTree)` | `GET sitemap`, with `is_tree=1` for the tree | `SitemapCollectionDTO` | empty collection |
| `PageService::getPages($query)` | `GET pages` | `PageInfoCollectionDTO` | empty collection |
| `PageService::getArticles($query)` | `GET pages` with `type=article` | `PageInfoCollectionDTO` | empty collection |
| `PageService::getPage($slug)` | `GET pages/{slug}` | `PageDetailsDTO`, `ArticleDetailsDTO` or `null` | `null` |
| `BannerService::getBanner()` | `GET banners/random` | `?BannerDTO` | `null` |
| `FaqService::getFaq($faqId)` | `GET faqs/{faqId}` | `?FaqDTO` | `null` |
| `ContactsService::postContacts($fields, $required, $context)` | `POST contacts` | nothing | error is silently ignored |

With `throwException: true`, failures raise `CommunicationException`.

### Sitemap

`getSitemap()` returns a `SitemapCollectionDTO` whose `items` are `SitemapItemDTO` objects:

| Property | Type |
|----------|------|
| `id` | `string` |
| `slug` | `?string` |
| `isHomepage`, `indexed` | `bool` |
| `sitemapChangeFrequency` | `PageSitemapChangeFrequency` (default `weekly`) |
| `sitemapPriority` | `PageSitemapPriority` (default `0.5`) |
| `updatedAt` | `?DateTimeImmutable` |
| `children` | `SitemapItemDTO[]`, filled only for the tree |

```php
$flat = $siteService->getSitemap();
$tree = $siteService->getSitemap(isTree: true); // related articles are the children of their page
```

The bundle does not render `sitemap.xml`; the host application builds it from these items.

### Site code blocks

`SiteDTO` has `codeBlockHeader`, `codeBlockContent` and `codeBlockBottom`. The default templates render only the page's `codeBlock`, so output the site blocks in your own templates.

### Contact forms

`postContacts()` sends the three arrays as the JSON keys `fields`, `required` and `context`; their contents are interpreted by the CMS API. Pass `throwException: true`, otherwise the caller cannot tell whether the submission succeeded:

```php
try {
    $contactsService->postContacts(
        fields: ['email' => $email, 'message' => $message],
        required: ['email'],
        throwException: true,
    );
} catch (CommunicationException $e) {
    // show an error to the visitor
}
```

### Languages

Content is asked for in the `locale` option (`Accept-Language`) and cached per language. An application with
several languages aliases `LocaleProviderInterface` to its own service:

```yaml
services:
    LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface: '@App\Your\LocaleProvider'
```

### Cache clearing endpoint

`/lucked-me-cms-client/cache-clear` (route `lucked_me_cms_client.cache.clear`) requires the header `X-API-KEY` equal to `site_token`; otherwise it responds `403`. It runs `cache:clear` and `cache:pool:clear` (for the two bundle pools plus `cache_clear_pools`, only pools that exist) as separate processes and returns a JSON list of `{code, command, output, errors}`. Status is `200`, or `207` when any command failed. The host application must provide `bin/console`.

```bash
curl -H "X-API-KEY: $LUCKED_ME_CMS_CLIENT_SITE_TOKEN" https://example.com/lucked-me-cms-client/cache-clear
```

## Testing

The tests are in `tests/Service/`. The bundle does not declare PHPUnit as a dev dependency and has no `phpunit.xml`, so install it first. From the repository root:

```bash
composer require --dev phpunit/phpunit
vendor/bin/phpunit tests
```

A single test:

```bash
vendor/bin/phpunit --filter testLoginReturnsNullOnFailureByDefault tests
```

Without a local PHP installation, the same run works in Docker on a throwaway copy of the repository:

```bash
tmp=$(mktemp -d)
cp -r composer.json config src templates tests "$tmp"
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp -v "$tmp":/app -w /app composer:latest \
    sh -c 'composer require --dev phpunit/phpunit && vendor/bin/phpunit tests'
```

In the repository itself, `composer require` edits `composer.json` and creates `vendor/` and `composer.lock`; do not commit those changes by accident.

## Architecture

```text
config/         definition.php (options), services.yaml, routes.yaml
src/
  Contract/     enums: page, navigation, link types, sitemap values
  Controller/   CacheClearController
  DTO/          data and collection DTOs (incl. pagination meta)
  DTOFactory/   builds DTOs from API arrays
  Exception/    AppException, CommunicationException
  Service/      AuthService, SiteService, PageService, BannerService,
                FaqService, ContactsService, CmsService
  Locale/       LocaleProviderInterface, ConfiguredLocaleProvider
  translations/ messages.en_GB.yaml
templates/      base + web/default (page, article, unavailable), layouts, navigation macro
tests/          PHPUnit tests
```

Flow: `CmsService` -> `SiteService` / `PageService` (`BannerService` and `FaqService` work the same way) -> `AuthService` (token) + content HTTP client -> cache pool -> DTO factory -> DTO -> Twig. `ContactsService` posts directly to the API without caching. API failures are wrapped in `CommunicationException` when `throwException` is set.

## Deployment

The bundle is deployed as part of the host application; it has no containers or migrations of its own.

- Set the configuration variables in the production environment and keep the secrets out of version control.
- TLS certificate verification is disabled (`verify_peer: false`) for both HTTP clients, so use the API only over a network you trust.
- After publishing content in the CMS, call the [cache clearing endpoint](#cache-clearing-endpoint) to show it before the cache expires.

## Troubleshooting

| Problem | Cause | Fix |
|---------|-------|-----|
| Every page returns 404 `Site Not Found` | The site request fails (API unreachable, wrong URL or credentials); failures are not cached | Call `$siteService->getSite(true)` to see the reason |
| A page, banner or FAQ stays missing after it was published | The CMS answered 404, and that answer is cached | Call the [cache clearing endpoint](#cache-clearing-endpoint) |
| The reason for an API failure is not visible | Services swallow errors by default | Call the service with `throwException: true`, for example `$siteService->getSite(true)` |
| SEO `<meta>` tags are missing from rendered pages | `layout.main.html.twig` defines a `seo` block that `base.html.twig` does not declare | Override `templates/bundles/LuckedMeCmsClientBundle/base.html.twig` and add `{% block seo %}{% endblock %}` inside `<head>` |
| `Unable to write in the ".../var/cache/pro_" directory` | `cache:clear` run repeatedly inside the live kernel | Use the bundle's endpoint, which runs each command in a separate process |

## License

Proprietary (`composer.json`).

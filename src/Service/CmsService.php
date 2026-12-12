<?php

declare(strict_types=1);

namespace LuckedMe\CmsClientBundle\Service;

use LuckedMe\CmsClientBundle\DTO\Data\Page\ArticleDetailsDTO;
use LuckedMe\CmsClientBundle\DTO\Data\Page\PageDetailsDTO;
use LuckedMe\CmsClientBundle\DTO\Data\SiteDTO;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use LuckedMe\CmsClientBundle\Contract\Dictionary\PageType;

use function array_merge;
use function sprintf;

readonly class CmsService
{
    public const string TEMPLATE_DEFAULT         = '@LuckedMeCmsClient/web/default/page.html.twig';
    public const string TEMPLATE_PAGE            = self::TEMPLATE_DEFAULT;
    public const string TEMPLATE_ARTICLE         = '@LuckedMeCmsClient/web/default/article.html.twig';
    public const string CONTEXT_TEMPLATE_DEFAULT = 'template-default';
    public const string CONTEXT_TEMPLATE_PAGE    = 'template-page';
    public const string CONTEXT_TEMPLATE_ARTICLE = 'template-article';

    public function __construct(
        private SiteService $siteService,
        private PageService $pageService,
        private UrlGeneratorInterface $urlGenerator,
        private Environment $twig,
    ) {
    }

    /**
     * @return array{0: SiteDTO|null, 1: PageDetailsDTO|ArticleDetailsDTO|null}
     */
    public function getPage(string $slug, ?bool $throwException = false): array
    {
        $site = $this->siteService->getSite($throwException);
        $page = $this->pageService->getPage($slug, $throwException);

        return [$site, $page];
    }

    /**
     * @throws InvalidArgumentException
     * @throws TwigError
     */
    public function handleRequest(
        string $slug,
        Request $request,
        array $context = [],
        bool $ignoreHomepageRedirect = false,
    ): Response {
        if ((int) $request->query->get('page') === 1) {
            $params = $request->attributes->get('_route_params', []) + $request->query->all();
            unset($params['page']);

            return new RedirectResponse($this->urlGenerator->generate($request->attributes->get('_route'), $params));
        }

        // resolve site and page
        [$site, $page] = $this->getPage($slug);

        if (!$site) {
            throw new NotFoundHttpException('Site Not Found');
        }

        // redirect from slug homepage to homepage w/o slug
        if ($site->homepage !== null && $slug === $site->homepage && !$ignoreHomepageRedirect) {
            return new RedirectResponse($this->urlGenerator->generate('web.homepage'), Response::HTTP_MOVED_PERMANENTLY);
        }

        if (!$page) {
            throw new NotFoundHttpException(sprintf('Page "%s" Not Found', $slug ?? 'homepage'));
        }

        // redirect page except homepage
        if ($page->redirect && !$page->isHomepage) {
            return new RedirectResponse($page->redirect, Response::HTTP_MOVED_PERMANENTLY);
        }

        $view = match ($page->type) {
            PageType::Article => $context[self::CONTEXT_TEMPLATE_ARTICLE] ?? self::TEMPLATE_ARTICLE,
            PageType::Page    => $context[self::CONTEXT_TEMPLATE_PAGE] ?? self::TEMPLATE_PAGE,
            default           => $context[self::CONTEXT_TEMPLATE_DEFAULT] ?? self::TEMPLATE_DEFAULT,
        };

        return new Response($this->twig->render($view, array_merge([
            'site' => $site,
            'page' => $page,
        ], $context)));
    }
}

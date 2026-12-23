<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Project;
use App\Models\SeoMetadata;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class SeoController extends Controller
{
    /**
     * @var list<string>
     */
    private const STATIC_ROUTES = [
        'public.home',
        'public.about',
        'public.skills',
        'public.projects.index',
        'public.services',
        'public.graphics',
        'public.news.index',
        'public.contact',
        'public.legal',
    ];

    public function robots(): Response
    {
        $sitemapUrl = rtrim((string) config('app.url'), '/').route('seo.sitemap', [], false);
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /forgot-password',
            'Disallow: /reset-password/',
            'Sitemap: '.$sitemapUrl,
            '',
        ]);

        return response($content)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $entries = $this->staticEntries($baseUrl);

        foreach (
            Project::query()
                ->published()
                ->availableIn('fr')
                ->availableIn('en')
                ->with(['localizedSlugs', 'seoMetadata'])
                ->orderBy('id')
                ->get() as $project
        ) {
            array_push($entries, ...$this->contentEntries($project, 'public.projects.show', 'project', $baseUrl));
        }

        foreach (
            Post::query()
                ->published()
                ->availableIn('fr')
                ->availableIn('en')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->with(['localizedSlugs', 'seoMetadata'])
                ->orderBy('id')
                ->get() as $post
        ) {
            array_push($entries, ...$this->contentEntries($post, 'public.news.show', 'article', $baseUrl));
        }

        return response()
            ->view('seo.sitemap', compact('entries'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, alternates: array<string, string>}>
     */
    private function staticEntries(string $baseUrl): array
    {
        $entries = [];

        foreach (self::STATIC_ROUTES as $routeName) {
            $alternates = [];

            foreach (['fr', 'en'] as $locale) {
                $alternates[$locale] = $this->absoluteRoute($baseUrl, $routeName, ['locale' => $locale]);
            }

            $alternates['x-default'] = $alternates['fr'];

            foreach (['fr', 'en'] as $locale) {
                $entries[] = [
                    'loc' => $alternates[$locale],
                    'lastmod' => null,
                    'alternates' => $alternates,
                ];
            }
        }

        return $entries;
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, alternates: array<string, string>}>
     */
    private function contentEntries(
        Project|Post $content,
        string $routeName,
        string $parameterName,
        string $baseUrl,
    ): array {
        $alternates = [];

        foreach (['fr', 'en'] as $locale) {
            $slug = $content->localizedSlug($locale);
            $metadata = $content->seoMetadata->firstWhere('locale', $locale);

            if (blank($slug) || $this->isNoIndex($metadata?->robots)) {
                continue;
            }

            $relativeUrl = route($routeName, [
                'locale' => $locale,
                $parameterName => $slug,
            ], false);
            $defaultUrl = $this->absoluteUrl($baseUrl, $relativeUrl);
            $canonicalUrl = $this->canonicalUrl($metadata, $defaultUrl, $baseUrl);

            if ($canonicalUrl !== null) {
                $alternates[$locale] = $canonicalUrl;
            }
        }

        if (isset($alternates['fr'])) {
            $alternates['x-default'] = $alternates['fr'];
        }

        $entries = [];

        foreach (['fr', 'en'] as $locale) {
            if (! isset($alternates[$locale])) {
                continue;
            }

            $entries[] = [
                'loc' => $alternates[$locale],
                'lastmod' => $content->updated_at?->toAtomString(),
                'alternates' => $alternates,
            ];
        }

        return $entries;
    }

    private function canonicalUrl(?SeoMetadata $metadata, string $defaultUrl, string $baseUrl): ?string
    {
        if ($metadata === null || blank($metadata->canonical_url)) {
            return $defaultUrl;
        }

        $canonicalHost = parse_url($metadata->canonical_url, PHP_URL_HOST);
        $siteHost = parse_url($baseUrl, PHP_URL_HOST);
        $canonicalOrigin = $this->origin($metadata->canonical_url);
        $siteOrigin = $this->origin($baseUrl);

        if (
            ! is_string($canonicalHost)
            || ! is_string($siteHost)
            || ! hash_equals(Str::lower($siteHost), Str::lower($canonicalHost))
            || $canonicalOrigin !== $siteOrigin
            || parse_url($metadata->canonical_url, PHP_URL_QUERY) !== null
            || parse_url($metadata->canonical_url, PHP_URL_FRAGMENT) !== null
        ) {
            return null;
        }

        return $metadata->canonical_url;
    }

    private function origin(string $url): ?string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);

        if (! is_string($scheme) || ! is_string($host)) {
            return null;
        }

        return Str::lower($scheme.'://'.$host.($port === null ? '' : ':'.$port));
    }

    /**
     * @param  array<string, int|string>  $parameters
     */
    private function absoluteRoute(string $baseUrl, string $routeName, array $parameters): string
    {
        return $this->absoluteUrl($baseUrl, route($routeName, $parameters, false));
    }

    private function absoluteUrl(string $baseUrl, string $path): string
    {
        return $baseUrl.'/'.ltrim($path, '/');
    }

    private function isNoIndex(?string $robots): bool
    {
        return filled($robots) && preg_match('/(^|[\s,])noindex([\s,]|$)/i', $robots) === 1;
    }
}

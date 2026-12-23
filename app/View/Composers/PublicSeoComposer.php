<?php

namespace App\View\Composers;

use App\Models\PersonalProfile;
use App\Models\Post;
use App\Models\Project;
use App\Models\SeoMetadata;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicSeoComposer
{
    /**
     * @var array<string, array<string, array{title: string, description: string, label: string}>>
     */
    private const PAGE_SEO = [
        'public.home' => [
            'fr' => [
                'title' => 'Développeur Full-Stack & Designer Graphique',
                'description' => 'Portfolio bilingue de développement web, design graphique et création numérique.',
                'label' => 'Accueil',
            ],
            'en' => [
                'title' => 'Full-Stack Developer & Graphic Designer',
                'description' => 'Bilingual portfolio for web development, graphic design and digital creation.',
                'label' => 'Home',
            ],
        ],
        'public.about' => [
            'fr' => [
                'title' => 'À propos',
                'description' => 'Présentation du profil, de l’approche et des domaines de compétence.',
                'label' => 'À propos',
            ],
            'en' => [
                'title' => 'About',
                'description' => 'Profile, approach and areas of expertise.',
                'label' => 'About',
            ],
        ],
        'public.skills' => [
            'fr' => [
                'title' => 'Compétences & technologies',
                'description' => 'Compétences et technologies présentées dans le portfolio.',
                'label' => 'Compétences',
            ],
            'en' => [
                'title' => 'Skills & technologies',
                'description' => 'Skills and technologies featured in the portfolio.',
                'label' => 'Skills',
            ],
        ],
        'public.projects.index' => [
            'fr' => [
                'title' => 'Projets web',
                'description' => 'Projets web publiés, leur contexte, leurs objectifs et les solutions présentées.',
                'label' => 'Projets',
            ],
            'en' => [
                'title' => 'Web projects',
                'description' => 'Published web projects, their context, goals and featured solutions.',
                'label' => 'Projects',
            ],
        ],
        'public.services' => [
            'fr' => [
                'title' => 'Services numériques',
                'description' => 'Services de développement web, d’intégration frontend et de design graphique.',
                'label' => 'Services',
            ],
            'en' => [
                'title' => 'Digital services',
                'description' => 'Web development, frontend integration and graphic design services.',
                'label' => 'Services',
            ],
        ],
        'public.graphics' => [
            'fr' => [
                'title' => 'Galerie de design graphique',
                'description' => 'Galerie des créations graphiques publiées et de leurs univers visuels.',
                'label' => 'Galerie graphique',
            ],
            'en' => [
                'title' => 'Graphic design gallery',
                'description' => 'A gallery of published graphic work and visual explorations.',
                'label' => 'Graphic gallery',
            ],
        ],
        'public.news.index' => [
            'fr' => [
                'title' => 'Actualités & articles',
                'description' => 'Articles publiés autour du développement web, du design et des projets numériques.',
                'label' => 'Actualités',
            ],
            'en' => [
                'title' => 'News & articles',
                'description' => 'Published articles about web development, design and digital projects.',
                'label' => 'News',
            ],
        ],
        'public.contact' => [
            'fr' => [
                'title' => 'Contact',
                'description' => 'Contacter le portfolio pour échanger autour d’un projet numérique.',
                'label' => 'Contact',
            ],
            'en' => [
                'title' => 'Contact',
                'description' => 'Get in touch to discuss a digital project.',
                'label' => 'Contact',
            ],
        ],
        'public.legal' => [
            'fr' => [
                'title' => 'Mentions légales',
                'description' => 'Informations légales relatives au site et à son éditeur.',
                'label' => 'Mentions légales',
            ],
            'en' => [
                'title' => 'Legal notice',
                'description' => 'Legal information about this website and its publisher.',
                'label' => 'Legal notice',
            ],
        ],
    ];

    public function __construct(private readonly Request $request) {}

    public function compose(View $view): void
    {
        $data = $view->getData();
        $locale = app()->getLocale();
        $routeName = $this->request->route()?->getName();
        $baseUrl = rtrim((string) config('app.url'), '/');
        $settings = SiteSetting::query()
            ->where('group', 'seo')
            ->whereIn('key', ['google_site_verification', 'site_name'])
            ->get()
            ->keyBy('key');
        $siteNameSetting = $settings->get('site_name')?->value ?? [];
        $siteName = filled($siteNameSetting[$locale] ?? null)
            ? $siteNameSetting[$locale]
            : 'Personal Portfolio';
        $pageSeo = $routeName !== null ? (self::PAGE_SEO[$routeName][$locale] ?? null) : null;
        $seoMetadata = $data['seoMetadata'] ?? null;
        $seoPageTitle = $data['seoFallbackTitle'] ?? $pageSeo['title'] ?? null;
        $seoPageDescription = $data['seoFallbackDescription'] ?? $pageSeo['description'] ?? null;
        $currentPath = $routeName !== null ? $this->localizedPath($routeName, $locale, $data) : null;
        $currentUrl = $currentPath !== null ? $this->absoluteUrl($baseUrl, $currentPath) : $this->request->url();
        $canonicalUrl = $seoMetadata instanceof SeoMetadata && filled($seoMetadata->canonical_url)
            ? $seoMetadata->canonical_url
            : $currentUrl;
        $structuredTitle = $seoMetadata instanceof SeoMetadata && filled($seoMetadata->title)
            ? $seoMetadata->title
            : $seoPageTitle;
        $structuredDescription = $seoMetadata instanceof SeoMetadata && filled($seoMetadata->description)
            ? $seoMetadata->description
            : $seoPageDescription;
        $languageUrls = $this->languageUrls($routeName, $data, $baseUrl);
        $hreflangAlternates = $this->indexableAlternates($languageUrls, $routeName, $data);
        $breadcrumbs = $this->breadcrumbs($routeName, $locale, $data, $baseUrl, $currentUrl);
        $googleVerification = $settings->get('google_site_verification')?->value ?? [];
        $structuredData = $this->structuredData(
            $routeName,
            $locale,
            $data,
            $baseUrl,
            $siteName,
            $structuredTitle,
            $structuredDescription,
            $canonicalUrl,
            $breadcrumbs,
        );

        $view->with([
            'seoPageTitle' => $seoPageTitle,
            'seoPageDescription' => $seoPageDescription,
            'seoCanonicalUrl' => $canonicalUrl,
            'seoSiteName' => $siteName,
            'seoLanguageUrls' => $languageUrls,
            'seoHreflangAlternates' => $hreflangAlternates,
            'seoBreadcrumbs' => $breadcrumbs,
            'googleSiteVerification' => $googleVerification['fr'] ?? $googleVerification['en'] ?? null,
            'structuredDataJson' => json_encode(
                ['@context' => 'https://schema.org', '@graph' => $structuredData],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
            ),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function languageUrls(?string $routeName, array $data, string $baseUrl): array
    {
        if ($routeName === null) {
            return [];
        }

        $urls = [];

        foreach (['fr', 'en'] as $locale) {
            $path = $this->localizedPath($routeName, $locale, $data);

            if ($path !== null) {
                $urls[$locale] = $this->absoluteUrl(
                    $baseUrl,
                    $this->localizedCanonicalPath($routeName, $locale, $data, $path),
                );
            }
        }

        return $urls;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function indexableAlternates(array $languageUrls, ?string $routeName, array $data): array
    {
        if ($routeName === null) {
            return [];
        }

        $alternates = [];

        foreach ($languageUrls as $locale => $url) {
            $metadata = $this->metadataForLocale($routeName, $locale, $data);

            if ($metadata === null || ! $this->isNoIndex($metadata->robots)) {
                $alternates[$locale] = $url;
            }
        }

        if (isset($alternates['fr'])) {
            $alternates['x-default'] = $alternates['fr'];
        }

        return $alternates;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function localizedPath(string $routeName, string $locale, array $data): ?string
    {
        if ($routeName === 'public.projects.show') {
            $project = $data['project'] ?? null;

            if (! $project instanceof Project || blank($slug = $project->localizedSlug($locale))) {
                return null;
            }

            return route($routeName, ['locale' => $locale, 'project' => $slug], false);
        }

        if ($routeName === 'public.news.show') {
            $article = $data['article'] ?? null;

            if (! $article instanceof Post || blank($slug = $article->localizedSlug($locale))) {
                return null;
            }

            return route($routeName, ['locale' => $locale, 'article' => $slug], false);
        }

        if (! array_key_exists($routeName, self::PAGE_SEO)) {
            return null;
        }

        return route($routeName, ['locale' => $locale], false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function localizedCanonicalPath(string $routeName, string $locale, array $data, string $path): string
    {
        $metadata = $this->metadataForLocale($routeName, $locale, $data);

        if ($metadata === null || blank($metadata->canonical_url)) {
            return $path;
        }

        return $metadata->canonical_url;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function metadataForLocale(string $routeName, string $locale, array $data): ?SeoMetadata
    {
        $content = match ($routeName) {
            'public.projects.show' => $data['project'] ?? null,
            'public.news.show' => $data['article'] ?? null,
            default => null,
        };

        if (! $content instanceof Project && ! $content instanceof Post) {
            return null;
        }

        $metadata = $content->relationLoaded('seoMetadata')
            ? $content->getRelation('seoMetadata')
            : $content->seoMetadata()->get();

        return $metadata->firstWhere('locale', $locale);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{label: string, url: string, current: bool}>  $breadcrumbs
     * @return list<array<string, mixed>>
     */
    private function structuredData(
        ?string $routeName,
        string $locale,
        array $data,
        string $baseUrl,
        string $siteName,
        ?string $pageTitle,
        ?string $pageDescription,
        string $canonicalUrl,
        array $breadcrumbs,
    ): array {
        $websiteId = $baseUrl.'/#website';
        $pageId = $canonicalUrl.'#webpage';
        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => $websiteId,
                'url' => $this->absoluteUrl(
                    $baseUrl,
                    route('public.home', ['locale' => 'fr'], false),
                ),
                'name' => $siteName,
                'inLanguage' => ['fr', 'en'],
            ],
        ];
        $page = [
            '@type' => $routeName === 'public.about' ? 'ProfilePage' : 'WebPage',
            '@id' => $pageId,
            'url' => $canonicalUrl,
            'name' => $pageTitle ?? $siteName,
            'inLanguage' => $locale,
            'isPartOf' => ['@id' => $websiteId],
        ];

        if (filled($pageDescription)) {
            $page['description'] = $pageDescription;
        }

        $profile = $data['profile'] ?? null;

        if (
            in_array($routeName, ['public.home', 'public.about'], true)
            && $profile instanceof PersonalProfile
            && filled($profile->full_name)
        ) {
            $personId = $baseUrl.'/#person';
            $person = [
                '@type' => 'Person',
                '@id' => $personId,
                'name' => $profile->full_name,
                'url' => $this->absoluteUrl(
                    $baseUrl,
                    route('public.about', ['locale' => $locale], false),
                ),
            ];
            $headline = $profile->translated($locale, 'headline');

            if (filled($headline)) {
                $person['jobTitle'] = $headline;
            }

            if (filled($profile->email)) {
                $person['email'] = 'mailto:'.$profile->email;
            }

            if (filled($profile->phone)) {
                $person['telephone'] = $profile->phone;
            }

            if (filled($profile->location)) {
                $person['address'] = [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $profile->location,
                ];
            }

            if ($profile->photo) {
                $person['image'] = Storage::disk($profile->photo->disk)->url($profile->photo->path);
            }

            $graph[] = $person;

            if ($routeName === 'public.about') {
                $page['mainEntity'] = ['@id' => $personId];
                $page['about'] = ['@id' => $personId];
            }
        }

        $graph[] = $page;

        $article = $data['article'] ?? null;

        if ($routeName === 'public.news.show' && $article instanceof Post) {
            $articleSchema = [
                '@type' => 'Article',
                'headline' => $article->translated($locale, 'title'),
                'inLanguage' => $locale,
                'mainEntityOfPage' => ['@id' => $pageId],
            ];

            if ($article->published_at) {
                $articleSchema['datePublished'] = $article->published_at->toAtomString();
            }

            if ($article->updated_at) {
                $articleSchema['dateModified'] = $article->updated_at->toAtomString();
            }

            if (filled($article->translated($locale, 'summary'))) {
                $articleSchema['description'] = $article->translated($locale, 'summary');
            }

            $image = $data['seoImage'] ?? null;

            if ($image) {
                $articleSchema['image'] = Storage::disk($image->disk)->url($image->path);
            }

            $graph[] = $articleSchema;
        }

        if ($breadcrumbs !== []) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(
                    fn (array $breadcrumb, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $breadcrumb['label'],
                        'item' => $breadcrumb['url'],
                    ],
                    $breadcrumbs,
                    array_keys($breadcrumbs),
                ),
            ];
        }

        return $graph;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{label: string, url: string, current: bool}>
     */
    private function breadcrumbs(
        ?string $routeName,
        string $locale,
        array $data,
        string $baseUrl,
        string $currentUrl,
    ): array {
        if ($routeName === null || $routeName === 'public.home') {
            return [];
        }

        $homePath = $this->localizedPath('public.home', $locale, $data);
        $breadcrumbs = [[
            'label' => self::PAGE_SEO['public.home'][$locale]['label'],
            'url' => $this->absoluteUrl($baseUrl, $homePath ?? '/'.$locale),
            'current' => false,
        ]];

        if ($routeName === 'public.projects.show') {
            $breadcrumbs[] = [
                'label' => self::PAGE_SEO['public.projects.index'][$locale]['label'],
                'url' => $this->absoluteUrl(
                    $baseUrl,
                    route('public.projects.index', ['locale' => $locale], false),
                ),
                'current' => false,
            ];
            $label = ($data['project'] ?? null) instanceof Project
                ? $data['project']->translated($locale, 'title')
                : null;
        } elseif ($routeName === 'public.news.show') {
            $breadcrumbs[] = [
                'label' => self::PAGE_SEO['public.news.index'][$locale]['label'],
                'url' => $this->absoluteUrl(
                    $baseUrl,
                    route('public.news.index', ['locale' => $locale], false),
                ),
                'current' => false,
            ];
            $label = ($data['article'] ?? null) instanceof Post
                ? $data['article']->translated($locale, 'title')
                : null;
        } else {
            $label = self::PAGE_SEO[$routeName][$locale]['label'] ?? null;
        }

        if (blank($label)) {
            return [];
        }

        $breadcrumbs[] = [
            'label' => $label,
            'url' => $currentUrl,
            'current' => true,
        ];

        return $breadcrumbs;
    }

    private function absoluteUrl(string $baseUrl, string $path): string
    {
        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : $baseUrl.'/'.ltrim($path, '/');
    }

    private function isNoIndex(?string $robots): bool
    {
        return filled($robots) && preg_match('/(^|[\s,])noindex([\s,]|$)/i', $robots) === 1;
    }
}

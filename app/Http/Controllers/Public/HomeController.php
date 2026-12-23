<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DesignWork;
use App\Models\PersonalProfile;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $projects = Project::query()
            ->published()
            ->availableIn(app()->getLocale())
            ->with(['technologies', 'media.translations', 'translations', 'localizedSlugs'])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $services = Service::query()
            ->published()
            ->availableIn(app()->getLocale())
            ->with(['translations', 'localizedSlugs'])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->get();

        $graphics = DesignWork::query()
            ->published()
            ->availableIn(app()->getLocale())
            ->with(['media.translations', 'translations', 'localizedSlugs'])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        $articles = Post::query()
            ->published()
            ->availableIn(app()->getLocale())
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with(['media.translations', 'translations', 'localizedSlugs'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        $skills = Skill::query()
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', app()->getLocale())
                ->where('field', 'title')
                ->whereNotNull('value')
                ->where('value', '!=', ''))
            ->with(['category.translations', 'translations'])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        $profile = PersonalProfile::query()
            ->with(['translations', 'photo'])
            ->first();

        return view('public.home', [
            'projects' => $projects,
            'services' => $services,
            'graphics' => $graphics,
            'articles' => $articles,
            'skills' => $skills,
            'profile' => $profile,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactRequest;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DesignWork;
use App\Models\PersonalProfile;
use App\Models\Service;
use App\Models\Skill;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function about(): View
    {
        $profile = PersonalProfile::query()
            ->with(['translations', 'photo', 'cv'])
            ->first();

        return view('public.about', compact('profile'));
    }

    public function skills(): View
    {
        $skills = Skill::query()
            ->whereHas('translations', fn (Builder $query) => $query
                ->where('locale', app()->getLocale())
                ->where('field', 'title')
                ->whereNotNull('value')
                ->where('value', '!=', ''))
            ->with(['category.translations', 'translations'])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->paginate(30);

        return view('public.skills', compact('skills'));
    }

    public function services(): View
    {
        $services = Service::query()
            ->published()
            ->availableIn(app()->getLocale())
            ->with(['translations', 'media', 'localizedSlugs'])
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->paginate(20);

        return view('public.services', compact('services'));
    }

    public function graphics(Request $request): View
    {
        $locale = app()->getLocale();
        $graphics = DesignWork::query()
            ->published()
            ->availableIn($locale)
            ->with(['media.translations', 'translations', 'localizedSlugs', 'category.translations', 'tags.translations'])
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->whereHas('translations', fn (Builder $translations) => $translations
                    ->where('locale', app()->getLocale())
                    ->whereIn('field', ['title', 'description'])
                    ->where('value', 'like', $term));
            })
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category_id', $request->integer('category')))
            ->when($request->filled('tag'), fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('slug', $request->string('tag')->toString())))
            ->orderByDesc('featured')
            ->orderBy('sort_order')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()
            ->where('type', 'design')
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $tags = Tag::query()
            ->with('translations')
            ->whereHas('designWorks', fn (Builder $query) => $query->published()->availableIn($locale))
            ->orderBy('slug')
            ->get();

        return view('public.graphics', compact('graphics', 'categories', 'tags'));
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function storeContact(ContactRequest $request): RedirectResponse
    {
        ContactMessage::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
            'subject' => $request->filled('subject') ? $request->string('subject')->toString() : null,
            'message' => $request->string('message')->toString(),
            'locale' => app()->getLocale(),
            'status' => 'new',
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        return back()->with('contact_success', true);
    }

    public function legal(): View
    {
        return view('public.legal');
    }
}

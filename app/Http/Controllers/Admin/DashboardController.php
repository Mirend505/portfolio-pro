<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\DesignWork;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $contentTypes = [
            Project::class => ['label' => 'Projet', 'resource' => 'projects'],
            Post::class => ['label' => 'Article', 'resource' => 'posts'],
            Service::class => ['label' => 'Service', 'resource' => 'services'],
            DesignWork::class => ['label' => 'Création graphique', 'resource' => 'design-works'],
        ];

        $drafts = collect(array_keys($contentTypes))
            ->sum(fn (string $model): int => $model::query()->where('status', 'draft')->count());

        $activities = collect();

        foreach ($contentTypes as $model => $definition) {
            $items = $model::query()
                ->with('translations')
                ->latest('updated_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            foreach ($items as $item) {
                $activities->push($this->contentActivity($item, $definition));
            }
        }

        foreach (ContactMessage::query()->latest()->limit(5)->get() as $message) {
            $activities->push([
                'type' => 'Message reçu',
                'title' => $message->subject ?: $message->name,
                'date' => $message->created_at,
                'url' => route('admin.messages.index'),
            ]);
        }

        $activities = $activities
            ->sortByDesc('date')
            ->take(8)
            ->values();

        $stats = [
            'projects' => Project::query()->count(),
            'published_projects' => Project::query()->where('status', 'published')->count(),
            'drafts' => $drafts,
            'design_works' => DesignWork::query()->count(),
            'posts' => Post::query()->count(),
            'messages' => ContactMessage::query()->count(),
        ];

        return view('admin.dashboard', compact('stats', 'activities'));
    }

    /**
     * @param  array{label: string, resource: string}  $definition
     * @return array{type: string, title: string, date: Carbon|null, url: string}
     */
    private function contentActivity(Model $item, array $definition): array
    {
        return [
            'type' => $definition['label'],
            'title' => $item->translated('fr', 'title') ?? $item->slug,
            'date' => $item->updated_at,
            'url' => route('admin.content.edit', [
                'type' => $definition['resource'],
                'content' => $item->getKey(),
            ]),
        ];
    }
}

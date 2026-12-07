<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Guide;
use Inertia\Inertia;
use Inertia\Response;

/** The landlord guide: the rules, in plain words, with what to do next. */
class GuideController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Guide/Index', [
            'topics' => Guide::list(),
            'checked' => Guide::CHECKED,
        ]);
    }

    public function show(string $topic): Response
    {
        $data = Guide::TOPICS[$topic] ?? abort(404);

        return Inertia::render('admin/Guide/Show', [
            'topic' => ['key' => $topic] + $data,
            'related' => collect($data['related'])->filter(fn ($key) => isset(Guide::TOPICS[$key]))
                ->map(fn ($key) => ['key' => $key, 'title' => Guide::TOPICS[$key]['title'], 'icon' => Guide::TOPICS[$key]['icon'], 'short' => Guide::TOPICS[$key]['short']])->values(),
            'checked' => $data['checked'] ?? Guide::CHECKED,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AgentGuide;
use App\Support\Guide;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The guides, in plain words with what to do next: the landlord guide (letting
 * the business's own homes) and the agent guide (letting and looking after
 * other people's homes for a fee). Both use the same two pages.
 */
class GuideController extends Controller
{
    public function index(): Response
    {
        return $this->contents('guide');
    }

    public function show(string $topic): Response
    {
        return $this->topic('guide', $topic);
    }

    public function agents(): Response
    {
        return $this->contents('agent-guide');
    }

    public function agent(string $topic): Response
    {
        return $this->topic('agent-guide', $topic);
    }

    /** Each guide: its topics, title, description and the note at the bottom. */
    private function book(string $name): array
    {
        return match ($name) {
            'agent-guide' => [
                'topics' => AgentGuide::TOPICS,
                'checked' => AgentGuide::CHECKED,
                'title' => 'Agent guide',
                'description' => 'Letting and looking after other people\'s homes for a fee, and selling homes: what the law asks of an agent in England, and what to do first. Checked on '.AgentGuide::CHECKED.'.',
                'note' => 'This is general information, not legal advice. Rules change, so check the official links on each page, and talk to a solicitor, an accountant or a trade body such as Propertymark or safeagent before taking on your first client.',
            ],
            default => [
                'topics' => Guide::TOPICS,
                'checked' => Guide::CHECKED,
                'title' => 'Landlord guide',
                'description' => 'The rules for letting in England, in plain words, with what to do next. Checked against GOV.UK on '.Guide::CHECKED.'.',
                'note' => 'This is general information, not legal advice. Rules change, so check the GOV.UK links on each page, and talk to a solicitor or a landlord association before serving any notice.',
            ],
        };
    }

    private function contents(string $name): Response
    {
        $book = $this->book($name);

        return Inertia::render('admin/Guide/Index', [
            'book' => ['title' => $book['title'], 'description' => $book['description'], 'note' => $book['note']],
            'topics' => $this->cards($name, array_keys($book['topics'])),
        ]);
    }

    private function topic(string $name, string $topic): Response
    {
        $book = $this->book($name);
        $data = $book['topics'][$topic] ?? abort(404);

        return Inertia::render('admin/Guide/Show', [
            'book' => ['title' => $book['title'], 'url' => route("admin.{$name}")],
            'topic' => ['key' => $topic] + $data,
            'related' => $this->cards($name, $data['related']),
            'checked' => $data['checked'] ?? $book['checked'],
        ]);
    }

    /** Topics as links, skipping any that don't exist. */
    private function cards(string $name, array $keys): array
    {
        $topics = $this->book($name)['topics'];

        return collect($keys)->filter(fn ($key) => isset($topics[$key]))
            ->map(fn ($key) => [
                'key' => $key,
                'title' => $topics[$key]['title'],
                'icon' => $topics[$key]['icon'],
                'short' => $topics[$key]['short'],
                'url' => route("admin.{$name}.show", $key),
            ])->values()->all();
    }
}

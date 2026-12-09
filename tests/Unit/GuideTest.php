<?php

use App\Support\AgentGuide;
use App\Support\Guide;

it('links each guide topic only to topics that exist', function () {
    foreach ([Guide::TOPICS, AgentGuide::TOPICS] as $topics) {
        foreach ($topics as $key => $topic) {
            expect(array_diff($topic['related'], array_keys($topics)))
                ->toBeEmpty("The \"{$key}\" topic links to a topic that doesn't exist.");
        }
    }
});

it('gives every agent guide topic what its page shows', function () {
    foreach (AgentGuide::TOPICS as $key => $topic) {
        expect($topic)->toHaveKeys(['title', 'icon', 'short', 'points', 'sections', 'actions', 'links', 'related'])
            ->and($topic['points'])->not->toBeEmpty("\"{$key}\" has no points.")
            ->and($topic['links'])->not->toBeEmpty("\"{$key}\" has no official links.");
        foreach ($topic['links'] as $link) {
            expect($link['url'])->toStartWith('https://');
        }
    }
});

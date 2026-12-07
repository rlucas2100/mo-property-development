<?php

use App\Support\Guide;

it('links each guide topic only to topics that exist', function () {
    foreach (Guide::TOPICS as $key => $topic) {
        expect(array_diff($topic['related'], array_keys(Guide::TOPICS)))
            ->toBeEmpty("The \"{$key}\" topic links to a topic that doesn't exist.");
    }
});

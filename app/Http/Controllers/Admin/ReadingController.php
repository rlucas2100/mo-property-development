<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Reading;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Saves a person's reading settings (font, size, spacing, tint, read-aloud voice). */
class ReadingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'font' => ['nullable', 'in:'.implode(',', Reading::FONTS)],
            'size' => ['nullable', 'in:'.implode(',', Reading::SIZES)],
            'spacing' => ['nullable', 'in:'.implode(',', Reading::SPACING)],
            'tint' => ['nullable', 'boolean'],
            'motion' => ['nullable', 'in:auto,reduce'],
            'voice' => ['nullable', 'string', 'max:120'],
            'rate' => ['nullable', 'numeric', 'between:0.6,1.6'],
            'summaries_first' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $preferences = $user->preferences ?? [];
        $preferences['reading'] = Reading::normalise(array_merge($user->reading(), array_filter($data, fn ($v) => $v !== null)));
        $user->forceFill(['preferences' => $preferences])->save();

        return back();
    }
}

<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;

abstract class Controller
{
    /** A short message shown in the corner after a save ("Saved", "Repair logged"). */
    protected function toast(string $message, string $type = 'success'): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }

    /**
     * Money fields arrive in pounds, as typed; make them pence before validating.
     *
     * @param  list<string>  $fields
     */
    protected function pounds(Request $request, array $fields): void
    {
        Money::fromRequest($request, $fields);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Who can sign in, and what each person can do. */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/Users/Index', [
            'users' => User::query()->with('roles')->orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'role' => $u->roles->first()?->name,
                'twoFactor' => $u->two_factor_confirmed_at !== null,
                'lastSeenAt' => $u->last_seen_at?->toIso8601String(),
                'isYou' => $u->id === $request->user()->id,
            ]),
            'roles' => collect(RolesSeeder::ROLES)->map(fn ($r, $name) => ['value' => $name, 'label' => $r['label'], 'hint' => $r['hint']])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(array_keys(RolesSeeder::ROLES))],
        ], [
            'email.unique' => 'Someone with that email can already sign in.',
        ]);

        $password = Str::password(16, symbols: false);
        $user = User::query()->forceCreate([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
        $user->syncRoles([$data['role']]);

        Activity::log('user_added', $user->name.' can now sign in ('.RolesSeeder::ROLES[$data['role']]['label'].')', $user);
        $this->toast($user->name.' can now sign in.');
        Inertia::flash('newPassword', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);

        return back();
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'role' => ['sometimes', Rule::in(array_keys(RolesSeeder::ROLES))],
            'reset_password' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['role']) && $data['role'] !== 'owner' && $user->hasRole('owner') && $this->owners() <= 1) {
            $this->toast('There must always be at least one owner. Make someone else an owner first.', 'error');

            return back();
        }

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if ($user->isDirty('email')) {
            $user->email = strtolower($user->email);
        }
        $user->save();

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }

        if ($request->boolean('reset_password')) {
            $password = Str::password(16, symbols: false);
            $user->forceFill(['password' => Hash::make($password)])->save();
            Inertia::flash('newPassword', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);
            Activity::log('user_password_reset', 'New password made for '.$user->name, $user);
        }

        $this->toast('Saved.');

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            $this->toast('You can\'t remove yourself.', 'error');

            return back();
        }
        if ($user->hasRole('owner') && $this->owners() <= 1) {
            $this->toast('There must always be at least one owner.', 'error');

            return back();
        }

        $name = $user->name;
        $user->delete();
        Activity::log('user_removed', $name.' can no longer sign in');
        $this->toast($name.' can no longer sign in.');

        return back();
    }

    private function owners(): int
    {
        return User::role('owner')->count();
    }
}

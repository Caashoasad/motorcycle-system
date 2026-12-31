<?php

namespace App\Http\Controllers;

use App\Support\PhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $layout = $user->hasRole('customer') ? 'layouts.customer' : 'layouts.dashboard';

        return view('profile.edit', compact('user', 'layout'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge([
            'phone' => $request->filled('phone') ? PhoneNumber::normalize($request->input('phone')) : null,
            'email' => $request->filled('email') ? Str::lower(trim($request->input('email'))) : null,
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], ['phone.regex' => __('Enter a valid phone number, e.g. +252 90 123 4567.')]);

        $oldImages = [];
        foreach (['profile_image' => 'profile', 'cover_image' => 'cover'] as $field => $directory) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $path = $request->file($field)->store("profiles/{$user->id}/{$directory}", 'public');
            if (! is_string($path)) {
                throw new RuntimeException("Unable to store the {$directory} image.");
            }

            $oldImages[] = $user->{$field};
            $data[$field] = $path;
        }

        $user->update($data);

        foreach ($oldImages as $oldImage) {
            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        return back()->with('status', __('Your profile has been updated.'));
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('status', __('Your password has been changed.'));
    }
}

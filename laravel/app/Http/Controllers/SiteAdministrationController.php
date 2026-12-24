<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SiteAdministrationController
{
    public function edit(): View
    {
        Gate::authorize('access-admin');

        return view('admin.site', ['settings' => SiteSetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('access-admin');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'accent_color' => ['required', 'regex:/\A#[a-fA-F0-9]{6}\z/'],
            'sidebar_color' => ['required', 'regex:/\A#[a-fA-F0-9]{6}\z/'],
            'currency' => ['required', Rule::in(SiteSetting::CURRENCIES)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'remove_logo' => ['nullable', 'boolean', 'prohibits:logo'],
        ]);
        unset($data['logo'], $data['remove_logo']);

        $disk = Storage::disk('local');
        $upload = $request->file('logo');
        $path = $upload?->store('branding', 'local');
        abort_if($upload && ! $path, 500);

        try {
            $previous = DB::transaction(function () use ($request, $data, $path): ?string {
                $settings = SiteSetting::query()->lockForUpdate()->findOrFail(1);
                $old = $settings->logo_path;
                $settings->fill($data);

                if ($path || $request->boolean('remove_logo')) {
                    $settings->logo_path = $path;
                }

                $settings->save();

                return $old === $settings->logo_path ? null : $old;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($path) {
                $disk->delete($path);
            }

            throw $exception;
        }

        if ($previous) {
            $disk->delete($previous);
        }

        return redirect()->route('admin.site')->with('site-status', 'Site settings saved.');
    }

    public function logo(): StreamedResponse
    {
        $path = SiteSetting::current()->logo_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }
}

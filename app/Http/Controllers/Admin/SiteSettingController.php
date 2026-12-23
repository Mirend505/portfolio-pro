<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSiteSettingRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function index(): View
    {
        $settings = SiteSetting::query()->orderBy('group')->orderBy('key')->get();
        $managedSeoSettings = $settings
            ->filter(fn (SiteSetting $setting): bool => $setting->group === 'seo'
                && in_array($setting->key, ['google_site_verification', 'site_name'], true))
            ->keyBy('key');
        $settings = $settings->reject(fn (SiteSetting $setting): bool => $managedSeoSettings->has($setting->key)
            && $setting->group === 'seo');

        return view('admin.settings.index', compact('settings', 'managedSeoSettings'));
    }

    public function store(SaveSiteSettingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        SiteSetting::query()->updateOrCreate(
            ['group' => $data['group'], 'key' => $data['key']],
            ['value' => $data['value']],
        );

        return back()->with('success', 'Setting saved.');
    }

    public function update(SaveSiteSettingRequest $request, SiteSetting $siteSetting): RedirectResponse
    {
        $siteSetting->update($request->validated());

        return back()->with('success', 'Setting updated.');
    }

    public function destroy(SiteSetting $siteSetting): RedirectResponse
    {
        $siteSetting->delete();

        return back()->with('success', 'Setting deleted.');
    }
}

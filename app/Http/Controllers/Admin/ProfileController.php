<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProfileRequest;
use App\Models\Media;
use App\Models\PersonalProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $profile = PersonalProfile::query()->with('translations')->first();
        $media = Media::query()->latest()->limit(100)->get();

        return view('admin.profile.edit', compact('profile', 'media'));
    }

    public function update(SaveProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $profile = PersonalProfile::query()->firstOrNew();
            $profile->fill([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'location' => $data['location'] ?? null,
                'availability_status' => $data['availability_status'],
                'photo_media_id' => $data['photo_media_id'] ?? null,
                'cv_media_id' => $data['cv_media_id'] ?? null,
            ]);
            $profile->save();

            foreach (['fr', 'en'] as $locale) {
                foreach (['headline', 'title', 'description', 'alt_text'] as $field) {
                    $value = $data['translations'][$locale][$field] ?? null;

                    if (blank($value)) {
                        $profile->translations()->where('locale', $locale)->where('field', $field)->delete();

                        continue;
                    }

                    $profile->translations()->updateOrCreate(
                        ['locale' => $locale, 'field' => $field],
                        ['value' => trim($value)],
                    );
                }
            }
        });

        return back()->with('success', 'Profile saved.');
    }
}

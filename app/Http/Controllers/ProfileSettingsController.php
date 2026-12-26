<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesProfile;
use App\Http\Requests\ProfileSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileSettingsController extends Controller
{
    use ResolvesProfile;

    public function edit(Request $request): View
    {
        return view('settings.edit', ['profile' => $this->profile($request)]);
    }

    public function update(ProfileSettingsRequest $request): RedirectResponse
    {
        $this->profile($request)->update([
            ...$request->safe()->except('carry_over_enabled'),
            'carry_over_enabled' => $request->boolean('carry_over_enabled'),
        ]);

        return redirect()->route('settings.edit')->with('status', 'Pengaturan disimpan.');
    }
}

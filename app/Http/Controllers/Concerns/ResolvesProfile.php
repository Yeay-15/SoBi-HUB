<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait ResolvesProfile
{
    protected function profile(Request $request): Profile
    {
        return $request->attributes->get('_profile')
            ?? tap(
                Profile::where('user_id', $request->user()->id)->first() ?? abort(403, 'Profil awardee belum dibuat.'),
                fn ($p) => $request->attributes->set('_profile', $p)
            );
    }

    /** 404 (bukan 403) agar keberadaan data milik profil lain tidak bocor. */
    protected function authorizeOwner(Request $request, Model $model): void
    {
        abort_unless((int) $model->profile_id === $this->profile($request)->id, 404);
    }
}

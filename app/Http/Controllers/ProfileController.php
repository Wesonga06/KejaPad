<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $keepsRecords = $user->properties()->withTrashed()->exists();

        if ($keepsRecords) {
            $closed = DB::transaction(function () use ($user) {
                $properties = $user->properties()->lockForUpdate()->get();

                if (Tenant::whereIn('property_id', $properties->pluck('id'))->where('is_active', true)->exists()) {
                    return false;
                }

                $properties->each->delete();

                return $user->update(['is_active' => false]);
            });

            if (! $closed) {
                return Redirect::route('profile.edit')
                    ->with('error', 'You still have active tenants. End their tenancies before closing your account.');
            }
        }

        Auth::logout();

        if (! $keepsRecords) {
            $user->delete();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

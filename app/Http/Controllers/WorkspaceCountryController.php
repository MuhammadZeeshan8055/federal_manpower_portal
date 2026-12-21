<?php

namespace App\Http\Controllers;

use App\Models\Country;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceCountryController extends Controller
{
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
        ]);

        $countryId = $validated['country_id'] ?? null;
        $country = null;

        if ($countryId) {
            $country = Country::query()
                ->whereKey($countryId)
                ->where('is_active', true)
                ->first();

            if (! $country) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Country not found.'], 422);
                }

                return back();
            }

            session(['workspace_country_id' => (int) $country->id]);
        } else {
            session()->forget('workspace_country_id');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'country_id' => $country?->id,
                'name' => $country ? $country->name : 'All countries',
                'flag_url' => $country ? $country->flagUrl() : asset('images/flags/world.svg'),
            ]);
        }

        return back();
    }
}

<?php

namespace App\Services;

use App\Enums\UserRole;
use Illuminate\Http\Request;

class StorefrontPreview
{
    public const SESSION_KEY = 'storefront.template_preview';

    public function template(Request $request): ?string
    {
        $user = $request->user();
        if (! $user || $user->role !== UserRole::Admin || ! $user->hasVerifiedEmail()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        if (! $request->routeIs('home', 'products.index', 'products.show', 'cart.index')) {
            return null;
        }

        $templates = config('home_templates');
        if ($request->query->has('home_template')) {
            $selection = $request->query('home_template');
            // "live" exits preview. Invalid values also fail closed.
            if (! is_string($selection) || ! array_key_exists($selection, $templates)) {
                $request->session()->forget(self::SESSION_KEY);

                return null;
            }
            $request->session()->put(self::SESSION_KEY, $selection);
        }

        $selection = $request->session()->get(self::SESSION_KEY);
        if (! is_string($selection) || ! array_key_exists($selection, $templates)) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $selection;
    }
}

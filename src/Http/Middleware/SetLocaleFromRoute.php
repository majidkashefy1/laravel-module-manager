<?php

namespace Kashefy\Modules\ModuleManagement\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Applies the {locale} route prefix and removes it from the route parameters,
 * so controller actions receive only their own parameters (e.g. $slug).
 * Does nothing when another middleware already handled the parameter.
 */
class SetLocaleFromRoute
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();

        if ($route !== null && $route->hasParameter('locale')) {
            $locale = $route->parameter('locale');
            if (is_string($locale) && preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/', $locale) === 1) {
                app()->setLocale($locale);
            }
            $route->forgetParameter('locale');
        }

        return $next($request);
    }
}

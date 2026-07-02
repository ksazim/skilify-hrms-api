<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;

class Authenticate extends Middleware
{
    protected function redirectTo($request): ?string
    {
        // If it's an API or expects JSON → return JSON 401 instead of redirect
        if ($request->expectsJson() || $request->is('api/*')) {
            throw new HttpResponseException(
                response()->json(['message' => 'Unauthorized'], 401)
            );
        }

        // Otherwise, redirect to login (for web routes)
        return route('login');
    }
}

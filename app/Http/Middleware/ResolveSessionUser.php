<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\User;
class ResolveSessionUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user_id=$request->session()->get('user_id');

        if ($user_id) {
            $request->setUserResolver(fn () => User::find($user_id));
        }
        return $next($request);
    }
}

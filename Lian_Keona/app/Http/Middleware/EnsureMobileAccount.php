<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows only accounts that are linked to an active borrower or collector record.
 */
class EnsureMobileAccount
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();
        $type = $user->role->mobileType();

        abort_unless(in_array($type, $types ?: ['collector', 'borrower'], true), 403, 'Access Denied');
        abort_if($user->{$type} === null || $user->{$type}->isArchived(), 403, 'Your account is not linked to an active record. Please contact Admin/Staff.');

        return $next($request);
    }
}

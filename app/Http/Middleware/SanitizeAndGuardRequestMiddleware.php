<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * OWASP Top 10 Request Guard Middleware (A03, A04, A09):
 * - Blocks path traversal and null-byte injection patterns in URI/query
 * - Strips null bytes from non-password string inputs
 * - Logs suspicious requests for security monitoring
 */
class SanitizeAndGuardRequestMiddleware
{
    /** @var list<string> */
    private const EXCLUDED_FIELDS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $rawUri = urldecode($request->getRequestUri());

        // Block path traversal or null-byte injection in URL/query (OWASP A01/A03)
        if (
            str_contains($rawUri, "\0")
            || preg_match('#(\.\./|\.\.\\\\|%2e%2e)#i', $rawUri) === 1
        ) {
            Log::warning('OWASP Guard: Blocked suspicious request URI', [
                'ip' => $request->ip(),
                'method' => $request->method(),
                'uri' => $request->getRequestUri(),
                'user_id' => $request->user()?->id,
                'user_agent' => $request->userAgent(),
            ]);

            abort(400, 'Permintaan tidak valid.');
        }

        // Strip null bytes from string inputs (except passwords)
        $input = $request->all();
        if ($input !== []) {
            $cleaned = $this->stripNullBytes($input);
            if ($cleaned !== $input) {
                $request->merge($cleaned);
            }
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function stripNullBytes(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::EXCLUDED_FIELDS, true)) {
                continue;
            }

            if (is_string($value)) {
                $data[$key] = str_replace("\0", '', $value);
            } elseif (is_array($value)) {
                $data[$key] = $this->stripNullBytes($value);
            }
        }

        return $data;
    }
}

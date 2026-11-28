<?php
// app/Http/Middleware/SetPostgresSessionContext.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetPostgresSessionContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $context = [
            'app.current_user_id' => $user ? (string) $user->id_usuario : '',
            'app.client_ip' => $request->ip() ?? '',
            'app.user_agent' => substr((string) $request->userAgent(), 0, 255),
            'app.session_uuid' => (string) $request->session()->get('ness_sesion_uuid', ''),
        ];
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return $next($request);
        }

        try {
            foreach ($context as $setting => $value) {
                $connection->statement("SELECT set_config('{$setting}', ?, false)", [$value]);
            }

            return $next($request);
        } finally {
            foreach (array_keys($context) as $setting) {
                $connection->statement("SELECT set_config('{$setting}', '', false)");
            }
        }
    }
}
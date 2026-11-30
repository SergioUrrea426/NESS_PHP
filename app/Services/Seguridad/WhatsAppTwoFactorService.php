<?php

namespace App\Services\Seguridad;

use App\Contracts\WhatsAppOtpSenderInterface;
use App\Models\Seguridad\Usuario;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class WhatsAppTwoFactorService
{
    public function __construct(
        private readonly WhatsAppOtpSenderInterface $sender
    ) {}

    public function emitirDesafio(Usuario $usuario): array
    {
        $ttlSegundos = (int) config('ness_seguridad.otp_ttl_segundos', 300);
        $minutos = max(1, (int) ceil($ttlSegundos / 60));
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $desafioId = (string) Str::uuid();

        $cache = $this->otpCache();
        $cache->put(
            $this->cacheKey($desafioId),
            [
                'id_usuario' => $usuario->id_usuario,
                'codigo_hash' => $this->hashCodigo($codigo),
                'intentos' => 0,
                'expira_en' => now('America/Bogota')->addSeconds($ttlSegundos)->timestamp,
            ],
            now('America/Bogota')->addSeconds($ttlSegundos)
        );

        $enviado = $this->sender->enviarCodigoOtp($usuario, $codigo, $minutos);

        if (!$enviado) {
            $cache->forget($this->cacheKey($desafioId));
        }

        return [
            'desafio_id' => $desafioId,
            'enviado' => $enviado,
            'vigencia_segundos' => $ttlSegundos,
        ];
    }

    public function verificarYActivar(Usuario $usuario, string $desafioId, string $codigoIngresado, bool $activar2fa = false, ?string $ip = null): bool
    {
        $key = $this->cacheKey($desafioId);
        $cache = $this->otpCache();
        $payload = $cache->get($key);

        if (!is_array($payload)
            || (int) ($payload['id_usuario'] ?? 0) !== (int) $usuario->id_usuario
            || (int) ($payload['expira_en'] ?? 0) <= now('America/Bogota')->timestamp
            || !is_string($payload['codigo_hash'] ?? null)) {
            $cache->forget($key);
            return false;
        }

        $maxIntentos = (int) config('ness_seguridad.otp_max_intentos', 5);
        if ((int) ($payload['intentos'] ?? 0) >= $maxIntentos) {
            $cache->forget($key);
            return false;
        }

        $esValido = hash_equals($payload['codigo_hash'], $this->hashCodigo(trim($codigoIngresado)));

        if (!$esValido) {
            $payload['intentos'] = (int) ($payload['intentos'] ?? 0) + 1;
            $ttlRestante = max(1, (int) ($payload['expira_en'] - now('America/Bogota')->timestamp));
            $cache->put($key, $payload, now('America/Bogota')->addSeconds($ttlRestante));
            return false;
        }

        $cache->forget($key);

        if ($activar2fa && !$usuario->activo_2fa) {
            DB::statement(
                "SELECT set_config('app.client_ip', ?, true)",
                [$ip ?? '']
            );
            $usuario->update(['activo_2fa' => true]);
        }

        return true;
    }

    private function otpCache(): Repository
    {
        $store = (string) config('ness_seguridad.otp_cache_store', 'file');

        if (config("cache.stores.{$store}.driver") === 'database') {
            throw new LogicException('WhatsApp OTP cache must not use a database store.');
        }

        return Cache::store($store);
    }

    private function hashCodigo(string $codigo): string
    {
        return hash_hmac('sha256', $codigo, (string) config('app.key'));
    }

    private function cacheKey(string $desafioId): string
    {
        return "ness:2fa:whatsapp:{$desafioId}";
    }
}
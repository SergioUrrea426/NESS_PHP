<?php

namespace App\Services\Seguridad;

use App\Contracts\WhatsAppOtpSenderInterface;
use App\Models\Seguridad\Usuario;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaWhatsAppOtpSender implements WhatsAppOtpSenderInterface
{
    public function enviarCodigoOtp(Usuario $usuario, string $codigo, int $minutosVigencia): bool
    {
        $driver = strtolower(trim((string) config('ness_seguridad.whatsapp.driver', 'meta')));
        $telefonoNormalizado = preg_replace('/\D+/', '', (string) $usuario->telefono);

        if ($driver === 'log') {
            if (! app()->environment('local')) {
                Log::warning('[NESS 2FA WhatsApp] El controlador log solo está permitido en local.');

                return false;
            }

            Log::info('[NESS 2FA WhatsApp - DEV]', [
                'usuario_id' => $usuario->id_usuario,
                'username' => $usuario->username,
                'otp' => $codigo,
                'vigencia_min' => $minutosVigencia,
            ]);

            return true;
        }

        if ($driver !== 'meta') {
            Log::error('[NESS 2FA WhatsApp] Controlador no válido; usa meta o log (solo local).');

            return false;
        }

        if (empty($telefonoNormalizado)) {
            Log::warning('[NESS 2FA WhatsApp - META] El usuario no tiene teléfono válido.', [
                'usuario_id' => $usuario->id_usuario,
                'username' => $usuario->username,
            ]);

            return false;
        }

        $phoneNumberId = (string) config('ness_seguridad.whatsapp.phone_number_id');
        $token = (string) config('ness_seguridad.whatsapp.token');
        $template = (string) config('ness_seguridad.whatsapp.template_name');
        $lang = (string) config('ness_seguridad.whatsapp.language_code');
        $caBundle = (string) config('ness_seguridad.whatsapp.ca_bundle', '');

        if ($phoneNumberId === '' || $token === '') {
            Log::error('[NESS 2FA WhatsApp - META] Faltan NESS_WHATSAPP_PHONE_ID o NESS_WHATSAPP_TOKEN en .env.');

            return false;
        }

        $nombreDestinatario = (string) ($usuario->nombres ?: $usuario->username ?: 'Usuario');

        try {
            $request = Http::withToken($token)->timeout(10);

            if ($caBundle !== '') {
                $request = $request->withOptions(['verify' => $caBundle]);
            }

            $response = $request->post("https://graph.facebook.com/v21.0/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $telefonoNormalizado,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => $lang],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $nombreDestinatario],
                                ['type' => 'text', 'text' => $codigo],
                                ['type' => 'text', 'text' => (string) $minutosVigencia],
                            ],
                        ],
                    ],
                ],
            ]);
        } catch (ConnectionException $e) {
            Log::error('[NESS 2FA WhatsApp - META] No fue posible conectar con Meta para enviar el código OTP.', [
                'usuario_id' => $usuario->id_usuario,
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::error('[NESS 2FA WhatsApp - META] Error al enviar mensaje OTP.', [
                'usuario_id' => $usuario->id_usuario,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        }

        return true;
    }
}

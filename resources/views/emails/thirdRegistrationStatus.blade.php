<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualización de Estado - FLAME</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    @php
        $statusCode = $status ?? '';
        $portalLink = config('envvars.third_management_url') ?: '#';
        $configMap = [
            'A' => [
                'title' => 'Proceso de registro aprobado',
                'badge' => 'APROBADO',
                'badgeBg' => '#dcfce7',
                'badgeColor' => '#15803d',
                'message' => 'Le informamos que la información y documentación del tercero han sido revisadas y aprobadas satisfactoriamente en el Sistema de Gestión de Terceros FLAME.',
                'button' => 'Ingresar al portal',
            ],
            'O' => [
                'title' => 'Proceso de registro observado',
                'badge' => 'OBSERVADO',
                'badgeBg' => '#fef3c7',
                'badgeColor' => '#b45309',
                'message' => 'Durante la auditoría se encontraron observaciones que requieren corrección para continuar con el proceso de aprobación.',
                'button' => 'Ingresar al portal para corregir',
            ],
            'C' => [
                'title' => 'Proceso de registro cancelado',
                'badge' => 'CANCELADO',
                'badgeBg' => '#fee2e2',
                'badgeColor' => '#b91c1c',
                'message' => 'Le informamos que el proceso de registro de tercero ha sido cancelado. Si requiere más información, por favor comuníquese con el área encargada.',
                'button' => 'Ir al portal',
            ],
        ];
        $cfg = $configMap[$statusCode] ?? $configMap['O'];
    @endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f1f5f9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 580px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);">
                    <tr>
                        <td style="background-color: #1f3a5f; height: 6px; font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td align="center" style="padding: 32px 32px 16px 32px;">
                            <img src="{{ asset('images/email-logo.png') }}" alt="FLAME Colombia S.A.S." style="max-width: 150px; max-height: 70px; width: auto; height: auto; display: block;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 36px 32px 36px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 16px 0;">
                                <tr>
                                    <td align="center">
                                        <span style="display: inline-block; background-color: {{ $cfg['badgeBg'] }}; color: {{ $cfg['badgeColor'] }}; font-size: 12px; font-weight: 700; letter-spacing: 0.06em; padding: 6px 14px; border-radius: 999px;">
                                            {{ $cfg['badge'] }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <h1 style="margin: 0 0 16px 0; font-size: 22px; line-height: 1.3; font-weight: 700; color: #0f172a; text-align: center;">
                                {{ $cfg['title'] }}
                            </h1>

                            <p style="margin: 0 0 20px 0; font-size: 15px; line-height: 1.6; color: #475569; text-align: center;">
                                {{ $cfg['message'] }}
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin: 0 0 20px 0;">
                                <tr>
                                    <td style="padding: 14px 18px; font-size: 14px; line-height: 1.6; color: #334155;">
                                        @if (!empty($thirdName))
                                            <div><strong>Tercero:</strong> {{ $thirdName }}</div>
                                        @endif
                                        @if (!empty($nit))
                                            <div><strong>NIT:</strong> {{ $nit }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            @if ($statusCode === 'O' && !empty($observation))
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #fffbeb; border-left: 4px solid #d97706; border-radius: 6px; margin: 0 0 24px 0;">
                                    <tr>
                                        <td style="padding: 14px 18px;">
                                            <p style="margin: 0 0 4px 0; font-size: 13px; font-weight: 700; color: #92400e;">
                                                Observación registrada:
                                            </p>
                                            <p style="margin: 0; font-size: 14px; line-height: 1.5; color: #78350f;">
                                                {{ $observation }}
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $portalLink }}" target="_blank" style="display: inline-block; background-color: #1f3a5f; color: #ffffff; text-decoration: none; font-size: 15px; font-weight: 600; padding: 14px 28px; border-radius: 8px;">
                                            {{ $cfg['button'] }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #64748b; text-align: center; word-break: break-all;">
                                Si el botón no funciona, copie y pegue este enlace en su navegador:<br>
                                <a href="{{ $portalLink }}" target="_blank" style="color: #2563eb; text-decoration: underline;">{{ $portalLink }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f8fafc; padding: 18px 36px; border-top: 1px solid #e2e8f0; text-align: center;">
                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #94a3b8;">
                                Este es un mensaje automático del Sistema de Gestión de Terceros FLAME. Por favor no responda a este correo.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

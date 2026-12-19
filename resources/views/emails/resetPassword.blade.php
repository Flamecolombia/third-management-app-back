<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecimiento de Contraseña - FLAME</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    @php
        $resetBase = (string) config('envvars.reset_password_url');
        $resetUrl = $resetBase !== '' ? $resetBase . ($code ?? '') : '#';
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
                            <h1 style="margin: 0 0 16px 0; font-size: 22px; line-height: 1.3; font-weight: 700; color: #0f172a; text-align: center;">
                                Restablecimiento de contraseña
                            </h1>
                            <p style="margin: 0 0 24px 0; font-size: 15px; line-height: 1.6; color: #475569; text-align: center;">
                                Hemos recibido una solicitud para configurar o restablecer la contraseña de su cuenta en el <strong>Sistema de Gestión de Terceros FLAME</strong>. Haga clic en el siguiente botón para continuar:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $resetUrl }}" target="_blank" style="display: inline-block; background-color: #1f3a5f; color: #ffffff; text-decoration: none; font-size: 15px; font-weight: 600; padding: 14px 28px; border-radius: 8px;">
                                            Restablecer contraseña
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #eff6ff; border-left: 4px solid #2563eb; border-radius: 6px; margin: 0 0 24px 0;">
                                <tr>
                                    <td style="padding: 14px 18px;">
                                        <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #1e3a8a;">
                                            <strong>Nota de seguridad:</strong> Si usted no realizó esta solicitud, puede ignorar este mensaje con tranquilidad; su contraseña actual no cambiará.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #64748b; text-align: center; word-break: break-all;">
                                Si el botón no funciona, copie y pegue este enlace en su navegador:<br>
                                <a href="{{ $resetUrl }}" target="_blank" style="color: #2563eb; text-decoration: underline;">{{ $resetUrl }}</a>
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

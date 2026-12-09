@php
    $cleanBase64 = preg_replace('/^data:image\/\w+;base64,/', '', config('longtextinventory.email_logo_image'));
    $binaryImage = base64_decode($cleanBase64);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de control de inventario</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            color: #334155;
            margin: 0;
            padding: 24px 12px;
        }

        .container {
            max-width: 560px;
            width: 100%;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            padding: 36px 32px;
            text-align: center;
            border-top: 5px solid #2563eb;
            box-sizing: border-box;
        }

        .logo-wrapper {
            margin-bottom: 20px;
        }

        .logo {
            max-width: 140px;
            max-height: 70px;
            width: auto;
            height: auto;
            object-fit: contain;
        }

        h1 {
            color: #1e293b;
            font-size: 22px;
            margin-top: 0;
            margin-bottom: 16px;
            font-weight: 700;
        }

        p {
            font-size: 16px;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 24px 0;
        }

        .link-redirect {
            color: #2563eb;
            font-weight: 600;
            text-decoration: underline;
        }

        .link-redirect:hover {
            color: #1d4ed8;
        }

        .notice-box {
            background-color: #eff6ff;
            border-left: 4px solid #2563eb;
            border-radius: 8px;
            padding: 14px 18px;
            margin-top: 20px;
            text-align: left;
        }

        .notice-text {
            margin: 0;
            font-size: 14px;
            line-height: 1.5;
            color: #1e3a8a;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="logo-wrapper">
            <img
                src="{{ $message->embedData($binaryImage, 'logo.png', 'image/png') }}"
                alt="Logo"
                class="logo"
            >
        </div>
        <h1>Sistema de control de datos de tercero Flame</h1>
        <p>
            Para reestablecer su contraseña, ingrese a
            <a href="{{ config('envvars.reset_password_url') ? config('envvars.reset_password_url') . ($code ?? '') : '#' }}" class="link-redirect">este enlace</a>.
        </p>

        <div class="notice-box">
            <p class="notice-text">
                <strong>Nota:</strong> Si ud no realizó esta solicitud, por favor haga caso omiso a este mensaje.
            </p>
        </div>
    </div>

</body>
</html>
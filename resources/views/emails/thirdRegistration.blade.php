@php
    $cleanBase64 = preg_replace('/^data:image\/\w+;base64,/', '', config('longtextinventory.email_logo_image'));
    $binaryImage = base64_decode($cleanBase64);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Control de Inventario</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            color: #334155;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            max-width: 560px;
            width: 90%;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            padding: 40px 32px;
            text-align: center;
            border-top: 5px solid #2563eb;
        }

        .logo-wrapper {
            margin-bottom: 24px;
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
            font-size: 24px;
            margin-top: 0;
            margin-bottom: 16px;
            font-weight: 700;
        }

        p {
            font-size: 16px;
            line-height: 1.6;
            color: #475569;
            margin-bottom: 24px;
        }

        .link-redirect {
            color: #2563eb;
            font-weight: 600;
            text-decoration: underline;
            transition: color 0.2s ease;
        }

        .link-redirect:hover {
            color: #1d4ed8;
        }

        .notice-box {
            background-color: #eff6ff;
            border-left: 4px solid #2563eb;
            border-radius: 8px;
            padding: 16px 20px;
            margin-top: 28px;
            text-align: left;
        }

        .notice-text {
            margin: 0;
            font-size: 15px;
            color: #1e3a8a;
            font-weight: 500;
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
        <h1> Sistema de control de datos de tercero FLAME </h1>
        <p>
            Para iniciar el proceso de diligenciamiento de información, ingrese al 
            <a href="{{ config('envvars.third_management_url') ?? '#' }}" class="link-redirect">este enlace</a>.
        </p>

        <div class="notice-box">
            <p class="notice-text" style="margin-bottom: 10px;">
                <strong>Importante:</strong> Su usuario es el número de documento con el que inició el proceso.
            </p>
            <p class="notice-subtext" style="margin: 0; font-size: 14px; color: #334155; line-height: 1.5;">
                Si no conoce o no recuerda su contraseña, puede restablecerla desde la interfaz de
                <em>«reestablecimiento de contraseña»</em> en
                <a href="{{ config('envvars.request_reset_password_url') ?? '#' }}" class="link-redirect">este enlace</a>.
            </p>
        </div>
    </div>

</body>
</html>
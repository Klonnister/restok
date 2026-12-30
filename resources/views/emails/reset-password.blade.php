<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recupera tu contraseña</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#f4f4f5;padding:40px 16px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,0.08);">

                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#18181b;padding:32px;text-align:center;">
                            @if($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $companyName }}" style="height:52px;width:auto;object-fit:contain;display:inline-block;">
                            @else
                                <span style="color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.5px;">{{ $companyName }}</span>
                            @endif
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:40px 48px 32px;">
                            <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#18181b;letter-spacing:-0.5px;">
                                Recupera tu contraseña
                            </h1>
                            <p style="margin:0 0 20px;font-size:15px;color:#52525b;line-height:1.65;">
                                Hola <strong style="color:#18181b;">{{ $userName }}</strong>, recibimos una solicitud para restablecer la contraseña de tu cuenta.
                            </p>
                            <p style="margin:0 0 32px;font-size:15px;color:#52525b;line-height:1.65;">
                                Haz clic en el botón para crear una nueva contraseña. El enlace estará activo durante <strong style="color:#18181b;">{{ $expiryMinutes }} minutos</strong>.
                            </p>

                            {{-- CTA --}}
                            <table cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 36px;">
                                <tr>
                                    <td style="border-radius:8px;background-color:#18181b;">
                                        <a href="{{ $resetUrl }}"
                                           style="display:inline-block;padding:14px 32px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:8px;letter-spacing:0.1px;">
                                            Restablecer contraseña
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Divider --}}
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:24px;">
                                <tr>
                                    <td style="border-top:1px solid #e4e4e7;"></td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px;font-size:13px;color:#a1a1aa;line-height:1.6;">
                                Si no solicitaste este cambio, puedes ignorar este correo. Tu contraseña no cambiará.
                            </p>
                            <p style="margin:0 0 6px;font-size:13px;color:#a1a1aa;line-height:1.6;">
                                Si el botón no funciona, copia y pega este enlace en tu navegador:
                            </p>
                            <p style="margin:0;font-size:12px;color:#71717a;word-break:break-all;line-height:1.6;">
                                {{ $resetUrl }}
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#fafafa;border-top:1px solid #e4e4e7;padding:20px 48px;text-align:center;">
                            <p style="margin:0;font-size:12px;color:#a1a1aa;">
                                &copy; {{ date('Y') }} {{ $companyName }}. Todos los derechos reservados.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>

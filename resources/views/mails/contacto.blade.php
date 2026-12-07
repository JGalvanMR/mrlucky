<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo mensaje de contacto web</title>
</head>
<body style="margin:0;padding:0;background:#e1e1e1;font-family:Roboto,Helvetica,Arial,sans-serif;color:#333133;">
@php
    $base = rtrim(str_replace('http://', 'https://', config('app.url')), '/');
    $fila = fn ($v) => (isset($v) && trim((string) $v) !== '') ? $v : '--';
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e1e1e1;padding:24px 0;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">
                {{-- Encabezado con logotipo --}}
                <tr>
                    <td align="center" style="background:#ffffff;padding:10px 30px 8px;border-bottom:4px solid #003ca6;">
                        <img src="{{ $base }}/site/img/logo.png" alt="Mr. Lucky" height="44" style="height:44px;display:block;border:0;">
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:14px 30px 2px;">
                        <h1 style="margin:0;font-size:18px;line-height:1.3;color:#003ca6;text-transform:uppercase;letter-spacing:.5px;">Nuevo mensaje de contacto</h1>
                        <p style="margin:2px 0 0;font-size:12px;color:#7c8ba0;">{{ now()->format('d/m/Y') }} · {{ now()->format('H:i') }} hrs</p>
                    </td>
                </tr>

                {{-- Área de destino --}}
                <tr>
                    <td style="padding:10px 30px 4px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0f0f0;border-radius:8px;">
                            <tr>
                                <td style="padding:10px 16px;">
                                    <p style="margin:0;font-size:11px;color:#7c8ba0;text-transform:uppercase;">Área de contacto</p>
                                    <p style="margin:2px 0 0;font-size:16px;font-weight:bold;color:#003ca6;">{{ $fila($areaLabel ?? null) }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Datos de quien escribe --}}
                <tr>
                    <td style="padding:10px 30px 2px;">
                        <h3 style="margin:0 0 4px;font-size:13px;color:#003ca6;text-transform:uppercase;border-bottom:2px solid #e1e1e1;padding-bottom:4px;">Datos del contacto</h3>
                        <table role="presentation" width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;color:#333133;">
                            <tr>
                                <td width="150" valign="top" style="font-weight:bold;color:#316690;border-bottom:1px solid #f0f0f0;">Nombre</td>
                                <td valign="top" style="border-bottom:1px solid #f0f0f0;">{{ $fila($nombre ?? null) }}</td>
                            </tr>
                            <tr>
                                <td valign="top" style="font-weight:bold;color:#316690;border-bottom:1px solid #f0f0f0;">Correo</td>
                                <td valign="top" style="border-bottom:1px solid #f0f0f0;"><a href="mailto:{{ $email }}" style="color:#003ca6;">{{ $email }}</a></td>
                            </tr>
                            <tr>
                                <td valign="top" style="font-weight:bold;color:#316690;border-bottom:1px solid #f0f0f0;">Empresa</td>
                                <td valign="top" style="border-bottom:1px solid #f0f0f0;">{{ $fila($empresa ?? null) }}</td>
                            </tr>
                            <tr>
                                <td valign="top" style="font-weight:bold;color:#316690;border-bottom:1px solid #f0f0f0;">Teléfono</td>
                                <td valign="top" style="border-bottom:1px solid #f0f0f0;">{{ $fila($telefono ?? null) }}</td>
                            </tr>
                            <tr>
                                <td valign="top" style="font-weight:bold;color:#316690;border-bottom:1px solid #f0f0f0;">Ciudad</td>
                                <td valign="top" style="border-bottom:1px solid #f0f0f0;">{{ $fila($ciudad ?? null) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Mensaje --}}
                <tr>
                    <td style="padding:10px 30px 2px;">
                        <h3 style="margin:0 0 6px;font-size:13px;color:#003ca6;text-transform:uppercase;border-bottom:2px solid #e1e1e1;padding-bottom:4px;">Mensaje</h3>
                        <div style="background:#f8f8f8;border-left:4px solid #003ca6;border-radius:4px;padding:10px 14px;font-size:13px;line-height:1.5;color:#333133;">{!! nl2br(e($comentarios)) !!}</div>
                    </td>
                </tr>

                {{-- Acción --}}
                <tr>
                    <td align="center" style="padding:14px 30px 4px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr>
                            <td align="center" bgcolor="#003ca6" style="background:#003ca6;border-radius:30px;padding:10px 30px;">
                                <a href="mailto:{{ $email }}?subject={{ rawurlencode('Re: Contacto Mr. Lucky - ' . ($areaLabel ?? '')) }}" style="color:#ffffff;text-decoration:none;font-weight:bold;font-size:13px;text-transform:uppercase;display:inline-block;"><font color="#ffffff" style="color:#ffffff;text-decoration:none;">Responder al contacto</font></a>
                            </td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 30px 12px;">
                        <p style="font-size:12px;color:#7c8ba0;margin:0;text-align:center;line-height:1.5;">Mensaje generado automáticamente desde el formulario de contacto del sitio web de Mr. Lucky.</p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background:#003ca6;padding:8px 30px;">
                        <a href="{{ $base }}" style="color:#ffffff;font-size:12px;text-decoration:none;">mrlucky.com.mx</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>

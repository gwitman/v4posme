<?php
//posme:2026-12-16
// Correo al administrador: un usuario intenta ingresar y requiere autorizacion (CORE_AUTHENTICATE_BY_EMAIL = true).
// Maquetado con tablas y estilos en linea para que se vea bien en Gmail, Outlook y clientes de telefono.
// Variables: $nickname, $companyName, $ip, $equipo, $fecha, $vence, $minutos, $url
$nickname    = isset($nickname) ? $nickname : "";
$companyName = isset($companyName) ? $companyName : "";
$ip          = isset($ip) ? $ip : "";
$equipo      = isset($equipo) ? $equipo : "";
$fecha       = isset($fecha) ? $fecha : "";
$vence       = isset($vence) ? $vence : "";
$minutos     = isset($minutos) ? (int) $minutos : 15;
$url         = isset($url) ? $url : "";

$filas = array(
    "Usuario"  => $nickname,
    "Compañía" => $companyName,
    "Fecha"    => $fecha,
    "IP"       => $ip,
    "Equipo"   => $equipo,
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <title>Autorizar ingreso</title>
</head>
<body style="margin:0;padding:0;background:#f3f6f8;-webkit-text-size-adjust:100%;">
    <!-- Texto de vista previa en la bandeja de entrada -->
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">
        <?php echo esc($nickname); ?> quiere ingresar a <?php echo esc($companyName); ?>. Autorice o rechace el ingreso.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f3f6f8;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;width:100%;background:#ffffff;border:1px solid #d9e2e8;border-radius:14px;overflow:hidden;font-family:Segoe UI,Helvetica,Arial,sans-serif;color:#14232c;">

                    <!-- Encabezado -->
                    <tr>
                        <td align="center" style="background:#00628e;padding:22px 20px;">
                            <div style="font-size:24px;font-weight:800;color:#ffffff;letter-spacing:-0.5px;">pos<span style="color:#7fdc8e;">Me</span></div>
                            <div style="font-size:13px;color:#d6e8f0;margin-top:4px;">Autorización de ingreso</div>
                        </td>
                    </tr>

                    <!-- Mensaje -->
                    <tr>
                        <td style="padding:26px 24px 8px 24px;">
                            <h1 style="margin:0 0 8px 0;font-size:20px;line-height:1.3;color:#14232c;">Solicitud de ingreso al sistema</h1>
                            <p style="margin:0;font-size:15px;line-height:1.55;color:#3c4f5a;">
                                El usuario <b style="color:#14232c;"><?php echo esc($nickname); ?></b> está intentando iniciar sesión en
                                <b style="color:#14232c;"><?php echo esc($companyName); ?></b> y necesita su autorización para entrar.
                            </p>
                        </td>
                    </tr>

                    <!-- Datos del intento -->
                    <tr>
                        <td style="padding:18px 24px 4px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f7fafb;border:1px solid #d9e2e8;border-radius:10px;">
                                <?php foreach($filas as $etiqueta => $valor): ?>
                                <tr>
                                    <td valign="top" style="padding:9px 12px;font-size:13px;color:#5d6f7a;font-weight:600;width:90px;border-bottom:1px solid #e6edf1;"><?php echo esc($etiqueta); ?></td>
                                    <td valign="top" style="padding:9px 12px;font-size:14px;color:#14232c;word-break:break-word;border-bottom:1px solid #e6edf1;"><?php echo esc($valor); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr>
                                    <td valign="top" style="padding:9px 12px;font-size:13px;color:#5d6f7a;font-weight:600;width:90px;">Vence</td>
                                    <td valign="top" style="padding:9px 12px;font-size:14px;color:#c8372d;font-weight:600;"><?php echo esc($vence); ?> (<?php echo $minutos; ?> min)</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Boton principal -->
                    <tr>
                        <td align="center" style="padding:24px 24px 8px 24px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:320px;">
                                <tr>
                                    <td align="center" style="background:#3fae55;border-radius:10px;">
                                        <a href="<?php echo esc($url, 'attr'); ?>" target="_blank" style="display:block;padding:15px 20px;font-size:16px;font-weight:700;color:#06240d;text-decoration:none;border-radius:10px;">Revisar y autorizar el ingreso</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:12px 0 0 0;font-size:13px;line-height:1.5;color:#5d6f7a;">En la página podrá <b>Autorizar</b> o <b>Rechazar</b> el ingreso.</p>
                        </td>
                    </tr>

                    <!-- Aviso de seguridad -->
                    <tr>
                        <td style="padding:16px 24px 8px 24px;">
                            <p style="margin:0;padding:12px 14px;background:#fdecea;border-radius:10px;font-size:13px;line-height:1.5;color:#8a2a22;">
                                Si no reconoce este intento, rechace el ingreso y cambie la contraseña del usuario.
                            </p>
                        </td>
                    </tr>

                    <!-- Enlace alterno -->
                    <tr>
                        <td style="padding:12px 24px 24px 24px;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#5d6f7a;">
                                Si el botón no abre, copie esta dirección en el navegador:<br>
                                <a href="<?php echo esc($url, 'attr'); ?>" target="_blank" style="color:#00628e;word-break:break-all;"><?php echo esc($url); ?></a>
                            </p>
                        </td>
                    </tr>

                    <!-- Pie -->
                    <tr>
                        <td align="center" style="background:#f7fafb;border-top:1px solid #e6edf1;padding:14px 20px;font-size:12px;color:#8a9aa3;">
                            Correo automático de posMe · no responda a este mensaje.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

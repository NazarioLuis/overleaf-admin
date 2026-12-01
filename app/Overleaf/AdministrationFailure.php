<?php

namespace App\Overleaf;

use RuntimeException;

final class AdministrationFailure extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly bool $uncertain = false)
    {
        $message = match ($reason) {
            'activation_mail_failed' => 'Se generó un enlace nuevo, pero Overleaf no confirmó el envío. Revisa el correo saliente antes de reenviar. La cuenta y su contraseña se conservaron.',
            'email_registered' => 'Ya existe una cuenta con ese correo. Revisa el usuario; para reenviar su activación utiliza el registro nativo de Overleaf.',
            'mail_not_configured' => 'Configura el correo saliente y la URL pública en Overleaf antes de invitar usuarios.',
            'invitation_mail_failed' => 'La cuenta se creó, pero Overleaf no confirmó el envío del correo. Revisa SMTP y reenvía la activación desde el registro nativo de Overleaf.',
            'ssh_settings' => 'Falta configurar correctamente OVERLEAF_SSH_HOST, OVERLEAF_SSH_USER, el puerto o el contenedor.',
            'ssh_key_missing' => 'La clave privada SSH no existe o no es legible por www-data. Revisa OVERLEAF_SSH_KEY.',
            'ssh_known_hosts_missing' => 'El archivo known_hosts no existe o no es legible por www-data. Revisa OVERLEAF_SSH_KNOWN_HOSTS.',
            'ssh_key_permissions' => 'SSH rechazó los permisos de la clave privada. Debe pertenecer a www-data y tener permisos 600.',
            'ssh_host_key' => 'SSH no reconoce la huella del servidor o detectó que cambió. Verifica el servidor y su archivo known_hosts.',
            'ssh_authentication' => 'El servidor SSH rechazó la clave o el usuario configurado. Revisa la clave autorizada y OVERLEAF_SSH_USER.',
            'ssh_connection' => 'No se pudo conectar por SSH. Revisa el host, puerto, resolución de nombres y acceso desde la red Docker.',
            'ssh_execution' => 'No se pudo ejecutar el cliente SSH. Comprueba que la imagen del Manager esté actualizada.',
            'docker_permission' => 'El usuario SSH no tiene permiso para acceder al Docker del servidor de Overleaf.',
            'docker_unavailable' => 'El Docker del servidor de Overleaf no está disponible.',
            'docker_container' => 'El contenedor de Overleaf no existe o está detenido. Revisa OVERLEAF_SSH_CONTAINER.',
            'native_incompatible' => 'No se encontraron los módulos o funciones esperados dentro de Overleaf. Revisa la versión y la ruta /overleaf/services/web.',
            'permission_denied' => 'Overleaf rechazó los permisos actuales del administrador para realizar esta operación.',
            'user_changed' => 'El usuario ya no existe o sus datos cambiaron. Actualiza su ficha.',
            'project_changed' => 'El proyecto ya no existe o sus datos cambiaron. Actualiza el listado.',
            'last_administrator' => 'La operación dejaría la instalación sin administradores activos.',
            'operation_not_allowed' => 'La operación no está permitida con la configuración actual.',
            'timeout' => 'Se agotó el tiempo de espera de la operación administrativa.',
            default => 'Overleaf no confirmó el resultado de la operación administrativa.',
        };
        if ($uncertain) {
            $message .= ' La operación podría haberse aplicado parcialmente. Comprueba la cuenta y los proyectos antes de reintentar.';
        }
        parent::__construct($message);
    }
}

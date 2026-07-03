<?php

namespace App\Observers\Examples;

use App\Events\EventInterface;
use App\Observers\ObserverInterface;

/**
 * EJEMPLO: ObservadorPersonalizado
 *
 * Este archivo demuestra cómo crear y registrar nuevos observadores
 * sin modificar el código existente.
 *
 * USO:
 * 1. Copiar esta clase a src/Observers/
 * 2. Registrarlo en ObserverRegistry::inicializar()
 * 3. Listo, ya está funcionando
 */
class EnviarNotificacionPushObserver implements ObserverInterface
{
    /**
     * Define a qué eventos está suscrito este observador
     */
    public function suscritosA(): array
    {
        return [
            'cita.creada',
            'cita.cancelada',
            'pago.registrado',
        ];
    }

    /**
     * Se ejecuta automáticamente cuando ocurre un evento suscrito
     */
    public function handle(EventInterface $event): void
    {
        $datos = $event->getDatos();

        try {
            if ($event->getNombre() === 'cita.creada') {
                $this->enviarNotificacionCitaCreada($datos);
            } elseif ($event->getNombre() === 'cita.cancelada') {
                $this->enviarNotificacionCitaCancelada($datos);
            } elseif ($event->getNombre() === 'pago.registrado') {
                $this->enviarNotificacionPagoRegistrado($datos);
            }
        } catch (\Exception $e) {
            error_log("Error en EnviarNotificacionPushObserver: " . $e->getMessage());
        }
    }

    private function enviarNotificacionCitaCreada(array $datos): void
    {
        $titulo = "Nueva Cita";
        $mensaje = "Tu cita ha sido creada para el " . $datos['fecha_hora'];

        $this->enviarNotificacionPush($datos['id_paciente'], $titulo, $mensaje);
    }

    private function enviarNotificacionCitaCancelada(array $datos): void
    {
        $titulo = "Cita Cancelada";
        $mensaje = "Tu cita del " . $datos['fecha_hora'] . " ha sido cancelada.";

        $this->enviarNotificacionPush($datos['id_paciente'], $titulo, $mensaje);
    }

    private function enviarNotificacionPagoRegistrado(array $datos): void
    {
        $titulo = "Pago Registrado";
        $mensaje = "Se registró un pago de " . $datos['monto'] . " mediante " . $datos['metodo_pago'];

        $this->enviarNotificacionPush($datos['id_cita'], $titulo, $mensaje);
    }

    private function enviarNotificacionPush(int $idDestinatario, string $titulo, string $mensaje): void
    {
        // Aquí iría la lógica para enviar push
        // Ejemplo con Firebase, OneSignal, etc.

        error_log("[PUSH] ID={$idDestinatario}, Título={$titulo}, Mensaje={$mensaje}");

        // Simulación de envío
        // $this->firebaseClient->sendNotification($idDestinatario, [
        //     'title' => $titulo,
        //     'body' => $mensaje,
        // ]);
    }
}

<?php

namespace App\Observers;

use App\Events\EventInterface;
use App\Services\CorreoService;
use Exception;

/**
 * NotificadorCitaObserver — Observador que maneja notificaciones de citas
 *
 * Patrón Observer: Se ejecuta automáticamente cuando ocurren eventos de citas
 */
class NotificadorCitaObserver implements ObserverInterface
{
    private ?CorreoService $correoService = null;

    private function getCorreoService(): CorreoService
    {
        if ($this->correoService === null) {
            $this->correoService = new CorreoService();
        }

        return $this->correoService;
    }

    public function suscritosA(): array
    {
        return ['cita.creada', 'cita.cancelada'];
    }

    public function handle(EventInterface $event): void
    {
        $datos = $event->getDatos();

        try {
            if ($event->getNombre() === 'cita.creada') {
                $this->notificarCitaCreada($datos);
            } elseif ($event->getNombre() === 'cita.cancelada') {
                $this->notificarCitaCancelada($datos);
            }
        } catch (Exception $e) {
            error_log("Error en NotificadorCitaObserver: " . $e->getMessage());
        }
    }

    private function notificarCitaCreada(array $datos): void
    {
        if (empty($datos['email']) || empty($datos['nombre'])) {
            return;
        }

        $this->getCorreoService()->enviarConfirmacionCita(
            $datos['email'],
            $datos['nombre'],
            $datos
        );
    }

    private function notificarCitaCancelada(array $datos): void
    {
        if (empty($datos['email']) || empty($datos['nombre'])) {
            return;
        }

        error_log(
            "Cita cancelada: ID={$datos['id_cita']}, " .
            "Paciente={$datos['nombre']}, Email={$datos['email']}"
        );

        // Aquí se podría enviar un correo de cancelación si se desea
    }
}

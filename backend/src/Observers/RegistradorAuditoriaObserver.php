<?php

namespace App\Observers;

use App\Events\EventInterface;
use Exception;

/**
 * RegistradorAuditoriaObserver — Observador que registra eventos en auditoría
 *
 * Patrón Observer: Mantiene un registro de cambios sin interferir en la lógica
 */
class RegistradorAuditoriaObserver implements ObserverInterface
{
    public function suscritosA(): array
    {
        return [
            'cita.creada',
            'cita.cancelada',
            'pago.registrado',
            'usuario.registrado',
        ];
    }

    public function handle(EventInterface $event): void
    {
        try {
            $this->registrarEnAuditoria($event);
        } catch (Exception $e) {
            error_log("Error en RegistradorAuditoriaObserver: " . $e->getMessage());
        }
    }

    private function registrarEnAuditoria(EventInterface $event): void
    {
        $timestamp = date('Y-m-d H:i:s', $event->getTimestamp());
        $nombreEvento = $event->getNombre();
        $datos = json_encode($event->getDatos());

        $mensaje = "[AUDITORIA] {$timestamp} | Evento: {$nombreEvento} | Datos: {$datos}";
        error_log($mensaje);

        // Aquí se podría insertar en una tabla de auditoría si se desea
    }
}

<?php

namespace App\Observers;

use App\Events\EventInterface;

/**
 * EventDispatcher — Patrón Observer centralizado
 *
 * Gestiona la suscripción y notificación de observadores
 * Singleton: una única instancia para toda la aplicación
 */
class EventDispatcher
{
    private static ?self $instance = null;
    private array $observers = [];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new \RuntimeException('No se puede deserializar un Singleton.');
    }

    /**
     * Registrar un observador
     */
    public function suscribir(ObserverInterface $observer): void
    {
        foreach ($observer->suscritosA() as $evento) {
            if (!isset($this->observers[$evento])) {
                $this->observers[$evento] = [];
            }
            $this->observers[$evento][] = $observer;
        }
    }

    /**
     * Deregistrar un observador (rarely used)
     */
    public function desuscribir(ObserverInterface $observer, string $evento): void
    {
        if (!isset($this->observers[$evento])) {
            return;
        }

        $this->observers[$evento] = array_filter(
            $this->observers[$evento],
            fn($obs) => $obs !== $observer
        );
    }

    /**
     * Disparar un evento - notifica a todos los observadores suscritos
     */
    public function disparar(EventInterface $event): void
    {
        $nombreEvento = $event->getNombre();

        if (!isset($this->observers[$nombreEvento])) {
            return;
        }

        foreach ($this->observers[$nombreEvento] as $observer) {
            try {
                $observer->handle($event);
            } catch (\Throwable $e) {
                error_log("Error en observador para evento '{$nombreEvento}': " . $e->getMessage());
            }
        }
    }

    /**
     * Obtener observadores para un evento (solo para testing/debug)
     */
    public function obtenerObservadores(string $evento): array
    {
        return $this->observers[$evento] ?? [];
    }
}

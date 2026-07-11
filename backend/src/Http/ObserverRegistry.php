<?php

namespace App\Http;

use App\Observers\EventDispatcher;
use App\Observers\NotificadorCitaObserver;
use App\Observers\RegistradorAuditoriaObserver;

/**
 * ObserverRegistry — Registra todos los observadores del sistema
 *
 * Se ejecuta una sola vez al iniciar la aplicación
 */
class ObserverRegistry
{
    private static bool $initialized = false;

    public static function inicializar(): void
    {
        if (self::$initialized) {
            return;
        }

        $dispatcher = EventDispatcher::getInstance();

        // Registrar observadores
        $dispatcher->suscribir(new NotificadorCitaObserver());
        $dispatcher->suscribir(new RegistradorAuditoriaObserver());

        // Aquí se pueden agregar más observadores sin tocar el código existente

        self::$initialized = true;
    }
}

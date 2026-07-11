<?php

namespace App\Services;

use App\Observers\EventDispatcher;

/**
 * ServiceInterface — Clase base mejorada para Service Layer
 *
 * Proporciona:
 * - Acceso centralizado al EventDispatcher
 * - Lazy loading de dependencias
 * - Métodos auxiliares comunes
 */
abstract class BaseService
{
    protected ?EventDispatcher $eventDispatcher = null;

    protected function getEventDispatcher(): EventDispatcher
    {
        if ($this->eventDispatcher === null) {
            $this->eventDispatcher = EventDispatcher::getInstance();
        }

        return $this->eventDispatcher;
    }

    /**
     * Disparar un evento de dominio
     */
    protected function dispatchEvent(\App\Events\EventInterface $event): void
    {
        $this->getEventDispatcher()->disparar($event);
    }
}

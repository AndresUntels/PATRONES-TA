<?php

namespace App\Events;

/**
 * EventInterface — Contrato para todos los eventos del dominio
 *
 * Patrón Observer: Base para eventos que pueden ser observados
 */
interface EventInterface
{
    /**
     * Obtener el nombre del evento
     */
    public function getNombre(): string;

    /**
     * Obtener los datos del evento
     */
    public function getDatos(): array;

    /**
     * Obtener timestamp del evento
     */
    public function getTimestamp(): int;
}

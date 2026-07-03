<?php

namespace App\Observers;

use App\Events\EventInterface;

/**
 * ObserverInterface — Contrato para todos los observadores
 *
 * Patrón Observer: Define cómo los observadores responden a eventos
 */
interface ObserverInterface
{
    /**
     * Ejecutar la acción cuando ocurre el evento
     */
    public function handle(EventInterface $event): void;

    /**
     * Obtener los eventos que este observador está suscrito
     */
    public function suscritosA(): array;
}

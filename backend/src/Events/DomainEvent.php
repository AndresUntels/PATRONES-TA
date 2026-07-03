<?php

namespace App\Events;

/**
 * DomainEvent — Clase base para eventos de dominio
 *
 * Proporciona la estructura común para todos los eventos
 */
abstract class DomainEvent implements EventInterface
{
    protected string $nombre;
    protected array $datos;
    protected int $timestamp;

    public function __construct(string $nombre, array $datos = [])
    {
        $this->nombre = $nombre;
        $this->datos = $datos;
        $this->timestamp = time();
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getDatos(): array
    {
        return $this->datos;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }
}

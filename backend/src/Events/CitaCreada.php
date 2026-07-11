<?php

namespace App\Events;

class CitaCreada extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('cita.creada', $datos);
    }
}

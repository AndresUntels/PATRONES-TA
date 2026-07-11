<?php

namespace App\Events;

class CitaCancelada extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('cita.cancelada', $datos);
    }
}

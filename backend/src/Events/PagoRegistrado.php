<?php

namespace App\Events;

class PagoRegistrado extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('pago.registrado', $datos);
    }
}

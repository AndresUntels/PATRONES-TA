<?php

namespace App\Events;

/**
 * Eventos específicos del dominio
 */

class CitaCreada extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('cita.creada', $datos);
    }
}

class CitaCancelada extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('cita.cancelada', $datos);
    }
}

class PagoRegistrado extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('pago.registrado', $datos);
    }
}

class UsuarioRegistrado extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('usuario.registrado', $datos);
    }
}

<?php

namespace App\Events;

class UsuarioRegistrado extends DomainEvent
{
    public function __construct(array $datos)
    {
        parent::__construct('usuario.registrado', $datos);
    }
}

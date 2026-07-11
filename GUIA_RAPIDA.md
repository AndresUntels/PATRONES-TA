# GUÍA RÁPIDA: Service Layer y Observer Pattern

## TL;DR (Lo más importante)

✅ **Service Layer**: Lógica de negocio centralizada en servicios
✅ **Observer Pattern**: Eventos que disparan observadores automáticamente
✅ **100% Retrocompatible**: Todo funciona como antes, pero mejor

---

## 🚀 Inicio Rápido

### 1. El Sistema ya está funcionando
No necesitas hacer nada. Los observadores se inicializan automáticamente en `FrontController::dispatch()`.

### 2. Ver observadores registrados
```php
// Ir a src/Http/ObserverRegistry.php
// Todos los observadores están registrados allí
```

### 3. Los eventos ocurren automáticamente
Cada vez que ocurre algo importante, se dispara un evento:
- `cita.creada` - Cuando se crea una cita
- `cita.cancelada` - Cuando se cancela una cita  
- `pago.registrado` - Cuando se registra un pago
- `usuario.registrado` - Cuando se registra un usuario

---

## 📦 Agregar un Nuevo Observador (2 minutos)

### Paso 1: Crear la clase

Copia este template en `src/Observers/MiObservador.php`:

```php
<?php

namespace App\Observers;

use App\Events\EventInterface;

class MiObservador implements ObserverInterface
{
    public function suscritosA(): array
    {
        return ['cita.creada']; // Eventos a escuchar
    }

    public function handle(EventInterface $event): void
    {
        $datos = $event->getDatos();
        
        // Tu lógica aquí
        error_log("Observador activado: " . json_encode($datos));
    }
}
```

### Paso 2: Registrarlo

En `src/Http/ObserverRegistry.php`, agregar:

```php
public static function inicializar(): void
{
    $dispatcher = EventDispatcher::getInstance();
    $dispatcher->suscribir(new MiObservador());  // ← Agregar esta línea
}
```

### Listo ✅
Tu observador ahora se ejecutará automáticamente cuando ocurra `cita.creada`.

---

## 📚 Ejemplos Rápidos

### Ejemplo 1: Enviar notificación en Slack
```php
class SlackObserver implements ObserverInterface
{
    public function suscritosA(): array
    {
        return ['cita.creada', 'pago.registrado'];
    }

    public function handle(EventInterface $event): void
    {
        $datos = $event->getDatos();
        
        $mensaje = "Evento: " . $event->getNombre() . "\n" .
                   "Datos: " . json_encode($datos);
        
        // Enviar a Slack
        // $this->slackClient->post($mensaje);
    }
}
```

### Ejemplo 2: Guardar en tabla de auditoría
```php
class AuditoriaObserver implements ObserverInterface
{
    public function suscritosA(): array
    {
        return ['cita.creada', 'cita.cancelada', 'pago.registrado'];
    }

    public function handle(EventInterface $event): void
    {
        $conn = Database::getInstance()->getConnection();
        $stmt = $conn->prepare(
            "INSERT INTO auditoria (evento, datos, timestamp) 
             VALUES (:evento, :datos, :timestamp)"
        );
        
        $stmt->execute([
            ':evento' => $event->getNombre(),
            ':datos' => json_encode($event->getDatos()),
            ':timestamp' => date('Y-m-d H:i:s', $event->getTimestamp()),
        ]);
    }
}
```

### Ejemplo 3: Enviar SMS
```php
class SMSObserver implements ObserverInterface
{
    public function suscritosA(): array
    {
        return ['cita.creada'];
    }

    public function handle(EventInterface $event): void
    {
        $datos = $event->getDatos();
        
        if (!empty($datos['telefono'])) {
            // $this->twilioClient->sendSMS(
            //     $datos['telefono'],
            //     "Tu cita está confirmada para " . $datos['fecha_hora']
            // );
        }
    }
}
```

---

## 🎯 Caso de Uso: Sistema de Puntos

Quiero: Dar puntos al cliente cada vez que paga

**Solución en 2 minutos**:

```php
<?php

namespace App\Observers;

use App\Events\EventInterface;
use App\Database\Database;

class PuntosObserver implements ObserverInterface
{
    public function suscritosA(): array
    {
        return ['pago.registrado'];
    }

    public function handle(EventInterface $event): void
    {
        $datos = $event->getDatos();
        
        // Calcular puntos (1 punto por cada 100 en monto)
        $puntos = intval($datos['monto'] / 100);
        
        if ($puntos > 0) {
            $conn = Database::getInstance()->getConnection();
            $stmt = $conn->prepare(
                "UPDATE clientes SET puntos = puntos + :puntos 
                 WHERE id_cliente = :id_cliente"
            );
            
            $stmt->execute([
                ':puntos' => $puntos,
                ':id_cliente' => $datos['id_cliente'],
            ]);
        }
    }
}
```

Luego registrarlo en `ObserverRegistry::inicializar()` ✅ Listo.

---

## 🔍 Entender el Flujo

### Cuando se crea una cita:

```
1. CitaController::registrar($data)
   │
   └─ CitaService::crear($data)
      ├─ Validar
      ├─ CitaDAO::save($dto)           ← Inserta en BD
      ├─ CorreoService::enviar()       ← Envía correo (fallback)
      └─ dispatchEvent(CitaCreada)     ← Dispara evento
         │
         └─ EventDispatcher::disparar()
            ├─ NotificadorCitaObserver::handle()
            │  └─ Envía correo (redundancia, es seguro)
            └─ RegistradorAuditoriaObserver::handle()
               └─ Registra en log
```

El servicio **no conoce** a los observadores. Solo dispara el evento.
Los observadores **no interfieren** con el flujo principal.

---

## ⚙️ API del EventDispatcher

```php
// Obtener instancia (Singleton)
$dispatcher = EventDispatcher::getInstance();

// Registrar observador
$dispatcher->suscribir(new MiObservador());

// Disparar evento
$dispatcher->disparar(new MiEvento($datos));

// Remover observador (raro)
$dispatcher->desuscribir($observador, 'evento.nombre');

// Debugging: ver observadores de un evento
$obs = $dispatcher->obtenerObservadores('cita.creada');
```

---

## 📊 Ventajas de los Observadores

| Ventaja | Ejemplo |
|---------|---------|
| **Desacoplamiento** | Servicios no conocen quien escucha |
| **Extensibilidad** | Agregar nuevas acciones sin tocar servicios |
| **Mantenibilidad** | Lógica cruzada en un solo lugar |
| **Reutilización** | Un observador para múltiples eventos |
| **Testing** | Fácil de mockear |
| **Tolerancia a Fallos** | Un fallo no afecta otros |

---

## ⚠️ Errores Comunes

### ❌ No registrar el observador
```php
// MALO: El observador existe pero no está registrado
new MiObservador(); // No hace nada

// BIEN: Registrarlo en ObserverRegistry
$dispatcher->suscribir(new MiObservador());
```

### ❌ Olvidar implementar la interfaz
```php
// MALO
class MiObservador { }

// BIEN
class MiObservador implements ObserverInterface { }
```

### ❌ No capturar excepciones
```php
// MALO: Si falla, afecta otros observadores
public function handle(EventInterface $event): void
{
    throw new Exception("Algo falló");
}

// BIEN
public function handle(EventInterface $event): void
{
    try {
        // Tu lógica
    } catch (Exception $e) {
        error_log("Error: " . $e->getMessage());
    }
}
```

---

## 🧪 Testing

### Mock del EventDispatcher
```php
$dispatcherMock = $this->createMock(EventDispatcher::class);
$dispatcherMock->expects($this->once())
    ->method('disparar')
    ->with($this->isInstanceOf(CitaCreada::class));

// Usar en test
```

### Verificar que un observador se ejecutó
```php
$observador = new MiObservador();
$event = new CitaCreada(['id_cita' => 1]);

$observador->handle($event);
// Assert que sucedió algo esperado
```

---

## 📖 Documentación Completa

- **`IMPLEMENTACION_SERVICE_LAYER_OBSERVER.md`** - Detalles técnicos
- **`ARQUITECTURA_PATRONES.md`** - Diagramas completos
- **`RESUMEN_IMPLEMENTACION.md`** - Resumen ejecutivo

---

## 💡 Tips

1. **Nombre de eventos en formato verbo pasado**: `cita.creada`, `pago.registrado`
2. **Un observador puede escuchar múltiples eventos**: `suscritosA()` retorna array
3. **Los datos del evento están disponibles**: `$event->getDatos()`
4. **Siempre maneja errores**: Envuelve en try-catch
5. **Usa error_log() para debugging**: Los logs se guardan en `apache2/error.log`
6. **Los observadores son síncronos**: Se ejecutan inmediatamente (async en futuro)
7. **El EventDispatcher es Singleton**: Siempre la misma instancia

---

## 🎓 Próximos Pasos

1. ✅ Mantén los patrones existentes funcionando
2. ✅ Aprende a crear nuevos observadores (ver ejemplos)
3. ✅ Integra observadores con sistemas externos (Slack, SMS, etc.)
4. ✅ Monitorea los eventos en auditoría
5. ⚠️ Prepárate para observadores asíncronos (próxima fase)

---

**¿Preguntas?** Consulta `ARQUITECTURA_PATRONES.md` para diagramas detallados.

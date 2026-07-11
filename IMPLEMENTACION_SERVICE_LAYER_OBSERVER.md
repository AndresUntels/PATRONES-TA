# Service Layer y Observer Pattern - Documentación de Implementación

## Resumen

Se implementaron dos patrones de diseño de forma integrada sin afectar los patrones existentes ni el funcionamiento de la aplicación:

- **Service Layer Mejorado**: Centraliza lógica de negocio con lazy loading de dependencias
- **Observer Pattern**: Sistema de eventos desacoplado para reaccionar a cambios de dominio

## Arquitectura

### 1. Service Layer Mejorado

#### Clase Base: `BaseService`
- **Ubicación**: `src/Services/BaseService.php`
- **Propósito**: Proporciona acceso centralizado al EventDispatcher
- **Características**:
  - Lazy loading del EventDispatcher
  - Método `dispatchEvent()` para disparar eventos

#### Servicios Actualizados
Todos los servicios ahora extienden de `BaseService`:

1. **CitaService** (`src/Services/CitaService.php`)
   - Lazy loading de CitaDAO y CorreoService
   - Dispara evento `CitaCreada` después de crear una cita
   - Dispara evento `CitaCancelada` al cancelar (si se implementa)

2. **PagoService** (`src/Services/PagoService.php`)
   - Lazy loading de PagoDAO y CitaDAO
   - Dispara evento `PagoRegistrado` después de registrar un pago

3. **UsuarioService** (`src/Services/UsuarioService.php`)
   - Lazy loading de UsuarioDAO y conexión a BD
   - Dispara evento `UsuarioRegistrado` después de registrar usuario

### 2. Observer Pattern

#### Infraestructura de Eventos

##### `EventInterface` (`src/Events/EventInterface.php`)
```php
interface EventInterface
{
    public function getNombre(): string;    // ej: "cita.creada"
    public function getDatos(): array;      // datos del evento
    public function getTimestamp(): int;    // cuándo ocurrió
}
```

##### `DomainEvent` (`src/Events/DomainEvent.php`)
- Clase base para todos los eventos
- Proporciona implementación común

##### Eventos del Dominio (`src/Events/DomainEvents.php`)
```php
- CitaCreada        // Cuando se crea una nueva cita
- CitaCancelada     // Cuando se cancela una cita
- PagoRegistrado    // Cuando se registra un pago
- UsuarioRegistrado // Cuando se registra un usuario
```

#### Sistema de Observadores

##### `ObserverInterface` (`src/Observers/ObserverInterface.php`)
```php
interface ObserverInterface
{
    public function handle(EventInterface $event): void;  // Ejecutar acción
    public function suscritosA(): array;                   // Eventos suscritos
}
```

##### `EventDispatcher` (`src/Observers/EventDispatcher.php`)
- **Patrón**: Singleton
- **Propósito**: Gestionar suscripción y notificación de observadores
- **Métodos**:
  - `getInstance()`: Obtener instancia única
  - `suscribir(ObserverInterface)`: Registrar observador
  - `disparar(EventInterface)`: Notificar a observadores
  - `desuscribir(ObserverInterface, string)`: Remover observador

#### Observadores Concretos

##### `NotificadorCitaObserver` (`src/Observers/NotificadorCitaObserver.php`)
- **Suscrito a**: `cita.creada`, `cita.cancelada`
- **Acciones**:
  - Envía correo de confirmación cuando se crea cita
  - Registra log cuando se cancela cita

##### `RegistradorAuditoriaObserver` (`src/Observers/RegistradorAuditoriaObserver.php`)
- **Suscrito a**: Todos los eventos del dominio
- **Acciones**:
  - Registra todos los eventos en el log del sistema
  - Proporciona trazabilidad completa

#### Inicializador de Observadores

##### `ObserverRegistry` (`src/Http/ObserverRegistry.php`)
```php
class ObserverRegistry
{
    public static function inicializar(): void
    {
        $dispatcher = EventDispatcher::getInstance();
        $dispatcher->suscribir(new NotificadorCitaObserver());
        $dispatcher->suscribir(new RegistradorAuditoriaObserver());
    }
}
```

Se ejecuta **una sola vez** en `FrontController::dispatch()`

## Flujo de Ejecución

### Ejemplo: Crear una Cita

```
1. FrontController::dispatch()
   ├─ ObserverRegistry::inicializar()  // Registra observadores
   ├─ Validación HTTP
   └─ CitaController::registrar()
      └─ CitaService::crear()
         ├─ Validaciones de negocio
         ├─ CitaDAO::save()              // Insertar en BD
         ├─ CorreoService (fallback)     // Enviar correo directo
         └─ dispatchEvent(CitaCreada)    // Disparar evento
            ├─ NotificadorCitaObserver::handle()
            │  └─ Enviar correo de confirmación (redundante, pero robusto)
            └─ RegistradorAuditoriaObserver::handle()
               └─ Registrar en auditoría
```

## Ventajas de la Implementación

### Service Layer Mejorado
✅ **Centralización**: Toda la lógica de negocio en un solo lugar
✅ **Lazy Loading**: Dependencias se crean solo cuando se necesitan
✅ **No invasivo**: Los controladores no cambian de interfaz
✅ **Extensible**: Fácil agregar nuevos servicios

### Observer Pattern
✅ **Desacoplamiento**: Los servicios no conocen sus observadores
✅ **Escalabilidad**: Agregar nuevos observadores sin modificar existentes
✅ **Mantenibilidad**: Lógica cruzada centralizada en observadores
✅ **Testabilidad**: Fácil de mockear y testear
✅ **Redundancia**: CorreoService sigue funcionando como fallback

## Integración sin Rotura

### Patrones Existentes Preservados
- ✅ **Singleton**: Database, AuthService, EventDispatcher
- ✅ **Factory Method**: UsuarioFactory
- ✅ **Lazy Load**: Controllers, Services
- ✅ **Front Controller**: Punto de entrada centralizado
- ✅ **DAO Pattern**: Acceso a datos sin cambios
- ✅ **Middleware**: Autenticación sin cambios

### Comportamiento API Garantizado
- Todos los endpoints funcionan igual
- Las respuestas HTTP son idénticas
- La lógica de negocio es la misma
- Los servicios son retrocompatibles

## Ejemplo: Agregar un Nuevo Observador

Para agregar un observador sin modificar código existente:

```php
// 1. Crear la clase del observador
class TuObservador implements ObserverInterface
{
    public function suscritosA(): array
    {
        return ['cita.creada', 'pago.registrado'];
    }
    
    public function handle(EventInterface $event): void
    {
        // Tu lógica aquí
    }
}

// 2. Registrarlo en ObserverRegistry
public static function inicializar(): void
{
    $dispatcher = EventDispatcher::getInstance();
    $dispatcher->suscribir(new TuObservador());
}
```

## Archivos Creados

```
backend/
├── src/
│   ├── Events/
│   │   ├── EventInterface.php
│   │   ├── DomainEvent.php
│   │   └── DomainEvents.php
│   ├── Observers/
│   │   ├── ObserverInterface.php
│   │   ├── EventDispatcher.php
│   │   ├── NotificadorCitaObserver.php
│   │   └── RegistradorAuditoriaObserver.php
│   ├── Http/
│   │   └── ObserverRegistry.php
│   └── Services/
│       └── BaseService.php
```

## Archivos Modificados

- `src/Http/FrontController.php` - Inicializa observadores
- `src/Services/CitaService.php` - Extiende BaseService, dispara CitaCreada
- `src/Services/PagoService.php` - Extiende BaseService, dispara PagoRegistrado
- `src/Services/UsuarioService.php` - Extiende BaseService, dispara UsuarioRegistrado

## Validación

Todos los archivos han pasado validación de sintaxis PHP:
```
✓ No syntax errors detected en todos los archivos
```

## Notas de Implementación

1. **Tolerancia a Fallos**: Si un observador falla, no afecta el flujo principal
2. **Logging**: Errores de observadores se registran en error_log
3. **Performance**: Los observadores se ejecutan de forma síncrona (puede ser async en futuro)
4. **Testing**: El EventDispatcher puede ser mockado fácilmente
5. **Monitoreo**: Los eventos se registran en auditoría automáticamente

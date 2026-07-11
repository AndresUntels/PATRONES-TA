# Arquitectura de Patrones de Diseño - Proyecto ZAZDENT

## Diagrama General del Flujo

```
┌─────────────────────────────────────────────────────────────────┐
│                         CLIENTE (Angular)                       │
└──────────────────────────┬──────────────────────────────────────┘
                           │ HTTP Request
                           ▼
┌─────────────────────────────────────────────────────────────────┐
│                     public/index.php                            │
│  ┌─────────────────────────────────────────────────────────────┐
│  │  FrontController (FRONT CONTROLLER PATTERN)                 │
│  │  ├─ Punto de entrada único                                  │
│  │  ├─ Enrutamiento centralizado                               │
│  │  ├─ Lazy Load de controladores (LAZY LOAD PATTERN)          │
│  │  └─ ObserverRegistry::inicializar() ◄──────┐               │
│  └─────────────────────────────────────────────────────────────┘
└──────────────────────────┬──────────────────────────────────────┘
                           │
                ┌──────────┴──────────┐
                ▼                     ▼
    ┌──────────────────────┐  ┌──────────────────────┐
    │  AuthController      │  │  CitaController      │
    │  ├─ Lazy Load        │  │  ├─ Lazy Load        │
    │  │  AuthService      │  │  │  CitaService      │
    │  └─ dispatch()       │  │  └─ dispatch()       │
    └──────────────────────┘  └──────────────────────┘
           │                           │
           ▼                           ▼
    ┌──────────────────────┐  ┌──────────────────────┐
    │  AuthService         │  │  CitaService         │
    │  (Singleton)         │  │  ├─ Extends          │
    │  ├─ getInstance()    │  │  │  BaseService      │
    │  └─ Lazy Load DAO    │  │  ├─ Lazy Load        │
    │                      │  │  │  ├─ CitaDAO       │
    │                      │  │  │  └─ CorreoService │
    │                      │  │  ├─ Validaciones     │
    │                      │  │  └─ dispatchEvent()  │
    └──────────────────────┘  └──────────────────────┘
                                       │
                                       ▼
                            ┌──────────────────────┐
                            │  BaseService         │
                            │  ├─ Lazy Load        │
                            │  │  EventDispatcher  │
                            │  └─ dispatchEvent()  │
                            └──────────────────────┘
                                       │
                                       ▼
                            ┌──────────────────────┐
                            │  EventDispatcher     │
                            │  (Singleton)         │
                            │  ├─ suscribir()      │
                            │  ├─ disparar()       │
                            │  └─ observers[]      │
                            └──────────────────────┘
                                       │
                ┌──────────────────────┼──────────────────────┐
                ▼                      ▼                      ▼
    ┌──────────────────────┐ ┌──────────────────────┐ ┌──────────────────────┐
    │  CitaCreada          │ │  NotificadorCita     │ │  Registrador         │
    │  (DomainEvent)       │ │  Observer            │ │  AuditoriaObserver   │
    │  ├─ nombre           │ │  ├─ suscritosA()     │ │  ├─ suscritosA()     │
    │  ├─ datos            │ │  │  ├─ cita.creada   │ │  │  [todos eventos]   │
    │  └─ timestamp        │ │  │  └─ cita.cancelada│ │  ├─ handle()         │
    │                      │ │  ├─ handle()         │ │  └─ registrar log    │
    │                      │ │  │  ├─ Enviar correo │ │                      │
    │                      │ │  │  └─ Notificar     │ │                      │
    │                      │ │  └─ Lazy Load        │ │                      │
    │                      │ │     CorreoService   │ │                      │
    │                      │ │                      │ │                      │
    └──────────────────────┘ └──────────────────────┘ └──────────────────────┘
            │                        │                      │
            └────────┬───────────────┴──────────────────────┘
                     ▼
         (DAO Pattern - Acceso a Datos)
         ┌──────────────────────┐
         │  CitaDAO             │
         │  ├─ getInstance()    │
         │  ├─ save()           │
         │  ├─ findById()       │
         │  └─ updateEstado()   │
         └──────────────────────┘
                     │
                     ▼
         ┌──────────────────────┐
         │  Database (BD)       │
         │  (Singleton)         │
         └──────────────────────┘
```

## Patrones Implementados

### 1. Front Controller
```
Responsabilidad: Punto de entrada único
Ubicación:      src/Http/FrontController.php
├─ dispatch()           → Procesa solicitud
├─ dispatchRoute()      → Enruta a controlador
├─ configureHeaders()   → Configura CORS
├─ normalizePath()      → Normaliza URL
└─ parseInput()         → Parsea entrada

Beneficio: Todas las peticiones pasan por un único punto
```

### 2. Lazy Load
```
Responsabilidad: Crear objetos solo cuando se necesitan
Ubicación:      Controllers, Services
├─ FrontController
│  ├─ getAuthController()        ← Lazy load
│  ├─ getDashboardController()   ← Lazy load
│  ├─ getCitaController()        ← Lazy load
│  └─ getPagoController()        ← Lazy load
├─ AuthController
│  └─ getAuthService()           ← Lazy load
├─ CitaService
│  ├─ getCitaDAO()               ← Lazy load
│  └─ getCorreoService()         ← Lazy load
└─ BaseService
   └─ getEventDispatcher()       ← Lazy load

Beneficio: Menos recursos consumidos en aplicaciones grandes
```

### 3. Service Layer
```
Responsabilidad: Centralizar lógica de negocio
Ubicación:      src/Services/
├─ BaseService              ← Clase base (dispatchEvent)
├─ AuthService (Singleton)  ← Autenticación
├─ CitaService             ← Gestión de citas
├─ PagoService             ← Gestión de pagos
├─ UsuarioService          ← Gestión de usuarios
├─ PacienteService         ← Gestión de pacientes
├─ CorreoService           ← Envío de correos
└─ HistorialMedicoService  ← Historial médico

Beneficio: Lógica desacoplada de HTTP, BD y UI
```

### 4. Observer Pattern
```
Responsabilidad: Reaccionar a cambios sin acoplamiento
Ubicación:      src/Observers/ y src/Events/

Eventos:
├─ CitaCreada          → Se disparó crear cita
├─ CitaCancelada       → Se canceló una cita
├─ PagoRegistrado      → Se registró pago
└─ UsuarioRegistrado   → Se registró usuario

Observadores:
├─ NotificadorCitaObserver    → Envía correos
├─ RegistradorAuditoriaObserver → Registra cambios
└─ [Nuevos observadores sin tocar código existente]

Flujo:
  Servicio → dispatchEvent() → EventDispatcher → Observadores
  
Beneficio: Agregar nuevas acciones sin modificar servicios
```

### 5. Factory Method
```
Responsabilidad: Crear instancias correctas según tipo
Ubicación:      src/Factories/UsuarioFactory.php
├─ crear()         → Crea Usuario, Dentista, Paciente o Admin
└─ crearMultiples() → Crea lista de usuarios

Beneficio: Lógica de creación centralizada
```

### 6. Singleton
```
Responsabilidad: Una única instancia compartida
Ubicación:      Múltiples lugares
├─ Database         → Conexión a BD
├─ AuthService      → Autenticación
└─ EventDispatcher  → Gestor de eventos

Beneficio: Consistencia y control de recursos
```

### 7. DAO Pattern
```
Responsabilidad: Acceso a datos
Ubicación:      src/Repositories/
├─ CitaDAO         → Operaciones con citas
├─ PagoDAO         → Operaciones con pagos
├─ UsuarioDAO      → Operaciones con usuarios
├─ PacienteDAO     → Operaciones con pacientes
└─ [Otros DAOs]

Beneficio: Aislamiento de lógica de acceso a datos
```

### 8. DTO (Data Transfer Object)
```
Responsabilidad: Transferir datos entre capas
Ubicación:      src/DTO/
├─ CitaDTO
├─ PagoDTO
├─ PacienteDTO
└─ HistorialMedicoDTO

Beneficio: Validación y transformación de datos
```

## Arquitectura de Capas

```
┌─────────────────────────────────────┐
│  HTTP Layer (Routing)               │  FrontController
├─────────────────────────────────────┤
│  Controller Layer (Presentación)    │  AuthController, CitaController, etc.
├─────────────────────────────────────┤
│  Service Layer (Lógica Negocio)     │  CitaService, PagoService, etc.
│  + Event System (Observer Pattern)  │  + EventDispatcher, Events, Observers
├─────────────────────────────────────┤
│  Repository Layer (Acceso a Datos)  │  CitaDAO, PagoDAO, etc.
├─────────────────────────────────────┤
│  Model Layer (Entidades)            │  Usuario, Cita, Pago, etc.
├─────────────────────────────────────┤
│  Database Layer                     │  MySQL via PDO
└─────────────────────────────────────┘
```

## Flujo de una Solicitud Completa

### Ejemplo: Crear una Cita

```
1. POST /api/appointments
   └─ FrontController::dispatch()
      ├─ Inicializar observadores
      ├─ Validar headers CORS
      ├─ Parsear JSON
      ├─ Enrutar a CitaController::registrar()
      │
      └─ CitaController::registrar(data)
         └─ CitaService::crear(data)
            ├─ Validar campos requeridos
            ├─ Crear CitaDTO
            ├─ CitaDAO::save(dto)          ← BD INSERT
            ├─ CorreoService::enviar()     ← Fallback
            ├─ dispatchEvent(CitaCreada)
            │  ├─ EventDispatcher::disparar()
            │  │  ├─ NotificadorCitaObserver::handle()
            │  │  │  └─ CorreoService::enviarConfirmacion()
            │  │  └─ RegistradorAuditoriaObserver::handle()
            │  │     └─ error_log()
            │  └─ [Responder a cliente]
            │
            └─ return {success, id, message}

2. Response JSON (200 OK)
   └─ Cliente recibe confirmación
```

## Secuencia de Inicialización

```
index.php
└─ new FrontController()
   └─ dispatch()
      ├─ ObserverRegistry::inicializar()
      │  └─ EventDispatcher::getInstance()
      │     └─ suscribir(NotificadorCitaObserver)
      │     └─ suscribir(RegistradorAuditoriaObserver)
      │
      ├─ configureHeaders()
      ├─ parseInput()
      └─ dispatchRoute()
         └─ Ejecutar controlador apropiado
```

## Garantías de la Implementación

✅ **Retrocompatibilidad**: Todos los endpoints funcionan igual
✅ **No invasividad**: Controladores no conocen observadores
✅ **Escalabilidad**: Fácil agregar nuevos observadores
✅ **Performance**: Lazy loading reduce memoria
✅ **Mantenibilidad**: Código desacoplado y modular
✅ **Testing**: Fácil de mockear y testear
✅ **Tolerancia a Fallos**: Fallos en observadores no afectan solicitud
✅ **Auditoría**: Todos los eventos se registran automáticamente

## Próximas Mejoras Posibles

1. **Observadores Asíncronos**: Usar colas (Redis, RabbitMQ)
2. **Persistencia de Eventos**: Guardar eventos en BD para auditoría
3. **Event Sourcing**: Reconstruir estado desde eventos
4. **Middleware de Autorización**: Mejorar validación de roles
5. **Rate Limiting**: Controlar flujo de solicitudes
6. **Caché**: Implementar cacheo de servicios
7. **Validadores Reutilizables**: Extraer lógica de validación
8. **Transacciones**: Mejorar manejo de transacciones DB

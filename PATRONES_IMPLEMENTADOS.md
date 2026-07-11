# Patrones de diseño implementados en ZAZDENT

Este documento muestra dónde están ubicados los principales patrones de diseño en este proyecto, qué hacen y cómo reconocerlos en el código.

---

## 1. DAO (Data Access Object)

- Ubicación:
  - `backend/src/Repositories/CitaDAO.php`
  - `backend/src/Repositories/PacienteDAO.php`
  - `backend/src/Repositories/UsuarioDAO.php`
  - `backend/src/Repositories/PagoDAO.php`

- Qué hace:
  - Encapsula el acceso a la base de datos.
  - Centraliza las consultas SQL y operaciones CRUD.
  - Separa la lógica de persistencia de la lógica de negocio.

- Cómo reconocerlo:
  - Clases ubicadas en la carpeta `Repositories`.
  - Nombres que terminan en `DAO`.
  - Uso de `PDO`, `prepare()`, `execute()` y consultas SQL.

---

## 2. Factory Method

- Ubicación:
  - `backend/src/Factories/UsuarioFactory.php`

- Qué hace:
  - Crea instancias de objetos según una condición (por ejemplo, el rol del usuario).
  - Evita que el código cliente tenga que decidir manualmente qué clase instanciar.

- Cómo reconocerlo:
  - Métodos como `crear()` o `crearMultiples()`.
  - Un mapa de reglas o `switch` que decide qué clase devolver.
  - Uso de `new $clase(...)` o un `ROLE_MAP`.

---

## 3. DTO (Data Transfer Object)

- Ubicación:
  - `backend/src/DTO/CitaDTO.php`
  - `backend/src/DTO/PacienteDTO.php`
  - `backend/src/DTO/PagoDTO.php`
  - `backend/src/DTO/HistorialMedicoDTO.php`

- Qué hace:
  - Transporta datos entre capas del sistema.
  - Mantiene el intercambio de información más claro y tipado.
  - No contiene lógica de negocio compleja.

- Cómo reconocerlo:
  - Clases en la carpeta `DTO`.
  - Propiedades públicas simples y métodos como `fromArray()` y `toArray()`.
  - Enfoque en “transportar datos”, no en “hacer lógica”.

---

## 4. MVC (Model-View-Controller)

- Ubicación:
  - `backend/src/Controllers/`
  - `backend/src/Models/`
  - `backend/src/Views/`

- Qué hace:
  - Separa la lógica de negocio, la interfaz y el control del flujo.
  - Los controladores reciben peticiones HTTP.
  - Los modelos representan entidades o reglas de negocio.
  - Las vistas muestran información.

- Cómo reconocerlo:
  - Carpeta `Controllers` con clases tipo `*Controller`.
  - Carpeta `Models` con entidades como `Usuario`, `Paciente`, `Dentista`.
  - Carpeta `Views` con plantillas o layouts para renderizar contenido.

---

## 5. Singleton

- Ubicación:
  - `backend/src/Database/Database.php`
  - `backend/src/Observers/EventDispatcher.php`

- Qué hace:
  - Garantiza que exista una única instancia de un componente central.
  - Evita múltiples conexiones o múltiples dispatchers duplicados.

- Cómo reconocerlo:
  - Propiedad estática privada (`private static $instance`).
  - Método estático `getInstance()`.
  - Constructor privado (`private function __construct()`).

---

## 6. Template View

- Ubicación:
  - `backend/src/Views/TemplateView.php`
  - `backend/src/Views/emails/confirmacion_cita.php`
  - `backend/src/Views/layouts/mail_layout.php`

- Qué hace:
  - Renderiza plantillas HTML o correo con datos inyectados.
  - Permite separar la presentación del contenido y el diseño.

- Cómo reconocerlo:
  - Clases o archivos con nombres tipo `TemplateView` o `layout`.
  - Métodos como `render()` y `setLayout()`.
  - Uso de `include`, `ob_start()` y variables inyectadas desde un array.

---

## 7. Lazy Load (Carga diferida)

- Ubicación:
  - `frontend/src/app/app.routes.ts`
  - `frontend/src/app/pages/...`

- Qué hace:
  - Carga módulos o componentes solo cuando se necesita.
  - Mejora el rendimiento inicial de la aplicación.

- Cómo reconocerlo:
  - Uso de `loadComponent: () => import(...)` en las rutas Angular.
  - Carga bajo demanda de chunks en la aplicación.
  - También se observa en forma parcial en servicios que se crean solo cuando se usan.

---

## 8. Front Controller

- Ubicación:
  - `backend/public/index.php`
  - `backend/src/Http/FrontController.php`

- Qué hace:
  - Actúa como un único punto de entrada para todas las solicitudes HTTP.
  - Recibe la ruta, la interpreta y la despacha al controlador correcto.

- Cómo reconocerlo:
  - Un único archivo de entrada (`index.php`) que invoca a `FrontController`.
  - Métodos como `dispatch()` y lógica para decidir según `REQUEST_URI`.
  - Rutas como `/api/appointments`, `/api/users`, `/api/auth/login` resueltas aquí.

---

## 9. Service Layer

- Ubicación:
  - `backend/src/Services/CitaService.php`
  - `backend/src/Services/PagoService.php`
  - `backend/src/Services/UsuarioService.php`
  - `backend/src/Services/AuthService.php`

- Qué hace:
  - Contiene la lógica de negocio del sistema.
  - Evita que los controladores se llenen de reglas complejas.
  - Coordina clases DAO, validaciones y eventos.

- Cómo reconocerlo:
  - Clases ubicadas en la carpeta `Services`.
  - Los controladores llaman a estos servicios, no hacen toda la lógica ellos.
  - Métodos como `crear()`, `listar()`, `registrar()`, `cambiarEstado()`.

---

## 10. Observer

- Ubicación:
  - `backend/src/Observers/EventDispatcher.php`
  - `backend/src/Observers/NotificadorCitaObserver.php`
  - `backend/src/Observers/RegistradorAuditoriaObserver.php`
  - `backend/src/Observers/ObserverInterface.php`
  - `backend/src/Http/ObserverRegistry.php`
  - `backend/src/Services/BaseService.php`

- Qué hace:
  - Permite reaccionar automáticamente a eventos del sistema.
  - Desacopla el origen del evento de los componentes que deben responder a él.
  - Ejemplo: al crear una cita, se pueden disparar acciones adicionales como auditoría o notificación.

- Cómo reconocerlo:
  - Métodos como `suscribir()`, `handle()` y `suscritosA()`.
  - Clases que implementan `ObserverInterface`.
  - Uso de un dispatcher que recibe eventos como `CitaCreada` o `CitaCancelada`.

---

## Resumen rápido para identificar patrones en este proyecto

- Si ves clases en `Repositories` con SQL y `PDO` → DAO.
- Si ves una clase que crea objetos según reglas → Factory Method.
- Si ves clases en `DTO` con `fromArray()` y `toArray()` → DTO.
- Si ves carpetas `Controllers`, `Models`, `Views` separadas → MVC.
- Si ves `getInstance()` y constructor privado → Singleton.
- Si ves `render()`, `setLayout()` o plantillas con layouts → Template View.
- Si ves `loadComponent: () => import(...)` → Lazy Load.
- Si ves un único punto de entrada y rutas despachadas → Front Controller.
- Si ves lógica de negocio en `Services` y controladores delegando → Service Layer.
- Si ves `ObserverInterface`, `handle()` y un dispatcher → Observer.

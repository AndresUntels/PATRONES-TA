/// <reference types="cypress" />

describe('Smoke Testing - Pantalla de Login', () => {

  beforeEach(() => {
    cy.visit('http://localhost:4200/login')
  })

  it('1. Debería comprobar que todos los elementos visuales críticos estén visibles', () => {
    // Contenedores principales
    cy.get('.card-body').should('be.visible')
    cy.get('.text-center.mb-5').should('be.visible')

    // Textos de bienvenida
    cy.get('.text-center.mb-5 > .fw-bold').should('be.visible').and('have.text', 'Bienvenido')
    cy.get('.text-center.mb-5 > .text-muted').should('be.visible')

    // Formulario e Inputs
    cy.get('.needs-validation').should('be.visible')
    cy.get('.mb-4 > .form-label').should('be.visible').and('have.text', 'Usuario')
    cy.get('.mb-5 > .form-label').should('be.visible').and('have.text', 'Contraseña')

    // Campos de texto: usuario y contraseña
    cy.get('.mb-4 > .input-group > .form-control')
      .should('be.visible')
      .and('have.value', '')

    cy.get('.mb-5 > .input-group > .form-control')
      .should('be.visible')
      .and('have.value', '')

    // Iconos de los inputs
    cy.get('[name="user"]').should('be.visible')
    cy.get('[name="lock"]').should('be.visible')

    // Textos inferiores de problemas
    cy.get('.mt-5 > .text-muted').should('be.visible')
    cy.get('.mt-5 > .text-primary').should('be.visible')

    // Botón de inicio de sesión (Debe iniciar bloqueado)
    cy.get('.btn-primary').should('be.visible').and('be.disabled')
  })

    // ==========================================
  // PRUEBA 2: ENLACE DE SOPORTE
  // ==========================================
  it('2. Debería comprobar que el enlace de soporte esté disponible para hacer clic', () => {
    cy.get('.mt-5 > .text-primary')
      .should('be.visible')
      .and('not.be.disabled')
  })

// ==========================================
  // PRUEBA 3: MOSTRAR / OCULTAR CONTRASEÑA
  // ==========================================
  it('3. Debería alternar la visibilidad de la contraseña al presionar el icono del ojo', () => {
    const inputPassword = '.mb-5 > .input-group > .form-control'

    // 1. Escribimos la contraseña para poder ver el efecto visualmente
    cy.get(inputPassword).type('administrador')

    // Por defecto el input debe ocultar el texto (tipo password)
    cy.get(inputPassword).should('have.attr', 'type', 'password')

    // Hacemos clic en el contenedor/botón del ojo
    cy.get('.input-group > .btn').click()

    // Ahora el texto debe ser visible (tipo text) y mantener el valor escrito
    cy.get(inputPassword)
      .should('have.attr', 'type', 'text')
      .and('have.value', 'administrador')

    // Si volvemos a hacer clic, debería ocultarse de nuevo
    cy.get('.input-group > .btn').click()
    cy.get(inputPassword).should('have.attr', 'type', 'password')
  })

  // ==========================================
  // PRUEBA 4: INTENTO DE LOGIN FALLIDO (SweetAlert2)
  // ==========================================
  it('4. Debería mostrar la alerta de error al ingresar credenciales incorrectas', () => {
    // Ingresamos datos erróneos
    cy.get('.mb-4 > .input-group > .form-control').type('admin')
    cy.get('.mb-5 > .input-group > .form-control').type('123456789')

    // El botón se habilita y hacemos clic
    cy.get('.btn-primary').should('not.be.disabled').click()

    // --- VALIDACIONES DE SWEETALERT2 ---
    // Verificar que aparece el contenedor de la alerta
    cy.get('.swal2-popup').should('be.visible')

    // Verificar que muestra el icono de la X de error
    cy.get('.swal2-x-mark').should('be.visible')

    // Verificar que el título de la alerta dice "error"
    cy.get('#swal2-title').should('be.visible').and('contain.text', 'Error')

    // Hacer clic en el botón de OK para cerrar la alerta
    cy.get('.swal2-confirm').should('be.visible').click()

    // Verificar que la alerta desapareció de la pantalla
    cy.get('.swal2-popup').should('not.exist')
  })

  // ==========================================
  // PRUEBA 5: INTENTO DE LOGIN EXITOSO
  // ==========================================
  it('5. Debería permitir el inicio de sesión con las credenciales correctas', () => {
    // Ingresar credenciales válidas
    cy.get('.mb-4 > .input-group > .form-control').type('admin01')
    cy.get('.mb-5 > .input-group > .form-control').type('administrador')

    // El botón debe estar habilitado tras escribir en ambos campos
    cy.get('.btn-primary').should('not.be.disabled').click()

    // Verificación final del login (Por ejemplo, comprobar que la URL cambió e ingresó al sistema)
    // Descomenta la siguiente línea si tu sistema redirige a una página tras loguearte:
    // cy.url().should('not.include', '/login')
  })
})
describe('Login', () => {
  beforeEach(() => {
    cy.visit('/login')
  })

  it('debería cargar la página de login', () => {
    cy.contains('Bienvenido').should('be.visible')
    cy.contains('Iniciar Sesión').should('be.visible')
  })

  it('debería mostrar el botón deshabilitado si los campos están vacíos', () => {
    cy.get('button[type="submit"]').should('be.disabled')
  })

  it('debería habilitar el botón al llenar usuario y contraseña', () => {
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').should('not.be.disabled')
  })

  it('debería iniciar sesión con credenciales correctas', () => {
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').click()

    // ajusta según a dónde redirige realmente (dashboard es "Solo Admin" según tus rutas)
    cy.url().should('include', '/app/dashboard')
  })

  it('debería mostrar error con credenciales incorrectas', () => {
    cy.get('input[formcontrolname="username"]').type('usuarioInvalido@test.com')
    cy.get('input[formcontrolname="password"]').type('claveInvalida')
    cy.get('button[type="submit"]').click()

    // ajusta este texto según el mensaje real que muestre tu app
    cy.contains('Credenciales incorrectas.').should('be.visible')
  })

  it('debería alternar visibilidad de contraseña al hacer clic en el ícono del ojo', () => {
    cy.get('input[formcontrolname="password"]').should('have.attr', 'type', 'password')
    cy.get('button[type="button"]').click()
    cy.get('input[formcontrolname="password"]').should('have.attr', 'type', 'text')
  })
})
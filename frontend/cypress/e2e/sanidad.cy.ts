describe('Pruebas de Sanidad - ZAZDENT', () => {

  it('la aplicación carga correctamente (landing page)', () => {
    cy.visit('/')
    cy.get('body').should('be.visible')
  })

  it('la página de login carga sin errores', () => {
    cy.visit('/login')
    cy.get('form').should('exist')
    cy.get('input[formcontrolname="username"]').should('be.visible')
    cy.get('input[formcontrolname="password"]').should('be.visible')
    cy.get('button[type="submit"]').should('exist')
  })

  it('se puede iniciar sesión correctamente con credenciales válidas', () => {
    cy.visit('/login')
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').click()

    // confirma que salió del login (sanidad = solo verificar que "no está roto")
    cy.url().should('include', '/app')
  })

  it('el dashboard carga sin errores tras el login (rol Admin)', () => {
    cy.visit('/login')
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').click()

    cy.url().should('include', '/app/dashboard')
    cy.get('body').should('be.visible')
  })

  it('el módulo de usuarios carga sin errores (rol Admin)', () => {
    cy.visit('/login')
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').click()

    cy.visit('/app/users')
    cy.get('body').should('be.visible')
    cy.url().should('include', '/app/users')
  })

  it('el módulo de citas (appointments) carga sin errores (rol Admin)', () => {
    cy.visit('/login')
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').click()

    cy.visit('/app/appointments')
    cy.get('body').should('be.visible')
    cy.url().should('include', '/app/appointments')
  })

  it('el módulo de pagos (payments) carga sin errores (rol Admin)', () => {
    cy.visit('/login')
    cy.get('input[formcontrolname="username"]').type('admin@clinicadental.com')
    cy.get('input[formcontrolname="password"]').type('123456')
    cy.get('button[type="submit"]').click()

    cy.visit('/app/payments')
    cy.get('body').should('be.visible')
    cy.url().should('include', '/app/payments')
  })

  it('una ruta inexistente redirige correctamente (sin romper la app)', () => {
    cy.visit('/ruta-que-no-existe', { failOnStatusCode: false })
    // según tu routes.ts, el wildcard "**" redirige a la raíz
    cy.url().should('include', '/')
  })

})
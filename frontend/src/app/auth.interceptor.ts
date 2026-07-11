import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { AuthService } from './services/auth.service';
import { catchError, throwError } from 'rxjs';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const authService = inject(AuthService);

  return next(req).pipe(
    catchError((error) => {
      // Si recibimos 401 Unauthorized y no es en la ruta del login, cerramos sesión
      if (error.status === 401 && 
        !req.url.includes('/auth/login') && 
        !req.url.includes('/auth/logout') && 
        !req.url.includes('/auth/me')) {
        authService.logout();
      }
      return throwError(() => error);
    })
  );
};

import { environment } from '../../environments/environment';
import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { Appointment } from '../models/appointment.model';

@Injectable({
  providedIn: 'root'
})
export class AppointmentService {
  private readonly API_URL = `${environment.apiUrl}/appointments`;
  private readonly BULK_URL = `${environment.apiUrl}/bulk/all`;

  constructor(private http: HttpClient) {}

  /**
   * Devuelve la lista de citas. Ahora reutiliza el endpoint bulk para traer todas las colecciones
   * en una sola petición y mapea a las citas, evitando múltiples endpoints separados.
   */
  getAppointments(): Observable<Appointment[]> {
    return this.http.get<any>(this.BULK_URL, { withCredentials: true }).pipe(
      map(res => res?.citas || [])
    );
  }

  createAppointment(data: any): Observable<any> {
    return this.http.post(this.API_URL, data, { withCredentials: true });
  }

  updateStatus(id: number, estado: string): Observable<any> {
    return this.http.put(`${this.API_URL}/${id}/status`, { estado }, { withCredentials: true });
  }

  deleteAppointment(id: number): Observable<any> {
    return this.http.delete(`${this.API_URL}/${id}`, { withCredentials: true });
  }

  // Helper endpoints for form dropdowns
  getCatalogos(): Observable<any> {
    return this.http.get<any>(`${environment.apiUrl}/catalogos`, { withCredentials: true });
  }

  getPacientes(): Observable<any[]> {
    return this.http.get<any[]>(`${environment.apiUrl}/pacientes`, { withCredentials: true });
  }

  getDentistas(): Observable<any[]> {
    return this.http.get<any[]>(`${environment.apiUrl}/dentistas`, { withCredentials: true });
  }

  getTratamientos(): Observable<any[]> {
    return this.http.get<any[]>(`${environment.apiUrl}/tratamientos`, { withCredentials: true });
  }

  /**
   * Obtener PDF de una cita como Blob para descarga.
   */
  getAppointmentPdf(id: number) {
    return this.http.get(`${environment.apiUrl}/appointments/${id}/pdf`, { responseType: 'blob', withCredentials: true });
  }

  /**
   * Obtener PDF que contiene todas las citas como Blob.
   */
  getAllAppointmentsPdf() {
    return this.http.get(`${environment.apiUrl}/appointments/all/pdf`, { responseType: 'blob', withCredentials: true });
  }
}


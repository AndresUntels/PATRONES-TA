import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../environments/environment';
import { Observable } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class BulkService {
  private readonly API_URL = `${environment.apiUrl}/bulk/all`;

  constructor(private http: HttpClient) {}

  getInitialData(): Observable<any> {
    return this.http.get<any>(this.API_URL, { withCredentials: true });
  }
}

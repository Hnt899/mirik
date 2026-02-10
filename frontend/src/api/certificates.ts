import { apiClient } from './client'

/**
 * Типы для сертификатов
 */
export interface GlassManufacturerCertificate {
  id?: number
  manufacturer_name: string
  certificate: string
}

export interface Certificate {
  id: number
  name: string
  total_glass_certificate?: string | null
  other_materials_teakol_id?: string | null
  other_materials_butyl_id?: string | null
  other_materials_sito_id?: string | null
  other_materials_frame_id?: string | null
  float_certificates?: GlassManufacturerCertificate[]
  energo_certificates?: GlassManufacturerCertificate[]
  multi_certificates?: GlassManufacturerCertificate[]
  tonir_certificates?: GlassManufacturerCertificate[]
}

export interface CertificateResponse {
  success: boolean
  data: Certificate
  message?: string
  errors?: Record<string, string[]>
}

export interface CertificatesResponse {
  success: boolean
  data: Certificate[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreateCertificateData {
  name: string
  total_glass_certificate?: string
  other_materials_teakol_id?: string
  other_materials_butyl_id?: string
  other_materials_sito_id?: string
  other_materials_frame_id?: string
  float_certificates?: GlassManufacturerCertificate[]
  energo_certificates?: GlassManufacturerCertificate[]
  multi_certificates?: GlassManufacturerCertificate[]
  tonir_certificates?: GlassManufacturerCertificate[]
}

/**
 * API для работы с сертификатами
 */
export const certificatesApi = {
  /**
   * Получить список сертификатов
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<CertificatesResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<CertificatesResponse>(`/certificates?${params.toString()}`)
  },

  /**
   * Получить сертификат по ID
   */
  get: async (id: number): Promise<CertificateResponse> => {
    return apiClient.get<CertificateResponse>(`/certificates/${id}`)
  },

  /**
   * Создать новый сертификат
   */
  create: async (data: CreateCertificateData): Promise<CertificateResponse> => {
    return apiClient.post<CertificateResponse>('/certificates/create', data)
  },

  /**
   * Обновить сертификат
   */
  update: async (id: number, data: Partial<CreateCertificateData>): Promise<CertificateResponse> => {
    return apiClient.put<CertificateResponse>(`/certificates/${id}/update`, data)
  },

  /**
   * Удалить сертификат
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/certificates/${id}/delete`)
  },

  /**
   * Загрузить файл сертификата
   */
  uploadFile: async (file: File): Promise<{ success: boolean; fileName: string; originalName: string; message?: string }> => {
    return apiClient.uploadFile<{ success: boolean; fileName: string; originalName: string; message?: string }>('/certificates/upload-file', file)
  },

  /**
   * Скачать файл сертификата
   */
  downloadFile: async (fileName: string): Promise<Blob> => {
    const { API_CONFIG } = await import('./config')
    const response = await fetch(`${API_CONFIG.baseURL}/certificates/download-file/${encodeURIComponent(fileName)}`, {
      method: 'GET',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
      },
    })

    if (!response.ok) {
      throw new Error('Ошибка скачивания файла')
    }

    return response.blob()
  },
}

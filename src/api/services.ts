import { apiClient } from './client'

/**
 * Типы для сервисов
 */
export interface Service {
  id: number
  name: string
}

export interface ServicesResponse {
  success: boolean
  data: Service[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface ServiceResponse {
  success: boolean
  message?: string
  data: Service
  errors?: Record<string, string[]>
}

export interface CreateServiceData {
  name: string
}

/**
 * API для работы с услугами
 */
export const servicesApi = {
  /**
   * Получить список услуг
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<ServicesResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<ServicesResponse>(`/services?${params.toString()}`)
  },

  /**
   * Получить услугу по ID
   */
  get: async (id: number): Promise<ServiceResponse> => {
    return apiClient.get<ServiceResponse>(`/services/${id}`)
  },

  /**
   * Создать новую услугу
   */
  create: async (data: CreateServiceData): Promise<ServiceResponse> => {
    return apiClient.post<ServiceResponse>('/services/create', data)
  },

  /**
   * Обновить услугу
   */
  update: async (id: number, data: Partial<CreateServiceData>): Promise<ServiceResponse> => {
    return apiClient.put<ServiceResponse>(`/services/${id}/update`, data)
  },

  /**
   * Удалить услугу
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/services/${id}/delete`)
  },
}

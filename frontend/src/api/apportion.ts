import { apiClient } from './client'

/**
 * Типы для расклада
 */
export interface ApportionDetail {
  id?: number
  detail_name: string
  measure_unit: number // 1=шт, 2=пара, 3=погонный метр
  price: number
}

export interface Apportion {
  id: number
  name: string
  unit: string
  cost: number
  details?: ApportionDetail[]
}

export interface ApportionResponse {
  success: boolean
  data: Apportion
  message?: string
  errors?: Record<string, string[]>
}

export interface ApportionsResponse {
  success: boolean
  data: Apportion[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreateApportionData {
  name: string
  unit?: string
  cost?: number
  details?: ApportionDetail[]
}

/**
 * API для работы с раскладом
 */
export const apportionApi = {
  /**
   * Получить список раскладов
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<ApportionsResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<ApportionsResponse>(`/apportion?${params.toString()}`)
  },

  /**
   * Получить расклад по ID
   */
  get: async (id: number): Promise<ApportionResponse> => {
    return apiClient.get<ApportionResponse>(`/apportion/${id}`)
  },

  /**
   * Создать новый расклад
   */
  create: async (data: CreateApportionData): Promise<ApportionResponse> => {
    return apiClient.post<ApportionResponse>('/apportion/create', data)
  },

  /**
   * Обновить расклад
   */
  update: async (id: number, data: Partial<CreateApportionData>): Promise<ApportionResponse> => {
    return apiClient.put<ApportionResponse>(`/apportion/${id}/update`, data)
  },

  /**
   * Удалить расклад
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/apportion/${id}/delete`)
  },
}

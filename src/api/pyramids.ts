import { apiClient } from './client'

/**
 * Типы для пирамид
 */
export interface Pyramid {
  id: number
  name: string
  symbol_code: string
  length?: number | null
  width?: number | null
  count?: number | null
}

export interface PyramidResponse {
  success: boolean
  data: Pyramid
  message?: string
  errors?: Record<string, string[]>
}

export interface PyramidsResponse {
  success: boolean
  data: Pyramid[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreatePyramidData {
  name: string
  symbol_code: string
  length?: number
  width?: number
  count?: number
}

/**
 * API для работы с пирамидами
 */
export const pyramidsApi = {
  /**
   * Получить список пирамид
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<PyramidsResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<PyramidsResponse>(`/pyramids?${params.toString()}`)
  },

  /**
   * Получить пирамиду по ID
   */
  get: async (id: number): Promise<PyramidResponse> => {
    return apiClient.get<PyramidResponse>(`/pyramids/${id}`)
  },

  /**
   * Создать новую пирамиду
   */
  create: async (data: CreatePyramidData): Promise<PyramidResponse> => {
    return apiClient.post<PyramidResponse>('/pyramids/create', data)
  },

  /**
   * Обновить пирамиду
   */
  update: async (id: number, data: Partial<CreatePyramidData>): Promise<PyramidResponse> => {
    return apiClient.put<PyramidResponse>(`/pyramids/${id}/update`, data)
  },

  /**
   * Удалить пирамиду
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/pyramids/${id}/delete`)
  },
}

import { apiClient } from './client'

/**
 * Типы для стекол
 */
export interface Glass {
  id: number
  name: string
  thickness?: number | null
  weight?: number | null
  waste_ratio?: number | null
  li_opt_name?: string | null
  triplex: number
  in_report: number
}

export interface GlassResponse {
  success: boolean
  data: Glass
  message?: string
  errors?: Record<string, string[]>
}

export interface GlassesResponse {
  success: boolean
  data: Glass[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreateGlassData {
  name: string
  thickness?: number
  weight?: number
  waste_ratio?: number
  li_opt_name?: string
  triplex?: number
  in_report?: number
}

/**
 * API для работы со стеклами
 */
export const glassApi = {
  /**
   * Получить список стекол
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<GlassesResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<GlassesResponse>(`/glass?${params.toString()}`)
  },

  /**
   * Получить стекло по ID
   */
  get: async (id: number): Promise<GlassResponse> => {
    return apiClient.get<GlassResponse>(`/glass/${id}`)
  },

  /**
   * Создать новое стекло
   */
  create: async (data: CreateGlassData): Promise<GlassResponse> => {
    return apiClient.post<GlassResponse>('/glass/create', data)
  },

  /**
   * Обновить стекло
   */
  update: async (id: number, data: Partial<CreateGlassData>): Promise<GlassResponse> => {
    return apiClient.put<GlassResponse>(`/glass/${id}/update`, data)
  },

  /**
   * Удалить стекло
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/glass/${id}/delete`)
  },
}

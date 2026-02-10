import { apiClient } from './client'

/**
 * Типы для рамок
 */
export interface Frame {
  id: number
  name: string
  thickness?: number | null
  weight?: number | null
  sieve?: number | null
  theokol?: number | null
  butyl?: number | null
}

export interface FrameResponse {
  success: boolean
  data: Frame
  message?: string
  errors?: Record<string, string[]>
}

export interface FramesResponse {
  success: boolean
  data: Frame[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreateFrameData {
  name: string
  thickness?: number
  weight?: number
  sieve?: number
  theokol?: number
  butyl?: number
}

/**
 * API для работы с рамками
 */
export const framesApi = {
  /**
   * Получить список рамок
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<FramesResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<FramesResponse>(`/frames?${params.toString()}`)
  },

  /**
   * Получить рамку по ID
   */
  get: async (id: number): Promise<FrameResponse> => {
    return apiClient.get<FrameResponse>(`/frames/${id}`)
  },

  /**
   * Создать новую рамку
   */
  create: async (data: CreateFrameData): Promise<FrameResponse> => {
    return apiClient.post<FrameResponse>('/frames/create', data)
  },

  /**
   * Обновить рамку
   */
  update: async (id: number, data: Partial<CreateFrameData>): Promise<FrameResponse> => {
    return apiClient.put<FrameResponse>(`/frames/${id}/update`, data)
  },

  /**
   * Удалить рамку
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/frames/${id}/delete`)
  },
}

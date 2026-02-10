import { apiClient } from './client'

/**
 * Типы для прочих материалов
 */
export interface OtherMaterial {
  id: number
  title?: string | null
  frame_id?: number | null
  glass_id?: number | null
  corners: number
  butyl: number
  stoppers: number
  percentage_waste: number
  frame_name?: string | null
  glass_name?: string | null
}

export interface OtherMaterialResponse {
  success: boolean
  data: OtherMaterial
  message?: string
  errors?: Record<string, string[]>
}

export interface OtherMaterialsResponse {
  success: boolean
  data: OtherMaterial[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreateOtherMaterialData {
  title?: string
  frame_id?: number
  glass_id?: number
  corners?: number
  butyl?: number
  stoppers?: number
  percentage_waste?: number
}

/**
 * API для работы с прочими материалами
 */
export const otherMaterialsApi = {
  /**
   * Получить список прочих материалов
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<OtherMaterialsResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<OtherMaterialsResponse>(`/other-materials?${params.toString()}`)
  },

  /**
   * Получить прочий материал по ID
   */
  get: async (id: number): Promise<OtherMaterialResponse> => {
    return apiClient.get<OtherMaterialResponse>(`/other-materials/${id}`)
  },

  /**
   * Создать новый прочий материал
   */
  create: async (data: CreateOtherMaterialData): Promise<OtherMaterialResponse> => {
    return apiClient.post<OtherMaterialResponse>('/other-materials/create', data)
  },

  /**
   * Обновить прочий материал
   */
  update: async (id: number, data: Partial<CreateOtherMaterialData>): Promise<OtherMaterialResponse> => {
    return apiClient.put<OtherMaterialResponse>(`/other-materials/${id}/update`, data)
  },

  /**
   * Удалить прочий материал
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/other-materials/${id}/delete`)
  },
}

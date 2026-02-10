import { apiClient } from './client'

/**
 * Типы для территориальных групп
 */
export interface PyramidInfo {
  id: number
  name: string
  symbol_code: string
}

export interface TerritorialGroup {
  id: number
  name: string
  symbol_code: string
  location?: string | null
  all_piramids: number // 0 or 1
  pyramids: number[] // Массив ID пирамид
  pyramids_data?: PyramidInfo[] // Полная информация о пирамидах
}

export interface TerritorialGroupResponse {
  success: boolean
  data: TerritorialGroup
  message?: string
  errors?: Record<string, string[]>
}

export interface TerritorialGroupsResponse {
  success: boolean
  data: TerritorialGroup[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface CreateTerritorialGroupData {
  name: string
  symbol_code: string
  location?: string
  all_piramids?: number // 0 or 1
  pyramids?: number[] // Массив ID пирамид
}

/**
 * API для работы с территориальными группами
 */
export const groupsApi = {
  /**
   * Получить список территориальных групп
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<TerritorialGroupsResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<TerritorialGroupsResponse>(`/groups?${params.toString()}`)
  },

  /**
   * Получить территориальную группу по ID
   */
  get: async (id: number): Promise<TerritorialGroupResponse> => {
    return apiClient.get<TerritorialGroupResponse>(`/groups/${id}`)
  },

  /**
   * Создать новую территориальную группу
   */
  create: async (data: CreateTerritorialGroupData): Promise<TerritorialGroupResponse> => {
    return apiClient.post<TerritorialGroupResponse>('/groups/create', data)
  },

  /**
   * Обновить территориальную группу
   */
  update: async (id: number, data: Partial<CreateTerritorialGroupData>): Promise<TerritorialGroupResponse> => {
    return apiClient.put<TerritorialGroupResponse>(`/groups/${id}/update`, data)
  },

  /**
   * Удалить территориальную группу
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/groups/${id}/delete`)
  },
}

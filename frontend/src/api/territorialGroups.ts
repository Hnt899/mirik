import { apiClient } from './client'

/**
 * Типы для территориальных групп
 */
export interface TerritorialGroup {
  ID: number
  Name: string
  SymbolCode?: string
  Location?: string
}

/**
 * API для работы с территориальными группами
 */
export const territorialGroupsApi = {
  /**
   * Получить список всех территориальных групп
   */
  getAll: async (): Promise<TerritorialGroup[]> => {
    return apiClient.get<TerritorialGroup[]>('/territorial-groups')
  },

  /**
   * Получить территориальную группу по ID
   */
  getById: async (id: number): Promise<TerritorialGroup> => {
    return apiClient.get<TerritorialGroup>(`/territorial-groups/${id}`)
  },
}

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
    try {
      // Используем /groups API, который возвращает правильный формат с пагинацией
      const response = await apiClient.get<{ success: boolean; data: any[]; pagination?: any }>('/groups?pageSize=1000')
      
      // Если ответ в формате { success, data }, возвращаем data
      if (response && typeof response === 'object' && 'data' in response && Array.isArray(response.data)) {
        return response.data.map((g: any) => ({
          ID: g.id ?? g.ID ?? 0,
          Name: g.name ?? g.Name ?? '',
          SymbolCode: g.symbol_code ?? g.SymbolCode,
          Location: g.location ?? g.Location,
        }))
      }
      
      // Если ответ уже массив, возвращаем как есть
      if (Array.isArray(response)) {
        return response.map((g: any) => ({
          ID: g.id ?? g.ID ?? 0,
          Name: g.name ?? g.Name ?? '',
          SymbolCode: g.symbol_code ?? g.SymbolCode,
          Location: g.location ?? g.Location,
        }))
      }
      
      console.warn('Неожиданный формат ответа от API территориальных групп:', response)
      return []
    } catch (error) {
      console.error('Ошибка загрузки территориальных групп:', error)
      return []
    }
  },

  /**
   * Получить территориальную группу по ID
   */
  getById: async (id: number): Promise<TerritorialGroup> => {
    return apiClient.get<TerritorialGroup>(`/territorial-groups/${id}`)
  },
}

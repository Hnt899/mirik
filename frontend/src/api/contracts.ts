import { apiClient } from './client'

/**
 * Типы для договоров
 */
export interface Contract {
  ID: number
  ClientID: number
  DateStart?: string
  DateEnd?: string
  Name?: string
  Cash?: number
  SummaryCash?: number
  Debt?: number
}

export interface CreateContractData {
  ID?: number
  ClientID: number
  DateStart?: string
  DateEnd?: string
  Name?: string
  Cash?: number
  SummaryCash?: number
}

/**
 * API для работы с договорами
 */
export const contractsApi = {
  /**
   * Получить список всех договоров
   */
  getAll: async (): Promise<Contract[]> => {
    return apiClient.get<Contract[]>('/contracts')
  },

  /**
   * Получить договор по ID
   */
  getById: async (id: number): Promise<Contract> => {
    return apiClient.get<Contract>(`/contracts/${id}`)
  },

  /**
   * Создать новый договор
   */
  create: async (data: CreateContractData): Promise<{ success: boolean; message: string; data: Contract }> => {
    return apiClient.post<{ success: boolean; message: string; data: Contract }>('/contracts/create', data)
  },

  /**
   * Обновить договор
   */
  update: async (id: number, data: Partial<CreateContractData>): Promise<Contract> => {
    return apiClient.put<Contract>(`/contracts/${id}/update`, data)
  },

  /**
   * Удалить договор
   */
  delete: async (id: number): Promise<{ success: boolean; message: string }> => {
    return apiClient.delete<{ success: boolean; message: string }>(`/contracts/${id}/delete`)
  },

  /**
   * Получить договоры по ID клиента
   */
  getByClientId: async (clientId: number): Promise<Contract[]> => {
    return apiClient.get<Contract[]>(`/contracts/client/${clientId}`)
  },

  /**
   * Экспорт договора в Word
   */
  exportWord: async (id: number): Promise<Blob> => {
    try {
      console.log('Экспорт договора в Word, ID:', id)
      const endpoint = `/contracts/${id}/export-word`
      console.log('Endpoint:', endpoint)
      const blob = await apiClient.downloadFile(endpoint)
      console.log('Файл успешно получен, размер:', blob.size, 'байт')
      return blob
    } catch (error: any) {
      console.error('Ошибка экспорта договора в Word:', error)
      console.error('Детали ошибки:', {
        name: error?.name,
        message: error?.message,
        status: error?.status,
      })
      throw error
    }
  },
}

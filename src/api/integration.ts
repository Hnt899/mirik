import { API_CONFIG } from './config'

/**
 * API для интеграционных выгрузок (замена Python скриптов)
 */
export const integrationApi = {
  /**
   * Скачать Contracts (Договоры)
   */
  downloadContracts: async (): Promise<Blob> => {
    const response = await fetch(`${API_CONFIG.baseURL}/integration/contracts`, {
      method: 'GET',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
      },
    })
    
    if (!response.ok) {
      throw new Error('Ошибка скачивания договоров')
    }
    
    return await response.blob()
  },

  /**
   * Скачать Invoices (Счета/Накладные)
   */
  downloadInvoices: async (): Promise<Blob> => {
    const response = await fetch(`${API_CONFIG.baseURL}/integration/invoices`, {
      method: 'GET',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
      },
    })
    
    if (!response.ok) {
      throw new Error('Ошибка скачивания счетов')
    }
    
    return await response.blob()
  },

  /**
   * Скачать Clients (Контрагенты)
   */
  downloadClients: async (): Promise<Blob> => {
    const response = await fetch(`${API_CONFIG.baseURL}/integration/clients`, {
      method: 'GET',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
      },
    })
    
    if (!response.ok) {
      throw new Error('Ошибка скачивания контрагентов')
    }
    
    return await response.blob()
  },

  /**
   * Скачать Writeoffs (Списания)
   */
  downloadWriteoffs: async (): Promise<Blob> => {
    const response = await fetch(`${API_CONFIG.baseURL}/integration/writeoffs`, {
      method: 'GET',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
      },
    })
    
    if (!response.ok) {
      throw new Error('Ошибка скачивания списаний')
    }
    
    return await response.blob()
  },

  /**
   * Загрузить контрагентов из JSON
   * @param jsonData - JSON строка или объект с данными контрагентов
   */
  uploadClients: async (jsonData: string | object): Promise<{ success: boolean; message: string; results: any }> => {
    const jsonString = typeof jsonData === 'string' ? jsonData : JSON.stringify(jsonData)
    
    const response = await fetch(`${API_CONFIG.baseURL}/integration/upload-clients`, {
      method: 'POST',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
        'Content-Type': 'application/json',
      },
      body: jsonString,
    })
    
    if (!response.ok) {
      const error = await response.json().catch(() => ({ message: 'Ошибка загрузки контрагентов' }))
      throw new Error(error.message || 'Ошибка загрузки контрагентов')
    }
    
    return await response.json()
  },

  /**
   * Загрузить договоры из JSON
   * @param jsonData - JSON строка или объект с данными договоров
   */
  uploadContracts: async (jsonData: string | object): Promise<{ success: boolean; message: string; results: any }> => {
    const jsonString = typeof jsonData === 'string' ? jsonData : JSON.stringify(jsonData)
    
    const response = await fetch(`${API_CONFIG.baseURL}/integration/upload-contracts`, {
      method: 'POST',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
        'Content-Type': 'application/json',
      },
      body: jsonString,
    })
    
    if (!response.ok) {
      const error = await response.json().catch(() => ({ message: 'Ошибка загрузки договоров' }))
      throw new Error(error.message || 'Ошибка загрузки договоров')
    }
    
    return await response.json()
  },

  /**
   * Проверить существование ID перед загрузкой
   * @param type - тип: 'clients' или 'contracts'
   * @param ids - массив ID для проверки
   */
  checkIds: async (type: 'clients' | 'contracts', ids: number[]): Promise<{ success: boolean; existingIds: number[]; newIds: number[] }> => {
    const response = await fetch(`${API_CONFIG.baseURL}/integration/check-ids`, {
      method: 'POST',
      headers: {
        'X-API-Key': API_CONFIG.apiKey,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ type, ids }),
    })
    
    if (!response.ok) {
      const error = await response.json().catch(() => ({ message: 'Ошибка проверки ID' }))
      throw new Error(error.message || 'Ошибка проверки ID')
    }
    
    return await response.json()
  },
}

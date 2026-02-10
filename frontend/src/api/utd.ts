import { apiClient } from './client'

/**
 * Типы для УПД
 */
export interface UTD {
  ID: number
  UPDNumber: number
  OrderID: number
  OrderTitle: string
  CreatedAt?: string // YYYY-MM-DD HH:mm:ss
  Client?: string
  CostWithoutTax: number
  TaxAmount: number
  CostWithTax: number
  NeedsActualization?: boolean
}

export interface UTDSearchResponse {
  data: UTD[]
  pagination: {
    current_page: number
    per_page: number
    total_count: number
    total_pages: number
  }
}

export interface UTDFilters {
  client_id?: number
  page?: number
  per_page?: number
}

export interface UTDProduct {
  number: number
  name: string
  quantity: number
  unitPrice: number
  costWithoutTax: number
  taxRate: string
  taxAmount: number
  costWithTax: number
}

/**
 * API для работы с УПД
 */
export const utdApi = {
  /**
   * Получить список УПД с фильтрами и пагинацией
   */
  search: async (filters: UTDFilters = {}): Promise<UTDSearchResponse> => {
    const params = new URLSearchParams()
    
    if (filters.client_id) {
      params.append('client_id', String(filters.client_id))
    }
    
    if (filters.page) {
      params.append('page', String(filters.page))
    }
    
    if (filters.per_page) {
      params.append('per_page', String(filters.per_page))
    }
    
    return apiClient.get<UTDSearchResponse>(`/utd?${params.toString()}`)
  },

  /**
   * Получить УПД по ID
   */
  getById: async (id: number): Promise<UTD> => {
    return apiClient.get<UTD>(`/utd/${id}`)
  },

  /**
   * Получить товары УПД
   */
  getProducts: async (id: number): Promise<UTDProduct[]> => {
    return apiClient.get<UTDProduct[]>(`/utd/${id}/products`)
  },

  /**
   * Скачать файлы УПД (PDF или XLSX)
   * @param ids - массив ID УПД или один ID
   * @param type - тип файла: 'pdf' или 'xlsx' (xml автоматически заменяется на pdf)
   */
  download: async (ids: number | number[], type: 'pdf' | 'xlsx' | 'xml'): Promise<Blob> => {
    // Если запрошен XML, заменяем на PDF
    if (type === 'xml') {
      type = 'pdf'
    }
    const params = new URLSearchParams()
    
    if (Array.isArray(ids)) {
      ids.forEach(id => params.append('id[]', String(id)))
    } else {
      params.append('id', String(ids))
    }
    
    params.append('type', type)
    
    return apiClient.downloadFile(`/utd/download?${params.toString()}`)
  },

  /**
   * Скачать текущий шаблон УПД
   * @param type - тип шаблона: 'pdf' или 'xlsx'
   */
  downloadTemplate: async (type: 'pdf' | 'xlsx'): Promise<Blob> => {
    return apiClient.downloadFile(`/utd/template/download?type=${type}`)
  },

  /**
   * Загрузить новый шаблон УПД
   * @param type - тип шаблона: 'pdf' или 'xlsx'
   * @param file - файл для загрузки (только .xlsx)
   * @param useForBoth - использовать шаблон для обоих форматов (PDF и XLSX)
   */
  uploadTemplate: async (type: 'pdf' | 'xlsx', file: File, useForBoth: boolean = false): Promise<{ success: boolean; message: string; type: string; use_for_both?: boolean }> => {
    const formData = new FormData()
    formData.append('file', file)
    formData.append('type', type)
    if (useForBoth) {
      formData.append('use_for_both', '1')
    }
    
    return apiClient.uploadFormData<{ success: boolean; message: string; type: string; use_for_both?: boolean }>('/utd/template/upload', formData)
  },

  /**
   * Удалить УПД
   * @param id - ID УПД
   */
  delete: async (id: number): Promise<{ success: boolean; message: string }> => {
    return apiClient.delete<{ success: boolean; message: string }>(`/utd/${id}/delete`)
  },
}

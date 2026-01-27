import { apiClient } from './client'

/**
 * Типы для заданий на раскрой
 */
export interface Cutting {
  ID: number
  TaskNumber: number
  Date?: string // DD.MM.YYYY
  Pcs: number // Количество штук
  M2: number // Площадь в м²
  Comment?: string
}

export interface CuttingSearchResponse {
  data: Cutting[]
  pagination: {
    current_page: number
    per_page: number
    total_count: number
    total_pages: number
  }
}

export interface CuttingFilters {
  from_date?: string // DD.MM.YYYY или YYYY-MM-DD
  to_date?: string // DD.MM.YYYY или YYYY-MM-DD
  page?: number
  per_page?: number
}

export interface CuttingOrderRow {
  orderId: number
  totalPcs: number
  totalM2: number
  taskNumber: number
  date: string
  client: string
}

export interface NoCuttingOrderRow {
  id: number
  date: string
  client: string
  formule: string
  frames: any[]
  price_list_item: any
  count: number
  not_cutted_count: number
}

/**
 * API для работы с заданиями на раскрой
 */
export const cuttingApi = {
  /**
   * Получить список заданий на раскрой с фильтрами и пагинацией
   */
  search: async (filters: CuttingFilters = {}): Promise<CuttingSearchResponse> => {
    const params = new URLSearchParams()
    
    if (filters.from_date) {
      // Преобразуем дату из DD.MM.YYYY в YYYY-MM-DD для API
      const dateStr = filters.from_date
      if (dateStr.match(/^\d{2}\.\d{2}\.\d{4}$/)) {
        const parts = dateStr.split('.')
        params.append('from_date', `${parts[2]}-${parts[1]}-${parts[0]}`)
      } else {
        params.append('from_date', dateStr)
      }
    }
    
    if (filters.to_date) {
      // Преобразуем дату из DD.MM.YYYY в YYYY-MM-DD для API
      const dateStr = filters.to_date
      if (dateStr.match(/^\d{2}\.\d{2}\.\d{4}$/)) {
        const parts = dateStr.split('.')
        params.append('to_date', `${parts[2]}-${parts[1]}-${parts[0]}`)
      } else {
        params.append('to_date', dateStr)
      }
    }
    
    if (filters.page) {
      params.append('page', String(filters.page))
    }
    
    if (filters.per_page) {
      params.append('per_page', String(filters.per_page))
    }
    
    return apiClient.get<CuttingSearchResponse>(`/cutting?${params.toString()}`)
  },

  /**
   * Получить задание на раскрой по ID
   */
  getById: async (id: number): Promise<Cutting> => {
    return apiClient.get<Cutting>(`/cutting/${id}`)
  },

  /**
   * Создать новый раскрой
   */
  create: async (): Promise<{ success: boolean; data: Cutting }> => {
    return apiClient.post<{ success: boolean; data: Cutting }>(`/cutting/create`, {})
  },

  /**
   * Получить заказы, привязанные к раскрою
   */
  getOrders: async (cuttingId: number): Promise<{ success: boolean; data: CuttingOrderRow[] }> => {
    return apiClient.get(`/cutting/${cuttingId}/orders`)
  },

  /**
   * Получить нераскроенные заказы за период (по дате отгрузки)
   */
  getNoCuttingOrders: async (params: {
    from_date_shipment?: string
    to_date_shipment?: string
    cutting_id?: number
  }): Promise<{ success: boolean; data: NoCuttingOrderRow[] }> => {
    const qs = new URLSearchParams()
    if (params.from_date_shipment) qs.append('from_date_shipment', params.from_date_shipment)
    if (params.to_date_shipment) qs.append('to_date_shipment', params.to_date_shipment)
    if (params.cutting_id) qs.append('cutting_id', String(params.cutting_id))
    return apiClient.get(`/orders/no-cutting?${qs.toString()}`)
  },

  /**
   * Добавить выбранные заказы в раскрой
   */
  addOrders: async (cuttingId: number, orderIds: number[]): Promise<{ success: boolean; added: number; data: Cutting }> => {
    return apiClient.post(`/cutting/${cuttingId}/orders/add`, { OrderIDs: orderIds })
  },

  /**
   * Обновить задание на раскрой (комментарий)
   */
  update: async (id: number, data: { Comment?: string }): Promise<Cutting> => {
    try {
      console.log('Отправка запроса на обновление раскроя:', { id, data })
      const response = await apiClient.put<{ success: boolean; message: string; data: Cutting }>(
        `/cutting/${id}/update`,
        data
      )
      console.log('Ответ от сервера:', response)
      if (response && response.data) {
        return response.data
      }
      // Если ответ не содержит data, но содержит success, возможно формат другой
      if (response && (response as any).success) {
        return (response as any).data
      }
      throw new Error('Неверный формат ответа от сервера')
    } catch (error) {
      console.error('Ошибка в cuttingApi.update:', error)
      throw error
    }
  },

  /**
   * Скачать файл "СЗ" (Сменное задание) - Excel файл
   */
  downloadShiftTask: async (cuttingId: number): Promise<Blob> => {
    return apiClient.downloadFile(`/cutting/${cuttingId}/shift-task`)
  },

  /**
   * Скачать файл "ЗЦ" (Задание цеху) - Excel файл
   */
  downloadTaskToWorkshop: async (cuttingId: number): Promise<Blob> => {
    return apiClient.downloadFile(`/cutting/${cuttingId}/task-to-workshop`)
  },

  /**
   * Скачать файл "Стикер" - PDF/изображения
   */
  downloadSticker: async (cuttingId: number): Promise<Blob> => {
    return apiClient.downloadFile(`/cutting/${cuttingId}/sticker`)
  },

  /**
   * Получить данные стикера в JSON формате
   */
  getStickerData: async (cuttingId: number): Promise<{
    success: boolean
    data: {
      orders: Array<{
        orderId: number
        totalPcs: number
        totalM2: number
        taskNumber: number
        date: string
        client: string
      }>
      products: Array<{
        glass: string
        width: number
        height: number
        cell: number
        orderNumber: number
        client: string
        orderId: number
        positionNumber: number
      }>
    }
  }> => {
    return apiClient.get(`/cutting/${cuttingId}/sticker-data`)
  },

  /**
   * Скачать файл "В Opty Way" - ASC файл
   */
  downloadOptyWay: async (cuttingId: number): Promise<Blob> => {
    return apiClient.downloadFile(`/cutting/${cuttingId}/opty-way`)
  },

  /**
   * Удалить задание на раскрой
   */
  delete: async (cuttingId: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete<{ success: boolean; message?: string }>(`/cutting/${cuttingId}/delete`)
  },
}

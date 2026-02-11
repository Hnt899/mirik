import { apiClient } from './client'

/**
 * Типы для заказов
 */
export interface Order {
  ID: number
  Number?: string
  Date?: string
  DateAdmission?: string
  DateShipment?: string
  ClientID: number
  ContractID?: number
  Account?: string
  Comment?: string
  Delivery?: string
  Status?: number // 0 или 1
  AllTotal?: number
  Coefficient?: number
  RightCoefficient?: number // Коэффициент с учетом клиента (используется для расчетов)
  Currency?: number // 1=рубли, 2=доллары, 3=евро
  TerritorialGroupId?: number
  OrderStatus?: number // 1=новый, 2=в производстве, 3=готов, 4=отгружен
  Products?: Array<{
    ID: number
    Quantity?: number
    Width?: number
    Height?: number
  }>
  AdditionalTable?: Array<{
    Formula?: string
    Width?: number
    Height?: number
    ID?: number
    Quantity?: number
    QuantityProduct?: number
  }>
}

export interface CreateOrderData {
  ID?: number // Опционально, бэкенд сам генерирует
  Number?: string
  Date?: string
  DateAdmission?: string
  DateShipment?: string
  ClientID?: number // Опционально, можно установить позже
  ContractID?: number
  Account?: string
  Comment?: string
  Delivery?: string
  Status?: number // 0 или 1
  AllTotal?: number
  Coefficient?: number
  Currency?: number // 1=рубли, 2=доллары, 3=евро
  TerritorialGroupId?: number
  OrderStatus?: number // 1=новый, 2=в производстве, 3=готов, 4=отгружен
  Products?: Array<{
    ID: number
    Quantity?: number
    Width?: number
    Height?: number
  }>
}

/**
 * Параметры фильтрации заказов
 */
export interface OrderFilters {
  from_date_admission?: string
  to_date_admission?: string
  from_date_shipment?: string
  to_date_shipment?: string
  cutted?: number // 0=все, 1=не раскроенные, 2=раскроенные
  without_date_shipment_only?: number // 0=все, 1=только без даты
  order_status?: number // 0=все, 1=новые, 2=в производстве, 3=готовые
  page?: number
  per_page?: number
}

/**
 * Данные заказа для таблицы
 */
export interface OrderTableData {
  ID: number
  Number: string
  Upd: string
  HasUpd: boolean
  Payment: boolean
  PaymentText: string
  ClientID: number
  ClientName: string
  Comment: string
  Delivery: string
  DateAdmission: string | null
  DateShipment: string | null
  Quantity: number
  Square: number
  GoodsAmount: number
  LayoutAmount: number
  Total: number
  Status: string
  OrderStatus: number
  OrderStatusText: string
}

/**
 * Ответ API для поиска заказов
 */
export interface OrderSearchResponse {
  data: OrderTableData[]
  pagination: {
    current_page: number
    per_page: number
    total_count: number
    total_pages: number
  }
}

/**
 * Общая информация для карточек
 */
export interface OrderTotalInfo {
  total_product_count: number
  total_square: number
  products_total_sum: number
  apportions_total_sum: number
  total_sum: number
}

/**
 * Ответ при создании/обновлении заказа
 */
export interface CreateOrderResponse {
  success: boolean
  message: string
  data: Order
  id: number
}

/**
 * Ответ при создании УПД
 */
export interface CreateUtdResponse {
  success: boolean
  message: string
  order_id: number
  files: Array<{
    type: string
    name: string
    downloadUrl: string
  }>
  needsActualization?: boolean
}

/**
 * API для работы с заказами
 */
export const ordersApi = {
  /**
   * Получить список всех заказов
   */
  getAll: async (): Promise<Order[]> => {
    return apiClient.get<Order[]>('/orders')
  },

  /**
   * Получить заказ по ID
   */
  getById: async (id: number): Promise<Order> => {
    return apiClient.get<Order>(`/orders/${id}`)
  },

  /**
   * Создать новый заказ
   */
  create: async (data: CreateOrderData): Promise<CreateOrderResponse> => {
    return apiClient.post<CreateOrderResponse>('/orders/create', data)
  },

  /**
   * Обновить заказ
   */
  update: async (id: number, data: Partial<CreateOrderData>): Promise<CreateOrderResponse> => {
    return apiClient.put<CreateOrderResponse>(`/orders/${id}/update`, data)
  },

  /**
   * Получить последние заказы для главной страницы
   */
  getLatest: async (limit: number = 12): Promise<LatestOrder[]> => {
    return apiClient.get<LatestOrder[]>(`/orders/latest?limit=${limit}`)
  },

  /**
   * Поиск заказов с фильтрами
   */
  search: async (filters: OrderFilters): Promise<OrderSearchResponse> => {
    const params = new URLSearchParams()
    
    if (filters.from_date_admission) params.append('from_date_admission', filters.from_date_admission)
    if (filters.to_date_admission) params.append('to_date_admission', filters.to_date_admission)
    if (filters.from_date_shipment) params.append('from_date_shipment', filters.from_date_shipment)
    if (filters.to_date_shipment) params.append('to_date_shipment', filters.to_date_shipment)
    if (filters.cutted !== undefined && filters.cutted !== null) params.append('cutted', String(filters.cutted))
    if (filters.without_date_shipment_only !== undefined && filters.without_date_shipment_only !== null) {
      params.append('without_date_shipment_only', String(filters.without_date_shipment_only))
    }
    if (filters.order_status !== undefined && filters.order_status !== null && filters.order_status > 0) {
      params.append('order_status', String(filters.order_status))
    }
    if (filters.page) params.append('page', String(filters.page))
    if (filters.per_page) params.append('per_page', String(filters.per_page))
    
    return apiClient.get<OrderSearchResponse>(`/orders/search?${params.toString()}`)
  },

  /**
   * Получить общую информацию для карточек
   */
  getTotalInfo: async (filters: Omit<OrderFilters, 'page' | 'per_page'>): Promise<OrderTotalInfo> => {
    const params = new URLSearchParams()
    
    if (filters.from_date_admission) params.append('from_date_admission', filters.from_date_admission)
    if (filters.to_date_admission) params.append('to_date_admission', filters.to_date_admission)
    if (filters.from_date_shipment) params.append('from_date_shipment', filters.from_date_shipment)
    if (filters.to_date_shipment) params.append('to_date_shipment', filters.to_date_shipment)
    if (filters.cutted !== undefined && filters.cutted !== null) params.append('cutted', String(filters.cutted))
    if (filters.without_date_shipment_only !== undefined && filters.without_date_shipment_only !== null) {
      params.append('without_date_shipment_only', String(filters.without_date_shipment_only))
    }
    if (filters.order_status !== undefined && filters.order_status !== null && filters.order_status > 0) {
      params.append('order_status', String(filters.order_status))
    }
    
    return apiClient.get<OrderTotalInfo>(`/orders/total-info?${params.toString()}`)
  },

  /**
   * Экспорт заказов в JSON
   * @param ids Массив ID заказов для экспорта
   * @returns Blob с JSON файлом
   */
  exportJson: async (ids: number[]): Promise<Blob> => {
    if (ids.length === 0) {
      throw new Error('Не указаны ID заказов для экспорта')
    }
    const idsParam = ids.join(',')
    return apiClient.downloadFile(`/orders/export-json?ids=${idsParam}`)
  },

  /**
   * Скачать счёт на оплату (DOCX)
   * @param orderId ID заказа
   * @returns Blob с DOCX файлом
   */
  downloadSchet: async (orderId: number): Promise<Blob> => {
    return apiClient.downloadFile(`/orders/${orderId}/schet`)
  },

  /**
   * Создать УПД
   * @param orderId ID заказа
   * @returns Информация о созданных файлах
   */
  createUtd: async (orderId: number): Promise<CreateUtdResponse> => {
    return apiClient.post<CreateUtdResponse>(`/orders/${orderId}/utd`)
  },

  /**
   * Скачать все файлы УПД в ZIP архиве
   * @param orderId ID заказа
   * @returns Blob с ZIP файлом
   */
  downloadUtdAll: async (orderId: number): Promise<Blob> => {
    return apiClient.downloadFile(`/orders/${orderId}/utd/download-all`)
  },

  /**
   * Импорт товаров из XLSX файла
   * @param orderId ID заказа
   * @param file XLSX файл для импорта
   * @returns Результат импорта
   * 
   * Формат файла:
   * - Столбец A: номер строки (число)
   * - Столбец B: комментарий
   * - Столбец C: ширина (число)
   * - Столбец D: высота (число)
   * - Столбец E: количество (число)
   * - Столбец F: формула продукта (название из прайс-листа)
   */
  importXlsx: async (orderId: number, file: File): Promise<{ success: boolean; message?: string }> => {
    return apiClient.uploadFile<{ success: boolean; message?: string }>(
      `/orders/${orderId}/import-xlsx`,
      file,
      'file'
    )
  },

  /**
   * Удалить заказ
   * @param orderId ID заказа
   * @returns Результат удаления
   */
  delete: async (orderId: number): Promise<{ success: boolean; message: string }> => {
    return apiClient.delete<{ success: boolean; message: string }>(`/orders/${orderId}/delete`)
  },
}

/**
 * Типы для товаров в заказе
 */
export interface ProductInOrder {
  ID: number
  ProductID: number
  ProductName: string
  Width: number
  Height: number
  Quantity: number
  Comment?: string
  Square: number
  OneSquare: number
  Price: number // Базовая цена (без коэффициента)
  PriceWithCoefficient?: number // Цена с коэффициентом (опционально, для обратной совместимости)
  PricePerUnit: number
  Sum: number // Сумма с коэффициентом
  Coefficient: number
  IsPieceByPiece: boolean
}

export interface CreateProductInOrderData {
  ProductID: number
  Width?: number
  Height?: number
  Quantity?: number
  Comment?: string
}

export interface UpdateProductInOrderData {
  ProductID?: number
  Width?: number
  Height?: number
  Quantity?: number
  Comment?: string
}

/**
 * API для работы с товарами в заказе
 */
export const orderProductsApi = {
  /**
   * Получить список товаров в заказе
   */
  getProducts: async (orderId: number): Promise<ProductInOrder[]> => {
    return apiClient.get<ProductInOrder[]>(`/orders/${orderId}/products`)
  },

  /**
   * Добавить товар в заказ
   */
  addProduct: async (orderId: number, data: CreateProductInOrderData): Promise<{ success: boolean; message?: string; data?: ProductInOrder }> => {
    return apiClient.post<{ success: boolean; message?: string; data?: ProductInOrder }>(`/orders/${orderId}/products/create`, data)
  },

  /**
   * Обновить товар в заказе
   */
  updateProduct: async (orderId: number, productId: number, data: UpdateProductInOrderData): Promise<{ success: boolean; message?: string; data?: ProductInOrder }> => {
    return apiClient.put<{ success: boolean; message?: string; data?: ProductInOrder }>(`/orders/${orderId}/products/${productId}`, data)
  },

  /**
   * Удалить товар из заказа
   */
  deleteProduct: async (orderId: number, productId: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete<{ success: boolean; message?: string }>(`/orders/${orderId}/products/${productId}/delete`)
  },

  /**
   * Заменить формулу у выбранных товаров
   */
  changeFormula: async (orderId: number, productIds: number[], priceListId: number): Promise<{ success: boolean; message?: string }> => {
    // Убеждаемся, что productIds - это массив чисел
    const productIdsArray = Array.isArray(productIds) ? productIds.map(id => Number(id)).filter(id => id > 0) : []
    
    console.log('Отправка данных для замены формулы:', {
      orderId,
      ProductIDs: productIdsArray,
      PriceListID: priceListId,
    })
    
    if (productIdsArray.length === 0) {
      throw new Error('Не выбраны товары для замены формулы')
    }
    
    return apiClient.post<{ success: boolean; message?: string }>(`/orders/${orderId}/products/change-formula`, {
      ProductIDs: productIdsArray,
      PriceListID: Number(priceListId),
    })
  },
}

/**
 * Типы для раскладов заказа
 */
export interface OrderApportion {
  id: number
  apportion_id: number
  apportion_name: string
  detail_id: number
  detail_name: string
  price: number
  quantity: number
  sum: number
  work_sum?: number
}

export interface OrderApportionSummary {
  pure_sum: number
  wast_sum: number
  work_sum: number
  total_sum: number
}

export interface OrderApportionsResponse {
  success: boolean
  data: OrderApportion[]
  summary: OrderApportionSummary
}

export interface AddOrderApportionData {
  apportion_id: number
  details: Array<{
    detail_id: number
    quantity: number
  }>
}

/**
 * API для работы с раскладами заказа
 */
export const orderApportionsApi = {
  /**
   * Получить расклады заказа
   */
  getApportions: async (orderId: number, productId?: number): Promise<OrderApportionsResponse> => {
    const url = productId 
      ? `/orders/${orderId}/products/${productId}/apportions`
      : `/orders/${orderId}/apportions`
    return apiClient.get<OrderApportionsResponse>(url)
  },

  /**
   * Добавить расклад к заказу или товару
   */
  addApportion: async (orderId: number, data: AddOrderApportionData, productId?: number): Promise<{ success: boolean; message?: string }> => {
    const url = productId
      ? `/orders/${orderId}/products/${productId}/apportions/add`
      : `/orders/${orderId}/apportions/add`
    return apiClient.post<{ success: boolean; message?: string }>(url, data)
  },

  /**
   * Удалить расклад из заказа
   */
  deleteApportion: async (orderId: number, apportionId: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete<{ success: boolean; message?: string }>(`/orders/${orderId}/apportions/${apportionId}/delete`)
  },

  /**
   * Обновить количество расклада в заказе
   */
  updateApportionQuantity: async (orderId: number, apportionId: number, quantity: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.put<{ success: boolean; message?: string }>(`/orders/${orderId}/apportions/${apportionId}/update`, { quantity })
  },
}

/**
 * Типы для последних заказов (упрощенная версия для главной страницы)
 */
export interface LatestOrder {
  ID: number
  Number: string
  Upd: string | null
  HasUpd: boolean
  Payment: boolean
  ClientID: number
  ClientName: string
  DateAdmission: string | null
  DateShipment: string | null
  Quantity: number
  Square: number
  Total: number
}

import { API_CONFIG } from './config'

/**
 * Типы для документов
 */
export interface GenerateDocumentParams {
  from_date: string // Формат: YYYY-MM-DD
  to_date: string // Формат: YYYY-MM-DD
  client_id?: number | null
  order_id?: number | null
  order_type?: number | null
  all_clients?: boolean
}

export interface GenerateDocumentResponse {
  success: boolean
  fileUrl?: string
  fileName?: string
  sessionKey?: string
  error?: string
}

/**
 * API для работы с документами
 */
export const documentsApi = {
  /**
   * Генерация УПД по датам и клиенту
   * Возвращает Blob файла напрямую
   */
  async generateUpd(params: GenerateDocumentParams): Promise<Blob | GenerateDocumentResponse> {
    const url = `${API_CONFIG.baseURL}/documents/generate-upd`
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': API_CONFIG.apiKey || '',
      },
      body: JSON.stringify(params),
    })

    // Сначала проверяем content-type, чтобы понять, файл это или JSON
    const contentType = response.headers.get('content-type') || ''
    
    // Если это файл (PDF, ZIP, Word и т.д.)
    if (contentType.includes('application/pdf') ||
        contentType.includes('application/zip') ||
        contentType.includes('application/x-zip-compressed') ||
        contentType.includes('application/vnd.openxmlformats-officedocument') || 
        contentType.includes('application/octet-stream') ||
        contentType.includes('application/msword')) {
      if (!response.ok) {
        // Если ошибка, но это файл - пробуем прочитать как текст для ошибки
        const text = await response.text()
        try {
          const errorData = JSON.parse(text)
          return { success: false, error: errorData.error || `HTTP error! status: ${response.status}` }
        } catch {
          return { success: false, error: `HTTP error! status: ${response.status}` }
        }
      }
      return await response.blob()
    }

    // Если это JSON ответ
    if (!response.ok) {
      const text = await response.text()
      try {
        const errorData = JSON.parse(text)
        return { success: false, error: errorData.error || `HTTP error! status: ${response.status}` }
      } catch {
        return { success: false, error: `HTTP error! status: ${response.status}. ${text.substring(0, 100)}` }
      }
    }

    // Парсим JSON только если это действительно JSON
    try {
      const data = await response.json()
      return data
    } catch {
      // Если не JSON, пробуем как blob
      return await response.blob()
    }
  },

  /**
   * Генерация счёта на оплату услуг по датам
   * Возвращает Blob файла напрямую
   */
  async generateInvoice(params: Omit<GenerateDocumentParams, 'client_id' | 'order_id' | 'order_type' | 'all_clients'>): Promise<Blob | GenerateDocumentResponse> {
    const url = `${API_CONFIG.baseURL}/documents/generate-invoice`
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': API_CONFIG.apiKey || '',
      },
      body: JSON.stringify(params),
    })

    if (!response.ok) {
      const errorData = await response.json().catch(() => ({ error: response.statusText }))
      return { success: false, error: errorData.error || `HTTP error! status: ${response.status}` }
    }

    // Проверяем, является ли ответ файлом
    const contentType = response.headers.get('content-type') || ''
    if (contentType.includes('application/vnd.openxmlformats-officedocument') || 
        contentType.includes('application/octet-stream') ||
        contentType.includes('application/msword')) {
      return await response.blob()
    }

    // Если это JSON ответ с ошибкой
    const data = await response.json()
    return data
  },

  /**
   * Генерация товарной накладной по датам, клиенту и номеру заказа
   * Возвращает Blob файла напрямую
   */
  async generateWaybill(params: GenerateDocumentParams): Promise<Blob | GenerateDocumentResponse> {
    const url = `${API_CONFIG.baseURL}/documents/generate-waybill`
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': API_CONFIG.apiKey || '',
      },
      body: JSON.stringify(params),
    })

    if (!response.ok) {
      const errorData = await response.json().catch(() => ({ error: response.statusText }))
      return { success: false, error: errorData.error || `HTTP error! status: ${response.status}` }
    }

    // Проверяем, является ли ответ файлом
    const contentType = response.headers.get('content-type') || ''
    if (contentType.includes('application/vnd.openxmlformats-officedocument') || 
        contentType.includes('application/octet-stream') ||
        contentType.includes('application/msword')) {
      return await response.blob()
    }

    // Если это JSON ответ с ошибкой
    const data = await response.json()
    return data
  },

  /**
   * Загрузка сгенерированного документа
   */
  async download(fileUrl: string, fileName: string): Promise<void> {
    const response = await fetch(fileUrl, {
      method: 'GET',
      headers: {
        'X-API-Key': API_CONFIG.apiKey || '',
      },
    })

    if (!response.ok) {
      throw new Error(`Ошибка загрузки файла: ${response.statusText}`)
    }

    const blob = await response.blob()
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = fileName
    document.body.appendChild(a)
    a.click()
    window.URL.revokeObjectURL(url)
    document.body.removeChild(a)
  },
}

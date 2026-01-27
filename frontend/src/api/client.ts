import { API_CONFIG } from './config'

/**
 * Типы для API ответов
 */
export interface ApiResponse<T> {
  success?: boolean
  message?: string
  data?: T
}

export interface ApiError {
  name: string
  message: string
  status: number
  errors?: Record<string, string[]>
}

/**
 * Базовый класс для работы с API
 */
class ApiClient {
  private baseURL: string
  private apiKey: string
  private timeout: number

  constructor() {
    this.baseURL = API_CONFIG.baseURL
    this.apiKey = API_CONFIG.apiKey
    this.timeout = API_CONFIG.timeout
  }

  /**
   * Проверка доступности сервера
   * Выполняет простой HEAD запрос для проверки, отвечает ли сервер
   */
  async checkServerAvailability(): Promise<boolean> {
    try {
      const testUrl = this.baseURL.replace('/api/v1', '') // Проверяем базовый URL без /api/v1
      const controller = new AbortController()
      const timeoutId = setTimeout(() => controller.abort(), 5000) // Короткий таймаут для проверки

      await fetch(testUrl, {
        method: 'HEAD',
        signal: controller.signal,
        mode: 'no-cors', // Используем no-cors для избежания проблем с CORS при проверке
      })

      clearTimeout(timeoutId)
      return true
    } catch (error) {
      console.warn('Сервер недоступен:', error)
      return false
    }
  }

  /**
   * Базовый метод для выполнения запросов
   */
  private async request<T>(
    endpoint: string,
    options: RequestInit & { skipApiKey?: boolean } = {}
  ): Promise<T> {
    const url = `${this.baseURL}${endpoint}`
    const { skipApiKey, ...fetchOptions } = options
    
    const headers: HeadersInit = {
      'Content-Type': 'application/json',
      ...(skipApiKey ? {} : { 'X-API-Key': this.apiKey }),
      ...options.headers,
    }

    const controller = new AbortController()
    const timeoutId = setTimeout(() => controller.abort(), this.timeout)

    // Логируем информацию о запросе для отладки
    console.log('API Request:', {
      url,
      method: fetchOptions.method || 'GET',
      skipApiKey,
      timeout: `${this.timeout / 1000}s`,
    })

    // Добавляем дополнительную проверку: если запрос зависает слишком долго
    const startTime = Date.now()
    const progressCheck = setInterval(() => {
      const elapsed = Date.now() - startTime
      if (elapsed > 10000) { // После 10 секунд начинаем предупреждать
        console.warn(`⚠️ Запрос к ${url} выполняется уже ${Math.round(elapsed / 1000)} секунд...`)
      }
    }, 5000)

    try {
      const response = await fetch(url, {
        ...fetchOptions,
        headers,
        signal: controller.signal,
        mode: 'cors',
        credentials: 'include', // Изменено на 'include' для поддержки сессий
      })

      clearInterval(progressCheck)

      clearTimeout(timeoutId)

      if (!response.ok) {
        let errorMessage = `HTTP error! status: ${response.status}`
        let errorName = 'API Error'
        
        try {
          const contentType = response.headers.get('content-type')
          if (contentType && contentType.includes('application/json')) {
            const errorData = await response.json()
            errorMessage = errorData.message || errorData.error || errorMessage
            errorName = errorData.name || errorName
            // Сохраняем полные данные об ошибке, включая errors для валидации
            const apiError: ApiError & { errors?: any } = {
              name: errorName,
              message: errorMessage,
              status: response.status,
              errors: errorData.errors || errorData.error || null,
            }
            
            // Логируем ошибку для отладки
            console.error('API Error:', {
              url,
              status: response.status,
              message: errorMessage,
              errors: errorData.errors,
              fullError: errorData,
            })
            
            throw apiError
          } else {
            // Пробуем получить текст ошибки
            const errorText = await response.text()
            if (errorText) {
              errorMessage = errorText
            }
          }
        } catch (parseError) {
          // Если это уже наш apiError с errors, пробрасываем дальше
          if ((parseError as any).errors !== undefined) {
            throw parseError
          }
          // Если не удалось распарсить ошибку, используем стандартное сообщение
          console.warn('Не удалось распарсить ошибку API:', parseError)
        }
        
        const apiError: ApiError = {
          name: errorName,
          message: errorMessage,
          status: response.status,
        }
        
        // Логируем ошибку для отладки
        console.error('API Error:', {
          url,
          status: response.status,
          message: errorMessage,
        })
        
        throw apiError
      }

      // Пустой ответ
      if (response.status === 204 || response.headers.get('content-length') === '0') {
        return {} as T
      }

      const data = await response.json()
      return data as T
    } catch (error) {
      clearTimeout(timeoutId)
      clearInterval(progressCheck)
      
      // Обработка таймаута
      if ((error as Error).name === 'AbortError') {
        const timeoutError: ApiError = {
          name: 'Timeout',
          message: `Запрос превысил время ожидания (${this.timeout / 1000} сек). Сервер ${this.baseURL} не отвечает. Проверьте:\n1. Запущен ли сервер\n2. Правильность URL в настройках\n3. Доступность сервера в браузере (откройте ${this.baseURL} в новой вкладке)`,
          status: 0,
        }
        console.error('API Timeout:', { 
          url, 
          timeout: this.timeout, 
          baseURL: this.baseURL,
          suggestion: `Попробуйте открыть ${this.baseURL} в браузере для проверки доступности`
        })
        throw timeoutError
      }
      
      // Если это уже ApiError, пробрасываем дальше
      if ((error as ApiError).status !== undefined) {
        throw error
      }
      
      // Обработка сетевых ошибок (включая CORS)
      const errorMessage = (error as Error).message || 'Ошибка сети'
      const isCorsError = errorMessage.includes('Failed to fetch') || 
                         errorMessage.includes('CORS') ||
                         errorMessage.includes('NetworkError') ||
                         errorMessage.includes('Network request failed')
      
      const networkError: ApiError = {
        name: isCorsError ? 'CORS Error' : 'Network Error',
        message: isCorsError 
          ? `Ошибка CORS: Проверьте настройки CORS на бэкенде и доступность сервера ${this.baseURL}`
          : errorMessage || `Ошибка сети. Проверьте подключение к интернету и доступность сервера ${this.baseURL}`,
        status: 0,
      }
      console.error('API Network Error:', { url, error, isCorsError, baseURL: this.baseURL })
      throw networkError
    }
  }

  /**
   * GET запрос
   */
  async get<T>(endpoint: string, skipApiKey?: boolean): Promise<T> {
    return this.request<T>(endpoint, {
      method: 'GET',
      skipApiKey,
    })
  }

  /**
   * POST запрос
   */
  async post<T>(endpoint: string, data?: unknown, skipApiKey?: boolean): Promise<T> {
    const body = data ? JSON.stringify(data) : undefined
    if (body) {
      console.log('POST request body:', body)
      console.log('POST request data:', data)
    }
    return this.request<T>(endpoint, {
      method: 'POST',
      body,
      skipApiKey,
    })
  }

  /**
   * PUT запрос
   */
    async put<T>(endpoint: string, data?: unknown): Promise<T> {
        const body = data ? JSON.stringify(data) : undefined
        console.log('🔵 ЛОГ [API CLIENT] PUT запрос:', endpoint)
        console.log('🔵 ЛОГ [API CLIENT] Данные для отправки:', data)
        console.log('🔵 ЛОГ [API CLIENT] JSON body:', body)
        return this.request<T>(endpoint, {
          method: 'PUT',
          body,
        })
      }

  /**
   * PATCH запрос
   */
  async patch<T>(endpoint: string, data?: unknown): Promise<T> {
    return this.request<T>(endpoint, {
      method: 'PATCH',
      body: data ? JSON.stringify(data) : undefined,
    })
  }

  /**
   * DELETE запрос
   */
  async delete<T>(endpoint: string): Promise<T> {
    return this.request<T>(endpoint, {
      method: 'DELETE',
    })
  }

  /**
   * Загрузить файл (multipart/form-data)
   */
  async uploadFile<T>(
    endpoint: string,
    file: File,
    fieldName: string = 'file'
  ): Promise<T> {
    const url = `${this.baseURL}${endpoint}`
    
    const formData = new FormData()
    formData.append(fieldName, file)
    
    const headers: HeadersInit = {
      'X-API-Key': this.apiKey,
      // Не устанавливаем Content-Type, браузер сам установит с boundary
    }

    const controller = new AbortController()
    const timeoutId = setTimeout(() => controller.abort(), this.timeout)

    try {
      const response = await fetch(url, {
        method: 'POST',
        headers,
        body: formData,
        signal: controller.signal,
        mode: 'cors',
        credentials: 'omit',
      })

      clearTimeout(timeoutId)

      if (!response.ok) {
        let errorMessage = `HTTP error! status: ${response.status}`
        let errorName = 'API Error'
        
        try {
          const contentType = response.headers.get('content-type')
          if (contentType && contentType.includes('application/json')) {
            const errorData = await response.json()
            errorMessage = errorData.message || errorData.error || errorMessage
            errorName = errorData.name || errorName
          } else {
            const errorText = await response.text()
            if (errorText) {
              errorMessage = errorText
            }
          }
        } catch (parseError) {
          console.warn('Не удалось распарсить ошибку API:', parseError)
        }
        
        const apiError: ApiError = {
          name: errorName,
          message: errorMessage,
          status: response.status,
        }
        
        console.error('API Error (uploadFile):', {
          url,
          status: response.status,
          message: errorMessage,
        })
        
        throw apiError
      }

      const contentType = response.headers.get('content-type')
      if (contentType && contentType.includes('application/json')) {
        return await response.json()
      } else {
        const text = await response.text()
        try {
          return JSON.parse(text)
        } catch {
          return { success: true, message: text } as T
        }
      }
    } catch (error: any) {
      clearTimeout(timeoutId)
      
      if (error.name === 'AbortError') {
        const timeoutError: ApiError = {
          name: 'Timeout',
          message: 'Превышено время ожидания ответа от сервера',
          status: 0,
        }
        throw timeoutError
      }
      
      if (error.name === 'TypeError' && error.message.includes('fetch')) {
        const networkError: ApiError = {
          name: 'Network Error',
          message: 'Ошибка сети. Проверьте подключение к интернету и доступность сервера.',
          status: 0,
        }
        throw networkError
      }
      
      throw error
    }
  }

  /**
   * Загрузить FormData с несколькими полями (включая файлы)
   */
  async uploadFormData<T>(endpoint: string, formData: FormData): Promise<T> {
    const url = `${this.baseURL}${endpoint}`
    
    const headers: HeadersInit = {
      'X-API-Key': this.apiKey,
      // Не устанавливаем Content-Type, браузер сам установит с boundary
    }

    const controller = new AbortController()
    const timeoutId = setTimeout(() => controller.abort(), this.timeout)

    try {
      const response = await fetch(url, {
        method: 'POST',
        headers,
        body: formData,
        signal: controller.signal,
        mode: 'cors',
        credentials: 'omit',
      })

      clearTimeout(timeoutId)

      if (!response.ok) {
        let errorMessage = `HTTP error! status: ${response.status}`
        let errorName = 'API Error'
        
        try {
          const contentType = response.headers.get('content-type')
          if (contentType && contentType.includes('application/json')) {
            const errorData = await response.json()
            errorMessage = errorData.message || errorData.error || errorMessage
            errorName = errorData.name || errorName
          } else {
            const errorText = await response.text()
            if (errorText) {
              errorMessage = errorText
            }
          }
        } catch (parseError) {
          console.warn('Не удалось распарсить ошибку API:', parseError)
        }
        
        const apiError: ApiError = {
          name: errorName,
          message: errorMessage,
          status: response.status,
        }
        
        console.error('API Error (uploadFormData):', {
          url,
          status: response.status,
          message: errorMessage,
        })
        
        throw apiError
      }

      const contentType = response.headers.get('content-type')
      if (contentType && contentType.includes('application/json')) {
        return await response.json()
      } else {
        const text = await response.text()
        try {
          return JSON.parse(text)
        } catch {
          return { success: true, message: text } as T
        }
      }
    } catch (error: any) {
      clearTimeout(timeoutId)
      
      if (error.name === 'AbortError') {
        const timeoutError: ApiError = {
          name: 'Timeout',
          message: 'Превышено время ожидания ответа от сервера',
          status: 0,
        }
        throw timeoutError
      }
      
      if (error.name === 'TypeError' && error.message.includes('fetch')) {
        const networkError: ApiError = {
          name: 'Network Error',
          message: 'Ошибка сети. Проверьте подключение к интернету и доступность сервера.',
          status: 0,
        }
        throw networkError
      }
      
      throw error
    }
  }

  /**
   * Скачать файл (возвращает Blob)
   */
  async downloadFile(endpoint: string): Promise<Blob> {
    const url = `${this.baseURL}${endpoint}`
    
    const headers: HeadersInit = {
      'X-API-Key': this.apiKey,
    }

    const controller = new AbortController()
    const timeoutId = setTimeout(() => controller.abort(), this.timeout)

    try {
      const response = await fetch(url, {
        method: 'GET',
        headers,
        signal: controller.signal,
        mode: 'cors',
        credentials: 'omit',
      })

      clearTimeout(timeoutId)

      if (!response.ok) {
        let errorMessage = `HTTP error! status: ${response.status}`
        let errorName = 'API Error'
        
        try {
          const contentType = response.headers.get('content-type')
          if (contentType && contentType.includes('application/json')) {
            const errorData = await response.json()
            errorMessage = errorData.message || errorData.error || errorMessage
            errorName = errorData.name || errorName
          } else {
            // Пробуем получить текст ошибки
            const errorText = await response.text()
            if (errorText) {
              errorMessage = errorText
            }
          }
        } catch (parseError) {
          // Если не удалось распарсить ошибку, используем стандартное сообщение
          console.warn('Не удалось распарсить ошибку API:', parseError)
        }
        
        const apiError: ApiError = {
          name: errorName,
          message: errorMessage,
          status: response.status,
        }
        
        // Логируем ошибку для отладки
        console.error('API Error (downloadFile):', {
          url,
          status: response.status,
          message: errorMessage,
        })
        
        throw apiError
      }

      return await response.blob()
    } catch (error) {
      clearTimeout(timeoutId)
      
      // Обработка таймаута
      if ((error as Error).name === 'AbortError') {
        const timeoutError: ApiError = {
          name: 'Timeout',
          message: 'Запрос превысил время ожидания',
          status: 0,
        }
        console.error('API Timeout (downloadFile):', { url, timeout: this.timeout })
        throw timeoutError
      }
      
      // Если это уже ApiError, пробрасываем дальше
      if ((error as ApiError).status !== undefined) {
        throw error
      }
      
      // Обработка сетевых ошибок
      const networkError: ApiError = {
        name: 'Network Error',
        message: (error as Error).message || 'Ошибка сети. Проверьте подключение к интернету.',
        status: 0,
      }
      console.error('API Network Error (downloadFile):', { url, error })
      throw networkError
    }
  }
}

// Экспортируем единственный экземпляр
export const apiClient = new ApiClient()

// Экспортируем класс для использования в компонентах (если нужно)
export { ApiClient }

// Экспортируем метод проверки доступности сервера для использования в компонентах
export const checkServerAvailability = () => apiClient.checkServerAvailability()

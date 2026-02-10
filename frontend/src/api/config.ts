/**
 * Конфигурация API
 * Базовый URL бэкенда
 */
export const API_CONFIG = {
  // Базовый URL API (можно изменить на актуальный)
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://glass-admin.local/api/v1',
  // API ключ для аутентификации
  // В dev режиме используем дефолт для локальной разработки
  // В production сборке (import.meta.env.PROD) требует обязательной установки VITE_API_KEY
  apiKey: (() => {
    const envKey = import.meta.env.VITE_API_KEY
    if (envKey) {
      return envKey
    }
    // В dev режиме разрешаем дефолт для локальной разработки
    if (import.meta.env.DEV) {
      console.warn('⚠️ VITE_API_KEY не установлен, используется дефолтный ключ для разработки')
      return '975317422'
    }
    // В production сборке требуем обязательную установку
    if (import.meta.env.PROD) {
      throw new Error('VITE_API_KEY is required in production. Please set it in .env.production file.')
    }
    return '975317422' // Fallback для других режимов
  })(),
  // Таймаут запросов (мс) - увеличен до 60 секунд для медленных соединений
  timeout: 60000,
}

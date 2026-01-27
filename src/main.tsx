import React from 'react'
import ReactDOM from 'react-dom/client'
import App from './App'
import { AuthProvider } from './contexts/AuthContext'
import { API_CONFIG } from './api/config'
import './index.css'

// Диагностическая информация при запуске
console.log('🔧 Конфигурация API:', {
  baseURL: API_CONFIG.baseURL,
  timeout: `${API_CONFIG.timeout / 1000}s`,
  apiKey: API_CONFIG.apiKey ? '***' + API_CONFIG.apiKey.slice(-3) : 'не установлен',
})

// Предупреждение, если сервер недоступен
console.log('💡 Для проверки доступности сервера откройте в браузере:', API_CONFIG.baseURL.replace('/api/v1', ''))

ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <AuthProvider>
      <App />
    </AuthProvider>
  </React.StrictMode>,
)


import { apiClient } from './client'

/**
 * Типы для аутентификации
 */
export interface LoginData {
  username: string
  password: string
  rememberMe?: boolean
}

export interface User {
  id: number
  username: string
  email: string
  isConfirmed: boolean
  isBlocked: boolean
}

// Alias для совместимости
export type AuthUser = User

export interface LoginResponse {
  success: boolean
  message?: string
  data?: User
  errors?: Record<string, string[]>
}

export interface CheckAuthResponse {
  success: boolean
  authenticated: boolean
  message?: string
  data?: User
}

export interface LogoutResponse {
  success: boolean
  message?: string
}

/**
 * API для работы с аутентификацией
 */
export const authApi = {
  /**
   * Вход пользователя
   * skipApiKey: true - не отправляем X-API-Key, так как в бэкенде для методов логина API ключ отключен
   */
  login: async (data: LoginData): Promise<LoginResponse> => {
    return apiClient.post<LoginResponse>('/auth/login', data, true)
  },

  /**
   * Выход пользователя
   * skipApiKey: true - не отправляем X-API-Key для методов аутентификации
   */
  logout: async (): Promise<LogoutResponse> => {
    return apiClient.post<LogoutResponse>('/auth/logout', undefined, true)
  },

  /**
   * Проверка авторизации
   * skipApiKey: true - не отправляем X-API-Key для методов аутентификации
   */
  check: async (): Promise<CheckAuthResponse> => {
    return apiClient.get<CheckAuthResponse>('/auth/check', true)
  },
}

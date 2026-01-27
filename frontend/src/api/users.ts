import { apiClient } from './client'

/**
 * Типы для пользователей
 */
export interface UserProfile {
  name?: string | null
  publicEmail?: string | null
  website?: string | null
  location?: string | null
  gravatarEmail?: string | null
  bio?: string | null
  timezone?: string | null
}

export interface UserAssignments {
  roles: string[]
  permissions: string[]
}

export interface User {
  id: number
  username: string
  email: string
  ipRegistration?: string | null
  registrationTime?: string | null
  lastLoginTime?: string | null
  lastLoginIp?: string | null
  isConfirmed: boolean
  isBlocked: boolean
  passwordAge?: number | null
  profile?: UserProfile | null
  assignments?: UserAssignments
}

export interface UsersResponse {
  success: boolean
  data: User[]
  pagination: {
    currentPage: number
    totalPages: number
    totalCount: number
    pageSize: number
  }
}

export interface UserResponse {
  success: boolean
  message?: string
  data: User
  errors?: Record<string, string[]>
}

export interface CreateUserData {
  username: string
  email: string
  password: string
}

export interface UpdateUserData {
  username?: string
  email?: string
  password?: string
  profile?: UserProfile
  assignments?: UserAssignments
}

/**
 * API для работы с пользователями
 */
export const usersApi = {
  /**
   * Получить список пользователей
   */
  getList: async (page: number = 1, pageSize: number = 15, search: string = ''): Promise<UsersResponse> => {
    const params = new URLSearchParams()
    params.append('page', page.toString())
    params.append('pageSize', pageSize.toString())
    if (search) {
      params.append('search', search)
    }
    return apiClient.get<UsersResponse>(`/users?${params.toString()}`)
  },

  /**
   * Получить пользователя по ID
   */
  get: async (id: number): Promise<UserResponse> => {
    return apiClient.get<UserResponse>(`/users/${id}`)
  },

  /**
   * Создать нового пользователя
   */
  create: async (data: CreateUserData): Promise<UserResponse> => {
    return apiClient.post<UserResponse>('/users/create', data)
  },

  /**
   * Обновить пользователя
   */
  update: async (id: number, data: UpdateUserData): Promise<UserResponse> => {
    return apiClient.put<UserResponse>(`/users/${id}/update`, data)
  },

  /**
   * Удалить пользователя
   */
  delete: async (id: number): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/users/${id}/delete`)
  },

  /**
   * Заблокировать/разблокировать пользователя
   */
  block: async (id: number): Promise<UserResponse> => {
    return apiClient.post<UserResponse>(`/users/${id}/block`)
  },
}

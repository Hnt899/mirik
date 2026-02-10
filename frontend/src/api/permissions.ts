import { apiClient } from './client'

/**
 * Типы для разрешений
 */
export interface Permission {
  name: string
  description: string
  ruleName?: string | null
  createdAt?: string | null
  updatedAt?: string | null
}

export interface PermissionsResponse {
  success: boolean
  data: Permission[]
}

export interface PermissionResponse {
  success: boolean
  message?: string
  data: Permission
  errors?: Record<string, string[]>
}

export interface CreatePermissionData {
  name: string
  description?: string
  ruleName?: string | null
}

export interface UpdatePermissionData {
  name?: string
  description?: string
  ruleName?: string | null
}

/**
 * API для работы с разрешениями
 */
export const permissionsApi = {
  /**
   * Получить список разрешений
   */
  getList: async (): Promise<PermissionsResponse> => {
    return apiClient.get<PermissionsResponse>('/permissions')
  },

  /**
   * Получить разрешение по имени
   */
  get: async (name: string): Promise<PermissionResponse> => {
    return apiClient.get<PermissionResponse>(`/permissions/${encodeURIComponent(name)}`)
  },

  /**
   * Создать новое разрешение
   */
  create: async (data: CreatePermissionData): Promise<PermissionResponse> => {
    return apiClient.post<PermissionResponse>('/permissions/create', data)
  },

  /**
   * Обновить разрешение
   */
  update: async (name: string, data: UpdatePermissionData): Promise<PermissionResponse> => {
    return apiClient.put<PermissionResponse>(`/permissions/${encodeURIComponent(name)}/update`, data)
  },

  /**
   * Удалить разрешение
   */
  delete: async (name: string): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/permissions/${encodeURIComponent(name)}/delete`)
  },
}

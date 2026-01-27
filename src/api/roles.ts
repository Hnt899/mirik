import { apiClient } from './client'

/**
 * Типы для ролей
 */
export interface Role {
  name: string
  description: string
  ruleName?: string | null
  children?: string[]
  userIds?: number[]
  createdAt?: string | null
  updatedAt?: string | null
}

export interface RolesResponse {
  success: boolean
  data: Role[]
}

export interface RoleResponse {
  success: boolean
  message?: string
  data: Role
  errors?: Record<string, string[]>
}

export interface CreateRoleData {
  name: string
  description?: string
  ruleName?: string | null
}

export interface UpdateRoleData {
  name?: string
  description?: string
  ruleName?: string | null
  userIds?: number[]
}

/**
 * API для работы с ролями
 */
export const rolesApi = {
  /**
   * Получить список ролей
   */
  getList: async (): Promise<RolesResponse> => {
    return apiClient.get<RolesResponse>('/roles')
  },

  /**
   * Получить роль по имени
   */
  get: async (name: string): Promise<RoleResponse> => {
    return apiClient.get<RoleResponse>(`/roles/${encodeURIComponent(name)}`)
  },

  /**
   * Создать новую роль
   */
  create: async (data: CreateRoleData): Promise<RoleResponse> => {
    return apiClient.post<RoleResponse>('/roles/create', data)
  },

  /**
   * Обновить роль
   */
  update: async (name: string, data: UpdateRoleData): Promise<RoleResponse> => {
    return apiClient.put<RoleResponse>(`/roles/${encodeURIComponent(name)}/update`, data)
  },

  /**
   * Удалить роль
   */
  delete: async (name: string): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/roles/${encodeURIComponent(name)}/delete`)
  },
}

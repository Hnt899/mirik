import { apiClient } from './client'

/**
 * Типы для правил
 */
export interface Rule {
  name: string
  className: string
  createdAt?: string | null
  updatedAt?: string | null
}

export interface RulesResponse {
  success: boolean
  data: Rule[]
}

export interface RuleResponse {
  success: boolean
  message?: string
  data: Rule
  errors?: Record<string, string[]>
}

export interface CreateRuleData {
  name: string
  className: string
}

export interface UpdateRuleData {
  name?: string
  className?: string
}

/**
 * API для работы с правилами
 */
export const rulesApi = {
  /**
   * Получить список правил
   */
  getList: async (): Promise<RulesResponse> => {
    return apiClient.get<RulesResponse>('/rules')
  },

  /**
   * Получить правило по имени
   */
  get: async (name: string): Promise<RuleResponse> => {
    return apiClient.get<RuleResponse>(`/rules/${encodeURIComponent(name)}`)
  },

  /**
   * Создать новое правило
   */
  create: async (data: CreateRuleData): Promise<RuleResponse> => {
    return apiClient.post<RuleResponse>('/rules/create', data)
  },

  /**
   * Обновить правило
   */
  update: async (name: string, data: UpdateRuleData): Promise<RuleResponse> => {
    return apiClient.put<RuleResponse>(`/rules/${encodeURIComponent(name)}/update`, data)
  },

  /**
   * Удалить правило
   */
  delete: async (name: string): Promise<{ success: boolean; message?: string }> => {
    return apiClient.delete(`/rules/${encodeURIComponent(name)}/delete`)
  },
}

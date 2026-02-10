import { apiClient } from './client'

/**
 * Типы для счетов
 */
export interface Payment {
  ID: number
  ClientID: number
  OrderID?: number
  ContractID?: number
  Number?: string
  Date?: string
  Sum: number
  Status: number
  Type?: number
  Comment?: string
  CommentOrder?: string
}

export interface CreatePaymentData {
  ID?: number
  ClientID: number
  OrderID?: number
  ContractID?: number
  Number?: string
  Date: string
  Sum: number
  Status?: number
  Type?: number
  Comment?: string
}

/**
 * API для работы со счетами
 */
export const paymentsApi = {
  /**
   * Получить список всех счетов
   */
  getAll: async (): Promise<Payment[]> => {
    return apiClient.get<Payment[]>('/payments')
  },

  /**
   * Получить счет по ID
   */
  getById: async (id: number): Promise<Payment> => {
    return apiClient.get<Payment>(`/payments/${id}`)
  },

  /**
   * Создать новый счет
   */
  create: async (data: CreatePaymentData): Promise<{ success: boolean; message: string; data: Payment }> => {
    return apiClient.post<{ success: boolean; message: string; data: Payment }>('/payments/create', data)
  },

  /**
   * Обновить счет
   */
  update: async (id: number, data: Partial<CreatePaymentData>): Promise<Payment> => {
    return apiClient.put<Payment>(`/payments/${id}/update`, data)
  },

  /**
   * Удалить счет
   */
  delete: async (id: number): Promise<{ success: boolean; message: string }> => {
    return apiClient.delete<{ success: boolean; message: string }>(`/payments/${id}/delete`)
  },

  /**
   * Получить платежи по ID клиента
   */
  getByClientId: async (clientId: number): Promise<Payment[]> => {
    return apiClient.get<Payment[]>(`/payments/client/${clientId}`)
  },
}

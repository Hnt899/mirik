import { apiClient } from './client'

/**
 * Типы для номенклатуры
 */
export interface PriceListItem {
  ID: number
  Name: string
  FullName?: string
  PricePerMetr?: number
  PricePerPiece?: number
  GlassIds?: number[]
  FrameIds?: number[]
  IsBilocular?: number // 0 - однокамерный, 1 - двухкамерный
}

export interface CreatePriceListData {
  Name: string
  PricePerMetr?: number
  PricePerPiece?: number
  GlassIds?: number[]
  FrameIds?: number[]
  IsBilocular?: number
}

export interface Glass {
  id: number
  name: string
}

export interface Frame {
  id: number
  name: string
}

/**
 * API для работы с номенклатурой
 */
export const priceListApi = {
  /**
   * Получить список всей номенклатуры
   */
  getAll: async (): Promise<PriceListItem[]> => {
    return apiClient.get<PriceListItem[]>('/price-list')
  },

  /**
   * Получить номенклатуру по ID
   */
  getById: async (id: number): Promise<PriceListItem> => {
    return apiClient.get<PriceListItem>(`/price-list/${id}`)
  },

  /**
   * Создать новый элемент номенклатуры
   */
  create: async (data: CreatePriceListData): Promise<{ success: boolean; message: string; data: PriceListItem }> => {
    return apiClient.post<{ success: boolean; message: string; data: PriceListItem }>('/price-list/create', data)
  },

  /**
   * Обновить элемент номенклатуры
   */
  update: async (id: number, data: Partial<CreatePriceListData>): Promise<{ success: boolean; message: string; data: PriceListItem }> => {
    return apiClient.put<{ success: boolean; message: string; data: PriceListItem }>(`/price-list/${id}/update`, data)
  },

  /**
   * Удалить элемент номенклатуры
   */
  delete: async (id: number): Promise<{ success: boolean; message: string }> => {
    return apiClient.delete<{ success: boolean; message: string }>(`/price-list/${id}/delete`)
  },

  /**
   * Получить список стекол
   */
  getGlass: async (): Promise<Glass[]> => {
    return apiClient.get<Glass[]>('/price-list/glass')
  },

  /**
   * Получить список рам
   */
  getFrames: async (): Promise<Frame[]> => {
    return apiClient.get<Frame[]>('/price-list/frames')
  },
}

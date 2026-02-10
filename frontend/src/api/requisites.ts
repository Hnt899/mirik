import { apiClient } from './client'

/**
 * Типы для реквизитов организации
 */
export interface AddressData {
  postcode?: number | string
  region_code?: number | string
  region?: string
  city?: string
  locality?: string
  district?: string
  street?: string
  housing_number?: number | string
  apartment_number?: number | string
  building?: string
  corpus?: string
}

export interface Requisites {
  ID: number
  NameOrganization: string
  ShortNameOrganization?: string
  AddressOrganization?: string
  Inn?: string
  Kpp?: string
  Okpo?: string
  HeadName?: string
  ChiefAccountantName?: string
  AuthorizedPersonName?: string
  SerialNumber?: string
  DateSigning?: string
  BankName?: string
  BankCity?: string
  Bic?: string
  CorrespondentAccount?: string
  PaymentAccount?: string
  EdoOperatorCode?: string
  EdoId?: string
  IsNds: boolean
  IsNds22: boolean
  Phones?: string
  Email?: string
  LegalAddress?: AddressData
  FactAddress?: AddressData
}

export interface UpdateRequisitesData {
  NameOrganization?: string
  ShortNameOrganization?: string
  AddressOrganization?: string
  Inn?: string
  Kpp?: string
  Okpo?: string
  HeadName?: string
  ChiefAccountantName?: string
  AuthorizedPersonName?: string
  SerialNumber?: string
  DateSigning?: string
  BankName?: string
  BankCity?: string
  Bic?: string
  CorrespondentAccount?: string
  PaymentAccount?: string
  EdoOperatorCode?: string
  EdoId?: string
  IsNds?: boolean
  IsNds22?: boolean
  Phones?: string
  Email?: string
  LegalAddress?: AddressData
  FactAddress?: AddressData
}

/**
 * API для работы с реквизитами организации
 */
export const requisitesApi = {
  /**
   * Получить реквизиты организации
   */
  get: async (): Promise<Requisites> => {
    return apiClient.get<Requisites>('/requisites')
  },

  /**
   * Обновить реквизиты организации
   */
  update: async (data: UpdateRequisitesData): Promise<{ success: boolean; message: string; data: Requisites }> => {
    return apiClient.put<{ success: boolean; message: string; data: Requisites }>('/requisites/update', data)
  },
}

import { apiClient } from './client'
import { API_CONFIG } from './config'

/**
 * Типы для клиентов
 */
export interface AddressData {
  Postcode?: number
  RegionCode?: number
  Region?: string
  City?: string
  Locality?: string
  District?: string
  Street?: string
  HousingNumber?: number
  ApartmentNumber?: number
  Building?: string
  Corpus?: string
}

export interface Client {
  ID: number
  Name: string
  FullName?: string
  Address?: string
  NameField?: string
  Surname?: string
  Lastname?: string
  Birthday?: string
  Email?: string
  DeliveryAddress?: string
  Phonenumber?: string
  Phones?: string[]
  NameMark?: string
  AddressMark?: string
  NameCutting?: string
  Credit?: number
  Okpo?: string
  Kpp?: string
  Okonth?: string
  Inn?: string
  MainAccountant?: string
  ManagerFioIm?: string
  ManagerPositionIm?: string
  ManagerFioRo?: string
  ManagerPositionRo?: string
  ManagerDocument?: string
  NameBank?: string
  PaymentAccount?: string
  Coefficient?: number
  CorrespondentAccount?: string
  Bic?: string
  CityBank?: string
  EdoOperatorCode?: string
  EdoId?: string
  EdoRegion?: string
  NumberAttorney?: string
  DateAttorney?: string
  ContractNumber?: string
  ContractDate?: string
  ContractCoefficient?: number
  ContractComment?: string
  RemainsTypeOne?: string
  RemainsTypeTwo?: string
  ClientType: number
  TerritorialGroupId?: number
  LegalAddress?: AddressData
  DeliveryAddressEntity?: AddressData
  CreatedAt?: string
  UpdatedAt?: string
  DeletedAt?: string
}

export interface CreateClientData {
  Name: string
  FullName?: string
  Address?: string
  ClientType?: number
  TerritorialGroupId?: number
  Credit?: number
  [key: string]: unknown
}

/**
 * API для работы с клиентами
 */
export const clientsApi = {
  /**
   * Получить список всех клиентов
   */
  getAll: async (): Promise<Client[]> => {
    return apiClient.get<Client[]>('/clients')
  },

  /**
   * Получить клиента по ID
   */
  getById: async (id: number): Promise<Client> => {
    return apiClient.get<Client>(`/clients/${id}`)
  },

  /**
   * Создать нового клиента
   */
  create: async (data: CreateClientData): Promise<{ success: boolean; message: string; data: Client }> => {
    return apiClient.post<{ success: boolean; message: string; data: Client }>('/clients/create', data)
  },

  /**
   * Обновить клиента
   */
  update: async (id: number, data: Partial<CreateClientData>): Promise<{ success: boolean; message: string; data: Client }> => {
    return apiClient.put<{ success: boolean; message: string; data: Client }>(`/clients/${id}/update`, data)
  },

  /**
   * Удалить клиента
   */
  delete: async (id: number): Promise<{ success: boolean; message: string }> => {
    return apiClient.delete<{ success: boolean; message: string }>(`/clients/${id}/delete`)
  },

  /**
   * Получить клиентов по датам доставки
   * @param fromDate Дата начала (формат: YYYY-MM-DD)
   * @param toDate Дата окончания (формат: YYYY-MM-DD)
   */
  getByDeliveryDates: async (fromDate: string, toDate: string): Promise<Array<{ ID: number; Name: string }>> => {
    const params = new URLSearchParams()
    if (fromDate) params.append('delivery_from_date', fromDate)
    if (toDate) params.append('delivery_to_date', toDate)
    return apiClient.get<Array<{ ID: number; Name: string }>>(`/clients/by-delivery-dates?${params.toString()}`)
  },

  /**
   * Сгенерировать карточку клиента
   */
  generateCard: async (
    id: number,
    fromDate: string,
    toDate: string,
    dateType: 'date_admission' | 'date_shipment' = 'date_admission',
    contractId?: number
  ): Promise<Blob> => {
    const body = {
      from_date: fromDate,
      to_date: toDate,
      date_type: dateType,
      ...(contractId && { contract_id: contractId }),
    }
    // Используем POST запрос с JSON body, но ожидаем файл в ответе
    const url = `${API_CONFIG.baseURL}/clients/${id}/card`
    
    console.log('Запрос на генерацию карточки:', {
      url,
      method: 'POST',
      body,
    })
    
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': API_CONFIG.apiKey,
      },
      body: JSON.stringify(body),
    })
    
    console.log('Ответ сервера:', {
      status: response.status,
      statusText: response.statusText,
      headers: Object.fromEntries(response.headers.entries()),
    })
    
    if (!response.ok) {
      let errorMessage = `HTTP error! status: ${response.status}`
      try {
        const contentType = response.headers.get('content-type')
        if (contentType && contentType.includes('application/json')) {
          const errorData = await response.json()
          errorMessage = errorData.message || errorData.error || errorMessage
          console.error('Ошибка от сервера (JSON):', errorData)
        } else {
          const errorText = await response.text()
          if (errorText) {
            errorMessage = errorText
            console.error('Ошибка от сервера (текст):', errorText)
          }
        }
      } catch (e) {
        console.error('Ошибка при парсинге ошибки:', e)
      }
      throw new Error(errorMessage)
    }
    
    const blob = await response.blob()
    console.log('Blob получен:', {
      size: blob.size,
      type: blob.type,
    })
    
    return blob
  },

  /**
   * Экспорт заказов клиента в Word (кнопка W)
   */
  exportWord: async (
    id: number,
    fromDate: string,
    toDate: string
  ): Promise<Blob> => {
    const body = {
      from_date: fromDate,
      to_date: toDate,
    }
    
    const url = `${API_CONFIG.baseURL}/clients/${id}/export-word`
    
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': API_CONFIG.apiKey,
      },
      body: JSON.stringify(body),
    })
    
    if (!response.ok) {
      const errorText = await response.text()
      throw new Error(`HTTP error! status: ${response.status}, message: ${errorText}`)
    }
    
    const blob = await response.blob()
    return blob
  },
}

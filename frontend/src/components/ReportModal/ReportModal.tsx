import React, { useState, useEffect } from 'react'
import Modal from '../Modal/Modal'
import DateRange from '../DateRange/DateRange'
import { clientsApi } from '../../api/clients'
import '../../components/Form/Form.css'
import './ReportModal.css'

export interface ReportModalField {
  type: 'date' | 'client' | 'order' | 'text'
  name: string
  label: string
  required?: boolean
  placeholder?: string
}

export interface ReportModalProps {
  isOpen: boolean
  onClose: () => void
  title: string
  reportName: string
  actionUrl: string
  fields: ReportModalField[]
}

export default function ReportModal({
  isOpen,
  onClose,
  title,
  reportName,
  actionUrl,
  fields,
}: ReportModalProps) {
  const [formData, setFormData] = useState<Record<string, string | string[]>>({})
  const [clients, setClients] = useState<Array<{ id: number; name: string }>>([])
  const [loadingClients, setLoadingClients] = useState(false)

  // Проверяем, это ли отчёт "Доставка"
  const isDeliveryReport = reportName === 'Доставка' || actionUrl.includes('/delivery')

  // Преобразование даты из DD.MM.YYYY в YYYY-MM-DD
  const convertDateToApiFormat = (dateStr: string): string | null => {
    if (!dateStr) return null
    // Если уже в формате YYYY-MM-DD
    if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
    // Если в формате DD.MM.YYYY, преобразуем
    const parts = dateStr.split('.')
    if (parts.length === 3) {
      return `${parts[2]}-${parts[1]}-${parts[0]}`
    }
    return null
  }

  // Загружаем клиентов по датам доставки для отчёта "Доставка"
  const loadClientsByDeliveryDates = async (fromDate: string, toDate: string) => {
    if (!fromDate || !toDate) {
      setClients([])
      return
    }

    try {
      setLoadingClients(true)
      const fromDateApi = convertDateToApiFormat(fromDate)
      const toDateApi = convertDateToApiFormat(toDate)
      
      if (!fromDateApi || !toDateApi) {
        setClients([])
        return
      }

      const data = await clientsApi.getByDeliveryDates(fromDateApi, toDateApi)
      setClients(
        data.map((client) => ({
          id: client.ID,
          name: client.Name || `ID: ${client.ID}`,
        }))
      )
    } catch (error) {
      console.error('Ошибка загрузки клиентов по датам доставки:', error)
      setClients([])
    } finally {
      setLoadingClients(false)
    }
  }

  // Загружаем список всех клиентов (для других отчётов)
  const loadAllClients = async () => {
    try {
      setLoadingClients(true)
      const data = await clientsApi.getAll()
      setClients(
        data.map((client) => ({
          id: client.ID,
          name: client.FullName || client.Name || `ID: ${client.ID}`,
        }))
      )
    } catch (error) {
      console.error('Ошибка загрузки клиентов:', error)
    } finally {
      setLoadingClients(false)
    }
  }

  // Загружаем клиентов при открытии модалки
  useEffect(() => {
    if (isOpen && fields.some((f) => f.type === 'client')) {
      if (isDeliveryReport) {
        // Для отчёта "Доставка" загружаем клиентов только если есть даты
        const fromDate = formData['delivery_from_date']
        const toDate = formData['delivery_to_date']
        // Для дат всегда должен быть string, не массив
        const fromDateStr = Array.isArray(fromDate) ? fromDate[0] : fromDate
        const toDateStr = Array.isArray(toDate) ? toDate[0] : toDate
        if (fromDateStr && toDateStr) {
          loadClientsByDeliveryDates(fromDateStr, toDateStr)
        } else {
          setClients([])
        }
      } else {
        // Для других отчётов загружаем всех клиентов
        loadAllClients()
      }
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isOpen])

  // Отслеживаем изменения дат для отчёта "Доставка"
  useEffect(() => {
    if (isDeliveryReport && isOpen) {
      const fromDate = formData['delivery_from_date']
      const toDate = formData['delivery_to_date']
      // Для дат всегда должен быть string, не массив
      const fromDateStr = Array.isArray(fromDate) ? fromDate[0] : fromDate
      const toDateStr = Array.isArray(toDate) ? toDate[0] : toDate
      if (fromDateStr && toDateStr) {
        loadClientsByDeliveryDates(fromDateStr, toDateStr)
      } else {
        setClients([])
      }
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [formData['delivery_from_date'], formData['delivery_to_date'], isDeliveryReport, isOpen])

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    
    // Проверяем, реализован ли отчет
    if (actionUrl === '#' || !actionUrl) {
      alert('Этот отчет еще не реализован')
      return
    }
    
    // Проверяем, что обязательные поля заполнены
    const requiredFields = fields.filter((f) => f.required)
    const missingFields = requiredFields.filter((f) => {
      if (f.type === 'date') {
        // Для дат проверяем оба поля
        const dateFieldName = f.name
        let fromFieldName = `${dateFieldName}_from_date`
        let toFieldName = `${dateFieldName}_to_date`
        
        // Определяем правильные имена полей
        if (dateFieldName === 'material') {
          fromFieldName = 'from_date_material'
          toFieldName = 'to_date_material'
        } else if (dateFieldName === 'reconciliation_report') {
          fromFieldName = 'from_date_reconciliation_report'
          toFieldName = 'to_date_reconciliation_report'
        } else if (dateFieldName === 'contracts') {
          fromFieldName = 'contracts_from_date'
          toFieldName = 'contracts_to_date'
        } else if (dateFieldName === 'register_invoicest') {
          fromFieldName = 'register_invoicest_from_date'
          toFieldName = 'register_invoicest_to_date'
        } else if (dateFieldName === 'volumn_prodaction') {
          fromFieldName = 'volumn_prodaction_from_date'
          toFieldName = 'volumn_prodaction_to_date'
        } else if (dateFieldName === 'volumn_prodaction_type_two') {
          fromFieldName = 'volumn_prodaction_typ_two_from_date'
          toFieldName = 'volumn-prodaction_type_two_to_date'
        } else if (dateFieldName === 'delivery') {
          fromFieldName = 'delivery_from_date'
          toFieldName = 'delivery_to_date'
        }
        
        return !formData[fromFieldName] || !formData[toFieldName]
      }
      return !formData[f.name]
    })

    if (missingFields.length > 0) {
      alert('Пожалуйста, заполните все обязательные поля')
      return
    }
    
    // Для отчета "Доставка" делаем редирект на веб-страницу отчета
    if (isDeliveryReport) {
      // Формируем URL с параметрами
      const params = new URLSearchParams()
      const fromDate = formData['delivery_from_date']
      const toDate = formData['delivery_to_date']
      const clientIds = formData['client_id_delivery']
      
      if (fromDate) {
        const fromDateStr = Array.isArray(fromDate) ? fromDate[0] : fromDate
        params.append('from_date', fromDateStr)
      }
      if (toDate) {
        const toDateStr = Array.isArray(toDate) ? toDate[0] : toDate
        params.append('to_date', toDateStr)
      }
      if (clientIds) {
        const clientIdsArray = Array.isArray(clientIds) ? clientIds : [clientIds]
        clientIdsArray.forEach((id: string) => {
          if (id) params.append('client_ids[]', id)
        })
      }
      
      // Закрываем модалку
      onClose()
      
      // Редиректим на страницу отчета
      window.location.href = `/reports/delivery?${params.toString()}`
      return
    }
    
    // Для остальных отчетов - старая логика (отправка формы)
    // Создаем форму и отправляем POST запрос
    const form = document.createElement('form')
    form.method = 'POST'
    form.action = actionUrl
    form.target = '_blank' // Открываем в новой вкладке для скачивания
    form.style.display = 'none'

    // Добавляем поля формы
    Object.entries(formData).forEach(([key, value]) => {
      if (value) {
        if (Array.isArray(value)) {
          // Если значение - массив (множественный выбор клиентов), добавляем каждое значение
          value.forEach((val) => {
            if (val) {
              const input = document.createElement('input')
              input.type = 'hidden'
              input.name = `${key}[]` // Имя с [] для массива
              input.value = val
              form.appendChild(input)
            }
          })
        } else {
          const input = document.createElement('input')
          input.type = 'hidden'
          input.name = key
          input.value = value
          form.appendChild(input)
        }
      }
    })

    // Логируем данные для отладки
    console.log('Отправка отчета:', {
      actionUrl,
      formData,
    })

    document.body.appendChild(form)
    form.submit()
    
    // Удаляем форму после отправки
    setTimeout(() => {
      if (document.body.contains(form)) {
        document.body.removeChild(form)
      }
    }, 1000)

    // Закрываем модалку
    setTimeout(() => {
      onClose()
      setFormData({})
    }, 500)
  }

  const handleChange = (name: string, value: string) => {
    setFormData((prev) => ({ ...prev, [name]: value }))
  }

  const handleMultiSelectChange = (name: string, selectedOptions: HTMLCollectionOf<HTMLOptionElement>) => {
    const values = Array.from(selectedOptions)
      .filter(option => option.selected)
      .map(option => option.value)
    setFormData((prev) => ({ ...prev, [name]: values }))
  }

  const handleDateChange = (name: string, fromDate: string, toDate: string) => {
    // Определяем правильные имена полей в зависимости от базового имени
    let fromFieldName = `${name}_from_date`
    let toFieldName = `${name}_to_date`
    
    // Специальные случаи для разных типов отчетов
    if (name === 'material') {
      fromFieldName = 'from_date_material'
      toFieldName = 'to_date_material'
    } else if (name === 'reconciliation_report') {
      fromFieldName = 'from_date_reconciliation_report'
      toFieldName = 'to_date_reconciliation_report'
    } else if (name === 'contracts') {
      fromFieldName = 'contracts_from_date'
      toFieldName = 'contracts_to_date'
    } else if (name === 'register_invoicest') {
      fromFieldName = 'register_invoicest_from_date'
      toFieldName = 'register_invoicest_to_date'
    } else if (name === 'volumn_prodaction') {
      fromFieldName = 'volumn_prodaction_from_date'
      toFieldName = 'volumn_prodaction_to_date'
    } else if (name === 'volumn_prodaction_type_two') {
      fromFieldName = 'volumn_prodaction_typ_two_from_date'
      toFieldName = 'volumn-prodaction_type_two_to_date'
    } else if (name === 'delivery') {
      fromFieldName = 'delivery_from_date'
      toFieldName = 'delivery_to_date'
    }
    
    setFormData((prev) => {
      const newData = {
        ...prev,
        [fromFieldName]: fromDate,
        [toFieldName]: toDate,
      }
      
      // Если это отчёт "Доставка" и обе даты заполнены, загружаем клиентов
      if (name === 'delivery' && fromDate && toDate && isDeliveryReport) {
        // Загружаем клиентов асинхронно
        loadClientsByDeliveryDates(fromDate, toDate)
        // Сбрасываем выбранного клиента при изменении дат
        if (prev['client_id_delivery']) {
          delete newData['client_id_delivery']
        }
      }
      
      return newData
    })
  }

  const handleReset = () => {
    setFormData({})
    onClose()
  }

  if (!isOpen) return null

  return (
    <Modal isOpen={isOpen} onClose={onClose} title={title}>
      <form onSubmit={handleSubmit} className="report-modal-form">
        <div className="report-modal-content">
          <h3 className="report-modal-subtitle">{reportName}</h3>

          {fields.map((field) => {
            if (field.type === 'date') {
              // Определяем правильные имена полей в зависимости от базового имени
              const dateFieldName = field.name
              let fromFieldName = `${dateFieldName}_from_date`
              let toFieldName = `${dateFieldName}_to_date`
              
              // Специальные случаи для разных типов отчетов
              if (dateFieldName === 'material') {
                fromFieldName = 'from_date_material'
                toFieldName = 'to_date_material'
              } else if (dateFieldName === 'reconciliation_report') {
                fromFieldName = 'from_date_reconciliation_report'
                toFieldName = 'to_date_reconciliation_report'
              } else if (dateFieldName === 'contracts') {
                fromFieldName = 'contracts_from_date'
                toFieldName = 'contracts_to_date'
              } else if (dateFieldName === 'register_invoicest') {
                fromFieldName = 'register_invoicest_from_date'
                toFieldName = 'register_invoicest_to_date'
              } else if (dateFieldName === 'volumn_prodaction') {
                fromFieldName = 'volumn_prodaction_from_date'
                toFieldName = 'volumn_prodaction_to_date'
              } else if (dateFieldName === 'volumn_prodaction_type_two') {
                fromFieldName = 'volumn_prodaction_typ_two_from_date'
                toFieldName = 'volumn-prodaction_type_two_to_date'
              } else if (dateFieldName === 'delivery') {
                fromFieldName = 'delivery_from_date'
                toFieldName = 'delivery_to_date'
              }
              
              const fromDateValue = formData[fromFieldName]
              const toDateValue = formData[toFieldName]
              // Для дат всегда должен быть string, не массив
              const fromDate = Array.isArray(fromDateValue) ? fromDateValue[0] : (fromDateValue || undefined)
              const toDate = Array.isArray(toDateValue) ? toDateValue[0] : (toDateValue || undefined)

              return (
                <div key={field.name} className="form-group">
                  <DateRange
                    label={field.label}
                    fromDate={fromDate}
                    toDate={toDate}
                    onChange={(from, to) => handleDateChange(dateFieldName, from, to)}
                    required={field.required}
                  />
                </div>
              )
            }

            if (field.type === 'client') {
              const hasClientField = fields.some((f) => f.type === 'client')
              const isDeliveryClientField = isDeliveryReport && field.name === 'client_id_delivery'
              const isMultiple = isDeliveryClientField // Для отчета "Доставка" множественный выбор
              const currentValue = formData[field.name]
              const selectedValues = Array.isArray(currentValue) ? currentValue : (currentValue ? [currentValue] : [])
              const [isClientDropdownOpen, setIsClientDropdownOpen] = React.useState(false)
              const clientDropdownRef = React.useRef<HTMLDivElement>(null)
              
              // Закрытие dropdown при клике вне его
              React.useEffect(() => {
                const handleClickOutside = (event: MouseEvent) => {
                  if (clientDropdownRef.current && !clientDropdownRef.current.contains(event.target as Node)) {
                    setIsClientDropdownOpen(false)
                  }
                }
                if (isClientDropdownOpen) {
                  document.addEventListener('mousedown', handleClickOutside)
                }
                return () => {
                  document.removeEventListener('mousedown', handleClickOutside)
                }
              }, [isClientDropdownOpen])
              
              const handleClientToggle = (clientId: string) => {
                const id = String(clientId)
                if (isMultiple) {
                  const current = Array.isArray(currentValue) ? currentValue : (currentValue ? [String(currentValue)] : [])
                  if (current.includes(id)) {
                    const newValues = current.filter(v => v !== id)
                    setFormData((prev) => ({ ...prev, [field.name]: newValues.length > 0 ? newValues : [] }))
                  } else {
                    setFormData((prev) => ({ ...prev, [field.name]: [...current, id] }))
                  }
                } else {
                  handleChange(field.name, id)
                  setIsClientDropdownOpen(false)
                }
              }
              
              if (isMultiple) {
                return (
                  <div key={field.name} className="form-group">
                    <label className="form-label">
                      {field.label}
                      {isDeliveryClientField && (
                        <span style={{ fontSize: '0.85em', color: '#666', marginLeft: '8px' }}>
                          {loadingClients ? '(загрузка...)' : clients.length > 0 ? `(${clients.length} найдено)` : '(выберите период)'}
                          {selectedValues.length > 0 && ` (выбрано: ${selectedValues.length})`}
                        </span>
                      )}
                    </label>
                    <div ref={clientDropdownRef} style={{ position: 'relative' }}>
                      <div
                        className="form-input"
                        onClick={() => !loadingClients && clients.length > 0 && setIsClientDropdownOpen(!isClientDropdownOpen)}
                        style={{
                          cursor: loadingClients || clients.length === 0 ? 'not-allowed' : 'pointer',
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          backgroundColor: loadingClients || clients.length === 0 ? '#f5f5f5' : 'white'
                        }}
                      >
                        <span style={{ color: selectedValues.length > 0 ? '#333' : '#999' }}>
                          {selectedValues.length > 0 ? `Выбрано: ${selectedValues.length}` : 'Выберите клиентов'}
                        </span>
                        <span style={{ color: '#666' }}>▼</span>
                      </div>
                      {isClientDropdownOpen && clients.length > 0 && (
                        <div
                          style={{
                            position: 'absolute',
                            top: '100%',
                            left: 0,
                            right: 0,
                            backgroundColor: 'white',
                            border: '1px solid #ddd',
                            borderRadius: '4px',
                            maxHeight: '300px',
                            overflowY: 'auto',
                            zIndex: 1000,
                            marginTop: '4px',
                            boxShadow: '0 2px 8px rgba(0,0,0,0.1)'
                          }}
                        >
                          {clients.map((client) => {
                            const isSelected = selectedValues.includes(String(client.id))
                            return (
                              <label
                                key={client.id}
                                style={{
                                  display: 'flex',
                                  alignItems: 'center',
                                  padding: '8px 12px',
                                  cursor: 'pointer',
                                  backgroundColor: isSelected ? '#e3f2fd' : 'transparent'
                                }}
                                onMouseEnter={(e) => {
                                  if (!isSelected) {
                                    e.currentTarget.style.backgroundColor = '#f5f5f5'
                                  }
                                }}
                                onMouseLeave={(e) => {
                                  if (!isSelected) {
                                    e.currentTarget.style.backgroundColor = 'transparent'
                                  }
                                }}
                              >
                                <input
                                  type="checkbox"
                                  checked={isSelected}
                                  onChange={() => handleClientToggle(String(client.id))}
                                  style={{ marginRight: '8px' }}
                                />
                                <span>{client.name}</span>
                              </label>
                            )
                          })}
                        </div>
                      )}
                    </div>
                  </div>
                )
              }
              
              return (
                <div key={field.name} className="form-group">
                  <label className="form-label">
                    {field.label}
                    {isDeliveryClientField && (
                      <span style={{ fontSize: '0.85em', color: '#666', marginLeft: '8px' }}>
                        {loadingClients ? '(загрузка...)' : clients.length > 0 ? `(${clients.length} найдено)` : '(выберите период)'}
                      </span>
                    )}
                  </label>
                  <select
                    className="form-input"
                    name={field.name}
                    value={formData[field.name] || ''}
                    onChange={(e) => handleChange(field.name, e.target.value)}
                    required={field.required}
                    disabled={loadingClients || (isDeliveryClientField && clients.length === 0)}
                  >
                    <option value="">
                      {loadingClients 
                        ? 'Загрузка клиентов...' 
                        : isDeliveryClientField && clients.length === 0
                        ? 'Сначала выберите период'
                        : field.placeholder || 'Выберите клиента'}
                    </option>
                    {clients.map((client) => (
                      <option key={client.id} value={client.id}>
                        {client.name}
                      </option>
                    ))}
                  </select>
                </div>
              )
            }

            if (field.type === 'order') {
              return (
                <div key={field.name} className="form-group">
                  <label className="form-label">{field.label}</label>
                  <input
                    type="number"
                    className="form-input"
                    name={field.name}
                    value={formData[field.name] || ''}
                    onChange={(e) => handleChange(field.name, e.target.value)}
                    placeholder={field.placeholder}
                    required={field.required}
                  />
                </div>
              )
            }

            return null
          })}
        </div>

        <div className="report-modal-actions">
          <button type="submit" className="form-button primary">
            Ок
          </button>
          <button type="button" className="form-button secondary" onClick={handleReset}>
            Отмена
          </button>
        </div>
      </form>
    </Modal>
  )
}

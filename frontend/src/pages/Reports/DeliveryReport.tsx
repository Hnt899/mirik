import React, { useState, useEffect } from 'react'
import { useSearchParams, useNavigate } from 'react-router-dom'
import { clientsApi } from '../../api/clients'
import './DeliveryReport.css'

interface DeliveryReportData {
  start_date: string
  end_date: string
  orders: Record<string, any>
  clients: Record<string, string>
  clients2group: Record<string, number[]>
  products: Record<string, any>
  groups: Record<string, { name: string; location: string }>
  groups_id: number[]
  sizes: number[]
  total: Record<string, any>
  pyramid_number: Record<string, any>
  data: Record<string, any>
  isEmpty?: boolean // Флаг для пустых отчётов
  emptyMessage?: string // Сообщение для пустых отчётов
}

interface DeliveryReportProps {
  clientId?: number
  clientName?: string
}

export default function DeliveryReport() {
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const [reports, setReports] = useState<Array<DeliveryReportData & { clientId?: number; clientName?: string }>>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const fromDate = searchParams.get('from_date') || ''
  const toDate = searchParams.get('to_date') || ''
  const clientIds = searchParams.getAll('client_ids[]').map(id => parseInt(id)).filter(id => !isNaN(id))

  useEffect(() => {
    async function loadReports() {
      try {
        setLoading(true)
        setError(null)

        if (!fromDate || !toDate) {
          setError('Не указаны даты периода')
          setLoading(false)
          return
        }

        // Если клиенты не выбраны, загружаем отчет для всех клиентов
        if (clientIds.length === 0) {
          try {
            const data = await loadReportData(fromDate, toDate, null)
            if (data) {
              setReports([data])
            } else {
              // Если отчёт пустой, показываем сообщение
              setReports([{ 
                isEmpty: true, 
                emptyMessage: 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
                start_date: fromDate,
                end_date: toDate,
                orders: {},
                clients: {},
                clients2group: {},
                products: {},
                groups: {},
                groups_id: [],
                sizes: [],
                total: {},
                pyramid_number: {},
                data: {}
              }])
            }
          } catch (err: any) {
            // Если ошибка при загрузке, показываем пустой отчёт
            setReports([{ 
              isEmpty: true, 
              emptyMessage: err.message || 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
              start_date: fromDate,
              end_date: toDate,
              orders: {},
              clients: {},
              clients2group: {},
              products: {},
              groups: {},
              groups_id: [],
              sizes: [],
              total: {},
              pyramid_number: {},
              data: {}
            }])
          }
        } else if (clientIds.length === 1) {
          // Один клиент - один запрос
          try {
            const data = await loadReportData(fromDate, toDate, clientIds[0])
            if (data) {
              setReports([{ ...data, clientId: clientIds[0] }])
            } else {
              // Если отчёт пустой, загружаем имя клиента и показываем сообщение
              let clientName = `ID: ${clientIds[0]}`
              try {
                const client = await clientsApi.getById(clientIds[0])
                clientName = client.Name || clientName
              } catch (e) {
                // Игнорируем ошибку загрузки имени клиента
              }
              setReports([{ 
                isEmpty: true, 
                clientId: clientIds[0],
                clientName,
                emptyMessage: 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
                start_date: fromDate,
                end_date: toDate,
                orders: {},
                clients: { [clientIds[0]]: clientName },
                clients2group: {},
                products: {},
                groups: {},
                groups_id: [],
                sizes: [],
                total: {},
                pyramid_number: {},
                data: {}
              }])
            }
          } catch (err: any) {
            // Если ошибка при загрузке, загружаем имя клиента и показываем пустой отчёт
            let clientName = `ID: ${clientIds[0]}`
            try {
              const client = await clientsApi.getById(clientIds[0])
              clientName = client.Name || clientName
            } catch (e) {
              // Игнорируем ошибку загрузки имени клиента
            }
            setReports([{ 
              isEmpty: true, 
              clientId: clientIds[0],
              clientName,
              emptyMessage: err.message || 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
              start_date: fromDate,
              end_date: toDate,
              orders: {},
              clients: { [clientIds[0]]: clientName },
              clients2group: {},
              products: {},
              groups: {},
              groups_id: [],
              sizes: [],
              total: {},
              pyramid_number: {},
              data: {}
            }])
          }
        } else {
          // Несколько клиентов - несколько запросов
          const reportsData = await Promise.allSettled(
            clientIds.map(async (clientId) => {
              try {
                const data = await loadReportData(fromDate, toDate, clientId)
                if (data) {
                  return { ...data, clientId }
                } else {
                  // Если отчёт пустой, загружаем имя клиента
                  let clientName = `ID: ${clientId}`
                  try {
                    const client = await clientsApi.getById(clientId)
                    clientName = client.Name || clientName
                  } catch (e) {
                    // Игнорируем ошибку загрузки имени клиента
                  }
                  return { 
                    isEmpty: true, 
                    clientId, 
                    clientName,
                    emptyMessage: 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
                    start_date: fromDate,
                    end_date: toDate,
                    orders: {},
                    clients: { [clientId]: clientName },
                    clients2group: {},
                    products: {},
                    groups: {},
                    groups_id: [],
                    sizes: [],
                    total: {},
                    pyramid_number: {},
                    data: {}
                  } as any
                }
              } catch (err: any) {
                // Если ошибка при загрузке одного отчёта, возвращаем пустой отчёт
                let clientName = `ID: ${clientId}`
                try {
                  const client = await clientsApi.getById(clientId)
                  clientName = client.Name || clientName
                } catch (e) {
                  // Игнорируем ошибку загрузки имени клиента
                }
                return { 
                  isEmpty: true, 
                  clientId, 
                  clientName,
                  emptyMessage: err.message || 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
                  start_date: fromDate,
                  end_date: toDate,
                  orders: {},
                  clients: { [clientId]: clientName },
                  clients2group: {},
                  products: {},
                  groups: {},
                  groups_id: [],
                  sizes: [],
                  total: {},
                  pyramid_number: {},
                  data: {}
                } as any
              }
            })
          )
          // Обрабатываем результаты - успешные и неуспешные
          const processedReports = await Promise.all(
            reportsData.map(async (result, index) => {
              if (result.status === 'fulfilled') {
                return result.value
              } else {
                // Если запрос упал с ошибкой, создаём пустой отчёт
                const clientId = clientIds[index]
                let clientName = `ID: ${clientId}`
                try {
                  const client = await clientsApi.getById(clientId)
                  clientName = client.Name || clientName
                } catch (e) {
                  // Игнорируем ошибку загрузки имени клиента
                }
                return { 
                  isEmpty: true, 
                  clientId, 
                  clientName,
                  emptyMessage: 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.',
                  start_date: fromDate,
                  end_date: toDate,
                  orders: {},
                  clients: { [clientId]: clientName },
                  clients2group: {},
                  products: {},
                  groups: {},
                  groups_id: [],
                  sizes: [],
                  total: {},
                  pyramid_number: {},
                  data: {}
                } as any
              }
            })
          )
          setReports(processedReports)
          
          // Автоматически скачиваем объединенный файл при множественном выборе
          if (clientIds.length > 1) {
            handleDownloadCombined()
          }
        }
      } catch (err: any) {
        // Глобальная ошибка только если не удалось загрузить вообще ничего
        setError(err.message || 'Не удалось загрузить отчет')
        console.error('Ошибка загрузки отчета:', err)
      } finally {
        setLoading(false)
      }
    }

    loadReports()
  }, [fromDate, toDate, clientIds.join(',')])
  
  // Функция для скачивания объединенного отчета
  const handleDownloadCombined = async () => {
    if (!fromDate || !toDate || clientIds.length === 0) {
      console.log('handleDownloadCombined: недостаточно данных', { fromDate, toDate, clientIds })
      return
    }
    
    try {
      const formatDateForBackend = (dateStr: string): string => {
        if (!dateStr) return ''
        // Если дата уже в формате YYYY-MM-DD, возвращаем как есть
        if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
          return dateStr
        }
        // Если дата в формате DD.MM.YYYY, преобразуем
        if (/^\d{2}\.\d{2}\.\d{4}$/.test(dateStr)) {
          const parts = dateStr.split('.')
          return `${parts[2]}-${parts[1]}-${parts[0]}`
        }
        // Пробуем распарсить как дату
        const date = new Date(dateStr)
        if (!isNaN(date.getTime())) {
          const year = date.getFullYear()
          const month = String(date.getMonth() + 1).padStart(2, '0')
          const day = String(date.getDate()).padStart(2, '0')
          return `${year}-${month}-${day}`
        }
        return dateStr
      }

      // Используем fetch для скачивания файла
      const fromDateFormatted = formatDateForBackend(fromDate)
      const toDateFormatted = formatDateForBackend(toDate)
      
      console.log('Скачивание объединенного отчета:', {
        fromDate,
        toDate,
        fromDateFormatted,
        toDateFormatted,
        clientIds
      })

      if (!fromDateFormatted || !toDateFormatted) {
        console.error('Не удалось преобразовать даты:', { fromDate, toDate, fromDateFormatted, toDateFormatted })
        return
      }

      const formData = new FormData()
      formData.append('delivery_from_date', fromDateFormatted)
      formData.append('delivery_to_date', toDateFormatted)
      
      // Добавляем все выбранные клиенты
      clientIds.forEach((clientId) => {
        formData.append('client_ids[]', clientId.toString())
      })

      // Логируем данные перед отправкой
      console.log('Отправка данных:', {
        delivery_from_date: fromDateFormatted,
        delivery_to_date: toDateFormatted,
        client_ids: clientIds
      })

      const response = await fetch('/admin/report/delivery-combined', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin', // Отправляем cookies для сессии
      })

      if (!response.ok) {
        const errorText = await response.text()
        console.error('Ошибка скачивания объединенного отчета:', response.status, errorText)
        // Не показываем ошибку пользователю, просто логируем
        return
      }

      // Проверяем content-type для определения типа ответа
      const contentType = response.headers.get('content-type') || ''
      
      if (contentType.includes('application/json')) {
        // Если это JSON ошибка, логируем
        const errorData = await response.json()
        console.error('Ошибка скачивания объединенного отчета:', errorData)
        return
      }

      // Скачиваем файл
      const blob = await response.blob()
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `Доставка_объединенный_${formatDateForBackend(fromDate)}_${formatDateForBackend(toDate)}.xlsx`
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
    } catch (error) {
      console.error('Ошибка скачивания объединенного отчета:', error)
      // Не показываем ошибку пользователю, просто логируем
    }
  }

  const loadReportData = async (fromDate: string, toDate: string, clientId: number | null): Promise<DeliveryReportData | null> => {
    // Преобразуем дату из формата DD.MM.YYYY в формат, который ожидает бэкенд
    const formatDateForBackend = (dateStr: string): string => {
      if (!dateStr) return ''
      // Если дата уже в формате YYYY-MM-DD, возвращаем как есть
      if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
        return dateStr
      }
      // Если дата в формате DD.MM.YYYY, преобразуем
      if (/^\d{2}\.\d{2}\.\d{4}$/.test(dateStr)) {
        const parts = dateStr.split('.')
        return `${parts[2]}-${parts[1]}-${parts[0]}`
      }
      return dateStr
    }

    const formData = new FormData()
    formData.append('delivery_from_date', formatDateForBackend(fromDate))
    formData.append('delivery_to_date', formatDateForBackend(toDate))
    formData.append('web', 'true')
    if (clientId) {
      formData.append('client_id_delivery', clientId.toString())
    }

    try {
      const response = await fetch('/admin/report/delivery', {
        method: 'POST',
        body: formData,
      })

      if (!response.ok) {
        // Пробуем прочитать ошибку как JSON
        let errorData: any = { message: 'Ошибка загрузки отчета' }
        try {
          const text = await response.text()
          if (text) {
            try {
              errorData = JSON.parse(text)
            } catch {
              errorData = { message: text || 'Ошибка загрузки отчета' }
            }
          }
        } catch (e) {
          // Игнорируем ошибку парсинга
        }
        
        // Если это ошибка "нет данных", возвращаем null вместо исключения
        if (errorData.message && (errorData.message.includes('Нет данных') || errorData.message.includes('нет данных'))) {
          return null
        }
        throw new Error(errorData.message || `Ошибка загрузки отчета (HTTP ${response.status})`)
      }

      // Проверяем content-type ответа
      const contentType = response.headers.get('content-type') || ''
      if (!contentType.includes('application/json')) {
        const text = await response.text()
        throw new Error(`Неожиданный формат ответа: ${contentType}. Ответ: ${text.substring(0, 200)}`)
      }

      const result = await response.json()
      
      if (!result.success) {
        // Если это ошибка "нет данных", возвращаем null вместо исключения
        if (result.message && (result.message.includes('Нет данных') || result.message.includes('нет данных'))) {
          return null
        }
        throw new Error(result.message || 'Ошибка загрузки отчета')
      }

      // Проверяем, есть ли данные в отчёте
      if (!result.data || !result.data.data || Object.keys(result.data.data).length === 0) {
        return null
      }

      return result.data
    } catch (error: any) {
      console.error('Ошибка загрузки отчета:', error)
      // Если это ошибка "нет данных", возвращаем null
      if (error.message && (error.message.includes('Нет данных') || error.message.includes('нет данных'))) {
        return null
      }
      throw error
    }
  }

  const handleDownloadExcel = async (clientId?: number) => {
    const form = document.createElement('form')
    form.method = 'POST'
    form.action = '/admin/report/delivery'
    form.target = '_blank'
    form.style.display = 'none'

    const fromDateInput = document.createElement('input')
    fromDateInput.type = 'hidden'
    fromDateInput.name = 'delivery_from_date'
    fromDateInput.value = fromDate
    form.appendChild(fromDateInput)

    const toDateInput = document.createElement('input')
    toDateInput.type = 'hidden'
    toDateInput.name = 'delivery_to_date'
    toDateInput.value = toDate
    form.appendChild(toDateInput)

    if (clientId) {
      const clientInput = document.createElement('input')
      clientInput.type = 'hidden'
      clientInput.name = 'client_id_delivery'
      clientInput.value = clientId.toString()
      form.appendChild(clientInput)
    }

    document.body.appendChild(form)
    form.submit()
    setTimeout(() => {
      if (document.body.contains(form)) {
        document.body.removeChild(form)
      }
    }, 1000)
  }

  if (loading) {
    return (
      <div style={{ padding: '40px', textAlign: 'center' }}>
        <div>Загрузка отчета...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', color: 'red' }}>
        <div>{error}</div>
        <button onClick={() => navigate('/')} style={{ marginTop: '20px', padding: '10px 20px' }}>
          Вернуться на главную
        </button>
      </div>
    )
  }

  if (reports.length === 0) {
    return (
      <div style={{ padding: '40px', textAlign: 'center' }}>
        <div>Нет данных для отображения</div>
        <button onClick={() => navigate('/')} style={{ marginTop: '20px', padding: '10px 20px' }}>
          Вернуться на главную
        </button>
      </div>
    )
  }

  return (
    <div className="delivery-report-page">
      {reports.map((report, index) => (
        <div key={index} className="delivery-report-section">
          <div className="delivery-report-header">
            <h2 className="delivery-report-title">
              Отчет по доставке
              {report.start_date && report.end_date
                ? ` на период ${formatDate(report.start_date)} - ${formatDate(report.end_date)}`
                : report.start_date
                ? ` на ${formatDate(report.start_date)}`
                : ''}
              {report.clientId && report.clients && report.clients[report.clientId] && (
                <span> - {report.clients[report.clientId]}</span>
              )}
            </h2>
            <button
              className="delivery-export-button"
              onClick={() => handleDownloadExcel(report.clientId)}
              disabled={report.isEmpty === true}
              style={{ 
                opacity: report.isEmpty === true ? 0.5 : 1,
                cursor: report.isEmpty === true ? 'not-allowed' : 'pointer'
              }}
            >
              Экспорт в Эксель
            </button>
          </div>
          {report.isEmpty === true ? (
            <div style={{ padding: '40px', textAlign: 'center', color: '#666' }}>
              <div>{report.emptyMessage || 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.'}</div>
            </div>
          ) : (
            <DeliveryReportTable report={report} />
          )}
        </div>
      ))}
    </div>
  )
}

function DeliveryReportTable({ report }: { report: DeliveryReportData & { clientId?: number; clientName?: string } }) {
  const { data, clients, clients2group, groups, sizes, total, pyramid_number } = report
  const rowSpan = Object.keys(data).length > 1 ? 2 : 1

  return (
    <div style={{ overflow: 'auto' }}>
      <table className="delivery-report-table" style={{ borderBottom: '0px' }}>
        <thead>
          <tr>
            <th rowSpan={rowSpan} style={{ width: '75px' }}>
              №<br />п/п
            </th>
            <th rowSpan={rowSpan}>Заказчики</th>
            {Object.keys(data).map((key) => {
              if (rowSpan === 1) {
                return (
                  <React.Fragment key={key}>
                    <th>СП</th>
                    <th>Количество</th>
                    <th>№ заказа</th>
                    <th>№ пирамиды</th>
                    <th>№ рейса</th>
                    <th>Примечания</th>
                  </React.Fragment>
                )
              } else {
                return (
                  <th key={key} colSpan={6}>
                    {formatDate(key)}
                  </th>
                )
              }
            })}
          </tr>
          {rowSpan === 2 && (
            <tr>
              {Object.keys(data).map((key) => (
                <React.Fragment key={key}>
                  <th>СП</th>
                  <th>Количество</th>
                  <th>№ заказа</th>
                  <th>№ пирамиды</th>
                  <th>№ рейса</th>
                  <th>Примечания</th>
                </React.Fragment>
              ))}
            </tr>
          )}
        </thead>
        <tbody>
          {Object.entries(clients2group).map(([group_id, dataclients]) => (
            <React.Fragment key={group_id}>
              <tr className="group-header">
                <td colSpan={2 + Object.keys(data).length * 6} align="center">
                  <b>
                    {groups[group_id]?.name}, {groups[group_id]?.location}
                  </b>
                </td>
              </tr>
              {dataclients.map((client_id, num) => (
                <React.Fragment key={client_id}>
                  {sizes.map((size, ksize) => (
                    <tr key={`${client_id}-${size}-${ksize}`}>
                      {ksize === 0 && (
                        <>
                          <td rowSpan={sizes.length} style={{ minWidth: '55px' }}>
                            {num + 1}
                          </td>
                          <td rowSpan={sizes.length}>{clients[client_id]}</td>
                        </>
                      )}
                      {Object.keys(data).map((date_id) => {
                        const client = data[date_id]?.[group_id]?.[client_id]
                        return (
                          <React.Fragment key={date_id}>
                            <td>{size}</td>
                            <td>{client?.count?.[size] || ''}</td>
                            <td>
                              {client?.orders?.[size]
                                ? Array.from(new Set(client.orders[size])).join(', ')
                                : ''}
                            </td>
                            <td>
                              {client?.pyramids?.[size]
                                ? Array.from(new Set(client.pyramids[size])).join(', ')
                                : ''}
                            </td>
                            <td>
                              {client?.reice?.[size]
                                ? Array.from(new Set(client.reice[size])).join(', ')
                                : ''}
                            </td>
                            <td>
                              {client?.comments?.[size]
                                ? Array.from(new Set(client.comments[size])).join(', ')
                                : ''}
                            </td>
                          </React.Fragment>
                        )
                      })}
                    </tr>
                  ))}
                </React.Fragment>
              ))}
              {/* ИТОГО для группы */}
              {sizes.map((sz, szIndex) => (
                <tr key={`total-${group_id}-${sz}`} className="total-row">
                  {szIndex === 0 && (
                    <>
                      <td rowSpan={sizes.length}></td>
                      <td rowSpan={sizes.length}>ИТОГО</td>
                    </>
                  )}
                  {Object.keys(data).map((date_id) => {
                    const itog =
                      total[date_id]?.groups?.[group_id]?.[sz] || 0
                    return (
                      <React.Fragment key={date_id}>
                        <td>{sz}</td>
                        <td>{itog}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                      </React.Fragment>
                    )
                  })}
                </tr>
              ))}
            </React.Fragment>
          ))}
          {/* ВСЕГО */}
          {sizes.map((sz, szIndex) => (
            <tr key={`grand-total-${sz}`} className="grand-total-row">
              {szIndex === 0 && (
                <>
                  <td rowSpan={sizes.length}></td>
                  <td rowSpan={sizes.length}>ВСЕГО</td>
                </>
              )}
              {Object.keys(data).map((date_id) => {
                const itog = total[date_id]?.itogo?.[sz] || 0
                return (
                  <React.Fragment key={date_id}>
                    <td>{sz}</td>
                    <td>{itog}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                  </React.Fragment>
                )
              })}
            </tr>
          ))}
          {/* Секция Примечание */}
          <tr>
            <td colSpan={2 + Object.keys(data).length * 6} style={{ border: '0px' }}>
              Примечание
            </td>
          </tr>
          <tr>
            {Object.keys(data).map((date_id, index) => {
              // Собираем ВСЕ пирамиды из всех дат (как в PHP коде)
              // Структура: pyramid_number[day][pyramid_number][size]
              const allPyramids: Array<{ number: any; date: string }> = []
              
              // Проходим по всем датам и собираем все пирамиды (как в PHP: foreach ($pyramid_number as $day => $items))
              Object.entries(pyramid_number).forEach(([day, items]) => {
                // Проходим по всем пирамидам для этой даты (как в PHP: foreach ($items as $number))
                Object.values(items).forEach((number: any) => {
                  allPyramids.push({ number, date: day })
                })
              })

              return (
                <td
                  key={date_id}
                  colSpan={index === 0 ? 8 : 6}
                  style={{ border: 'none', padding: '0px' }}
                >
                  <table className="delivery-report-note-table" style={{ width: 'auto', marginBottom: '0px' }}>
                    <thead>
                      <tr>
                        {index === 0 && (
                          <>
                            <th style={{ width: '76px', minWidth: '76px' }}>Примечание</th>
                            <th></th>
                          </>
                        )}
                        <th>глубина сп</th>
                        <th>ширина сп</th>
                        <th>количество в стопке</th>
                        <th>примечание</th>
                      </tr>
                    </thead>
                    <tbody>
                      {allPyramids.map(({ number, date: pyramidDate }, itemIndex) => {
                        // Находим первую непустую запись для получения name и number
                        let name = null
                        let pnum = null
                        for (const sz of sizes) {
                          if (number[sz]?.name) {
                            name = number[sz].name
                            pnum = number[sz].number
                            break
                          }
                        }

                        // Проверяем, относится ли пирамида к текущей дате (как в PHP: @$number[array_key_first($number)]['date'] != $date_id)
                        // Берем первую запись для проверки даты
                        const firstKey = Object.keys(number).find(key => number[key]?.date)
                        const belongsToDate = firstKey ? number[firstKey].date === date_id : pyramidDate === date_id

                        return (
                          <React.Fragment key={`${date_id}-${itemIndex}`}>
                            {sizes.map((size, sizeIndex) => {
                              // Показываем данные только если пирамида относится к текущей дате
                              // (как в PHP: @$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['width'])
                              const width = belongsToDate ? (number[size]?.width || '') : ''
                              const countValue = belongsToDate ? (number[size]?.count || '') : ''
                              const remark = belongsToDate ? (number[size]?.remark || '') : ''

                              return (
                                <tr key={`${date_id}-${itemIndex}-${size}`}>
                                  {sizeIndex === 0 && index === 0 && (
                                    <>
                                      <td rowSpan={sizes.length} style={{ width: '76px', minWidth: '76px' }}>
                                        {pnum || ''}
                                      </td>
                                      <td rowSpan={sizes.length}>{name || ''}</td>
                                    </>
                                  )}
                                  <td>{size}</td>
                                  <td>{width}</td>
                                  <td>{countValue}</td>
                                  <td>{remark}</td>
                                </tr>
                              )
                            })}
                          </React.Fragment>
                        )
                      })}
                    </tbody>
                  </table>
                </td>
              )
            })}
          </tr>
        </tbody>
      </table>
      <p className="delivery-report-instruction">
        Если пакеты высотой более 2000мм то ставим на отдельныю пирамиду длиной от 2300мм
      </p>
    </div>
  )
}


function formatDate(dateStr: string): string {
  if (!dateStr) return ''
  const date = new Date(dateStr)
  if (isNaN(date.getTime())) return dateStr
  const day = String(date.getDate()).padStart(2, '0')
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const year = date.getFullYear()
  return `${day}.${month}.${year}`
}

import { useState, useEffect, useCallback, useRef } from 'react'
import { useNavigate } from 'react-router-dom'
import DateRange from '../../components/DateRange/DateRange'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { ordersApi, orderProductsApi, OrderFilters, OrderTableData, OrderTotalInfo, Order } from '../../api/orders'
import { API_CONFIG } from '../../api/config'
import type { ApiError } from '../../api'
import '../../components/Form/Form.css'
import './Orders.css'

/**
 * Вспомогательная функция для скачивания blob файла
 */
function downloadBlob(blob: Blob, filename: string) {
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
  window.URL.revokeObjectURL(url)
}

export default function Orders() {
  const navigate = useNavigate()
  
  // Состояние фильтров
  const [filters, setFilters] = useState<OrderFilters>({
    page: 1,
    per_page: 20,
  })
  
  // Состояние для дат (диапазоны от и до для каждой даты)
  const [dateAdmissionFrom, setDateAdmissionFrom] = useState('')
  const [dateAdmissionTo, setDateAdmissionTo] = useState('')
  const [dateShipmentFrom, setDateShipmentFrom] = useState('')
  const [dateShipmentTo, setDateShipmentTo] = useState('')
  
  // Состояние для выбранных заказов
  const [selectedOrderIds, setSelectedOrderIds] = useState<number[]>([])
  
  // Состояние данных
  const [orders, setOrders] = useState<OrderTableData[]>([])
  const [totalInfo, setTotalInfo] = useState<OrderTotalInfo>({
    total_product_count: 0,
    total_square: 0,
    products_total_sum: 0,
    apportions_total_sum: 0,
    total_sum: 0,
  })
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [currentPage, setCurrentPage] = useState(1)
  const [totalPages, setTotalPages] = useState(1)
  const [totalCount, setTotalCount] = useState(0)
  
  // Состояние для контекстного меню
  const [contextMenu, setContextMenu] = useState<{ x: number; y: number; orderId: number } | null>(null)
  const contextMenuRef = useRef<HTMLDivElement>(null)

  // Функция загрузки данных
  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      
      // Формируем фильтры для API
      // Преобразуем дату из DD.MM.YYYY в YYYY-MM-DD для API
      const formatDateForApi = (dateStr: string): string | undefined => {
        if (!dateStr) return undefined
        // Если уже в формате YYYY-MM-DD
        if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
        // Если в формате DD.MM.YYYY, преобразуем в YYYY-MM-DD
        const parts = dateStr.split('.')
        if (parts.length === 3) {
          return `${parts[2]}-${parts[1]}-${parts[0]}`
        }
        return undefined
      }
      
      const apiFilters: OrderFilters = {
        ...filters,
        from_date_admission: dateAdmissionFrom ? formatDateForApi(dateAdmissionFrom) : undefined,
        to_date_admission: dateAdmissionTo ? formatDateForApi(dateAdmissionTo) : undefined,
        from_date_shipment: dateShipmentFrom ? formatDateForApi(dateShipmentFrom) : undefined,
        to_date_shipment: dateShipmentTo ? formatDateForApi(dateShipmentTo) : undefined,
      }
      
      // Удаляем пустые значения
      Object.keys(apiFilters).forEach((key) => {
        if (apiFilters[key as keyof OrderFilters] === '' || apiFilters[key as keyof OrderFilters] === null || apiFilters[key as keyof OrderFilters] === undefined) {
          delete apiFilters[key as keyof OrderFilters]
        }
      })
      
      // Загружаем заказы и общую информацию параллельно
      const [ordersResponse, totalInfoResponse] = await Promise.all([
        ordersApi.search(apiFilters),
        ordersApi.getTotalInfo(apiFilters),
      ])
      
      setOrders(ordersResponse.data)
      setTotalInfo(totalInfoResponse)
      setCurrentPage(ordersResponse.pagination.current_page)
      setTotalPages(ordersResponse.pagination.total_pages)
      setTotalCount(ordersResponse.pagination.total_count)
    } catch (err) {
      console.error('Ошибка загрузки заказов:', err)
      setError('Не удалось загрузить заказы')
    } finally {
      setLoading(false)
    }
  }, [filters, dateAdmissionFrom, dateAdmissionTo, dateShipmentFrom, dateShipmentTo])

  // Загружаем данные при изменении фильтров
  useEffect(() => {
    loadData()
  }, [loadData])

  // Обработчики изменения дат
  // Обработчики для диапазонов дат
  const handleDateAdmissionRangeChange = (from: string, to: string) => {
    setDateAdmissionFrom(from)
    setDateAdmissionTo(to)
    setFilters((prev) => ({ ...prev, page: 1 })) // Сбрасываем на первую страницу
  }

  const handleDateShipmentRangeChange = (from: string, to: string) => {
    setDateShipmentFrom(from)
    setDateShipmentTo(to)
    setFilters((prev) => ({ ...prev, page: 1 }))
  }

  const handleCuttedChange = (value: string) => {
    const cuttedValue = value === '' ? undefined : parseInt(value, 10)
    setFilters((prev) => ({ ...prev, cutted: cuttedValue, page: 1 }))
  }

  const handleOrderStatusChange = (value: string) => {
    const statusValue = value === '' ? undefined : parseInt(value, 10)
    setFilters((prev) => ({ ...prev, order_status: statusValue, page: 1 }))
  }

  const handleWithoutDateShipmentChange = (checked: boolean) => {
    setFilters((prev) => ({ 
      ...prev, 
      without_date_shipment_only: checked ? 1 : 0, 
      page: 1 
    }))
  }

  const handlePageChange = (page: number) => {
    setFilters((prev) => ({ ...prev, page }))
  }

  // Форматирование чисел для карточек
  const formatNumber = (num: number): string => {
    return new Intl.NumberFormat('ru-RU', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(num)
  }

  const formatInteger = (num: number): string => {
    return new Intl.NumberFormat('ru-RU').format(num)
  }

  const columns = [
    { key: 'checkbox', label: '' },
    { key: 'number', label: '№', sortable: true },
    { key: 'upd', label: 'УПД', searchable: true },
    { key: 'payment', label: 'Оплата' },
    { key: 'client', label: 'Клиент', searchable: true },
    { key: 'comment', label: 'Комментарий', searchable: true },
    { key: 'delivery', label: 'Доставка', searchable: true },
    { key: 'receiptDate', label: 'Дата приёма' },
    { key: 'shipmentDate', label: 'Дата отгрузки' },
    { key: 'quantity', label: 'Кол-во' },
    { key: 'area', label: 'Площадь' },
    { key: 'goodsAmount', label: 'Сумма товаров' },
    { key: 'layoutAmount', label: 'Сумма раскладки' },
    { key: 'total', label: 'Итого' },
    { key: 'status', label: 'Статус' },
    { key: 'state', label: 'Состояние', searchable: true },
  ]

  // Обработчик изменения чекбокса
  const handleCheckboxChange = (orderId: number, checked: boolean) => {
    if (checked) {
      setSelectedOrderIds((prev) => [...prev, orderId])
    } else {
      setSelectedOrderIds((prev) => prev.filter((id) => id !== orderId))
    }
  }

  // Обработчик выгрузки в JSON
  const handleExportJson = async () => {
    try {
      let orderIds: number[] = []
      
      if (selectedOrderIds.length > 0) {
        // Выгружаем только выбранные заказы
        orderIds = selectedOrderIds
      } else {
        // Выгружаем все заказы с текущими фильтрами
        // Преобразуем дату из DD.MM.YYYY в YYYY-MM-DD для API
        const formatDateForApi = (dateStr: string): string | undefined => {
          if (!dateStr) return undefined
          // Если уже в формате YYYY-MM-DD
          if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
          // Если в формате DD.MM.YYYY, преобразуем в YYYY-MM-DD
          const parts = dateStr.split('.')
          if (parts.length === 3) {
            return `${parts[2]}-${parts[1]}-${parts[0]}`
          }
          return undefined
        }
        
        const apiFilters: OrderFilters = {
          ...filters,
          from_date_admission: dateAdmissionFrom ? formatDateForApi(dateAdmissionFrom) : undefined,
          to_date_admission: dateAdmissionTo ? formatDateForApi(dateAdmissionTo) : undefined,
          from_date_shipment: dateShipmentFrom ? formatDateForApi(dateShipmentFrom) : undefined,
          to_date_shipment: dateShipmentTo ? formatDateForApi(dateShipmentTo) : undefined,
        }
        
        // Удаляем пустые значения
        Object.keys(apiFilters).forEach((key) => {
          if (apiFilters[key as keyof OrderFilters] === '' || apiFilters[key as keyof OrderFilters] === null || apiFilters[key as keyof OrderFilters] === undefined) {
            delete apiFilters[key as keyof OrderFilters]
          }
        })
        
        // Получаем все заказы без пагинации
        const allFilters = { ...apiFilters, page: 1, per_page: 10000 }
        const response = await ordersApi.search(allFilters)
        orderIds = response.data.map((order) => order.ID)
      }
      
      // Вызываем API для экспорта
      const response = await fetch(`${API_CONFIG.baseURL}/orders/export-json?ids=${orderIds.join(',')}`, {
        method: 'GET',
        headers: {
          'X-API-Key': API_CONFIG.apiKey || '',
        },
      })
      
      if (response.ok) {
        const blob = await response.blob()
        const url = window.URL.createObjectURL(blob)
        const a = document.createElement('a')
        a.href = url
        a.download = `orders-${new Date().toISOString().split('T')[0]}.json`
        document.body.appendChild(a)
        a.click()
        document.body.removeChild(a)
        window.URL.revokeObjectURL(url)
      } else {
        alert('Ошибка при выгрузке JSON')
      }
    } catch (err) {
      console.error('Ошибка выгрузки JSON:', err)
      alert('Ошибка при выгрузке JSON')
    }
  }

  // Обработчик создания счёта
  const handleCreateInvoice = async () => {
    if (selectedOrderIds.length === 0) {
      alert('Выберите хотя бы один заказ')
      return
    }
    
    if (selectedOrderIds.length > 1) {
      alert('Выберите только один заказ для создания счёта')
      return
    }
    
    try {
      const orderId = selectedOrderIds[0]
      const blob = await ordersApi.downloadSchet(orderId)
      const filename = `schet-${orderId}.docx`
      downloadBlob(blob, filename)
    } catch (err) {
      console.error('Ошибка создания счёта:', err)
      const apiError = err as ApiError
      alert(`Ошибка при создании счёта: ${apiError.message || 'Неизвестная ошибка'}`)
    }
  }

  // Обработчик создания УПД
  const handleCreateUtd = async () => {
    if (selectedOrderIds.length === 0) {
      alert('Выберите хотя бы один заказ')
      return
    }
    
    if (selectedOrderIds.length > 1) {
      alert('Выберите только один заказ для создания УПД')
      return
    }
    
    try {
      const orderId = selectedOrderIds[0]
      
      // Создаём УПД
      const response = await ordersApi.createUtd(orderId)
      
      // Если требуется актуализация, показываем предупреждение
      if (response.needsActualization) {
        alert('УПД успешно создан, но требуется актуализация: УПД и заказ имеют различия.')
      }
      
      // Перенаправляем на страницу УПД
      navigate('/upd')
    } catch (err) {
      console.error('Ошибка создания УПД:', err)
      const apiError = err as ApiError
      alert(`Ошибка при создании УПД: ${apiError.message || 'Неизвестная ошибка'}`)
    }
  }

  // Обработчик удаления заказа
  const handleDelete = async (orderId: number) => {
    if (!confirm('Вы уверены, что хотите удалить этот заказ?')) {
      return
    }

    try {
      await ordersApi.delete(orderId)
      alert('Заказ успешно удален')
      // Перезагружаем данные
      loadData()
    } catch (error: any) {
      console.error('Ошибка удаления заказа:', error)
      alert(error?.message || 'Не удалось удалить заказ')
    }
  }

  // Обработчик копирования заказа
  const handleCopy = async (orderId: number) => {
    try {
      // Загружаем заказ и товары отдельно
      const [order, productsData] = await Promise.all([
        ordersApi.getById(orderId),
        orderProductsApi.getProducts(orderId).catch(() => []) // Если ошибка, возвращаем пустой массив
      ])
      
      // Преобразуем товары в нужный формат
      const products = productsData.map((p: any) => ({
        ID: p.ProductID || p.ID,
        Quantity: p.Quantity || 0,
        Width: p.Width || 0,
        Height: p.Height || 0,
      }))
      
      console.log('Original order:', order)
      console.log('Products data from API:', productsData)
      console.log('Products to copy:', products)
      
      // Функция для преобразования даты из формата DD.MM.YYYY в YYYY-MM-DD
      const convertDate = (dateStr: string | null | undefined): string | undefined => {
        if (!dateStr) return undefined
        // Если дата уже в формате YYYY-MM-DD, возвращаем как есть
        if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
          return dateStr
        }
        // Если дата в формате DD.MM.YYYY, преобразуем
        if (/^\d{2}\.\d{2}\.\d{4}$/.test(dateStr)) {
          const parts = dateStr.split('.')
          return `${parts[2]}-${parts[1]}-${parts[0]}`
        }
        // Пробуем распарсить через Date
        const date = new Date(dateStr)
        if (!isNaN(date.getTime())) {
          return date.toISOString().split('T')[0]
        }
        return undefined
      }
      
      const copyData: any = {
        Date: convertDate(order.Date),
        DateAdmission: convertDate(order.DateAdmission),
        DateShipment: convertDate(order.DateShipment),
        ClientID: order.ClientID && order.ClientID !== 0 ? order.ClientID : undefined,
        ContractID: order.ContractID && order.ContractID !== 0 ? order.ContractID : undefined,
        Account: order.Account || undefined,
        Number: order.Account || undefined, // Устанавливаем Number из Account
        Comment: order.Comment && order.Comment.trim() ? `${order.Comment.trim()} (копия)` : '(копия)',
        Delivery: order.Delivery || undefined,
        Status: order.Status !== undefined && order.Status !== null ? order.Status : undefined,
        Coefficient: order.Coefficient !== undefined && order.Coefficient !== null ? order.Coefficient : undefined,
        Currency: order.Currency && order.Currency !== 0 ? order.Currency : undefined,
        TerritorialGroupId: order.TerritorialGroupId && order.TerritorialGroupId !== 0 ? order.TerritorialGroupId : undefined,
        OrderStatus: 1, // Новый статус для копии
        Products: products.length > 0 ? products : undefined, // Отправляем только если есть товары
        OriginalOrderId: orderId, // ID оригинального заказа для копирования раскладов
      }
      
      console.log('Products to copy:', products)
      console.log('Products in copyData:', copyData.Products)
      
      // Если Number undefined, но Account есть, используем Account для Number
      if (copyData.Number === undefined && copyData.Account) {
        copyData.Number = copyData.Account
      }
      
      // Удаляем undefined значения, но сохраняем Number, Products и OriginalOrderId
      Object.keys(copyData).forEach(key => {
        if (copyData[key] === undefined && key !== 'Products' && key !== 'Number' && key !== 'OriginalOrderId') {
          delete copyData[key]
        }
      })
      
      // Всегда отправляем Products, даже если массив пустой (бэкенд ожидает массив)
      if (!copyData.Products || !Array.isArray(copyData.Products)) {
        copyData.Products = []
      }
      
      console.log('Copying order:', {
        originalOrderId: orderId,
        originalOrder: order,
        productsCount: products.length,
        products: products,
        copyData: copyData
      })
      
      // Создаем новый заказ
      const response = await ordersApi.create(copyData)
      
      if (response.success && response.id) {
        alert('Заказ успешно скопирован')
        // Переходим на страницу редактирования нового заказа
        navigate(`/orders/edit/${response.id}`)
      } else {
        throw new Error('Не удалось создать копию заказа')
      }
    } catch (error: any) {
      console.error('Ошибка копирования заказа:', error)
      alert(error?.message || 'Не удалось скопировать заказ')
    }
  }

  // Обработчик клика на строку таблицы - показываем контекстное меню
  const handleRowClick = (row: Record<string, any>, event: React.MouseEvent) => {
    // Игнорируем клик на чекбокс
    if ((event.target as HTMLElement).closest('input[type="checkbox"]')) {
      return
    }
    
    const orderId = row.id || row.ID
    if (orderId) {
      setContextMenu({
        x: event.clientX,
        y: event.clientY,
        orderId: orderId,
      })
    }
  }

  // Обработчик двойного клика на строку таблицы
  const handleRowDoubleClick = (row: Record<string, any>) => {
    const orderId = row.id || row.ID
    if (orderId) {
      navigate(`/orders/edit/${orderId}`)
    }
  }
  
  // Закрытие контекстного меню при клике вне его
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (contextMenuRef.current && !contextMenuRef.current.contains(event.target as Node)) {
        setContextMenu(null)
      }
    }

    if (contextMenu) {
      document.addEventListener('mousedown', handleClickOutside)
    }

    return () => {
      document.removeEventListener('mousedown', handleClickOutside)
    }
  }, [contextMenu])

  const data = orders.map((order) => ({
    id: order.ID, // Добавляем ID для обработчика двойного клика
    ID: order.ID, // Дублируем для совместимости
    checkbox: (
      <input 
        type="checkbox" 
        checked={selectedOrderIds.includes(order.ID)}
        onChange={(e) => handleCheckboxChange(order.ID, e.target.checked)}
      />
    ),
    number: order.Number,
    upd: order.Upd,
    payment: order.PaymentText,
    paymentStatus: order.Payment ? 'yes' : 'no',
    client: order.ClientName,
    comment: order.Comment,
    delivery: order.Delivery,
    receiptDate: order.DateAdmission || '',
    shipmentDate: order.DateShipment || '',
    quantity: formatInteger(order.Quantity),
    area: formatNumber(order.Square),
    goodsAmount: formatNumber(order.GoodsAmount),
    layoutAmount: formatNumber(order.LayoutAmount),
    total: formatNumber(order.Total),
    status: order.Status || '',
    state: order.OrderStatusText,
  }))

  return (
    <div className="orders-page">
      <div className="orders-header">
        <h1 className="orders-title">Заказы</h1>
        <div className="orders-actions">
          <button className="header-button" onClick={handleExportJson}>
            Выгрузить в JSON
          </button>
          <button className="header-button" onClick={handleCreateInvoice}>
            Счёт на оплату
          </button>
          <button className="header-button" onClick={handleCreateUtd}>
            УПД
          </button>
          <button className="header-button primary" onClick={() => navigate('/orders/create')}>
            Добавить заказ +
          </button>
        </div>
      </div>

      {/* Блок 1: Фильтры */}
      <div className="orders-filters-card">
        <div className="filters-grid">
          <DateRange 
            label="Дата приёма" 
            fromDate={dateAdmissionFrom}
            toDate={dateAdmissionTo}
            onChange={handleDateAdmissionRangeChange}
          />
          <DateRange 
            label="Дата отгрузки" 
            fromDate={dateShipmentFrom}
            toDate={dateShipmentTo}
            onChange={handleDateShipmentRangeChange}
          />
          <div className="form-group">
            <label className="form-label">Раскроенность заказов</label>
            <select 
              className="form-select"
              value={filters.cutted ?? ''}
              onChange={(e) => handleCuttedChange(e.target.value)}
            >
              <option value="">Все</option>
              <option value="1">Не раскроенные</option>
              <option value="2">Раскроенные</option>
            </select>
          </div>
          <div className="form-group">
            <label className="form-label">Состояние заказов</label>
            <select 
              className="form-select"
              value={filters.order_status ?? ''}
              onChange={(e) => handleOrderStatusChange(e.target.value)}
            >
              <option value="">Все</option>
              <option value="1">Новые</option>
              <option value="2">В производстве</option>
              <option value="3">Готовые</option>
            </select>
          </div>
          <div className="form-checkbox-group">
            <input 
              type="checkbox" 
              className="form-checkbox" 
              id="no-shipment"
              checked={filters.without_date_shipment_only === 1}
              onChange={(e) => handleWithoutDateShipmentChange(e.target.checked)}
            />
            <label className="form-checkbox-label" htmlFor="no-shipment">
              Без даты отгрузки
            </label>
          </div>
        </div>
      </div>

      {/* Блок 3: Карточки с общими числами */}
      <div className="kpi-cards">
        <div className="kpi-card kpi-card-blue">
          <div className="kpi-content">
            <div className="kpi-label">
              Всего товаров: {formatInteger(totalInfo.total_product_count)} шт
            </div>
          </div>
          <img src="/Icon 1.png" alt="Всего товаров" className="kpi-icon" />
        </div>
        <div className="kpi-card kpi-card-blue">
          <div className="kpi-content">
            <div className="kpi-label">
              Площадь всего: {formatNumber(totalInfo.total_square)} м²
            </div>
          </div>
          <img src="/icon 3.svg" alt="Площадь всего" className="kpi-icon" />
        </div>
        <div className="kpi-card kpi-card-orange">
          <div className="kpi-content">
            <div className="kpi-label">
              Сумма товаров: {formatNumber(totalInfo.products_total_sum)} руб.
            </div>
          </div>
          <img src="/icon 4.svg" alt="Сумма товаров" className="kpi-icon" />
        </div>
        <div className="kpi-card kpi-card-orange">
          <div className="kpi-content">
            <div className="kpi-label">
              Сумма раскладки: {formatNumber(totalInfo.apportions_total_sum)} руб.
            </div>
          </div>
          <img src="/icon 5.svg" alt="Сумма раскладки" className="kpi-icon" />
        </div>
        <div className="kpi-card kpi-card-orange">
          <div className="kpi-content">
            <div className="kpi-label">
              Общая сумма: {formatNumber(totalInfo.total_sum)} руб.
            </div>
          </div>
          <img src="/icon 6.svg" alt="Общая сумма" className="kpi-icon" />
        </div>
      </div>

      {/* Блок 2: Таблица */}
      {loading && <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>}
      {error && <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>}
      {!loading && !error && (
        <>
          <div className="orders-table-wrapper">
            <Table 
              columns={columns} 
              data={data} 
              selectable={false} 
              onRowClick={handleRowClick}
              onRowDoubleClick={handleRowDoubleClick}
            />
          </div>
          
          {/* Контекстное меню */}
          {contextMenu && (
            <div
              ref={contextMenuRef}
              className="orders-context-menu"
              style={{
                position: 'fixed',
                left: `${contextMenu.x}px`,
                top: `${contextMenu.y}px`,
                zIndex: 1000,
              }}
            >
              <button
                className="orders-context-menu-item"
                onClick={() => {
                  navigate(`/orders/edit/${contextMenu.orderId}`)
                  setContextMenu(null)
                }}
              >
                <img src="/edit.svg" alt="Редактировать" />
                <span>Редактировать</span>
              </button>
              <button
                className="orders-context-menu-item"
                onClick={() => {
                  handleCopy(contextMenu.orderId)
                  setContextMenu(null)
                }}
              >
                <img src="/Action icon.svg" alt="Копировать" />
                <span>Копировать</span>
              </button>
              <button
                className="orders-context-menu-item"
                onClick={() => {
                  navigate(`/orders/${contextMenu.orderId}/layout`)
                  setContextMenu(null)
                }}
              >
                <img src="/p.svg" alt="Расклад" />
                <span>Расклад</span>
              </button>
              <button
                className="orders-context-menu-item orders-context-menu-item-danger"
                onClick={() => {
                  handleDelete(contextMenu.orderId)
                  setContextMenu(null)
                }}
              >
                <img src="/delete.svg" alt="Удалить" />
                <span>Удалить</span>
              </button>
            </div>
          )}
          <Pagination 
            currentPage={currentPage} 
            totalPages={totalPages} 
            onPageChange={handlePageChange} 
          />
        </>
      )}
    </div>
  )
}

import { useState, useEffect, useRef } from 'react'
import { useNavigate } from 'react-router-dom'
import DateInput from '../../components/DateInput/DateInput'
import { ordersApi, clientsApi, contractsApi, territorialGroupsApi, Order } from '../../api'
import '../../components/Form/Form.css'
import './OrderDetails.css'

interface OrderDetailsProps {
  orderNumber: number
  onOrderUpdate?: () => void
  onCoefficientChange?: (coefficient: number | null) => void
}

export default function OrderDetails({ orderNumber, onOrderUpdate, onCoefficientChange }: OrderDetailsProps) {
  const navigate = useNavigate()
  
  // Состояние заказа
  const [order, setOrder] = useState<Order | null>(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  
  // Состояние формы
  const [formData, setFormData] = useState({
    number: '',
    account: '',
    clientId: '',
    contractId: '',
    territorialGroupId: '',
    delivery: '',
    comment: '',
    dateAdmission: '',
    dateShipment: '',
    status: '',
    coefficient: '',
    currency: '',
    allTotal: '',
    orderStatus: '',
  })
  
  // Данные для выпадающих списков
  const [clients, setClients] = useState<Array<{ id: number; name: string }>>([])
  const [contracts, setContracts] = useState<Array<{ id: number; name: string }>>([])
  const [territorialGroups, setTerritorialGroups] = useState<Array<{ id: number; name: string }>>([])
  
  // Преобразуем даты из YYYY-MM-DD в формат для DateInput (DD.MM.YYYY)
  const formatDateForInput = (dateStr: string | null | undefined): string => {
    if (!dateStr) return ''
    // Если уже в формате YYYY-MM-DD, преобразуем в DD.MM.YYYY для DateInput
    if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) {
      const parts = dateStr.split('-')
      return `${parts[2]}.${parts[1]}.${parts[0]}`
    }
    return dateStr
  }
  
  // Используем useRef для отслеживания последнего загруженного orderNumber и исходных данных
  const lastLoadedOrderNumber = useRef<number | null>(null)
  const initialFormData = useRef<typeof formData | null>(null) // Исходные данные из БД
  
  // Загрузка данных заказа и справочников
  useEffect(() => {
    async function loadData() {
      try {
        setLoading(true)
        
        // Загружаем заказ
        const orderData = await ordersApi.getById(orderNumber)
        setOrder(orderData)
        
        // Уведомляем о начальном коэффициенте для пересчета товаров
        if (onCoefficientChange) {
          const initialCoefficient = orderData.RightCoefficient || orderData.Coefficient || null
          onCoefficientChange(initialCoefficient)
        }
        
        // Всегда загружаем данные из БД при открытии страницы или смене orderNumber
        const isNewOrder = lastLoadedOrderNumber.current !== orderNumber
        if (isNewOrder) {
          // Формируем данные из БД
          // Обрабатываем null, undefined и 0 значения правильно
          const loadedFormData = {
            number: orderData.Number || '',
            account: orderData.Account || '',
            // Для ID полей: если значение null, undefined или 0, используем пустую строку
            clientId: (orderData.ClientID && orderData.ClientID !== 0) ? orderData.ClientID.toString() : '',
            contractId: (orderData.ContractID && orderData.ContractID !== 0) ? orderData.ContractID.toString() : '',
            territorialGroupId: (orderData.TerritorialGroupId && orderData.TerritorialGroupId !== 0) ? orderData.TerritorialGroupId.toString() : '',
            delivery: orderData.Delivery || '',
            comment: orderData.Comment || '',
            dateAdmission: formatDateForInput(orderData.DateAdmission),
            dateShipment: formatDateForInput(orderData.DateShipment),
            status: orderData.Status?.toString() || '',
            coefficient: orderData.Coefficient?.toString() || orderData.RightCoefficient?.toString() || '',
            currency: (orderData.Currency && orderData.Currency !== 0) ? orderData.Currency.toString() : '',
            allTotal: orderData.AllTotal?.toString() || '',
            orderStatus: (orderData.OrderStatus && orderData.OrderStatus !== 0) ? orderData.OrderStatus.toString() : '',
          }
          
          // Сохраняем исходные данные для отката
          initialFormData.current = loadedFormData
          
          // Устанавливаем данные в форму
          setFormData(loadedFormData)
          lastLoadedOrderNumber.current = orderNumber
          
          console.log('Данные заказа загружены из БД:', orderData)
          console.log('Данные формы после загрузки:', loadedFormData)
        }
        
        // Загружаем клиентов
        const clientsData = await clientsApi.getAll()
        setClients(clientsData.map(c => ({ id: c.ID, name: c.Name })))
        
        // Загружаем договоры для выбранного клиента (только если ClientID валидный и не равен 0)
        if (orderData.ClientID && orderData.ClientID !== 0) {
          try {
            const contractsData = await contractsApi.getByClientId(orderData.ClientID)
            setContracts(contractsData.map(c => ({ id: c.ID, name: c.Name || `Договор ${c.ID}` })))
          } catch (error) {
            console.error('Ошибка загрузки договоров:', error)
            setContracts([])
          }
        } else {
          setContracts([])
        }
        
        // Загружаем территориальные группы
        try {
          const groupsData = await territorialGroupsApi.getAll()
          setTerritorialGroups(groupsData.map(g => ({ id: g.ID, name: g.Name })))
        } catch (error) {
          console.error('Ошибка загрузки территориальных групп:', error)
          // В случае ошибки устанавливаем пустой массив, чтобы не показывать устаревшие данные
          setTerritorialGroups([])
        }
        
      } catch (error) {
        console.error('Ошибка загрузки данных:', error)
      } finally {
        setLoading(false)
      }
    }
    
    loadData()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [orderNumber])
  
  // Загрузка договоров при изменении клиента
  useEffect(() => {
    async function loadContracts() {
      if (!formData.clientId) {
        setContracts([])
        return
      }
      
      try {
        const contractsData = await contractsApi.getByClientId(parseInt(formData.clientId))
        setContracts(contractsData.map(c => ({ id: c.ID, name: c.Name || `Договор ${c.ID}` })))
        
        // Автоматически устанавливаем территориальную группу из клиента
        try {
          const clientData = await clientsApi.getById(parseInt(formData.clientId))
          if (clientData.TerritorialGroupId) {
            setFormData(prev => ({
              ...prev,
              territorialGroupId: clientData.TerritorialGroupId!.toString(),
            }))
          }
        } catch (error) {
          console.error('Ошибка загрузки данных клиента:', error)
        }
      } catch (error) {
        console.error('Ошибка загрузки договоров:', error)
        setContracts([])
      }
    }
    
    loadContracts()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [formData.clientId])
  
  // Автосохранение отключено - данные хранятся только на фронте до нажатия "Сохранить"
  
  // Обработчик сохранения (ручное сохранение)
  const handleSave = async () => {
    try {
      setSaving(true)
      
      // Преобразуем даты из DD.MM.YYYY в YYYY-MM-DD для бэкенда (strtotime понимает оба формата, но YYYY-MM-DD надежнее)
      const formatDateForApi = (dateStr: string): string | undefined => {
        if (!dateStr) return undefined
        // Если уже в формате YYYY-MM-DD
        if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
        // Если в формате DD.MM.YYYY, преобразуем в YYYY-MM-DD
        const parts = dateStr.split('.')
        if (parts.length === 3) {
          return `${parts[2]}-${parts[1]}-${parts[0]}`
        }
        return dateStr
      }
      
      const updateData = {
        Number: formData.number || undefined,
        Account: formData.account || undefined,
        ClientID: formData.clientId ? parseInt(formData.clientId) : undefined,
        ContractID: formData.contractId ? parseInt(formData.contractId) : undefined,
        TerritorialGroupId: formData.territorialGroupId ? parseInt(formData.territorialGroupId) : undefined,
        Delivery: formData.delivery || undefined,
        Comment: formData.comment || undefined,
        DateAdmission: formatDateForApi(formData.dateAdmission),
        DateShipment: formatDateForApi(formData.dateShipment),
        Status: formData.status !== '' ? parseInt(formData.status) : undefined, // Status должен быть числом
        Coefficient: formData.coefficient ? parseFloat(formData.coefficient) : undefined,
        Currency: formData.currency ? parseInt(formData.currency) : undefined,
        AllTotal: formData.allTotal ? parseFloat(formData.allTotal) : undefined,
        OrderStatus: formData.orderStatus ? parseInt(formData.orderStatus) : undefined,
      }
      
      console.log('Сохранение заказа:', {
        orderNumber,
        formData,
        updateData,
      })
      
      await ordersApi.update(orderNumber, updateData)
      
      console.log('Заказ успешно сохранен в БД')
      
      // Обновляем исходные данные на текущие (теперь они сохранены в БД)
      // Это нужно для того, чтобы при уходе без сохранения мы знали, что данные уже сохранены
      initialFormData.current = { ...formData }
      
      // Обновляем состояние заказа из БД (для отображения актуальных данных)
      const updatedOrder = await ordersApi.getById(orderNumber)
      setOrder(updatedOrder)
      
      // Форма остается с теми же данными, которые были введены (не перезаписываем formData)
      // Это гарантирует, что пользователь видит то, что он ввел, а не то, что вернулось из БД
      
      // Вызываем callback для перезагрузки товаров (если коэффициент изменился)
      if (onOrderUpdate) {
        onOrderUpdate()
      }
      
      // Сбрасываем коэффициент для пересчета (теперь он сохранен в БД, товары перезагрузятся)
      if (onCoefficientChange) {
        onCoefficientChange(null)
      }
      
      alert('Заказ успешно сохранён!')
      // Не перенаправляем на /orders, остаемся на странице редактирования
    } catch (error: any) {
      console.error('Ошибка сохранения заказа:', error)
      alert(`Ошибка сохранения: ${error?.message || 'Неизвестная ошибка'}`)
    } finally {
      setSaving(false)
    }
  }
  
  if (loading) {
    return (
      <div className="order-details">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }
  
  return (
    <div className="order-details">
      <div className="form">
        <div className="form-row">
          <div className="form-column">
            <div className="form-group">
              <label className="form-label">№</label>
              <input
                type="text"
                className="form-input"
                value={formData.number}
                onChange={(e) => setFormData(prev => ({ ...prev, number: e.target.value }))}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Счет</label>
              <input
                type="text"
                className="form-input"
                value={formData.account}
                onChange={(e) => setFormData(prev => ({ ...prev, account: e.target.value }))}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Клиент</label>
              <select
                className="form-input"
                value={formData.clientId}
                onChange={(e) => {
                  setFormData(prev => ({ ...prev, clientId: e.target.value, contractId: '' }))
                }}
              >
                <option value="">Выбрать</option>
                {clients.map(client => (
                  <option key={client.id} value={client.id}>{client.name}</option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Договор</label>
              <select
                className="form-input"
                value={formData.contractId}
                onChange={(e) => setFormData(prev => ({ ...prev, contractId: e.target.value }))}
                disabled={!formData.clientId}
              >
                <option value="">Выбрать</option>
                {contracts.length === 0 && formData.clientId ? (
                  <option value="" disabled>Совпадений не найдено</option>
                ) : (
                  contracts.map(contract => (
                    <option key={contract.id} value={contract.id}>{contract.name}</option>
                  ))
                )}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Территориальная группа</label>
              <select
                className="form-input"
                value={formData.territorialGroupId}
                onChange={(e) => setFormData(prev => ({ ...prev, territorialGroupId: e.target.value }))}
              >
                <option value="">Выбрать</option>
                {territorialGroups.map(group => (
                  <option key={group.id} value={group.id}>{group.name}</option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Доставка</label>
              <textarea
                className="form-input"
                rows={3}
                placeholder="Укажите доставку"
                value={formData.delivery}
                onChange={(e) => setFormData(prev => ({ ...prev, delivery: e.target.value }))}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Комментарий</label>
              <textarea
                className="form-input"
                rows={3}
                placeholder="Укажите комментарий"
                value={formData.comment}
                onChange={(e) => setFormData(prev => ({ ...prev, comment: e.target.value }))}
              />
            </div>
            <button
              className="form-button"
              onClick={handleSave}
              disabled={saving}
            >
              {saving ? 'Сохранение...' : 'Сохранить'}
            </button>
          </div>

          <div className="form-column">
            <DateInput
              label="Дата приёма"
              value={formData.dateAdmission}
              onChange={(date) => setFormData(prev => ({ ...prev, dateAdmission: date }))}
            />
            <DateInput
              label="Дата отгрузки"
              value={formData.dateShipment}
              onChange={(date) => setFormData(prev => ({ ...prev, dateShipment: date }))}
            />
            <div className="form-group">
              <label className="form-label">Статус</label>
              <select
                className="form-input"
                value={formData.status}
                onChange={(e) => setFormData(prev => ({ ...prev, status: e.target.value }))}
              >
                <option value="">Выбрать</option>
                <option value="0">0</option>
                <option value="1">1</option>
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Коэффициент</label>
              <input
                type="number"
                step="0.01"
                className="form-input"
                placeholder="Введите коэффициент"
                value={formData.coefficient}
                onChange={(e) => {
                  const value = e.target.value
                  setFormData(prev => ({ ...prev, coefficient: value }))
                  // Уведомляем о изменении коэффициента для пересчета товаров в реальном времени
                  if (onCoefficientChange) {
                    const numValue = value ? parseFloat(value) : null
                    onCoefficientChange(numValue)
                  }
                }}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Валюта</label>
              <select
                className="form-input"
                value={formData.currency}
                onChange={(e) => setFormData(prev => ({ ...prev, currency: e.target.value }))}
              >
                <option value="">Выбрать</option>
                <option value="1">Рубли (₽)</option>
                <option value="2">Доллары ($)</option>
                <option value="3">Евро (€)</option>
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Итого</label>
              <input
                type="number"
                step="0.01"
                className="form-input"
                placeholder="Итоговая сумма"
                value={formData.allTotal}
                onChange={(e) => setFormData(prev => ({ ...prev, allTotal: e.target.value }))}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Состояние заказа</label>
              <select
                className="form-input"
                value={formData.orderStatus}
                onChange={(e) => setFormData(prev => ({ ...prev, orderStatus: e.target.value }))}
              >
                <option value="">Выбрать статус</option>
                <option value="1">Новый</option>
                <option value="2">В производстве</option>
                <option value="3">Готов</option>
                <option value="4">Отгружен</option>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

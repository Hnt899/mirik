import { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import Tabs from '../../components/Tabs/Tabs'
import OrderDetails from './OrderDetails'
import OrderProducts from './OrderProducts'
import ImportXlsxModal from './ImportXlsxModal'
import { ordersApi, CreateOrderResponse } from '../../api/orders'
import './EditOrder.css'

export default function EditOrder() {
  const { id } = useParams<{ id?: string }>()
  const navigate = useNavigate()
  const [activeTab, setActiveTab] = useState('details')
  const [isImportModalOpen, setIsImportModalOpen] = useState(false)
  const [orderId, setOrderId] = useState<number | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [productsReloadKey, setProductsReloadKey] = useState(0) // Ключ для перезагрузки товаров
  const [currentCoefficient, setCurrentCoefficient] = useState<number | null>(null) // Текущий коэффициент для пересчета

  // Создаем или загружаем заказ
  useEffect(() => {
    async function initOrder() {
      try {
        setLoading(true)
        setError(null)
        
        if (id) {
          // Редактирование существующего заказа
          console.log('Загрузка заказа с ID:', id)
          const order = await ordersApi.getById(parseInt(id))
          console.log('Заказ загружен:', order)
          setOrderId(order.ID)
          // Устанавливаем начальный коэффициент
          setCurrentCoefficient(order.RightCoefficient || order.Coefficient || null)
        } else {
          // Создание нового заказа - сразу создаем в БД как в версии 1
          try {
            console.log('Создание заказа через API...')
            // Бэкенд сам генерирует ID и даты, передаем пустой объект
            const response: CreateOrderResponse = await ordersApi.create({})
            console.log('Ответ от API:', response)
            
            // API возвращает { success, message, data, id }
            const newOrderId = response.data?.ID || response.id
            console.log('Извлечённый ID:', newOrderId)
            
            if (newOrderId) {
              setOrderId(newOrderId)
              // Обновляем URL без перезагрузки страницы
              // Используем setTimeout чтобы избежать проблем с рендерингом
              setTimeout(() => {
                navigate(`/orders/edit/${newOrderId}`, { replace: true })
              }, 0)
            } else {
              console.error('Не получен ID из ответа:', response)
              throw new Error('Не получен ID созданного заказа')
            }
          } catch (createError: any) {
            console.error('Ошибка создания заказа:', createError)
            const errorMessage = createError?.message || 'Неизвестная ошибка'
            const errorName = createError?.name || ''
            
            // Проверяем, является ли это CORS ошибкой
            if (errorName === 'CORS Error' || 
                errorMessage.includes('Failed to fetch') || 
                errorMessage.includes('CORS') || 
                errorMessage.includes('Network Error')) {
              throw new Error(`Ошибка подключения к серверу. Проверьте:\n1. Запущен ли бэкенд (http://glass-admin.local)\n2. Правильно ли настроен CORS на бэкенде\n3. Правильный ли API ключ в .env файле`)
            }
            
            throw new Error(`Не удалось создать заказ: ${errorMessage}`)
          }
        }
      } catch (err: any) {
        console.error('Ошибка инициализации заказа:', err)
        setError(err?.message || 'Не удалось загрузить заказ')
      } finally {
        setLoading(false)
      }
    }
    
    initOrder()
  }, [id, navigate])

  const tabs = [
    { id: 'details', label: 'Детальная информация' },
    { id: 'products', label: 'Товары в заказе' },
  ]

  if (loading) {
    return (
      <div className="edit-order-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error || !orderId) {
    return (
      <div className="edit-order-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>
          {error || 'Заказ не найден'}
        </div>
      </div>
    )
  }

  // Проверяем, что orderId установлен перед рендерингом
  if (!orderId) {
    return (
      <div className="edit-order-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка заказа...</div>
      </div>
    )
  }

  return (
    <div className="edit-order-page">
      <div className="edit-order-header">
        <h1 className="edit-order-title">Редактирование заказа: {orderId}</h1>
      </div>
      <div className="edit-order-tabs-wrapper">
        <Tabs tabs={tabs} activeTab={activeTab} onTabChange={setActiveTab} />
        <button className="xlsx-button" onClick={() => setIsImportModalOpen(true)}>
          xlsx +
        </button>
      </div>
      <div className="edit-order-content">
        <div style={{ display: activeTab === 'details' ? 'block' : 'none' }}>
          <OrderDetails 
            orderNumber={orderId} 
            onOrderUpdate={() => {
              // При обновлении заказа (например, изменение коэффициента) перезагружаем товары
              setProductsReloadKey(prev => prev + 1)
            }}
            onCoefficientChange={(coeff) => {
              // При изменении коэффициента в поле ввода обновляем для пересчета
              setCurrentCoefficient(coeff)
            }}
          />
        </div>
        <div style={{ display: activeTab === 'products' ? 'block' : 'none', width: '100%', alignSelf: 'flex-start' }}>
          <OrderProducts 
            key={productsReloadKey} 
            orderNumber={orderId} 
            coefficient={currentCoefficient}
          />
        </div>
      </div>
      <ImportXlsxModal
        isOpen={isImportModalOpen}
        onClose={() => setIsImportModalOpen(false)}
        onSuccess={() => {
          // Обновляем страницу после успешного импорта
          window.location.reload()
        }}
      />
    </div>
  )
}


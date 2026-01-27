import { useState, useEffect } from 'react'
import Table from '../../components/Table/Table'
import { cuttingApi } from '../../api'
import './TaskDetails.css'

interface TaskDetailsProps {
  taskId: number
  onClose: () => void
}

export default function TaskDetails({ taskId, onClose }: TaskDetailsProps) {
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [ordersData, setOrdersData] = useState<any[]>([])
  const [productsData, setProductsData] = useState<any[]>([])

  useEffect(() => {
    loadStickerData()
  }, [taskId])

  const loadStickerData = async () => {
    try {
      setLoading(true)
      setError(null)
      
      const response = await cuttingApi.getStickerData(taskId)
      
      console.log('Полный ответ API для стикера:', response)
      
      if (response.success && response.data) {
        // Форматируем данные заказов для таблицы
        const formattedOrders = response.data.orders ? response.data.orders.map((order, index) => ({
          number: index + 1,
          totalPcs: order.totalPcs.toString(),
          totalM2: order.totalM2.toFixed(2),
          taskNumber: order.taskNumber.toString(),
          date: order.date,
          client: order.client,
        })) : []
        
        console.log('Загружено заказов для стикера:', formattedOrders.length)
        
        // Форматируем данные продуктов для таблицы
        const formattedProducts = response.data.products ? response.data.products.map((product, index) => ({
          number: index + 1,
          glass: product.glass || '(НЕТ ФОРМУЛЫ)',
          width: product.width.toString(),
          height: product.height.toString(),
          cell: product.cell.toString(),
          orderNumber: product.orderNumber.toString(),
          client: product.client || '(НЕТ КЛИЕНТА)',
          orderId: product.orderId.toString(),
          positionNumber: product.positionNumber.toString(),
        })) : []
        
        console.log('Загружено продуктов для стикера:', formattedProducts.length)
        if (formattedProducts.length > 0) {
          console.log('Пример данных продукта:', formattedProducts[0])
        } else {
          console.warn('Массив продуктов пуст!', response.data)
        }
        
        setOrdersData(formattedOrders)
        setProductsData(formattedProducts)
      } else {
        console.error('Ошибка в ответе API:', response)
        setError('Не удалось загрузить данные стикера')
      }
    } catch (err: any) {
      console.error('Ошибка загрузки данных стикера:', err)
      setError(err.message || 'Не удалось загрузить данные стикера')
    } finally {
      setLoading(false)
    }
  }

  const ordersColumns = [
    { key: 'number', label: '№' },
    { key: 'totalPcs', label: 'Всего шт.' },
    { key: 'totalM2', label: 'Всего, м2' },
    { key: 'taskNumber', label: '№ задания' },
    { key: 'date', label: 'Дата' },
    { key: 'client', label: 'Клиент' },
  ]

  const glassColumns = [
    { key: 'number', label: '№' },
    { key: 'glass', label: 'Стекло' },
    { key: 'width', label: 'Ширина' },
    { key: 'height', label: 'Высота' },
    { key: 'cell', label: 'Ячейка' },
    { key: 'orderNumber', label: 'Поряд. №' },
    { key: 'client', label: 'Клиент' },
    { key: 'orderId', label: 'Зак. №' },
    { key: 'positionNumber', label: 'Поз. №' },
  ]

  return (
    <div className="task-details">
      <div className="task-details-header">
        <h3 className="task-details-title">Задание №{taskId}</h3>
        <button className="task-details-close" onClick={onClose} title="Закрыть">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M12 4L4 12M4 4l8 8" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        </button>
      </div>
      
      <div className="task-details-content">
        {loading && (
          <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
        )}
        
        {error && (
          <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
        )}
        
        {!loading && !error && (
          <>
            <div className="task-details-section task-details-orders">
              <Table columns={ordersColumns} data={ordersData} selectable={false} />
            </div>
            
            <div className="task-details-section task-details-products">
              {productsData.length > 0 ? (
                <div className="table-wrapper">
                  <Table columns={glassColumns} data={productsData} selectable={false} />
                </div>
              ) : (
                <div style={{ padding: '20px', textAlign: 'center', color: '#666' }}>
                  Нет данных о товарах
                </div>
              )}
            </div>
          </>
        )}
      </div>
    </div>
  )
}

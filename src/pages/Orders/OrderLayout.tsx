import { useState, useEffect, useCallback } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import Card from '../../components/Card/Card'
import { apportionApi, Apportion } from '../../api/apportion'
import { orderApportionsApi, OrderApportion, OrderApportionSummary } from '../../api/orders'
import { ordersApi } from '../../api/orders'
import './OrderLayout.css'

export default function OrderLayout() {
  const navigate = useNavigate()
  const { orderId, productId } = useParams<{ orderId: string; productId?: string }>()
  const orderIdNum = orderId ? parseInt(orderId, 10) : 0
  const productIdNum = productId ? parseInt(productId, 10) : null

  const [currentPage, setCurrentPage] = useState(1)
  const [apportions, setApportions] = useState<Apportion[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const [selectedApportion, setSelectedApportion] = useState<Apportion | null>(null)
  const [detailQuantities, setDetailQuantities] = useState<Record<number, number>>({})
  const [orderApportions, setOrderApportions] = useState<OrderApportion[]>([])
  const [summary, setSummary] = useState<OrderApportionSummary>({
    pure_sum: 0,
    wast_sum: 0,
    work_sum: 0,
    total_sum: 0,
  })
  const [orderNumber, setOrderNumber] = useState<string>('')
  const [loadingOrderApportions, setLoadingOrderApportions] = useState(false)
  const [isSelectingApportion, setIsSelectingApportion] = useState(false)
  const [isAddingApportion, setIsAddingApportion] = useState(false)

  const pageSize = 16

  // Загрузка списка раскладов
  const loadApportions = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await apportionApi.getList(currentPage, pageSize, search)
      setApportions(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки раскладов:', err)
      setError('Не удалось загрузить список раскладов')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  // Загрузка раскладов заказа или товара
  const loadOrderApportions = useCallback(async () => {
    if (!orderIdNum) return

    try {
      setLoadingOrderApportions(true)
      // Если указан productId, загружаем расклады конкретного товара, иначе - всего заказа
      const response = productIdNum 
        ? await orderApportionsApi.getApportions(orderIdNum, productIdNum)
        : await orderApportionsApi.getApportions(orderIdNum)
      setOrderApportions(response.data)
      setSummary(response.summary)
    } catch (err) {
      console.error('Ошибка загрузки раскладов заказа:', err)
      // Если API не существует, просто показываем пустой список
      setOrderApportions([])
      setSummary({
        pure_sum: 0,
        wast_sum: 0,
        work_sum: 0,
        total_sum: 0,
      })
    } finally {
      setLoadingOrderApportions(false)
    }
  }, [orderIdNum, productIdNum])

  // Загрузка информации о заказе
  const loadOrderInfo = useCallback(async () => {
    if (!orderIdNum) return

    try {
      const order = await ordersApi.getById(orderIdNum)
      setOrderNumber(order.Number || `#${orderIdNum}`)
    } catch (err) {
      console.error('Ошибка загрузки заказа:', err)
      setOrderNumber(`#${orderIdNum}`)
    }
  }, [orderIdNum])

  useEffect(() => {
    loadApportions()
  }, [loadApportions])

  useEffect(() => {
    loadOrderApportions()
    loadOrderInfo()
  }, [loadOrderApportions, loadOrderInfo])

  const handleSelectApportion = async (apportion: Apportion) => {
    // Защита от двойного клика
    if (isSelectingApportion) {
      return
    }

    // Если уже выбран тот же расклад, ничего не делаем
    if (selectedApportion && selectedApportion.id === apportion.id) {
      return
    }

    try {
      setIsSelectingApportion(true)
      // Загружаем полную информацию о раскладе с деталями
      const fullApportion = await apportionApi.get(apportion.id)
      setSelectedApportion(fullApportion.data)
      
      // Инициализируем количества для каждой детали (по умолчанию 1)
      const initialQuantities: Record<number, number> = {}
      fullApportion.data.details?.forEach(detail => {
        if (detail.id) {
          initialQuantities[detail.id] = 1
        }
      })
      setDetailQuantities(initialQuantities)
    } catch (err) {
      console.error('Ошибка загрузки расклада:', err)
      alert('Не удалось загрузить детали расклада')
    } finally {
      setIsSelectingApportion(false)
    }
  }

  const handleQuantityChange = (detailId: number, quantity: number) => {
    setDetailQuantities(prev => ({
      ...prev,
      [detailId]: Math.max(1, quantity) // Минимум 1
    }))
  }

  const handleAddApportionToOrder = async () => {
    if (!selectedApportion || !orderIdNum) return

    // Защита от двойного клика
    if (isAddingApportion) {
      return
    }

    try {
      setIsAddingApportion(true)
      // Подготавливаем данные для добавления с учетом введенных количеств
      const details = selectedApportion.details?.map(detail => ({
        detail_id: detail.id || 0,
        quantity: detailQuantities[detail.id || 0] || 1,
      })).filter(detail => detail.detail_id > 0) || []

      if (details.length === 0) {
        alert('У выбранного расклада нет деталей')
        return
      }

      await orderApportionsApi.addApportion(orderIdNum, {
        apportion_id: selectedApportion.id,
        details: details,
      }, productIdNum || undefined)

      // Перезагружаем расклады заказа
      await loadOrderApportions()
      
      // Сбрасываем выбранный расклад и количества
      setSelectedApportion(null)
      setDetailQuantities({})
      
      alert('Расклад успешно добавлен к заказу')
    } catch (err: any) {
      console.error('Ошибка добавления расклада:', err)
      alert(`Ошибка добавления расклада: ${err?.message || 'Неизвестная ошибка'}`)
    } finally {
      setIsAddingApportion(false)
    }
  }

  const handleDeleteApportion = async (apportionId: number) => {
    if (!orderIdNum) return

    if (!confirm('Вы уверены, что хотите удалить этот расклад из заказа?')) {
      return
    }

    try {
      await orderApportionsApi.deleteApportion(orderIdNum, apportionId)
      await loadOrderApportions()
      alert('Расклад успешно удален из заказа')
    } catch (err: any) {
      console.error('Ошибка удаления расклада:', err)
      alert(`Ошибка удаления расклада: ${err?.message || 'Неизвестная ошибка'}`)
    }
  }

  const formatNumber = (num: number): string => {
    return new Intl.NumberFormat('ru-RU', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(num)
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'action', label: '' },
  ]

  const data = apportions.map((apportion, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: apportion.name || '',
    action: (
      <button
        className="select-button"
        onClick={() => handleSelectApportion(apportion)}
        disabled={isSelectingApportion}
      >
        {isSelectingApportion ? 'Загрузка...' : 'Выбрать'}
      </button>
    ),
  }))

  return (
    <div className="order-layout-page">
      <div className="order-layout-header">
        <div>
          <h1 className="order-layout-title">
            Расклад {productIdNum ? `(Товар #${productIdNum})` : `(Заказ ${orderNumber})`}
          </h1>
          {productIdNum && (
            <p style={{ margin: '8px 0 0 0', color: '#666', fontSize: '14px' }}>
              Расклады привязаны к конкретному товару в заказе
            </p>
          )}
        </div>
        <button 
          className="back-button"
          onClick={() => navigate(`/orders/edit/${orderIdNum}`)}
        >
          Вернуться в заказ
        </button>
      </div>

      {loading && <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>}
      {error && <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>}
      
      {!loading && !error && (
        <>
          <div className="layout-table-wrapper">
            <Table columns={columns} data={data} />
            <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
          </div>

          {selectedApportion && (
            <Card title="">
              <div className="task-header">
                <h3 className="task-title">Задание №{orderNumber}</h3>
                <button className="task-close" onClick={() => setSelectedApportion(null)}>
                  ✕
                </button>
              </div>
              <div className="task-content">
                <div className="task-table-wrapper">
                  <table className="task-table">
                    <thead>
                      <tr>
                        <th>Раскладка</th>
                        <th>Деталь раскладки</th>
                        <th>Цена</th>
                        <th>Количество</th>
                        <th>Сумма</th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody>
                      {selectedApportion.details && selectedApportion.details.length > 0 ? (
                        selectedApportion.details.map((detail, index) => {
                          const quantity = detailQuantities[detail.id || 0] || 1
                          const sum = detail.price * quantity
                          return (
                            <tr key={detail.id || index}>
                              <td>{selectedApportion.name}</td>
                              <td>{detail.detail_name}</td>
                              <td>{formatNumber(detail.price)}</td>
                              <td>
                                <input
                                  type="number"
                                  min="1"
                                  value={quantity}
                                  onChange={(e) => handleQuantityChange(detail.id || 0, parseInt(e.target.value) || 1)}
                                  style={{
                                    width: '80px',
                                    padding: '4px 8px',
                                    border: '1px solid #ddd',
                                    borderRadius: '4px',
                                    textAlign: 'center'
                                  }}
                                />
                              </td>
                              <td>{formatNumber(sum)}</td>
                              <td></td>
                            </tr>
                          )
                        })
                      ) : (
                        <tr>
                          <td colSpan={6} style={{ textAlign: 'center', padding: '20px' }}>
                            У этого расклада нет деталей
                          </td>
                        </tr>
                      )}
                    </tbody>
                  </table>
                </div>
                <div style={{ display: 'flex', justifyContent: 'flex-end', marginTop: '16px' }}>
                  <button 
                    className="add-apportion-button"
                    onClick={handleAddApportionToOrder}
                    disabled={!selectedApportion.details || selectedApportion.details.length === 0 || isAddingApportion}
                  >
                    {isAddingApportion ? 'Добавление...' : 'Добавить к заказу'}
                  </button>
                </div>
              </div>
            </Card>
          )}

          {orderApportions.length > 0 && (
            <Card title="">
              <div className="task-header">
                <h3 className="task-title">Добавленные расклады</h3>
              </div>
              <div className="task-content">
                <div className="task-table-wrapper">
                  <table className="task-table">
                    <thead>
                      <tr>
                        <th>Раскладка</th>
                        <th>Деталь раскладки</th>
                        <th>Цена</th>
                        <th>Количество</th>
                        <th>Сумма</th>
                        <th>Удалить</th>
                      </tr>
                    </thead>
                    <tbody>
                      {orderApportions.map((item) => (
                        <tr key={item.id}>
                          <td>{item.apportion_name}</td>
                          <td>{item.detail_name}</td>
                          <td>{formatNumber(item.price)}</td>
                          <td>{item.quantity}</td>
                          <td>{formatNumber(item.sum)}</td>
                          <td>
                            <button 
                              className="delete-row-button"
                              onClick={() => handleDeleteApportion(item.id)}
                              title="Удалить"
                            >
                              <img src="/удолить.svg" alt="Удалить" style={{ width: '20px', height: '20px' }} />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
                <div className="summary-table-wrapper">
                  <table className="summary-table">
                    <tbody>
                      <tr>
                        <td>Сумма</td>
                        <td>{formatNumber(summary.pure_sum)}</td>
                      </tr>
                      <tr>
                        <td>Сумма за отходы</td>
                        <td>{formatNumber(summary.wast_sum)}</td>
                      </tr>
                      <tr>
                        <td>Сумма за работу</td>
                        <td>{formatNumber(summary.work_sum)}</td>
                      </tr>
                      <tr>
                        <td>Общая сумма</td>
                        <td>{formatNumber(summary.total_sum)}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </Card>
          )}
        </>
      )}
    </div>
  )
}

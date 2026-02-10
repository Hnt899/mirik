import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import ReportModal from '../../components/ReportModal/ReportModal'
import { ordersApi, LatestOrder } from '../../api/orders'
import { reportsConfig, ReportConfig } from './reportsConfig'
import './Home.css'

export default function Home() {
  const navigate = useNavigate()
  const [orders, setOrders] = useState<LatestOrder[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  
  useEffect(() => {
    async function loadLatestOrders() {
      try {
        setLoading(true)
        setError(null)
        const data = await ordersApi.getLatest(12)
        setOrders(data)
      } catch (err) {
        setError('Не удалось загрузить последние заказы')
        console.error('Ошибка загрузки заказов:', err)
      } finally {
        setLoading(false)
      }
    }
    
    loadLatestOrders()
  }, [])
  
  const columns = [
    { key: 'number', label: '№', sortable: true },
    { key: 'upd', label: 'УПД', searchable: true },
    { key: 'payment', label: 'Оплата' },
    { key: 'client', label: 'Клиент', searchable: true },
    { key: 'date', label: 'Дата приёма', searchable: true },
    { key: 'dateShipment', label: 'Дата отгрузки', searchable: true },
    { key: 'quantity', label: 'Кол-во', className: 'nowrap-header' },
    { key: 'square', label: 'Площадь' },
    { key: 'total', label: 'Итого' },
    { key: 'actions', label: '' },
  ]

  const handleEdit = (orderId: number) => {
    navigate(`/orders/edit/${orderId}`)
  }

  const handleDelete = async (orderId: number) => {
    if (confirm('Вы уверены, что хотите удалить этот заказ?')) {
      try {
        await ordersApi.delete(orderId)
        // Перезагружаем список заказов
        const data = await ordersApi.getLatest(12)
        setOrders(data)
      } catch (err) {
        alert('Не удалось удалить заказ')
        console.error('Ошибка удаления заказа:', err)
      }
    }
  }

  const data = orders.map((order) => ({
    number: order.Number,
    upd: order.HasUpd ? order.Upd || '' : 'Отсутствует',
    payment: order.Payment ? 'Да' : 'Нет',
    paymentStatus: order.Payment ? 'yes' : 'no',
    client: order.ClientName || '',
    date: order.DateAdmission || '',
    dateShipment: order.DateShipment || '',
    quantity: order.Quantity || 0,
    square: order.Square ? order.Square.toFixed(2) : '0.00',
    total: order.Total ? order.Total.toFixed(2) : '0.00',
    actions: (
      <div className="table-actions" style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end' }}>
        <button
          className="action-button edit"
          onClick={(e) => {
            e.stopPropagation()
            handleEdit(order.ID)
          }}
          title="Редактировать заказ"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={(e) => {
            e.stopPropagation()
            handleDelete(order.ID)
          }}
          title="Удалить заказ"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  const [selectedReport, setSelectedReport] = useState<ReportConfig | null>(null)

  return (
    <div className="home-page">
      <div className="home-directories">
        <h2 className="home-directories-title">Справочники</h2>
        <div className="home-directories-buttons">
          <div className="directory-button" onClick={() => navigate('/orders')}>
            <img src="/Notebook blue dashboard.svg" alt="Заказы" className="directory-icon" />
            <span>Заказы</span>
          </div>
          <div className="directory-button" onClick={() => navigate('/cuts')}>
            <img src="/Notebook blue dashboard.svg" alt="Раскрои" className="directory-icon" />
            <span>Раскрои</span>
          </div>
          <div className="directory-button" onClick={() => navigate('/upd')}>
            <img src="/Notebook blue dashboard.svg" alt="УПД" className="directory-icon" />
            <span>УПД</span>
          </div>
          <div className="directory-button" onClick={() => navigate('/price')}>
            <img src="/Notebook blue dashboard.svg" alt="Прайс" className="directory-icon" />
            <span>Прайс</span>
          </div>
          <div className="directory-button" onClick={() => navigate('/clients')}>
            <img src="/Notebook blue dashboard.svg" alt="Клиенты" className="directory-icon" />
            <span>Клиенты</span>
          </div>
        </div>
      </div>

      <div className="home-content">
        <div className="home-main">
          <div className="home-section-header">
            <h2 className="home-section-title">Последние заказы</h2>
            <div className="home-section-actions">
              <a href="#" className="home-link" onClick={(e) => { e.preventDefault(); navigate('/orders/create') }}>Добавить заказ +</a>
            </div>
          </div>
          {loading && <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>}
          {error && <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>}
          {!loading && !error && <Table columns={columns} data={data} selectable />}
          {!loading && !error && orders.length > 0 && (
            <div className="home-pagination">
              <Pagination currentPage={1} totalPages={1} onPageChange={() => {}} />
            </div>
          )}
        </div>

        <div className="home-reports-wrapper">
          <div className="home-reports">
            <h2 className="home-section-title">Отчеты</h2>
            <div className="reports-list">
              {reportsConfig.map((report) => (
                <div
                  key={report.id}
                  className="report-item"
                  onClick={() => setSelectedReport(report)}
                >
                  <span>{report.name}</span>
                  <span className="report-icon">+</span>
                </div>
              ))}
            </div>
          </div>
        </div>

        {selectedReport && (
          <ReportModal
            isOpen={!!selectedReport}
            onClose={() => setSelectedReport(null)}
            title="Параметры отчета"
            reportName={selectedReport.name}
            actionUrl={selectedReport.actionUrl}
            fields={selectedReport.fields}
          />
        )}
      </div>
    </div>
  )
}


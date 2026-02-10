import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../../components/Table/Table'
import Pagination from '../../../components/Pagination/Pagination'
import { paymentsApi, Payment } from '../../../api'
import '../../../components/Form/Form.css'
import './PaymentsTab.css'

interface PaymentsTabProps {
  clientId: number | null
  payments: Payment[]
  onPaymentsChange: (payments: Payment[]) => void
}

export default function PaymentsTab({ clientId, payments, onPaymentsChange }: PaymentsTabProps) {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [loading, setLoading] = useState(false)
  const itemsPerPage = 20

  useEffect(() => {
    if (clientId) {
      const loadPayments = async () => {
        try {
          setLoading(true)
          const data = await paymentsApi.getByClientId(clientId)
          onPaymentsChange(data)
        } catch (err) {
          console.error('Ошибка загрузки платежей:', err)
        } finally {
          setLoading(false)
        }
      }
      loadPayments()
    }
  }, [clientId, onPaymentsChange])

  const formatDate = (dateStr?: string) => {
    if (!dateStr) return ''
    try {
      const date = new Date(dateStr)
      return date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
    } catch {
      return dateStr
    }
  }

  const columns = [
    { key: 'number', label: '#' },
    { key: 'date', label: 'Дата' },
    { key: 'documentNumber', label: '№ документа' },
    { key: 'sum', label: 'Сумма' },
    { key: 'status', label: 'Статус' },
    { key: 'contract', label: 'Договор' },
    { key: 'comment', label: 'Комментарий' },
    { key: 'relatesToOrders', label: 'Относится к заказам' },
    { key: 'actions', label: '' },
  ]

  const totalPages = Math.ceil(payments.length / itemsPerPage)
  const startIndex = (currentPage - 1) * itemsPerPage
  const endIndex = startIndex + itemsPerPage
  const paginatedData = payments.slice(startIndex, endIndex)

  const data = paginatedData.map((payment, index) => ({
    number: startIndex + index + 1,
    date: formatDate(payment.Date),
    documentNumber: payment.Number || '',
    sum: payment.Sum !== null && payment.Sum !== undefined ? payment.Sum.toFixed(2) : '0.00',
    status: payment.Status !== null && payment.Status !== undefined ? String(payment.Status) : '0',
    contract: payment.ContractID || '',
    comment: payment.Comment || '',
    relatesToOrders: payment.OrderID ? String(payment.OrderID) : 'Нет заказов',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/payments/edit/${payment.ID}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button className="action-button delete" title="Удалить">
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (!clientId) {
    return (
      <div className="payments-tab">
        <div style={{ padding: '20px', textAlign: 'center' }}>Сначала создайте клиента</div>
      </div>
    )
  }

  if (loading) {
    return (
      <div className="payments-tab">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка платежей...</div>
      </div>
    )
  }

  return (
    <div className="payments-tab">
      <div className="payments-header">
        <h2>Платежи клиента:</h2>
        <button className="header-button primary" onClick={() => navigate(`/payments/create?clientId=${clientId}`)}>
          Добавить
        </button>
      </div>
      <div style={{ marginBottom: '10px', color: '#666' }}>
        Показаны записи {startIndex + 1}-{Math.min(endIndex, payments.length)} из {payments.length}.
      </div>
      <div className="payments-table-wrapper">
        <Table columns={columns} data={data} selectable={false} />
      </div>
      {totalPages > 1 && (
        <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
      )}
    </div>
  )
}

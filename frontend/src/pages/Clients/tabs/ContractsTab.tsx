import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../../components/Table/Table'
import Pagination from '../../../components/Pagination/Pagination'
import { contractsApi, Contract } from '../../../api'
import '../../../components/Form/Form.css'
import './ContractsTab.css'

interface ContractsTabProps {
  clientId: number | null
  contracts: Contract[]
  onContractsChange: (contracts: Contract[]) => void
  onEditContract?: (contractId: number) => void
}

export default function ContractsTab({ clientId, contracts, onContractsChange, onEditContract }: ContractsTabProps) {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [loading, setLoading] = useState(false)
  const itemsPerPage = 20

  useEffect(() => {
    if (clientId) {
      const loadContracts = async () => {
        try {
          setLoading(true)
          const data = await contractsApi.getByClientId(clientId)
          onContractsChange(data)
        } catch (err) {
          console.error('Ошибка загрузки договоров:', err)
        } finally {
          setLoading(false)
        }
      }
      loadContracts()
    }
  }, [clientId, onContractsChange])

  const formatDate = (dateStr?: string) => {
    if (!dateStr) return '(не задано)'
    try {
      const date = new Date(dateStr)
      return date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
    } catch {
      return dateStr
    }
  }

  const columns = [
    { key: 'number', label: '#' },
    { key: 'contractNumber', label: 'Номер' },
    { key: 'dateStart', label: 'Дата начала' },
    { key: 'dateEnd', label: 'Дата окончания' },
    { key: 'name', label: 'Название договора' },
    { key: 'sum', label: 'Сумма' },
    { key: 'debt', label: 'Долг' },
    { key: 'actions', label: '' },
  ]

  const totalPages = Math.ceil(contracts.length / itemsPerPage)
  const startIndex = (currentPage - 1) * itemsPerPage
  const endIndex = startIndex + itemsPerPage
  const paginatedData = contracts.slice(startIndex, endIndex)

  const totalSum = contracts.reduce((sum, contract) => {
    return sum + (contract.SummaryCash || 0)
  }, 0)

  const data = paginatedData.map((contract, index) => ({
    number: startIndex + index + 1,
    contractNumber: contract.ID || '',
    dateStart: formatDate(contract.DateStart),
    dateEnd: formatDate(contract.DateEnd),
    name: contract.Name || '(не задано)',
    sum: contract.SummaryCash !== null && contract.SummaryCash !== undefined ? contract.SummaryCash.toFixed(2) : '(не задано)',
    debt: contract.Debt !== null && contract.Debt !== undefined ? contract.Debt.toFixed(2) : '0.00',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => {
            if (onEditContract) {
              onEditContract(contract.ID)
            } else if (clientId) {
              // Редирект на страницу клиента - модалка откроется там
              navigate(`/clients/edit/${clientId}`)
            } else {
              alert('Для редактирования договора откройте страницу клиента')
            }
          }}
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
      <div className="contracts-tab">
        <div style={{ padding: '20px', textAlign: 'center' }}>Сначала создайте клиента</div>
      </div>
    )
  }

  if (loading) {
    return (
      <div className="contracts-tab">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка договоров...</div>
      </div>
    )
  }

  return (
    <div className="contracts-tab">
      <div className="contracts-header">
        <h2>Договоры клиента:</h2>
        <button className="header-button primary" onClick={() => navigate(`/contracts/create?clientId=${clientId}`)}>
          Добавить
        </button>
      </div>
      <div style={{ marginBottom: '10px', color: '#666' }}>
        Показаны записи {startIndex + 1}-{Math.min(endIndex, contracts.length)} из {contracts.length}.
      </div>
      <div className="contracts-table-wrapper">
        <Table columns={columns} data={data} selectable={false} />
      </div>
      {totalPages > 1 && (
        <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
      )}
      <div className="contracts-total">
        <strong>Итого: {totalSum.toFixed(2)}</strong>
      </div>
    </div>
  )
}

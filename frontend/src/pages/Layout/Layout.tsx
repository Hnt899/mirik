import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { apportionApi, Apportion as ApportionItem } from '../../api'
import './Layout.css'

export default function LayoutPage() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [apportions, setApportions] = useState<ApportionItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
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

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить этот расклад?')) {
      return
    }

    try {
      await apportionApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления расклада:', err)
      alert('Не удалось удалить расклад')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = apportions.map((apportion, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: apportion.name || '',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/layout/edit/${apportion.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(apportion.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="layout-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="layout-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="layout-page">
      <div className="page-header">
        <h1 className="page-title">Расклад</h1>
        <button className="add-button" onClick={() => navigate('/layout/create')}>
          Добавить +
        </button>
      </div>
      <Table columns={columns} data={data} />
      {totalPages > 1 && (
        <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
      )}
    </div>
  )
}


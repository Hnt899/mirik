import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { pyramidsApi, Pyramid as PyramidItem } from '../../api'
import './Pyramids.css'

export default function Pyramids() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [pyramids, setPyramids] = useState<PyramidItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await pyramidsApi.getList(currentPage, pageSize, search)
      setPyramids(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки пирамид:', err)
      setError('Не удалось загрузить список пирамид')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить эту пирамиду?')) {
      return
    }

    try {
      await pyramidsApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления пирамиды:', err)
      alert('Не удалось удалить пирамиду')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'code', label: 'Символьный код', searchable: true },
    { key: 'length', label: 'Длина', searchable: true },
    { key: 'width', label: 'Ширина', searchable: true },
    { key: 'quantity', label: 'Количество', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = pyramids.map((pyramid, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: pyramid.name || '',
    code: pyramid.symbol_code || '',
    length: pyramid.length !== null && pyramid.length !== undefined ? pyramid.length.toString() : '-',
    width: pyramid.width !== null && pyramid.width !== undefined ? pyramid.width.toString() : '-',
    quantity: pyramid.count !== null && pyramid.count !== undefined ? pyramid.count.toString() : '-',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/pyramids/edit/${pyramid.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(pyramid.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="pyramids-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="pyramids-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="pyramids-page">
      <div className="page-header">
        <h1 className="page-title">Пирамиды</h1>
        <button className="add-button" onClick={() => navigate('/pyramids/create')}>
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


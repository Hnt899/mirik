import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { servicesApi, Service as ServiceItem } from '../../api'
import './Services.css'

export default function Services() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [services, setServices] = useState<ServiceItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await servicesApi.getList(currentPage, pageSize, search)
      setServices(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки услуг:', err)
      setError('Не удалось загрузить список услуг')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить эту услугу?')) {
      return
    }

    try {
      await servicesApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления услуги:', err)
      alert('Не удалось удалить услугу')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Услуга', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = services.map((service, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: service.name || '',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/services/edit/${service.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(service.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="services-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="services-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="services-page">
      <div className="page-header">
        <h1 className="page-title">Услуги</h1>
        <button className="add-button" onClick={() => navigate('/services/create')}>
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


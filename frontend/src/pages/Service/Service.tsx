import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { servicesApi, Service as ServiceType } from '../../api/services'
import './Service.css'

export default function Service() {
  const navigate = useNavigate()
  const [services, setServices] = useState<ServiceType[]>([])
  const [loading, setLoading] = useState(true)
  const [currentPage, setCurrentPage] = useState(1)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 15

  const loadServices = async () => {
    try {
      setLoading(true)
      const response = await servicesApi.getList(currentPage, pageSize, search)
      setServices(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (error) {
      console.error('Ошибка загрузки сервисов:', error)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadServices()
  }, [currentPage, search])

  const handleDelete = async (id: number) => {
    if (!confirm('Вы уверены, что хотите удалить этот сервис?')) {
      return
    }

    try {
      await servicesApi.delete(id)
      await loadServices()
    } catch (error) {
      console.error('Ошибка удаления сервиса:', error)
      alert('Не удалось удалить сервис')
    }
  }

  const handleSearch = (searchTerm: string) => {
    setSearch(searchTerm)
    setCurrentPage(1) // Сбрасываем на первую страницу при поиске
  }

  const columns = [
    { key: 'number', label: '№' },
    { 
      key: 'name', 
      label: 'Наименование сервиса', 
      searchable: true,
      onSearch: handleSearch
    },
    { key: 'actions', label: '' },
  ]

  const data = services.map((service, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: service.name,
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          title="Редактировать"
          onClick={() => navigate(`/service/edit/${service.id}`)}
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          title="Удалить"
          onClick={() => handleDelete(service.id)}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  return (
    <div className="service-page">
      <div className="service-header">
        <h1 className="service-title">Сервис</h1>
        <button className="service-add-button" onClick={() => navigate('/service/create')}>
          Добавить сервис +
        </button>
      </div>
      <Table columns={columns} data={data} />
      <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
    </div>
  )
}


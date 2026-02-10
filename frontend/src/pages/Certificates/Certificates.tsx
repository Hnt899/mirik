import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { certificatesApi, Certificate as CertificateItem } from '../../api'
import './Certificates.css'

export default function Certificates() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [certificates, setCertificates] = useState<CertificateItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await certificatesApi.getList(currentPage, pageSize, search)
      setCertificates(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки сертификатов:', err)
      setError('Не удалось загрузить список сертификатов')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить этот сертификат?')) {
      return
    }

    try {
      await certificatesApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления сертификата:', err)
      alert('Не удалось удалить сертификат')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Сертификаты', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = certificates.map((certificate, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: certificate.name || '',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/certificates/edit/${certificate.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(certificate.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="certificates-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="certificates-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="certificates-page">
      <div className="page-header">
        <h1 className="page-title">Сертификаты</h1>
        <button className="add-button" onClick={() => navigate('/certificates/create')}>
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


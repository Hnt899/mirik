import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { otherMaterialsApi, OtherMaterial as OtherMaterialItem } from '../../api'
import './Materials.css'

export default function Materials() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [materials, setMaterials] = useState<OtherMaterialItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await otherMaterialsApi.getList(currentPage, pageSize, search)
      setMaterials(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки прочих материалов:', err)
      setError('Не удалось загрузить список прочих материалов')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить этот прочий материал?')) {
      return
    }

    try {
      await otherMaterialsApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления прочего материала:', err)
      alert('Не удалось удалить прочий материал')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'corners', label: 'Уголки', searchable: true },
    { key: 'plugs', label: 'Пробки', searchable: true },
    { key: 'waste', label: '% отхода на 1 п.м рамки', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = materials.map((material, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: material.title || '-',
    corners: material.corners.toString(),
    plugs: material.stoppers.toString(),
    waste: material.percentage_waste.toString(),
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/materials/edit/${material.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(material.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="materials-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="materials-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="materials-page">
      <div className="page-header">
        <h1 className="page-title">Прочие материалы</h1>
        <button className="add-button" onClick={() => navigate('/materials/create')}>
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


import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { glassApi, Glass as GlassItem } from '../../api'
import './Glass.css'

export default function Glass() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [glasses, setGlasses] = useState<GlassItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await glassApi.getList(currentPage, pageSize, search)
      setGlasses(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки стекол:', err)
      setError('Не удалось загрузить список стекол')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить это стекло?')) {
      return
    }

    try {
      await glassApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления стекла:', err)
      alert('Не удалось удалить стекло')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'thickness', label: 'Толщина', searchable: true },
    { key: 'weight', label: 'Вес', searchable: true },
    { key: 'waste', label: 'Ко-эф отхода', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = glasses.map((glass, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: glass.name || '',
    thickness: glass.thickness !== null && glass.thickness !== undefined ? glass.thickness.toString() : '-',
    weight: glass.weight !== null && glass.weight !== undefined ? glass.weight.toString() : '-',
    waste: glass.waste_ratio !== null && glass.waste_ratio !== undefined ? glass.waste_ratio.toString() : '-',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/glass/edit/${glass.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(glass.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="glass-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="glass-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="glass-page">
      <div className="page-header">
        <h1 className="page-title">Стекла</h1>
        <button className="add-button" onClick={() => navigate('/glass/create')}>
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


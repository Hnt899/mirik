import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { framesApi, Frame as FrameItem } from '../../api'
import './Frames.css'

export default function Frames() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [frames, setFrames] = useState<FrameItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await framesApi.getList(currentPage, pageSize, search)
      setFrames(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки рамок:', err)
      setError('Не удалось загрузить список рамок')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить эту рамку?')) {
      return
    }

    try {
      await framesApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления рамки:', err)
      alert('Не удалось удалить рамку')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'thickness', label: 'Толщина', searchable: true },
    { key: 'weight', label: 'Вес', searchable: true },
    { key: 'sieve', label: 'Сито (кг на 1 п.м)', searchable: true },
    { key: 'thiokol', label: 'Теокол (литр на 1 п.м)', searchable: true },
    { key: 'butyl', label: 'Бутил (кг на 1 п.м)', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = frames.map((frame, index) => ({
    number: (currentPage - 1) * pageSize + index + 1,
    name: frame.name || '',
    thickness: frame.thickness !== null && frame.thickness !== undefined ? frame.thickness.toString() : '-',
    weight: frame.weight !== null && frame.weight !== undefined ? frame.weight.toString() : '-',
    sieve: frame.sieve !== null && frame.sieve !== undefined ? frame.sieve.toString() : '-',
    thiokol: frame.theokol !== null && frame.theokol !== undefined ? frame.theokol.toString() : '-',
    butyl: frame.butyl !== null && frame.butyl !== undefined ? frame.butyl.toString() : '-',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/frames/edit/${frame.id}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          onClick={() => handleDelete(frame.id)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="frames-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="frames-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="frames-page">
      <div className="page-header">
        <h1 className="page-title">Рамки</h1>
        <button className="add-button" onClick={() => navigate('/frames/create')}>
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


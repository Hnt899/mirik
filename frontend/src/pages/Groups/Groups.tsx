import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { groupsApi, TerritorialGroup as GroupItem } from '../../api'
import './Groups.css'

export default function Groups() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [groups, setGroups] = useState<GroupItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 16

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const response = await groupsApi.getList(currentPage, pageSize, search)
      setGroups(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (err) {
      console.error('Ошибка загрузки территориальных групп:', err)
      setError('Не удалось загрузить список территориальных групп')
    } finally {
      setLoading(false)
    }
  }, [currentPage, search])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить эту территориальную группу?')) {
      return
    }

    try {
      await groupsApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления территориальной группы:', err)
      alert('Не удалось удалить территориальную группу')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование', searchable: true },
    { key: 'code', label: 'Символьный код', searchable: true },
    { key: 'location', label: 'Локация', searchable: true },
    { key: 'pyramids', label: 'Пирамиды', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = groups.map((group, index) => {
    let pyramidsText = ''
    if (group.all_piramids === 1) {
      pyramidsText = 'Все'
    } else if (group.pyramids_data && group.pyramids_data.length > 0) {
      pyramidsText = group.pyramids_data.map(p => p.name).join(', ')
    } else if (group.pyramids && group.pyramids.length > 0) {
      pyramidsText = `${group.pyramids.length} шт.`
    } else {
      pyramidsText = '-'
    }

    return {
      number: (currentPage - 1) * pageSize + index + 1,
      name: group.name || '',
      code: group.symbol_code || '',
      location: group.location || '-',
      pyramids: pyramidsText,
      actions: (
        <div className="table-actions">
          <button
            className="action-button edit"
            onClick={() => navigate(`/groups/edit/${group.id}`)}
            title="Редактировать"
          >
            <img src="/edit.svg" alt="Редактировать" />
          </button>
          <button
            className="action-button delete"
            onClick={() => handleDelete(group.id)}
            title="Удалить"
          >
            <img src="/delete.svg" alt="Удалить" />
          </button>
        </div>
      ),
    }
  })

  if (loading) {
    return (
      <div className="groups-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="groups-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="groups-page">
      <div className="page-header">
        <h1 className="page-title">Территориальные группы</h1>
        <button className="add-button" onClick={() => navigate('/groups/create')}>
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


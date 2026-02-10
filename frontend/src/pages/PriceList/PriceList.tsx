import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { priceListApi, PriceListItem } from '../../api'
import './PriceList.css'

export default function PriceList() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [priceLists, setPriceLists] = useState<PriceListItem[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const itemsPerPage = 20

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const data = await priceListApi.getAll()
      setPriceLists(data)
    } catch (err) {
      console.error('Ошибка загрузки прайс-листа:', err)
      setError('Не удалось загрузить прайс-лист')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить этот прайс-лист?')) {
      return
    }

    try {
      await priceListApi.delete(id)
      await loadData() // Перезагружаем список
    } catch (err) {
      console.error('Ошибка удаления прайс-листа:', err)
      alert('Не удалось удалить прайс-лист')
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'formula', label: 'Формула стеклопакета', searchable: true },
    { key: 'pricePerM2', label: 'Цена за м2', searchable: true },
    { key: 'pricePerPiece', label: 'Цена за штуку', searchable: true },
    { key: 'actions', label: '' },
  ]

  const totalPages = Math.ceil(priceLists.length / itemsPerPage)
  const startIndex = (currentPage - 1) * itemsPerPage
  const endIndex = startIndex + itemsPerPage
  const paginatedData = priceLists.slice(startIndex, endIndex)

  const data = paginatedData.map((item, index) => ({
    number: startIndex + index + 1,
    formula: item.Name || item.FullName || '',
    pricePerM2: item.PricePerMetr !== null && item.PricePerMetr !== undefined ? item.PricePerMetr.toFixed(2) : '0.00',
    pricePerPiece: item.PricePerPiece !== null && item.PricePerPiece !== undefined ? item.PricePerPiece.toFixed(2) : '0.00',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/price/edit/${item.ID}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button 
          className="action-button delete" 
          onClick={() => handleDelete(item.ID)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return (
      <div className="price-list-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="price-list-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="price-list-page">
      <div className="price-list-header">
        <h1 className="price-list-title">Прайс-лист</h1>
        <button className="header-button primary" onClick={() => navigate('/price/create')}>
          Добавить новый прайс-лист +
        </button>
      </div>

      <div className="price-list-table-wrapper">
        <Table columns={columns} data={data} selectable={false} />
      </div>

      {totalPages > 1 && (
        <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
      )}
    </div>
  )
}


import { useState, useEffect, useCallback } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { utdApi, UTD, UTDFilters } from '../../api'
import './UPD.css'

export default function UPD() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [totalPages, setTotalPages] = useState(1)
  const [utds, setUtds] = useState<UTD[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [selectedIds, setSelectedIds] = useState<Set<number>>(new Set())
  const [isSelectAll, setIsSelectAll] = useState(false)

  const columns = [
    { key: 'checkbox', label: '' },
    { key: 'number', label: '№', searchable: true },
    { key: 'updNumber', label: 'Номер УПД', searchable: true },
    { key: 'order', label: 'Заказ', searchable: true },
    { key: 'createdAt', label: 'Создано в', searchable: true },
    { key: 'client', label: 'Клиент', searchable: true },
    { key: 'costWithoutTax', label: 'Стоимость без налога всего' },
    { key: 'taxAmount', label: 'Сумма налога' },
    { key: 'costWithTax', label: 'Стоимость с налогом всего' },
    { key: 'actions', label: '' },
  ]

  // Функция загрузки данных
  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      
      const filters: UTDFilters = {
        page: currentPage,
        per_page: 20,
      }
      
      const response = await utdApi.search(filters)
      setUtds(response.data)
      setTotalPages(response.pagination.total_pages)
    } catch (err) {
      console.error('Ошибка загрузки УПД:', err)
      setError('Не удалось загрузить УПД')
    } finally {
      setLoading(false)
    }
  }, [currentPage])

  // Загружаем данные при изменении страницы
  useEffect(() => {
    loadData()
  }, [loadData])

  // Сбрасываем выбор при смене страницы
  useEffect(() => {
    setSelectedIds(new Set())
    setIsSelectAll(false)
  }, [currentPage])

  // Обработчик выбора/снятия выбора УПД
  const handleToggleSelect = (utdId: number) => {
    setSelectedIds(prev => {
      const newSet = new Set(prev)
      if (newSet.has(utdId)) {
        newSet.delete(utdId)
      } else {
        newSet.add(utdId)
      }
      return newSet
    })
  }

  // Обработчик "Выбрать все"
  const handleSelectAll = () => {
    if (isSelectAll) {
      setSelectedIds(new Set())
      setIsSelectAll(false)
    } else {
      const allIds = new Set(utds.map(utd => utd.ID))
      setSelectedIds(allIds)
      setIsSelectAll(true)
    }
  }

  // Обработчик скачивания файлов
  // ВАЖНО: Поддержка XML убрана, теперь только PDF и XLSX
  const handleDownload = async (type: 'pdf' | 'xlsx' | 'xml') => {
    // Если запрошен XML, заменяем на PDF
    if (type === 'xml') {
      type = 'pdf'
    }
    if (selectedIds.size === 0) {
      alert('Выберите хотя бы один УПД для скачивания')
      return
    }

    try {
      const idsArray = Array.from(selectedIds)
      const blob = await utdApi.download(idsArray, type)
      
      // Проверяем, что blob не пустой
      if (!blob || blob.size === 0) {
        throw new Error('Получен пустой файл от сервера')
      }
      
      // Определяем имя файла
      const extension = type
      const fileName = idsArray.length === 1 
        ? `УПД_${idsArray[0]}_${new Date().toISOString().split('T')[0]}.${extension}`
        : `УПД_${type}_${new Date().toISOString().split('T')[0]}.zip`
      
      // Создаем ссылку для скачивания
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = fileName
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
    } catch (err: any) {
      console.error(`Ошибка скачивания ${type.toUpperCase()}:`, err)
      
      let errorMessage = `Ошибка при скачивании ${type.toUpperCase()} файлов`
      
      if (err?.status === 404) {
        errorMessage = `Файлы ${type.toUpperCase()} для выбранных УПД не найдены. Возможно, эти УПД были созданы до добавления поддержки ${type.toUpperCase()}. Попробуйте пересоздать УПД.`
      } else if (err?.message) {
        errorMessage = err.message
      } else if (err?.response?.data?.message) {
        errorMessage = err.response.data.message
      }
      
      alert(errorMessage)
    }
  }

  // Обработчик удаления УПД
  const handleDelete = async (utdId: number) => {
    if (!window.confirm(`Вы уверены, что хотите удалить УПД №${utdId}? Это действие нельзя отменить.`)) {
      return
    }

    try {
      await utdApi.delete(utdId)
      // Удаляем из выбранных, если был выбран
      setSelectedIds(prev => {
        const newSet = new Set(prev)
        newSet.delete(utdId)
        return newSet
      })
      // Перезагружаем данные
      loadData()
    } catch (err) {
      console.error('Ошибка удаления УПД:', err)
      alert('Ошибка при удалении УПД')
    }
  }

  // Форматируем данные для таблицы
  const data = utds.map((utd, index) => {
    const rowNumber = (currentPage - 1) * 20 + index + 1
    const isSelected = selectedIds.has(utd.ID)
    
    return {
      checkbox: (
        <input
          type="checkbox"
          checked={isSelected}
          onChange={() => handleToggleSelect(utd.ID)}
        />
      ),
      number: rowNumber,
      updNumber: (
        <div>
          {utd.UPDNumber.toString()}
          {utd.NeedsActualization && (
            <span className="upd-warning-badge" title="УПД и заказ имеют различия. Необходима актуализация.">
              ⚠
            </span>
          )}
        </div>
      ),
      order: utd.OrderID.toString(),
      createdAt: utd.CreatedAt || '',
      client: utd.Client || '',
      costWithoutTax: utd.CostWithoutTax.toFixed(2),
      taxAmount: utd.TaxAmount.toFixed(2),
      costWithTax: utd.CostWithTax.toFixed(2),
      actions: (
        <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
          <button
            className="view-button"
            onClick={() => navigate(`/upd/${utd.ID}`)}
            title="Просмотр"
          >
            <img src="/eye.svg" alt="Просмотр" />
          </button>
          <button
            className="delete-button"
            onClick={() => handleDelete(utd.ID)}
            title="Удалить"
          >
            <img src="/delete.svg" alt="Удалить" />
          </button>
        </div>
      ),
    }
  })

  // Обновляем состояние "Выбрать все" при изменении выбранных элементов
  useEffect(() => {
    if (utds.length > 0) {
      const allSelected = utds.every(utd => selectedIds.has(utd.ID))
      setIsSelectAll(allSelected)
    }
  }, [selectedIds, utds])

  return (
    <div className="upd-page">
      <div className="upd-header">
        <h1 className="upd-title">УПД</h1>
        <div className="upd-actions">
          <button 
            className="header-button secondary"
            onClick={handleSelectAll}
          >
            {isSelectAll ? 'Снять выделение' : 'Выбрать все'}
          </button>
          <button 
            className="header-button secondary"
            onClick={() => handleDownload('pdf')}
            disabled={selectedIds.size === 0}
            style={{ display: 'none' }}
          >
            PDF
          </button>
          <button 
            className="header-button secondary"
            onClick={() => handleDownload('xlsx')}
            disabled={selectedIds.size === 0}
          >
            XLSX
          </button>
          <button
            className="header-button primary"
            onClick={() => navigate('/upd/templates')}
          >
            Изменить шаблоны
          </button>
        </div>
      </div>

      <div className="upd-table-wrapper">
        {loading && <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>}
        {error && <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>}
        {!loading && !error && (
          <Table columns={columns} data={data} selectable={false} />
        )}
      </div>

      {!loading && !error && (
        <div className="upd-total">
          <span>
            ВСЕГО: {utds.reduce((sum, utd) => sum + utd.CostWithTax, 0).toFixed(2)}
          </span>
        </div>
      )}

      {!loading && !error && (
        <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
      )}
    </div>
  )
}


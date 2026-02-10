import { useState, useEffect, useCallback, useRef } from 'react'
import { useNavigate } from 'react-router-dom'
import Card from '../../components/Card/Card'
import DateRange from '../../components/DateRange/DateRange'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import TaskDetails from './TaskDetails'
import { cuttingApi, Cutting, CuttingFilters } from '../../api'
import '../../components/Form/Form.css'
import './Cuts.css'

export default function Cuts() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [totalPages, setTotalPages] = useState(1)
  const [selectedTaskId, setSelectedTaskId] = useState<number | null>(null)
  const [cuttings, setCuttings] = useState<Cutting[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  
  // Фильтры по датам
  const [dateFrom, setDateFrom] = useState('')
  const [dateTo, setDateTo] = useState('')
  
  // Состояние для dropdown меню
  const [dropdownOpen, setDropdownOpen] = useState<{ rowIndex: number; cuttingId: number; x: number; y: number } | null>(null)
  const dropdownRef = useRef<HTMLDivElement>(null)

  const columns = [
    { key: 'number', label: '№' },
    { key: 'taskNumber', label: 'Задание №', searchable: true },
    { key: 'date', label: 'Дата раскроя' },
    { key: 'pcs', label: 'шт.' },
    { key: 'm2', label: 'м2' },
    { key: 'comment', label: 'Комментарий', searchable: true },
    ...(selectedTaskId ? [] : [{ key: 'actions', label: '' }]),
  ]

  // Функция загрузки данных
  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      
      const filters: CuttingFilters = {
        page: currentPage,
        per_page: 20,
        from_date: dateFrom || undefined,
        to_date: dateTo || undefined,
      }
      
      const response = await cuttingApi.search(filters)
      setCuttings(response.data)
      setTotalPages(response.pagination.total_pages)
    } catch (err) {
      console.error('Ошибка загрузки заданий на раскрой:', err)
      setError('Не удалось загрузить задания на раскрой')
    } finally {
      setLoading(false)
    }
  }, [currentPage, dateFrom, dateTo])

  // Загружаем данные при изменении фильтров
  useEffect(() => {
    loadData()
  }, [loadData])

  // Закрываем dropdown при клике вне его
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setDropdownOpen(null)
      }
    }

    if (dropdownOpen) {
      document.addEventListener('mousedown', handleClickOutside)
      return () => {
        document.removeEventListener('mousedown', handleClickOutside)
      }
    }
  }, [dropdownOpen])

  const handleStickerClick = async (taskNumber: number) => {
    // 1. Сначала переключаем видимость таблицы стикеров (как было раньше)
    if (selectedTaskId === taskNumber) {
      setSelectedTaskId(null)
    } else {
      setSelectedTaskId(taskNumber)
    }
    setDropdownOpen(null) // Закрываем dropdown при открытии стикера

    // 2. Параллельно запускаем скачивание файла стикера
    try {
      // Скачиваем файл стикера
      const blob = await cuttingApi.downloadSticker(taskNumber)
      
      // Определяем тип файла по MIME type или расширению
      let fileExtension = 'pdf' // По умолчанию PDF
      if (blob.type) {
        if (blob.type.includes('wordprocessingml') || blob.type.includes('msword')) {
          fileExtension = 'docx'
        } else if (blob.type.includes('pdf')) {
          fileExtension = 'pdf'
        }
      }
      
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `sticker_${taskNumber}_${new Date().toISOString().split('T')[0]}.${fileExtension}`
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
    } catch (err) {
      console.error('Ошибка скачивания стикера:', err)
      // Мы не прерываем работу UI, если скачивание не удалось
      // alert('Ошибка при скачивании стикера')
    }
  }

  const handleRowClick = (e: React.MouseEvent, rowIndex: number, cuttingId: number) => {
    // Если стикер открыт, показываем dropdown меню
    if (selectedTaskId) {
      e.stopPropagation()
      setDropdownOpen({
        rowIndex,
        cuttingId,
        x: e.clientX,
        y: e.clientY,
      })
    }
  }

  const handleDelete = async (cuttingId: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить это задание на раскрой?')) {
      return
    }

    try {
      await cuttingApi.delete(cuttingId)
      setDropdownOpen(null)
      // Если удаляли открытый стикер, закрываем его
      if (selectedTaskId === cuttingId) {
        setSelectedTaskId(null)
      }
      // Перезагружаем данные
      await loadData()
    } catch (err) {
      console.error('Ошибка удаления задания:', err)
      alert('Не удалось удалить задание')
    }
  }

  const handleEdit = (cuttingId: number) => {
    setDropdownOpen(null)
    navigate(`/cuts/edit/${cuttingId}`)
  }

  const handleDateRangeChange = (from: string, to: string) => {
    setDateFrom(from)
    setDateTo(to)
    setCurrentPage(1) // Сбрасываем на первую страницу при изменении фильтров
  }

  const handlePageChange = (page: number) => {
    setCurrentPage(page)
  }

  // Форматируем данные для таблицы
  const data = cuttings.map((cutting, index) => {
    const rowNumber = (currentPage - 1) * 20 + index + 1
    return {
      number: rowNumber,
      taskNumber: cutting.TaskNumber.toString(),
      date: cutting.Date || '',
      pcs: cutting.Pcs.toString(),
      m2: cutting.M2.toFixed(2),
      comment: cutting.Comment ? (
        <span>{cutting.Comment}</span>
      ) : (
        <span style={{ color: '#dc3545' }}>(не задано)</span>
      ),
      ...(selectedTaskId ? {} : {
        actions: (
          <div className="cuts-actions">
            <button className="action-button edit" title="Редактировать" onClick={() => navigate(`/cuts/edit/${cutting.ID}`)}>
              <img src="/edit.svg" alt="Редактировать" />
            </button>
            <button 
              className="action-button delete" 
              title="Удалить"
              onClick={(e) => {
                e.stopPropagation()
                handleDelete(cutting.ID)
              }}
            >
              <img src="/delete.svg" alt="Удалить" />
            </button>
            <button 
              className="action-button-plate action-button-blue" 
              onClick={async () => {
                try {
                  const blob = await cuttingApi.downloadShiftTask(cutting.ID)
                  const url = window.URL.createObjectURL(blob)
                  const a = document.createElement('a')
                  a.href = url
                  a.download = `СЗ_${cutting.ID}_${new Date().toISOString().split('T')[0]}.xlsx`
                  document.body.appendChild(a)
                  a.click()
                  document.body.removeChild(a)
                  window.URL.revokeObjectURL(url)
                } catch (err) {
                  console.error('Ошибка скачивания файла СЗ:', err)
                  alert('Ошибка при скачивании файла СЗ')
                }
              }}
            >
              <img src="/sz.svg" alt="СЗ" />
            </button>
            <button 
              className="action-button-plate action-button-blue" 
              onClick={async () => {
                try {
                  const blob = await cuttingApi.downloadTaskToWorkshop(cutting.ID)
                  const url = window.URL.createObjectURL(blob)
                  const a = document.createElement('a')
                  a.href = url
                  a.download = `ЗЦ_${cutting.ID}_${new Date().toISOString().split('T')[0]}.xlsx`
                  document.body.appendChild(a)
                  a.click()
                  document.body.removeChild(a)
                  window.URL.revokeObjectURL(url)
                } catch (err) {
                  console.error('Ошибка скачивания файла ЗЦ:', err)
                  alert('Ошибка при скачивании файла ЗЦ')
                }
              }}
            >
              <img src="/zc.svg" alt="ЗЦ" />
            </button>
            <button 
              className={`action-button-plate action-button-light ${selectedTaskId === cutting.ID ? 'active' : ''}`} 
              onClick={() => handleStickerClick(cutting.ID)}
            >
              <img src="/sticker.svg" alt="Стикер" />
            </button>
            <button 
              className="action-button-plate action-button-light" 
              onClick={async () => {
                try {
                  const blob = await cuttingApi.downloadOptyWay(cutting.ID)
                  const url = window.URL.createObjectURL(blob)
                  const a = document.createElement('a')
                  a.href = url
                  a.download = `OptyWay_${cutting.ID}_${new Date().toISOString().split('T')[0]}.asc`
                  document.body.appendChild(a)
                  a.click()
                  document.body.removeChild(a)
                  window.URL.revokeObjectURL(url)
                } catch (err) {
                  console.error('Ошибка скачивания файла В Opty Way:', err)
                  alert('Ошибка при скачивании файла В Opty Way')
                }
              }}
            >
              <img src="/opty-way.svg" alt="В Opty Way" />
            </button>
          </div>
        ),
      }),
      _rowIndex: index,
      _cuttingId: cutting.ID,
    }
  })

  return (
    <div className="cuts-page">
      <div className="cuts-header">
        <h1 className="cuts-title">Раскрои</h1>
        <button className="header-button primary" onClick={() => navigate('/cuts/create')}>
          Добавить раскрой +
        </button>
      </div>

      <Card title="">
        <div className="cuts-filter">
          <DateRange 
            label="Период" 
            fromDate={dateFrom}
            toDate={dateTo}
            onChange={handleDateRangeChange}
          />
        </div>
      </Card>

      <div className={`cuts-workspace ${selectedTaskId ? 'split-view' : ''}`}>
        <div className="cuts-table-container">
          {loading && <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>}
          {error && <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>}
          {!loading && !error && (
            <>
              <div className="cuts-table-wrapper">
                <Table 
                  columns={columns} 
                  data={data} 
                  selectable={false}
                  onRowClick={selectedTaskId ? (row, event) => handleRowClick(
                    event,
                    row._rowIndex,
                    row._cuttingId
                  ) : undefined}
                />
              </div>
              <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={handlePageChange} />
            </>
          )}
        </div>
        {selectedTaskId && (
          <div className="cuts-details-container">
            <TaskDetails taskId={selectedTaskId} onClose={() => {
              setSelectedTaskId(null)
              setDropdownOpen(null)
            }} />
          </div>
        )}
      </div>

      {/* Dropdown меню */}
      {dropdownOpen && (
        <div
          ref={dropdownRef}
          className="cuts-dropdown-menu"
          style={{
            position: 'fixed',
            left: `${dropdownOpen.x}px`,
            top: `${dropdownOpen.y}px`,
            zIndex: 1000,
          }}
        >
          <button
            className="cuts-dropdown-item"
            onClick={() => handleEdit(dropdownOpen.cuttingId)}
          >
            <img src="/edit.svg" alt="Редактировать" />
            <span>Редактировать</span>
          </button>
          <button
            className="cuts-dropdown-item cuts-dropdown-item-danger"
            onClick={() => handleDelete(dropdownOpen.cuttingId)}
          >
            <img src="/delete.svg" alt="Удалить" />
            <span>Удалить</span>
          </button>
        </div>
      )}
    </div>
  )
}

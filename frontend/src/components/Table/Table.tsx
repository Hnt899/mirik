import { useState, useEffect } from 'react'
import './Table.css'

interface Column {
  key: string
  label: string
  sortable?: boolean
  searchable?: boolean
  className?: string
}

interface TableProps {
  columns: Column[]
  data: Record<string, any>[]
  selectable?: boolean
  onRowDoubleClick?: (row: Record<string, any>) => void
  onRowClick?: (row: Record<string, any>, event: React.MouseEvent) => void
  itemsPerPage?: number
  currentPage?: number
  onPageChange?: (page: number) => void
  showPagination?: boolean
}

export default function Table({ 
  columns, 
  data, 
  selectable = false, 
  onRowDoubleClick, 
  onRowClick,
  itemsPerPage,
  currentPage = 1,
  onPageChange,
  showPagination = false
}: TableProps) {
  const [searchColumn, setSearchColumn] = useState<string | null>(null)
  const [searchValue, setSearchValue] = useState<string>('')

  // Фильтруем данные по поисковому запросу (по ВСЕМ данным, не только текущей странице)
  const filteredData = searchColumn && searchValue
    ? data.filter((row) => {
        const value = row[searchColumn]
        if (value === null || value === undefined) return false
        return String(value).toLowerCase().includes(searchValue.toLowerCase())
      })
    : data

  // Применяем пагинацию к отфильтрованным данным
  // Если передан itemsPerPage, применяем пагинацию (независимо от showPagination)
  const paginatedData = itemsPerPage && itemsPerPage > 0
    ? filteredData.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage)
    : filteredData

  // Используем пагинированные данные для отображения
  const displayData = paginatedData

  const handleSearchIconClick = (columnKey: string, e: React.MouseEvent) => {
    e.stopPropagation()
    e.preventDefault()
    if (searchColumn === columnKey) {
      // Если уже открыт поиск для этой колонки, закрываем
      setSearchColumn(null)
      setSearchValue('')
      // Сбрасываем страницу на первую при закрытии поиска
      if (onPageChange) {
        onPageChange(1)
      }
    } else {
      // Открываем поиск для новой колонки
      setSearchColumn(columnKey)
      setSearchValue('')
      // Сбрасываем страницу на первую при открытии нового поиска
      if (onPageChange) {
        onPageChange(1)
      }
    }
  }
  
  // Сбрасываем страницу на первую при изменении поискового запроса
  useEffect(() => {
    if (searchValue && onPageChange && currentPage !== 1) {
      onPageChange(1)
    }
  }, [searchValue, onPageChange, currentPage])

  return (
    <div className="table-wrapper">
      <table className="table">
        <thead>
          <tr>
            {selectable && (
              <th className="table-checkbox">
                <input type="checkbox" />
              </th>
            )}
            {columns.map((column) => (
              <th key={column.key} className={column.key === 'payment' ? 'payment-header' : column.className || ''}>
                <div className="table-header-content" style={column.className === 'nowrap-header' ? { whiteSpace: 'nowrap' } : undefined}>
                  <span>{column.label}</span>
                  {column.sortable && <span className="table-sort-icon">↕</span>}
                  {column.searchable && (
                    <div className="table-search-wrapper">
                      <img 
                        src="/lupa.svg" 
                        alt="Поиск" 
                        className={`table-search-icon ${searchColumn === column.key ? 'active' : ''}`}
                        onClick={(e) => handleSearchIconClick(column.key, e)}
                      />
                      {searchColumn === column.key && (
                        <div className="table-search-input-wrapper">
                          <input
                            type="text"
                            className="table-search-input"
                            placeholder="Поиск..."
                            value={searchValue}
                            onChange={(e) => setSearchValue(e.target.value)}
                            onClick={(e) => e.stopPropagation()}
                            autoFocus
                          />
                          <button
                            className="table-search-close"
                            onClick={(e) => {
                              e.stopPropagation()
                              setSearchColumn(null)
                              setSearchValue('')
                            }}
                          >
                            ×
                          </button>
                        </div>
                      )}
                    </div>
                  )}
                </div>
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {displayData.map((row, index) => {
            // Пересчитываем номер строки с учетом пагинации
            const rowNumber = itemsPerPage && itemsPerPage > 0
              ? (currentPage - 1) * itemsPerPage + index + 1
              : index + 1
            
            // Обновляем номер строки в данных, если есть колонка 'number'
            const updatedRow = { ...row }
            if (columns.find(c => c.key === 'number')) {
              updatedRow.number = rowNumber
            }
            
            return (
              <tr 
                key={index}
                onClick={(e) => onRowClick?.(updatedRow, e)}
                onDoubleClick={() => onRowDoubleClick?.(updatedRow)}
                style={{ cursor: (onRowClick || onRowDoubleClick) ? 'pointer' : 'default' }}
              >
                {selectable && !columns.find(c => c.key === 'checkbox') && (
                  <td className="table-checkbox">
                    <input type="checkbox" />
                  </td>
                )}
                {columns.map((column) => {
                  const value = updatedRow[column.key]
                  if (column.key === 'checkbox') {
                    return <td key={column.key} className="table-checkbox">{value}</td>
                  }
                  if (column.key === 'actions') {
                    return (
                      <td key={column.key} className="table-actions-cell">
                        {value}
                      </td>
                    )
                  }
                  if (column.key === 'payment') {
                    const isPaid = updatedRow.paymentStatus === 'yes' || value === 'Да'
                    return (
                      <td key={column.key} className={`payment-cell ${isPaid ? 'paid' : 'unpaid'}`}>
                        {value}
                      </td>
                    )
                  }
                  if (column.key === 'total') {
                    return <td key={column.key} className="table-total-cell">{value}</td>
                  }
                  if (column.key === 'state' || column.key === 'client') {
                    return <td key={column.key} className="table-nowrap-cell">{value}</td>
                  }
                  return <td key={column.key}>{value}</td>
                })}
              </tr>
            )
          })}
        </tbody>
      </table>
    </div>
  )
}


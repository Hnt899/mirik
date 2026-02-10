import { useState, useEffect, useRef } from 'react'
import { priceListApi, PriceListItem } from '../../api'
import './FormulaSelect.css'

interface FormulaSelectProps {
  value: string
  onChange: (value: string) => void
  placeholder?: string
  className?: string
}

export default function FormulaSelect({ value, onChange, placeholder = 'Выберите формулу', className = '' }: FormulaSelectProps) {
  const [formulas, setFormulas] = useState<PriceListItem[]>([])
  const [isOpen, setIsOpen] = useState(false)
  const [searchQuery, setSearchQuery] = useState('')
  const [loading, setLoading] = useState(false)
  const dropdownRef = useRef<HTMLDivElement>(null)
  const buttonRef = useRef<HTMLButtonElement>(null)

  // Загрузка формул
  useEffect(() => {
    loadFormulas()
  }, [])

  const loadFormulas = async () => {
    try {
      setLoading(true)
      const data = await priceListApi.getAll()
      console.log('Загружено формул из API:', data.length)
      // Сортируем по названию как на бэкенде
      const sorted = data.sort((a, b) => {
        const nameA = (a.Name || a.FullName || '').toLowerCase()
        const nameB = (b.Name || b.FullName || '').toLowerCase()
        return nameA.localeCompare(nameB)
      })
      console.log('Формул после сортировки:', sorted.length)
      setFormulas(sorted)
    } catch (error) {
      console.error('Ошибка загрузки формул:', error)
    } finally {
      setLoading(false)
    }
  }

  // Фильтрация формул по поисковому запросу
  const filteredFormulas = formulas.filter(formula => {
    const name = (formula.Name || formula.FullName || '').toLowerCase()
    return name.includes(searchQuery.toLowerCase())
  })

  // Получение названия выбранной формулы
  const selectedFormula = formulas.find(f => f.ID.toString() === value)
  const selectedFormulaName = selectedFormula
    ? (selectedFormula.Name || selectedFormula.FullName || `Формула ${selectedFormula.ID}`)
    : placeholder

  // Обработка клика вне dropdown
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (
        dropdownRef.current &&
        !dropdownRef.current.contains(event.target as Node) &&
        buttonRef.current &&
        !buttonRef.current.contains(event.target as Node)
      ) {
        setIsOpen(false)
        setSearchQuery('')
      }
    }

    if (isOpen) {
      document.addEventListener('mousedown', handleClickOutside)
    }

    return () => {
      document.removeEventListener('mousedown', handleClickOutside)
    }
  }, [isOpen])

  const handleFormulaSelect = (formulaId: number) => {
    onChange(formulaId.toString())
    setIsOpen(false)
    setSearchQuery('')
  }

  return (
    <div className={`formula-select ${className}`}>
      <button
        ref={buttonRef}
        type="button"
        className="formula-select-button"
        onClick={() => setIsOpen(!isOpen)}
      >
        {selectedFormulaName}
      </button>
      {isOpen && (
        <div ref={dropdownRef} className="formula-select-dropdown">
          <input
            type="text"
            className="formula-select-search"
            placeholder="Поиск.."
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            autoFocus
          />
          <div className="formula-select-list">
            {loading ? (
              <div className="formula-select-item" style={{ color: '#666', fontStyle: 'italic' }}>Загрузка формул...</div>
            ) : formulas.length === 0 ? (
              <div className="formula-select-item" style={{ color: '#999', fontStyle: 'italic' }}>Нет доступных формул</div>
            ) : filteredFormulas.length === 0 ? (
              <div className="formula-select-item" style={{ color: '#999', fontStyle: 'italic' }}>Совпадений не найдено</div>
            ) : (
              filteredFormulas.map(formula => (
                <a
                  key={formula.ID}
                  href={`#${formula.ID}`}
                  className="formula-select-item"
                  onClick={(e) => {
                    e.preventDefault()
                    handleFormulaSelect(formula.ID)
                  }}
                >
                  {formula.Name || formula.FullName || `Формула ${formula.ID}`}
                </a>
              ))
            )}
          </div>
        </div>
      )}
      {/* Скрытый select для совместимости с формами */}
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        style={{ display: 'none' }}
        required
      >
        <option value="">{placeholder}</option>
        {formulas.map(formula => (
          <option key={formula.ID} value={formula.ID}>
            {formula.Name || formula.FullName}
          </option>
        ))}
      </select>
    </div>
  )
}

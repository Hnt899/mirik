import './DateRange.css'

interface DateRangeProps {
  label?: string
  fromDate?: string
  toDate?: string
  onChange?: (fromDate: string, toDate: string) => void
  required?: boolean
}

export default function DateRange({
  label = 'Дата',
  fromDate = '',
  toDate = '',
  onChange,
  required = false,
}: DateRangeProps) {
  const handleFromChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value // YYYY-MM-DD
    // Преобразуем в DD.MM.YYYY для бэкенда
    const formatted = value ? formatDateForBackend(value) : ''
    onChange?.(formatted, toDate)
  }

  const handleToChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value // YYYY-MM-DD
    const formatted = value ? formatDateForBackend(value) : ''
    onChange?.(fromDate, formatted)
  }

  // Преобразуем дату из DD.MM.YYYY в YYYY-MM-DD для input type="date"
  const parseDateForInput = (dateStr: string): string => {
    if (!dateStr) return ''
    // Если уже в формате YYYY-MM-DD
    if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
    // Если в формате DD.MM.YYYY
    const parts = dateStr.split('.')
    if (parts.length === 3) {
      return `${parts[2]}-${parts[1]}-${parts[0]}`
    }
    return ''
  }

  // Преобразуем дату из YYYY-MM-DD в DD.MM.YYYY для бэкенда
  const formatDateForBackend = (dateStr: string): string => {
    if (!dateStr) return ''
    const parts = dateStr.split('-')
    if (parts.length === 3) {
      return `${parts[2]}.${parts[1]}.${parts[0]}`
    }
    return dateStr
  }

  const fromInputValue = fromDate ? parseDateForInput(fromDate) : ''
  const toInputValue = toDate ? parseDateForInput(toDate) : ''

  return (
    <div className="date-range">
      {label && <label className="date-range-label">{label}</label>}
      <div className="date-range-inputs">
        <div className="date-input-wrapper">
          <input
            type="date"
            className="date-input"
            placeholder="Начало"
            value={fromInputValue}
            onChange={handleFromChange}
            required={required}
            style={{ paddingRight: '36px' }}
          />
          <img src="/Input icon.svg" alt="Calendar" className="date-icon" />
        </div>
        <div className="date-input-wrapper">
          <input
            type="date"
            className="date-input"
            placeholder="Конец"
            value={toInputValue}
            onChange={handleToChange}
            required={required}
            style={{ paddingRight: '36px' }}
          />
          <img src="/Input icon.svg" alt="Calendar" className="date-icon" />
        </div>
      </div>
    </div>
  )
}


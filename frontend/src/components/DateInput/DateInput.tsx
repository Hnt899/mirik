import './DateInput.css'

interface DateInputProps {
  label?: string
  value?: string
  onChange?: (date: string) => void
  required?: boolean
  placeholder?: string
}

export default function DateInput({
  label = 'Дата',
  value = '',
  onChange,
  required = false,
  placeholder,
}: DateInputProps) {
  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const inputValue = e.target.value // YYYY-MM-DD
    // Преобразуем в DD.MM.YYYY для бэкенда
    const formatted = inputValue ? formatDateForBackend(inputValue) : ''
    onChange?.(formatted)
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

  const inputValue = value ? parseDateForInput(value) : ''

  return (
    <div className="date-input-container">
      {label && <label className="date-input-label">{label}</label>}
      <div className="date-input-wrapper">
        <input
          type="date"
          className="date-input-field"
          value={inputValue}
          onChange={handleChange}
          required={required}
        />
        <img src="/Input icon.svg" alt="Calendar" className="date-input-icon" />
      </div>
    </div>
  )
}

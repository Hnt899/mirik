import { useState, useEffect, useRef } from 'react'
import { clientsApi, type Client } from '../../api/clients'
import './ClientSelect.css'

interface ClientSelectProps {
  value: number | null
  onChange: (clientId: number | null) => void
  placeholder?: string
  className?: string
  allowAll?: boolean // Позволяет выбрать "Все клиенты"
}

export default function ClientSelect({ 
  value, 
  onChange, 
  placeholder = 'Выберите клиента', 
  className = '',
  allowAll = true 
}: ClientSelectProps) {
  const [clients, setClients] = useState<Client[]>([])
  const [isOpen, setIsOpen] = useState(false)
  const [searchQuery, setSearchQuery] = useState('')
  const [loading, setLoading] = useState(false)
  const dropdownRef = useRef<HTMLDivElement>(null)
  const buttonRef = useRef<HTMLButtonElement>(null)
  const inputRef = useRef<HTMLInputElement>(null)

  // Загрузка клиентов
  useEffect(() => {
    loadClients()
  }, [])

  const loadClients = async () => {
    try {
      setLoading(true)
      console.log('Начало загрузки клиентов...')
      const data = await clientsApi.getAll()
      console.log('Ответ от API клиентов:', data)
      
      // clientsApi.getAll() возвращает массив напрямую
      if (Array.isArray(data)) {
        if (data.length > 0) {
          // Сортируем по названию
          const sorted = data.sort((a, b) => {
            const nameA = (a.Name || '').toLowerCase()
            const nameB = (b.Name || '').toLowerCase()
            return nameA.localeCompare(nameB)
          })
          setClients(sorted)
          console.log('Загружено клиентов:', sorted.length)
        } else {
          console.warn('Список клиентов пуст')
          setClients([])
        }
      } else {
        console.error('Неверный формат ответа от API. Ожидался массив, получено:', typeof data, data)
        setClients([])
      }
    } catch (error: any) {
      console.error('Ошибка загрузки клиентов:', error)
      console.error('Детали ошибки:', {
        message: error?.message,
        status: error?.status,
        name: error?.name,
        stack: error?.stack
      })
      setClients([])
    } finally {
      setLoading(false)
    }
  }

  // Фильтрация клиентов по поисковому запросу
  const filteredClients = clients.filter(client => {
    const name = (client.Name || '').toLowerCase()
    return name.includes(searchQuery.toLowerCase())
  })

  // Получение названия выбранного клиента
  const selectedClient = clients.find(c => c.ID === value)
  const selectedClientName = selectedClient
    ? selectedClient.Name
    : allowAll && value === null
    ? 'Все клиенты'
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
      // Фокус на поле поиска при открытии
      setTimeout(() => {
        inputRef.current?.focus()
      }, 100)
    }

    return () => {
      document.removeEventListener('mousedown', handleClickOutside)
    }
  }, [isOpen])

  const handleSelect = (clientId: number | null) => {
    onChange(clientId)
    setIsOpen(false)
    setSearchQuery('')
  }

  const handleToggle = () => {
    setIsOpen(!isOpen)
    if (!isOpen) {
      setSearchQuery('')
    }
  }

  return (
    <div className={`client-select ${className}`}>
      <button
        ref={buttonRef}
        type="button"
        className="client-select-button"
        onClick={handleToggle}
        aria-expanded={isOpen}
        aria-haspopup="listbox"
      >
        <span className={value === null && allowAll ? 'client-select-placeholder' : ''}>
          {loading ? 'Загрузка...' : selectedClientName}
        </span>
        <svg
          className={`client-select-arrow ${isOpen ? 'open' : ''}`}
          width="12"
          height="8"
          viewBox="0 0 12 8"
          fill="none"
        >
          <path
            d="M1 1L6 6L11 1"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </button>

      {isOpen && (
        <div ref={dropdownRef} className="client-select-dropdown">
          <div className="client-select-search">
            <input
              ref={inputRef}
              type="text"
              className="client-select-search-input"
              placeholder="Выберите клиента"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              onClick={(e) => e.stopPropagation()}
            />
            <svg
              className="client-select-search-icon"
              width="16"
              height="16"
              viewBox="0 0 16 16"
              fill="none"
            >
              <path
                d="M7.33333 12.6667C10.2789 12.6667 12.6667 10.2789 12.6667 7.33333C12.6667 4.38781 10.2789 2 7.33333 2C4.38781 2 2 4.38781 2 7.33333C2 10.2789 4.38781 12.6667 7.33333 12.6667Z"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinecap="round"
                strokeLinejoin="round"
              />
              <path
                d="M14 14L11.1 11.1"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinecap="round"
                strokeLinejoin="round"
              />
            </svg>
          </div>
          <div className="client-select-list">
            {allowAll && (
              <div
                className={`client-select-option ${value === null ? 'selected' : ''}`}
                onClick={() => handleSelect(null)}
              >
                Все клиенты
              </div>
            )}
            {filteredClients.length === 0 ? (
              <div className="client-select-no-results">
                {searchQuery ? 'Клиенты не найдены' : 'Нет клиентов'}
              </div>
            ) : (
              filteredClients.map((client) => (
                <div
                  key={client.ID}
                  className={`client-select-option ${value === client.ID ? 'selected' : ''}`}
                  onClick={() => handleSelect(client.ID)}
                >
                  {client.Name}
                </div>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  )
}

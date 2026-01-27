import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { servicesApi } from '../../api/services'
import { ApiError } from '../../api/client'
import '../../components/Form/Form.css'
import './CreateService.css'

export default function CreateService() {
  const navigate = useNavigate()
  const [name, setName] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [success, setSuccess] = useState(false)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!name.trim()) {
      setError('Название сервиса не может быть пустым')
      return
    }

    try {
      setLoading(true)
      setError(null)
      setSuccess(false)

      console.log('🔵 ЛОГ [ФРОНТЕНД] Создание сервиса:', name)

      const result = await servicesApi.create({ name: name.trim() })

      console.log('🟢 ЛОГ [ФРОНТЕНД] Сервис создан:', result)

      setSuccess(true)
      setTimeout(() => {
        navigate('/service')
      }, 1000)
    } catch (err: any) {
      console.error('🔴 ЛОГ [ФРОНТЕНД] Ошибка создания сервиса:', err)
      const apiError = err as ApiError
      let errorMessage = apiError.message || 'Не удалось создать сервис'
      if (apiError.errors) {
        errorMessage += ': ' + Object.values(apiError.errors).flat().join(', ')
      }
      setError(errorMessage)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="create-service-page">
      <form className="form" onSubmit={handleSubmit}>
        {error && (
          <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
            {error}
          </div>
        )}
        {success && (
          <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#efe', color: '#0a0', borderRadius: '4px' }}>
            Сервис успешно создан! Перенаправление...
          </div>
        )}
        <div className="form-group">
          <label className="form-label">Название сервиса</label>
          <input
            type="text"
            className="form-input"
            placeholder="Введите название"
            value={name}
            onChange={(e) => {
              setName(e.target.value)
              setError(null)
              setSuccess(false)
            }}
            disabled={loading}
            required
          />
        </div>
        <div className="form-actions">
          <button 
            type="submit" 
            className="form-button" 
            disabled={loading || !name.trim()}
          >
            {loading ? 'Сохранение...' : 'Сохранить'}
          </button>
          <button 
            type="button" 
            className="form-button" 
            onClick={() => navigate('/service')}
            disabled={loading}
            style={{ marginLeft: '10px', backgroundColor: '#6c757d' }}
          >
            Отмена
          </button>
        </div>
      </form>
    </div>
  )
}


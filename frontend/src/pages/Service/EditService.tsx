import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { servicesApi } from '../../api/services'
import { ApiError } from '../../api/client'
import '../../components/Form/Form.css'
import './CreateService.css'

export default function EditService() {
  const navigate = useNavigate()
  const { id } = useParams<{ id: string }>()
  const [name, setName] = useState('')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [success, setSuccess] = useState(false)

  useEffect(() => {
    loadService()
  }, [id])

  const loadService = async () => {
    if (!id) {
      setError('ID сервиса не указан')
      setLoading(false)
      return
    }

    try {
      setLoading(true)
      setError(null)

      console.log('🔵 ЛОГ [ФРОНТЕНД] Загрузка сервиса с ID:', id)

      const result = await servicesApi.get(Number(id))

      console.log('🟢 ЛОГ [ФРОНТЕНД] Сервис загружен:', result)

      if (result.data) {
        setName(result.data.name)
      } else {
        setError('Сервис не найден')
      }
    } catch (err: any) {
      console.error('🔴 ЛОГ [ФРОНТЕНД] Ошибка загрузки сервиса:', err)
      const apiError = err as ApiError
      setError(apiError.message || 'Не удалось загрузить сервис')
    } finally {
      setLoading(false)
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!id) {
      setError('ID сервиса не указан')
      return
    }

    if (!name.trim()) {
      setError('Название сервиса не может быть пустым')
      return
    }

    try {
      setSaving(true)
      setError(null)
      setSuccess(false)

      console.log('🔵 ЛОГ [ФРОНТЕНД] Обновление сервиса:', { id, name })

      const result = await servicesApi.update(Number(id), { name: name.trim() })

      console.log('🟢 ЛОГ [ФРОНТЕНД] Сервис обновлен:', result)

      setSuccess(true)
      setTimeout(() => {
        navigate('/service')
      }, 1000)
    } catch (err: any) {
      console.error('🔴 ЛОГ [ФРОНТЕНД] Ошибка обновления сервиса:', err)
      const apiError = err as ApiError
      let errorMessage = apiError.message || 'Не удалось обновить сервис'
      if (apiError.errors) {
        errorMessage += ': ' + Object.values(apiError.errors).flat().join(', ')
      }
      setError(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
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
            Сервис успешно обновлен! Перенаправление...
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
            disabled={saving}
            required
          />
        </div>
        <div className="form-actions">
          <button 
            type="submit" 
            className="form-button" 
            disabled={saving || !name.trim()}
          >
            {saving ? 'Сохранение...' : 'Сохранить'}
          </button>
          <button 
            type="button" 
            className="form-button" 
            onClick={() => navigate('/service')}
            disabled={saving}
            style={{ marginLeft: '10px', backgroundColor: '#6c757d' }}
          >
            Отмена
          </button>
        </div>
      </form>
    </div>
  )
}

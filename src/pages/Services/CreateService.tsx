import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { servicesApi } from '../../api'
import '../../components/Form/Form.css'
import './CreateService.css'

export default function CreateService() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
  })

  const [loading, setLoading] = useState(isEditMode)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Загружаем данные для редактирования
  useEffect(() => {
    if (isEditMode && id) {
      const loadData = async () => {
        try {
          setLoading(true)
          setError(null)
          console.log('Загрузка услуги с ID:', id)
          const response = await servicesApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const service = response.data
            console.log('Данные услуги:', service)
            setFormData({
              name: service.name || '',
            })
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные услуги не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки услуги:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные услуги'
          setError(errorMessage)
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id])

  const handleSave = async () => {
    if (!formData.name.trim()) {
      alert('Введите название услуги')
      return
    }

    try {
      setSaving(true)
      setError(null)

      const data = {
        name: formData.name,
      }

      if (isEditMode && id) {
        await servicesApi.update(Number(id), data)
        alert('Услуга успешно обновлена')
        navigate('/services')
      } else {
        await servicesApi.create(data)
        alert('Услуга успешно создана')
        navigate('/services')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения услуги:', err)
      const errorMessage = err.message || 'Не удалось сохранить услугу'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-service-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-service-page">
      <h1 className="create-service-title">
        {isEditMode ? 'Редактировать услугу' : 'Добавить услугу'}
      </h1>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#f8d7da', color: '#721c24', borderRadius: '4px' }}>
          {error}
          <button 
            onClick={() => window.location.reload()} 
            style={{ marginLeft: '10px', padding: '4px 8px', cursor: 'pointer' }}
          >
            Обновить страницу
          </button>
        </div>
      )}
      <div className="create-form-wrapper">
        <div className="form">
          <div className="form-group">
            <label className="form-label">Название услуги</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите название"
              value={formData.name}
              onChange={(e) => setFormData({ ...formData, name: e.target.value })}
            />
          </div>
          <button
            className="form-button"
            onClick={handleSave}
            disabled={saving}
          >
            {saving ? 'Сохранение...' : 'Сохранить'}
          </button>
        </div>
      </div>
    </div>
  )
}


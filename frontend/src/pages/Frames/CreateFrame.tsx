import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { framesApi } from '../../api'
import '../../components/Form/Form.css'
import './CreateFrame.css'

export default function CreateFrame() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    thickness: 0,
    weight: 0,
    sieve: 0,
    theokol: 0,
    butyl: 0,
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
          console.log('Загрузка рамки с ID:', id)
          const response = await framesApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const frame = response.data
            console.log('Данные рамки:', frame)
            setFormData({
              name: frame.name || '',
              thickness: frame.thickness ?? 0,
              weight: frame.weight ?? 0,
              sieve: frame.sieve ?? 0,
              theokol: frame.theokol ?? 0,
              butyl: frame.butyl ?? 0,
            })
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные рамки не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки рамки:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные рамки'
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
      alert('Введите наименование рамки')
      return
    }

    try {
      setSaving(true)
      setError(null)

      const data = {
        name: formData.name,
        thickness: formData.thickness || undefined,
        weight: formData.weight || undefined,
        sieve: formData.sieve || undefined,
        theokol: formData.theokol || undefined,
        butyl: formData.butyl || undefined,
      }

      if (isEditMode && id) {
        await framesApi.update(Number(id), data)
        alert('Рамка успешно обновлена')
        navigate('/frames')
      } else {
        await framesApi.create(data)
        alert('Рамка успешно создана')
        navigate('/frames')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения рамки:', err)
      const errorMessage = err.message || 'Не удалось сохранить рамку'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-frame-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-frame-page">
      <h1 className="create-frame-title">
        {isEditMode ? 'Редактировать рамку' : 'Добавить рамку'}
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
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Наименование</label>
              <input
                type="text"
                className="form-input"
                placeholder="Введите наименование"
                value={formData.name}
                onChange={(e) => setFormData({ ...formData, name: e.target.value })}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Сито</label>
              <input
                type="number"
                className="form-input"
                value={formData.sieve || ''}
                onChange={(e) => setFormData({ ...formData, sieve: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Толщина</label>
              <input
                type="number"
                className="form-input"
                value={formData.thickness || ''}
                onChange={(e) => setFormData({ ...formData, thickness: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
            <div className="form-group">
              <label className="form-label">Теокол</label>
              <input
                type="number"
                className="form-input"
                value={formData.theokol || ''}
                onChange={(e) => setFormData({ ...formData, theokol: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Вес</label>
              <input
                type="number"
                className="form-input"
                value={formData.weight || ''}
                onChange={(e) => setFormData({ ...formData, weight: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
            <div className="form-group">
              <label className="form-label">Бутил</label>
              <input
                type="number"
                className="form-input"
                value={formData.butyl || ''}
                onChange={(e) => setFormData({ ...formData, butyl: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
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


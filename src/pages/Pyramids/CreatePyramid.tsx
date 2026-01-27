import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { pyramidsApi } from '../../api'
import '../../components/Form/Form.css'
import './CreatePyramid.css'

export default function CreatePyramid() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    symbol_code: '',
    length: 0,
    width: 0,
    count: 0,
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
          console.log('Загрузка пирамиды с ID:', id)
          const response = await pyramidsApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const pyramid = response.data
            console.log('Данные пирамиды:', pyramid)
            setFormData({
              name: pyramid.name || '',
              symbol_code: pyramid.symbol_code || '',
              length: pyramid.length ?? 0,
              width: pyramid.width ?? 0,
              count: pyramid.count ?? 0,
            })
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные пирамиды не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки пирамиды:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные пирамиды'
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
      alert('Введите наименование пирамиды')
      return
    }

    if (!formData.symbol_code.trim()) {
      alert('Введите символьный код пирамиды')
      return
    }

    try {
      setSaving(true)
      setError(null)

      const data = {
        name: formData.name,
        symbol_code: formData.symbol_code,
        length: formData.length || undefined,
        width: formData.width || undefined,
        count: formData.count || undefined,
      }

      if (isEditMode && id) {
        await pyramidsApi.update(Number(id), data)
        alert('Пирамида успешно обновлена')
        navigate('/pyramids')
      } else {
        await pyramidsApi.create(data)
        alert('Пирамида успешно создана')
        navigate('/pyramids')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения пирамиды:', err)
      const errorMessage = err.message || 'Не удалось сохранить пирамиду'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-pyramid-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-pyramid-page">
      <h1 className="create-pyramid-title">
        {isEditMode ? 'Редактировать пирамиду' : 'Добавить пирамиду'}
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
            <label className="form-label">Символьный код</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите код"
              value={formData.symbol_code}
              onChange={(e) => setFormData({ ...formData, symbol_code: e.target.value })}
            />
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Длина</label>
              <input
                type="number"
                className="form-input"
                placeholder="Введите длину"
                value={formData.length || ''}
                onChange={(e) => setFormData({ ...formData, length: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
            <div className="form-group">
              <label className="form-label">Ширина</label>
              <input
                type="number"
                className="form-input"
                placeholder="Введите ширину"
                value={formData.width || ''}
                onChange={(e) => setFormData({ ...formData, width: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
          </div>
          <div className="form-group">
            <label className="form-label">Количество</label>
            <input
              type="number"
              className="form-input"
              placeholder="Введите количество"
              value={formData.count || ''}
              onChange={(e) => setFormData({ ...formData, count: parseInt(e.target.value) || 0 })}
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


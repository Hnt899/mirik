import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { otherMaterialsApi, framesApi, glassApi } from '../../api'
import '../../components/Form/Form.css'
import './CreateMaterial.css'

export default function CreateMaterial() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    title: '',
    frame_id: 0,
    glass_id: 0,
    corners: 0,
    butyl: 0,
    stoppers: 0,
    percentage_waste: 0,
  })

  const [frames, setFrames] = useState<Array<{ id: number; name: string }>>([])
  const [glasses, setGlasses] = useState<Array<{ id: number; name: string }>>([])

  const [loading, setLoading] = useState(isEditMode)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Загружаем списки рамок и стекол
  useEffect(() => {
    const loadOptions = async () => {
      try {
        const [framesResponse, glassesResponse] = await Promise.all([
          framesApi.getList(1, 1000),
          glassApi.getList(1, 1000),
        ])
        setFrames(framesResponse.data.map(f => ({ id: f.id, name: f.name })))
        setGlasses(glassesResponse.data.map(g => ({ id: g.id, name: g.name })))
      } catch (err) {
        console.error('Ошибка загрузки опций:', err)
      }
    }
    loadOptions()
  }, [])

  // Загружаем данные для редактирования
  useEffect(() => {
    if (isEditMode && id) {
      const loadData = async () => {
        try {
          setLoading(true)
          setError(null)
          const response = await otherMaterialsApi.get(Number(id))
          
          if (response && response.success && response.data) {
            const material = response.data
            setFormData({
              title: material.title || '',
              frame_id: material.frame_id || 0,
              glass_id: material.glass_id || 0,
              corners: material.corners || 0,
              butyl: material.butyl || 0,
              stoppers: material.stoppers || 0,
              percentage_waste: material.percentage_waste || 0,
            })
          } else {
            setError('Данные прочего материала не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки прочего материала:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные прочего материала'
          setError(errorMessage)
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id])

  const handleSave = async () => {
    try {
      setSaving(true)
      setError(null)

      const data = {
        title: formData.title || undefined,
        frame_id: formData.frame_id || undefined,
        glass_id: formData.glass_id || undefined,
        corners: formData.corners,
        butyl: formData.butyl,
        stoppers: formData.stoppers,
        percentage_waste: formData.percentage_waste,
      }

      if (isEditMode && id) {
        await otherMaterialsApi.update(Number(id), data)
        alert('Прочий материал успешно обновлен')
        navigate('/materials')
      } else {
        await otherMaterialsApi.create(data)
        alert('Прочий материал успешно создан')
        navigate('/materials')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения прочего материала:', err)
      const errorMessage = err.message || 'Не удалось сохранить прочий материал'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-material-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-material-page">
      <h1 className="create-material-title">
        {isEditMode ? 'Редактировать прочий материал' : 'Добавить прочий материал'}
      </h1>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#f8d7da', color: '#721c24', borderRadius: '4px' }}>
          {error}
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
                value={formData.title}
                onChange={(e) => setFormData({ ...formData, title: e.target.value })}
              />
            </div>
            <div className="form-group">
              <label className="form-label">% отхода на 1 п.м рамки</label>
              <input
                type="number"
                className="form-input"
                value={formData.percentage_waste}
                onChange={(e) => setFormData({ ...formData, percentage_waste: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Рамка</label>
              <select
                className="form-input"
                value={formData.frame_id || ''}
                onChange={(e) => setFormData({ ...formData, frame_id: parseInt(e.target.value) || 0 })}
              >
                <option value="">Выбор рамки</option>
                {frames.map((frame) => (
                  <option key={frame.id} value={frame.id}>
                    {frame.name}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Уголки</label>
              <input
                type="number"
                className="form-input"
                value={formData.corners}
                onChange={(e) => setFormData({ ...formData, corners: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Стекло</label>
              <select
                className="form-input"
                value={formData.glass_id || ''}
                onChange={(e) => setFormData({ ...formData, glass_id: parseInt(e.target.value) || 0 })}
              >
                <option value="">Выбор стекла</option>
                {glasses.map((glass) => (
                  <option key={glass.id} value={glass.id}>
                    {glass.name}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">Пробки</label>
              <input
                type="number"
                className="form-input"
                value={formData.stoppers}
                onChange={(e) => setFormData({ ...formData, stoppers: parseFloat(e.target.value) || 0 })}
                step="0.01"
              />
            </div>
          </div>
          <div className="form-group">
            <label className="form-label">Бутил</label>
            <input
              type="number"
              className="form-input"
              value={formData.butyl}
              onChange={(e) => setFormData({ ...formData, butyl: parseFloat(e.target.value) || 0 })}
              step="0.01"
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


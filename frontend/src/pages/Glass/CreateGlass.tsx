import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { glassApi } from '../../api'
import '../../components/Form/Form.css'
import './CreateGlass.css'

export default function CreateGlass() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    thickness: 0,
    weight: 0,
    waste_ratio: 1,
    li_opt_name: '',
    triplex: 0,
    in_report: 0,
  })

  const [loading, setLoading] = useState(isEditMode) // Начинаем с loading=true если режим редактирования
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Загружаем данные для редактирования
  useEffect(() => {
    if (isEditMode && id) {
      const loadData = async () => {
        try {
          setLoading(true)
          setError(null)
          console.log('Загрузка стекла с ID:', id)
          const response = await glassApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const glass = response.data
            console.log('Данные стекла:', glass)
            setFormData({
              name: glass.name || '',
              thickness: glass.thickness ?? 0,
              weight: glass.weight ?? 0,
              waste_ratio: glass.waste_ratio ?? 1,
              li_opt_name: glass.li_opt_name || '',
              triplex: glass.triplex || 0,
              in_report: glass.in_report || 0,
            })
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные стекла не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки стекла:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные стекла'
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
      alert('Введите наименование стекла')
      return
    }

    try {
      setSaving(true)
      setError(null)

      const data = {
        name: formData.name,
        thickness: formData.thickness || undefined,
        weight: formData.weight || undefined,
        waste_ratio: formData.waste_ratio || undefined,
        li_opt_name: formData.li_opt_name || undefined,
        triplex: formData.triplex,
        in_report: formData.in_report,
      }

      if (isEditMode && id) {
        await glassApi.update(Number(id), data)
        alert('Стекло успешно обновлено')
        navigate('/glass')
      } else {
        await glassApi.create(data)
        alert('Стекло успешно создано')
        navigate('/glass')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения стекла:', err)
      const errorMessage = err.message || 'Не удалось сохранить стекло'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-glass-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-glass-page">
      <h1 className="create-glass-title">
        {isEditMode ? 'Редактировать стекло' : 'Добавить стекло'}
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
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Толщина</label>
              <input
                type="number"
                className="form-input"
                value={formData.thickness || ''}
                onChange={(e) => setFormData({ ...formData, thickness: parseFloat(e.target.value) || 0 })}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Вес</label>
              <input
                type="number"
                className="form-input"
                value={formData.weight || ''}
                onChange={(e) => setFormData({ ...formData, weight: parseFloat(e.target.value) || 0 })}
              />
            </div>
          </div>
          <div className="form-group">
            <label className="form-label">Li-Opt Наименование</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите Li-Opt наименование"
              value={formData.li_opt_name}
              onChange={(e) => setFormData({ ...formData, li_opt_name: e.target.value })}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Ко-эф отхода</label>
            <input
              type="number"
              className="form-input"
              value={formData.waste_ratio || ''}
              onChange={(e) => setFormData({ ...formData, waste_ratio: parseFloat(e.target.value) || 1 })}
              step="0.01"
            />
          </div>
          <div className="form-checkbox-group">
            <input
              type="checkbox"
              className="form-checkbox"
              id="triplex"
              checked={formData.triplex === 1}
              onChange={(e) => setFormData({ ...formData, triplex: e.target.checked ? 1 : 0 })}
            />
            <label className="form-checkbox-label" htmlFor="triplex">
              Триплекс
            </label>
          </div>
          <div className="form-checkbox-group">
            <input
              type="checkbox"
              className="form-checkbox"
              id="output-report"
              checked={formData.in_report === 1}
              onChange={(e) => setFormData({ ...formData, in_report: e.target.checked ? 1 : 0 })}
            />
            <label className="form-checkbox-label" htmlFor="output-report">
              Вывод в отчет
            </label>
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


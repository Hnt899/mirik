import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { apportionApi, ApportionDetail } from '../../api'
import '../../components/Form/Form.css'
import './CreateLayout.css'

interface DetailRow {
  tempId: number
  detail_name: string
  measure_unit: number
  price: number
}

export default function CreateLayout() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    unit: 'шт',
    cost: 0,
  })

  const [details, setDetails] = useState<DetailRow[]>([
    { tempId: Date.now(), detail_name: '', measure_unit: 1, price: 0 },
  ])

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
          console.log('Загрузка расклада с ID:', id)
          const response = await apportionApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const apportion = response.data
            console.log('Данные расклада:', apportion)
            setFormData({
              name: apportion.name || '',
              unit: apportion.unit || 'шт',
              cost: apportion.cost || 0,
            })
            
            // Загружаем детали
            if (apportion.details && apportion.details.length > 0) {
              setDetails(apportion.details.map((detail, index) => ({
                tempId: Date.now() + index,
                detail_name: detail.detail_name || '',
                measure_unit: detail.measure_unit || 1,
                price: detail.price || 0,
              })))
            } else {
              setDetails([{ tempId: Date.now(), detail_name: '', measure_unit: 1, price: 0 }])
            }
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные расклада не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки расклада:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные расклада'
          setError(errorMessage)
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id])

  const addDetail = () => {
    setDetails([...details, { tempId: Date.now(), detail_name: '', measure_unit: 1, price: 0 }])
  }

  const removeDetail = (tempId: number) => {
    if (details.length > 1) {
      setDetails(details.filter((d) => d.tempId !== tempId))
    }
  }

  const updateDetail = (tempId: number, field: keyof DetailRow, value: string | number) => {
    setDetails(details.map(d => 
      d.tempId === tempId ? { ...d, [field]: value } : d
    ))
  }

  const handleSave = async () => {
    if (!formData.name.trim()) {
      alert('Введите наименование расклада')
      return
    }

    try {
      setSaving(true)
      setError(null)

      // Фильтруем пустые детали
      const validDetails = details
        .filter(d => d.detail_name.trim() !== '')
        .map(d => ({
          detail_name: d.detail_name,
          measure_unit: d.measure_unit,
          price: d.price,
        }))

      const data = {
        name: formData.name,
        unit: formData.unit || 'шт',
        cost: formData.cost || 0,
        details: validDetails,
      }

      if (isEditMode && id) {
        await apportionApi.update(Number(id), data)
        alert('Расклад успешно обновлен')
        navigate('/layout')
      } else {
        await apportionApi.create(data)
        alert('Расклад успешно создан')
        navigate('/layout')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения расклада:', err)
      const errorMessage = err.message || 'Не удалось сохранить расклад'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-layout-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-layout-page">
      <h1 className="create-layout-title">
        {isEditMode ? 'Редактировать расклад' : 'Добавить запись'}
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
          <div className="details-section">
            <label className="form-label">Детали</label>
            {details.map((detail) => (
              <div key={detail.tempId} className="detail-row">
                <input
                  type="text"
                  className="form-input detail-input"
                  placeholder="Деталь"
                  value={detail.detail_name}
                  onChange={(e) => updateDetail(detail.tempId, 'detail_name', e.target.value)}
                />
                <select
                  className="form-input detail-select"
                  value={detail.measure_unit}
                  onChange={(e) => updateDetail(detail.tempId, 'measure_unit', parseInt(e.target.value))}
                >
                  <option value="1">шт</option>
                  <option value="2">пара</option>
                  <option value="3">погонный метр</option>
                </select>
                <input
                  type="number"
                  className="form-input detail-input"
                  placeholder="Цена"
                  value={detail.price || ''}
                  onChange={(e) => updateDetail(detail.tempId, 'price', parseFloat(e.target.value) || 0)}
                  step="0.01"
                />
                {details.length > 1 && (
                  <button
                    className="detail-remove-button"
                    onClick={() => removeDetail(detail.tempId)}
                    type="button"
                    title="Удалить деталь"
                  >
                    ✕
                  </button>
                )}
              </div>
            ))}
            <button
              type="button"
              className="add-detail-link"
              onClick={addDetail}
            >
              Добавить ещё детали
            </button>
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


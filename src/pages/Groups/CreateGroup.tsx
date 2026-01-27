import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { groupsApi, pyramidsApi, Pyramid } from '../../api'
import '../../components/Form/Form.css'
import './CreateGroup.css'

export default function CreateGroup() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    symbol_code: '',
    location: '',
    all_piramids: 0,
  })

  const [selectedPyramids, setSelectedPyramids] = useState<number[]>([])
  const [availablePyramids, setAvailablePyramids] = useState<Pyramid[]>([])

  const [loading, setLoading] = useState(isEditMode)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Загружаем список пирамид
  useEffect(() => {
    const loadPyramids = async () => {
      try {
        const response = await pyramidsApi.getList(1, 1000) // Загружаем все пирамиды
        setAvailablePyramids(response.data)
      } catch (err) {
        console.error('Ошибка загрузки пирамид:', err)
      }
    }
    loadPyramids()
  }, [])

  // Загружаем данные для редактирования
  useEffect(() => {
    if (isEditMode && id) {
      const loadData = async () => {
        try {
          setLoading(true)
          setError(null)
          console.log('Загрузка территориальной группы с ID:', id)
          const response = await groupsApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const group = response.data
            console.log('Данные группы:', group)
            setFormData({
              name: group.name || '',
              symbol_code: group.symbol_code || '',
              location: group.location || '',
              all_piramids: group.all_piramids || 0,
            })
            setSelectedPyramids(group.pyramids || [])
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные территориальной группы не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки территориальной группы:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные территориальной группы'
          setError(errorMessage)
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id])

  const handlePyramidToggle = (pyramidId: number) => {
    if (selectedPyramids.includes(pyramidId)) {
      setSelectedPyramids(selectedPyramids.filter(id => id !== pyramidId))
    } else {
      setSelectedPyramids([...selectedPyramids, pyramidId])
    }
  }

  const handleAllPyramidsChange = (checked: boolean) => {
    setFormData({ ...formData, all_piramids: checked ? 1 : 0 })
    if (checked) {
      setSelectedPyramids([])
    }
  }

  const handleSave = async () => {
    if (!formData.name.trim()) {
      alert('Введите наименование территориальной группы')
      return
    }

    if (!formData.symbol_code.trim()) {
      alert('Введите символьный код территориальной группы')
      return
    }

    if (formData.all_piramids === 0 && selectedPyramids.length === 0) {
      alert('Выберите пирамиды или отметьте "Все пирамиды"')
      return
    }

    try {
      setSaving(true)
      setError(null)

      const data = {
        name: formData.name,
        symbol_code: formData.symbol_code,
        location: formData.location || undefined,
        all_piramids: formData.all_piramids,
        pyramids: formData.all_piramids === 1 ? [] : selectedPyramids,
      }

      if (isEditMode && id) {
        await groupsApi.update(Number(id), data)
        alert('Территориальная группа успешно обновлена')
        navigate('/groups')
      } else {
        await groupsApi.create(data)
        alert('Территориальная группа успешно создана')
        navigate('/groups')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения территориальной группы:', err)
      const errorMessage = err.message || 'Не удалось сохранить территориальную группу'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-group-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-group-page">
      <h1 className="create-group-title">
        {isEditMode ? 'Редактировать территориальную группу' : 'Добавить территориальную группу'}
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
          <div className="form-group">
            <label className="form-label">Локация</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите локацию"
              value={formData.location}
              onChange={(e) => setFormData({ ...formData, location: e.target.value })}
            />
          </div>
          <div className="form-checkbox-group">
            <input
              type="checkbox"
              className="form-checkbox"
              id="all-pyramids"
              checked={formData.all_piramids === 1}
              onChange={(e) => handleAllPyramidsChange(e.target.checked)}
            />
            <label className="form-checkbox-label" htmlFor="all-pyramids">
              Все пирамиды
            </label>
          </div>
          {formData.all_piramids === 0 && (
            <div className="form-group">
              <label className="form-label">Пирамиды</label>
              <div style={{ maxHeight: '200px', overflowY: 'auto', border: '1px solid #ddd', borderRadius: '4px', padding: '8px' }}>
                {availablePyramids.map((pyramid) => (
                  <div key={pyramid.id} style={{ marginBottom: '8px' }}>
                    <label style={{ display: 'flex', alignItems: 'center', cursor: 'pointer' }}>
                      <input
                        type="checkbox"
                        checked={selectedPyramids.includes(pyramid.id)}
                        onChange={() => handlePyramidToggle(pyramid.id)}
                        style={{ marginRight: '8px' }}
                      />
                      <span>{pyramid.name} ({pyramid.symbol_code})</span>
                    </label>
                  </div>
                ))}
              </div>
            </div>
          )}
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


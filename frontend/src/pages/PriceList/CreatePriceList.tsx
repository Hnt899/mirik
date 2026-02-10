import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Card from '../../components/Card/Card'
import { priceListApi, type Glass, type Frame } from '../../api/priceList'
import '../../components/Form/Form.css'
import './CreatePriceList.css'

export default function CreatePriceList() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    pricePerMetr: 0,
    pricePerPiece: 0,
    isBilocular: 0,
  })

  const [glassList, setGlassList] = useState<Glass[]>([])
  const [frameList, setFrameList] = useState<Frame[]>([])
  const [selectedGlasses, setSelectedGlasses] = useState<{ tempId: number; glassId: number | '' }[]>([{ tempId: Date.now(), glassId: '' }])
  const [selectedFrames, setSelectedFrames] = useState<{ tempId: number; frameId: number | '' }[]>([{ tempId: Date.now(), frameId: '' }])
  
  const [loading, setLoading] = useState(false)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Загружаем списки Glass и Frame
  useEffect(() => {
    const loadOptions = async () => {
      try {
        const [glasses, frames] = await Promise.all([
          priceListApi.getGlass(),
          priceListApi.getFrames(),
        ])
        setGlassList(glasses)
        setFrameList(frames)
      } catch (err) {
        console.error('Ошибка загрузки списков:', err)
        setError('Не удалось загрузить списки стекол и рам')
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
          const data = await priceListApi.getById(Number(id))
          setFormData({
            name: data.Name || '',
            pricePerMetr: data.PricePerMetr || 0,
            pricePerPiece: data.PricePerPiece || 0,
            isBilocular: data.IsBilocular ?? 0,
          })
          
          // Загружаем выбранные стекла и рамы
          if (data.GlassIds && data.GlassIds.length > 0) {
            setSelectedGlasses(data.GlassIds.map((glassId, index) => ({
              tempId: Date.now() + index,
              glassId: glassId,
            })))
          }
          
          if (data.FrameIds && data.FrameIds.length > 0) {
            setSelectedFrames(data.FrameIds.map((frameId, index) => ({
              tempId: Date.now() + index + 1000,
              frameId: frameId,
            })))
          }
        } catch (err) {
          console.error('Ошибка загрузки прайс-листа:', err)
          setError('Не удалось загрузить данные прайс-листа')
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id])

  const addGlass = () => {
    setSelectedGlasses([...selectedGlasses, { tempId: Date.now(), glassId: '' }])
  }

  const removeGlass = (tempId: number) => {
    if (selectedGlasses.length > 1) {
      setSelectedGlasses(selectedGlasses.filter((g) => g.tempId !== tempId))
    }
  }

  const updateGlass = (tempId: number, glassId: number | '') => {
    setSelectedGlasses(selectedGlasses.map(g => 
      g.tempId === tempId ? { ...g, glassId } : g
    ))
  }

  const addFrame = () => {
    setSelectedFrames([...selectedFrames, { tempId: Date.now(), frameId: '' }])
  }

  const removeFrame = (tempId: number) => {
    if (selectedFrames.length > 1) {
      setSelectedFrames(selectedFrames.filter((f) => f.tempId !== tempId))
    }
  }

  const updateFrame = (tempId: number, frameId: number | '') => {
    setSelectedFrames(selectedFrames.map(f => 
      f.tempId === tempId ? { ...f, frameId } : f
    ))
  }

  const handleSave = async () => {
    if (!formData.name.trim()) {
      alert('Введите название формулы стеклопакета')
      return
    }

    try {
      setSaving(true)
      setError(null)

      const glassIds = selectedGlasses
        .map(g => g.glassId)
        .filter(id => id !== '') as number[]
      
      const frameIds = selectedFrames
        .map(f => f.frameId)
        .filter(id => id !== '') as number[]

      const data = {
        Name: formData.name,
        PricePerMetr: formData.pricePerMetr,
        PricePerPiece: formData.pricePerPiece,
        IsBilocular: formData.isBilocular,
        GlassIds: glassIds,
        FrameIds: frameIds,
      }

      if (isEditMode && id) {
        const result = await priceListApi.update(Number(id), data)
        // Перезагружаем данные после обновления
        const updatedData = await priceListApi.getById(Number(id))
        setFormData({
          name: updatedData.Name || '',
          pricePerMetr: updatedData.PricePerMetr || 0,
          pricePerPiece: updatedData.PricePerPiece || 0,
          isBilocular: updatedData.IsBilocular ?? 0,
        })
        
        if (updatedData.GlassIds && updatedData.GlassIds.length > 0) {
          setSelectedGlasses(updatedData.GlassIds.map((glassId, index) => ({
            tempId: Date.now() + index,
            glassId: glassId,
          })))
        }
        
        if (updatedData.FrameIds && updatedData.FrameIds.length > 0) {
          setSelectedFrames(updatedData.FrameIds.map((frameId, index) => ({
            tempId: Date.now() + index + 1000,
            frameId: frameId,
          })))
        }
        
        alert('Прайс-лист успешно обновлен')
      } else {
        await priceListApi.create(data)
        alert('Прайс-лист успешно создан')
        navigate('/price')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения прайс-листа:', err)
      const errorMessage = err.message || 'Не удалось сохранить прайс-лист'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-price-list-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="create-price-list-page">
      <h1 className="create-price-list-title">
        {isEditMode ? 'Редактирование прайс-листа' : 'Создание прайс-листа'}
      </h1>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#f8d7da', color: '#721c24', borderRadius: '4px' }}>
          {error}
        </div>
      )}
      <Card title="">
        <div className="price-list-form">
          <div className="form-group">
            <label className="form-label">Формула стеклопакета</label>
            <input 
              type="text" 
              className="form-input" 
              placeholder="Введите формулу"
              value={formData.name}
              onChange={(e) => setFormData({ ...formData, name: e.target.value })}
            />
          </div>
          <div className="form-row-3">
            <div className="form-group">
              <label className="form-label">Цена за м2</label>
              <input 
                type="number" 
                className="form-input" 
                value={formData.pricePerMetr}
                onChange={(e) => setFormData({ ...formData, pricePerMetr: parseFloat(e.target.value) || 0 })}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Цена за штуку</label>
              <input 
                type="number" 
                className="form-input" 
                value={formData.pricePerPiece}
                onChange={(e) => setFormData({ ...formData, pricePerPiece: parseFloat(e.target.value) || 0 })}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Однокамерный / Двухкамерный</label>
              <select 
                className="form-input"
                value={formData.isBilocular}
                onChange={(e) => setFormData({ ...formData, isBilocular: Number(e.target.value) })}
              >
                <option value="0">Однокамерный</option>
                <option value="1">Двухкамерный</option>
              </select>
            </div>
          </div>

          <div className="form-section">
            <div className="section-header">
              <h3 className="section-title">Стекла</h3>
            </div>
            {selectedGlasses.map((glass) => (
              <div key={glass.tempId} className="repeatable-row">
                <select 
                  className="form-input"
                  value={glass.glassId}
                  onChange={(e) => updateGlass(glass.tempId, e.target.value ? Number(e.target.value) : '')}
                >
                  <option value="">Выбрать</option>
                  {glassList.map((g) => (
                    <option key={g.id} value={g.id}>{g.name}</option>
                  ))}
                </select>
                {selectedGlasses.length > 1 && (
                  <button
                    className="remove-button"
                    onClick={() => removeGlass(glass.tempId)}
                    title="Удалить"
                  >
                    ✕
                  </button>
                )}
              </div>
            ))}
            <button className="add-link" onClick={addGlass}>
              Добавить стекла +
            </button>
          </div>

          <div className="form-section">
            <div className="section-header">
              <h3 className="section-title">Рамка</h3>
            </div>
            {selectedFrames.map((frame) => (
              <div key={frame.tempId} className="repeatable-row">
                <select 
                  className="form-input"
                  value={frame.frameId}
                  onChange={(e) => updateFrame(frame.tempId, e.target.value ? Number(e.target.value) : '')}
                >
                  <option value="">Выбрать</option>
                  {frameList.map((f) => (
                    <option key={f.id} value={f.id}>{f.name}</option>
                  ))}
                </select>
                {selectedFrames.length > 1 && (
                  <button
                    className="remove-button"
                    onClick={() => removeFrame(frame.tempId)}
                    title="Удалить"
                  >
                    ✕
                  </button>
                )}
              </div>
            ))}
            <button className="add-link" onClick={addFrame}>
              Добавить рамку +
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
      </Card>
    </div>
  )
}


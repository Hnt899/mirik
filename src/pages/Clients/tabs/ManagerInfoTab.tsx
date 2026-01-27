import { useState, useEffect } from 'react'
import { Client } from '../../../api'
import '../../../components/Form/Form.css'
import './ManagerInfoTab.css'

interface ManagerInfoTabProps {
  clientData: Client | null
  isEditMode: boolean
  onSave: (data: any) => Promise<void>
}

export default function ManagerInfoTab({ clientData, isEditMode, onSave }: ManagerInfoTabProps) {
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState({
    ManagerPositionIm: '',
    ManagerFioIm: '',
    ManagerPositionRo: '',
    ManagerFioRo: '',
    ManagerDocument: '',
  })

  useEffect(() => {
    if (clientData) {
      setFormData({
        ManagerPositionIm: clientData.ManagerPositionIm || '',
        ManagerFioIm: clientData.ManagerFioIm || '',
        ManagerPositionRo: clientData.ManagerPositionRo || '',
        ManagerFioRo: clientData.ManagerFioRo || '',
        ManagerDocument: clientData.ManagerDocument || '',
      })
    }
  }, [clientData])

  const handleSave = async () => {
    try {
      setSaving(true)
      await onSave(formData)
    } catch (err) {
      console.error('Ошибка сохранения:', err)
      alert('Не удалось сохранить данные')
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="manager-info-tab">
      <div className="form-grid-2">
        <div className="form-group">
          <label className="form-label">Должность в им. падеже</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите должность"
            value={formData.ManagerPositionIm}
            onChange={(e) => setFormData({ ...formData, ManagerPositionIm: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">ФИО руководителя в им. падеже</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите ФИО руководителя"
            value={formData.ManagerFioIm}
            onChange={(e) => setFormData({ ...formData, ManagerFioIm: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Должность в род. падеже</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите должность"
            value={formData.ManagerPositionRo}
            onChange={(e) => setFormData({ ...formData, ManagerPositionRo: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">ФИО руководителя в род. падеже</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите ФИО руководителя"
            value={formData.ManagerFioRo}
            onChange={(e) => setFormData({ ...formData, ManagerFioRo: e.target.value })}
          />
        </div>
      </div>
      <div className="form-group full-width">
        <label className="form-label">Руководитель действует на основании</label>
        <input 
          type="text" 
          className="form-input" 
          placeholder="Введите основание"
          value={formData.ManagerDocument}
          onChange={(e) => setFormData({ ...formData, ManagerDocument: e.target.value })}
        />
      </div>
      <button 
        className="form-button" 
        onClick={handleSave}
        disabled={saving || !isEditMode}
      >
        {saving ? 'Сохранение...' : 'Сохранить'}
      </button>
    </div>
  )
}


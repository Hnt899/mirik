import { useState, useEffect } from 'react'
import { Client } from '../../../api'
import '../../../components/Form/Form.css'
import './BalancesTab.css'

interface BalancesTabProps {
  clientData: Client | null
  isEditMode: boolean
  onSave: (data: any) => Promise<void>
}

export default function BalancesTab({ clientData, isEditMode, onSave }: BalancesTabProps) {
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState({
    RemainsTypeOne: '',
    RemainsTypeTwo: '',
  })

  useEffect(() => {
    if (clientData) {
      setFormData({
        RemainsTypeOne: clientData.RemainsTypeOne || '',
        RemainsTypeTwo: clientData.RemainsTypeTwo || '',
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
    <div className="balances-tab">
      <div className="form-grid-2">
        <div className="form-group">
          <label className="form-label">Типа 0</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите значение"
            value={formData.RemainsTypeOne}
            onChange={(e) => setFormData({ ...formData, RemainsTypeOne: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Типа 1</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите значение"
            value={formData.RemainsTypeTwo}
            onChange={(e) => setFormData({ ...formData, RemainsTypeTwo: e.target.value })}
          />
        </div>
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


import { useState, useEffect } from 'react'
import DateInput from '../../../components/DateInput/DateInput'
import { Client } from '../../../api'
import type { TerritorialGroup } from '../../../api/territorialGroups'
import '../../../components/Form/Form.css'
import './ClientInfoTab.css'

interface ClientInfoTabProps {
  clientData: Client | null
  territorialGroups: TerritorialGroup[]
  isEditMode: boolean
  onSave: (data: any) => Promise<void>
}

export default function ClientInfoTab({ clientData, territorialGroups, isEditMode, onSave }: ClientInfoTabProps) {
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState({
    ClientType: 0,
    Kpp: '',
    Birthday: '',
    Name: '',
    Inn: '',
    Email: '',
    Surname: '',
    DeliveryAddress: '',
    NameCutting: '',
    NameField: '',
    NameMark: '',
    Credit: 0,
    Lastname: '',
    AddressMark: '',
    Coefficient: 0,
    Okpo: '',
    TerritorialGroupId: undefined as number | undefined,
  })

  useEffect(() => {
    if (clientData) {
      setFormData({
        ClientType: clientData.ClientType ?? 0,
        Kpp: clientData.Kpp || '',
        Birthday: clientData.Birthday || '',
        Name: clientData.Name || '',
        Inn: clientData.Inn || '',
        Email: clientData.Email || '',
        Surname: clientData.Surname || '',
        DeliveryAddress: clientData.DeliveryAddress || '',
        NameCutting: clientData.NameCutting || '',
        NameField: clientData.NameField || '',
        NameMark: clientData.NameMark || '',
        Credit: clientData.Credit || 0,
        Lastname: clientData.Lastname || '',
        AddressMark: clientData.AddressMark || '',
        Coefficient: clientData.Coefficient || 0,
        Okpo: clientData.Okpo || '',
        TerritorialGroupId: clientData.TerritorialGroupId,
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
    <div className="client-info-tab">
      <div className="form-grid-3">
        <div className="form-group">
          <label className="form-label">Тип клиента</label>
          <select 
            className="form-input"
            value={formData.ClientType}
            onChange={(e) => setFormData({ ...formData, ClientType: Number(e.target.value) })}
          >
            <option value="0">ИП</option>
            <option value="1">ООО</option>
            <option value="2">Физ. лицо</option>
          </select>
        </div>
        <div className="form-group">
          <label className="form-label">КПП</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите КПП"
            value={formData.Kpp}
            onChange={(e) => setFormData({ ...formData, Kpp: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">День рождение</label>
          <DateInput
            value={formData.Birthday}
            onChange={(value) => setFormData({ ...formData, Birthday: value })}
            placeholder="Введите дату"
          />
        </div>
        <div className="form-group">
          <label className="form-label">Клиент</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите наименование организации"
            value={formData.Name}
            onChange={(e) => setFormData({ ...formData, Name: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">ИНН</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите ИНН"
            value={formData.Inn}
            onChange={(e) => setFormData({ ...formData, Inn: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">E-mail</label>
          <input 
            type="email" 
            className="form-input" 
            placeholder="Введите e-mail"
            value={formData.Email}
            onChange={(e) => setFormData({ ...formData, Email: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Фамилия</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите фамилию"
            value={formData.Surname}
            onChange={(e) => setFormData({ ...formData, Surname: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Адрес доставки</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите адрес доставки"
            value={formData.DeliveryAddress}
            onChange={(e) => setFormData({ ...formData, DeliveryAddress: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Имя для раскроев</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите имя"
            value={formData.NameCutting}
            onChange={(e) => setFormData({ ...formData, NameCutting: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Имя</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите имя"
            value={formData.NameField}
            onChange={(e) => setFormData({ ...formData, NameField: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Имя для этикеток</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите имя для этикеток"
            value={formData.NameMark}
            onChange={(e) => setFormData({ ...formData, NameMark: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Кредитная линия</label>
          <input 
            type="number" 
            className="form-input" 
            value={formData.Credit}
            onChange={(e) => setFormData({ ...formData, Credit: parseFloat(e.target.value) || 0 })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Отчество</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите отчество"
            value={formData.Lastname}
            onChange={(e) => setFormData({ ...formData, Lastname: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Адрес для этикеток</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите адрес для этикеток"
            value={formData.AddressMark}
            onChange={(e) => setFormData({ ...formData, AddressMark: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Коэффициент</label>
          <input 
            type="number" 
            className="form-input" 
            value={formData.Coefficient}
            onChange={(e) => setFormData({ ...formData, Coefficient: parseFloat(e.target.value) || 0 })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">ОКПО</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите ОКПО"
            value={formData.Okpo}
            onChange={(e) => setFormData({ ...formData, Okpo: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Территориальная группа</label>
          <select 
            className="form-input"
            value={formData.TerritorialGroupId || ''}
            onChange={(e) => setFormData({ ...formData, TerritorialGroupId: e.target.value ? Number(e.target.value) : undefined })}
          >
            <option value="">Выбрать</option>
            {Array.isArray(territorialGroups) && territorialGroups.map((group) => (
              <option key={group.ID} value={group.ID}>{group.Name}</option>
            ))}
          </select>
        </div>
      </div>
      <button 
        className="form-button" 
        onClick={handleSave}
        disabled={saving}
      >
        {saving ? 'Сохранение...' : (isEditMode ? 'Сохранить' : 'Создать')}
      </button>
    </div>
  )
}


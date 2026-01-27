import { useState, useEffect } from 'react'
import { AddressData } from '../../../api'
import '../../../components/Form/Form.css'
import './AddressTab.css'

interface ConsigneeAddressTabProps {
  addressData?: AddressData
  isEditMode: boolean
  onSave: (data: AddressData) => Promise<void>
}

export default function ConsigneeAddressTab({ addressData, isEditMode, onSave }: ConsigneeAddressTabProps) {
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState<AddressData>({
    Postcode: undefined,
    RegionCode: undefined,
    Region: '',
    City: '',
    Locality: '',
    District: '',
    Street: '',
    HousingNumber: undefined,
    ApartmentNumber: undefined,
    Building: '',
    Corpus: '',
  })

  useEffect(() => {
    if (addressData) {
      setFormData({
        Postcode: addressData.Postcode,
        RegionCode: addressData.RegionCode,
        Region: addressData.Region || '',
        City: addressData.City || '',
        Locality: addressData.Locality || '',
        District: addressData.District || '',
        Street: addressData.Street || '',
        HousingNumber: addressData.HousingNumber,
        ApartmentNumber: addressData.ApartmentNumber,
        Building: addressData.Building || '',
        Corpus: addressData.Corpus || '',
      })
    }
  }, [addressData])

  const handleSave = async () => {
    try {
      setSaving(true)
      await onSave(formData)
    } catch (err) {
      console.error('Ошибка сохранения:', err)
      alert('Не удалось сохранить адрес')
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="address-tab">
      <div className="form-grid-2">
        <div className="form-group">
          <label className="form-label">Индекс</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите индекс"
            value={formData.Postcode || ''}
            onChange={(e) => setFormData({ ...formData, Postcode: e.target.value ? Number(e.target.value) : undefined })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Район</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите район"
            value={formData.District || ''}
            onChange={(e) => setFormData({ ...formData, District: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Код региона</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите код региона"
            value={formData.RegionCode || ''}
            onChange={(e) => setFormData({ ...formData, RegionCode: e.target.value ? Number(e.target.value) : undefined })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Улица</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите улицу"
            value={formData.Street || ''}
            onChange={(e) => setFormData({ ...formData, Street: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Наименование региона</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите наименование региона"
            value={formData.Region || ''}
            onChange={(e) => setFormData({ ...formData, Region: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Дом</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите дом"
            value={formData.HousingNumber || ''}
            onChange={(e) => setFormData({ ...formData, HousingNumber: e.target.value ? Number(e.target.value) : undefined })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Город</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите город"
            value={formData.City || ''}
            onChange={(e) => setFormData({ ...formData, City: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Корпус</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите корпус"
            value={formData.Corpus || ''}
            onChange={(e) => setFormData({ ...formData, Corpus: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Населенный пункт</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите населенный пункт"
            value={formData.Locality || ''}
            onChange={(e) => setFormData({ ...formData, Locality: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Квартира</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите квартиру"
            value={formData.ApartmentNumber || ''}
            onChange={(e) => setFormData({ ...formData, ApartmentNumber: e.target.value ? Number(e.target.value) : undefined })}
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


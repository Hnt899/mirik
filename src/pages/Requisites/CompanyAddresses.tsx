import { useState, useEffect } from 'react'
import { requisitesApi, Requisites, AddressData } from '../../api/requisites'
import '../../components/Form/Form.css'

export default function CompanyAddresses() {
  const [formData, setFormData] = useState<Partial<Requisites>>({})
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [success, setSuccess] = useState(false)

  // Загружаем данные при монтировании
  useEffect(() => {
    loadRequisites()
  }, [])

  const loadRequisites = async () => {
    try {
      setLoading(true)
      setError(null)
      console.log('🔵 ЛОГ 1 [ФРОНТЕНД Addresses] Запрос на загрузку данных...')
      const data = await requisitesApi.get()
      console.log('🟢 ЛОГ 2 [ФРОНТЕНД Addresses] Данные получены:', data)
      setFormData(data)
    } catch (err) {
      console.error('🔴 ЛОГ [ФРОНТЕНД Addresses] Ошибка загрузки:', err)
      setError('Не удалось загрузить реквизиты')
    } finally {
      setLoading(false)
    }
  }

  const handleAddressChange = (
    addressType: 'LegalAddress' | 'FactAddress',
    field: keyof AddressData,
    value: string | number
  ) => {
    setFormData((prev) => {
      const address = prev[addressType] || {}
      return {
        ...prev,
        [addressType]: {
          ...address,
          [field]: value,
        },
      }
    })
    setSuccess(false)
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    try {
      setSaving(true)
      setError(null)
      setSuccess(false)
      
      const dataToSend = {
        LegalAddress: formData.LegalAddress,
        FactAddress: formData.FactAddress,
      }
      
      console.log('🔵 ЛОГ 1 [ФРОНТЕНД Addresses] Отправка данных:', dataToSend)
      const result = await requisitesApi.update(dataToSend)
      console.log('🟢 ЛОГ 2 [ФРОНТЕНД Addresses] Ответ от сервера:', result)
      
      if (result && result.data) {
        setFormData(result.data)
      } else {
        await loadRequisites()
      }
      
      setSuccess(true)
      setTimeout(() => setSuccess(false), 3000)
    } catch (err: any) {
      console.error('🔴 ЛОГ [ФРОНТЕНД Addresses] Ошибка сохранения:', err)
      setError(err.message || 'Не удалось сохранить реквизиты')
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  const factAddress = formData.FactAddress || {}
  const legalAddress = formData.LegalAddress || {}

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
          {error}
        </div>
      )}
      {success && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#efe', color: '#0a0', borderRadius: '4px' }}>
          Реквизиты успешно сохранены
        </div>
      )}

      <div className="form-two-column">
        <div className="form-section">
          <h3 className="form-section-title">Фактический адрес</h3>
          <div className="form-group">
            <label className="form-label">Индекс</label>
            <input
              type="text"
              className="form-input"
              value={factAddress.postcode || ''}
              onChange={(e) => handleAddressChange('FactAddress', 'postcode', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Код региона</label>
            <input
              type="text"
              className="form-input"
              value={factAddress.region_code || ''}
              onChange={(e) => handleAddressChange('FactAddress', 'region_code', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Наименование региона</label>
            <input
              type="text"
              className="form-input"
              value={factAddress.region || ''}
              onChange={(e) => handleAddressChange('FactAddress', 'region', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Город</label>
            <input
              type="text"
              className="form-input"
              value={factAddress.city || ''}
              onChange={(e) => handleAddressChange('FactAddress', 'city', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Улица</label>
            <input
              type="text"
              className="form-input"
              value={factAddress.street || ''}
              onChange={(e) => handleAddressChange('FactAddress', 'street', e.target.value)}
            />
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Дом</label>
              <input
                type="text"
                className="form-input"
                value={factAddress.housing_number || ''}
                onChange={(e) => handleAddressChange('FactAddress', 'housing_number', e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Строение</label>
              <input
                type="text"
                className="form-input"
                value={factAddress.building || ''}
                onChange={(e) => handleAddressChange('FactAddress', 'building', e.target.value)}
              />
            </div>
          </div>
        </div>

        <div className="form-section">
          <h3 className="form-section-title">Юридический адрес</h3>
          <div className="form-group">
            <label className="form-label">Индекс</label>
            <input
              type="text"
              className="form-input"
              value={legalAddress.postcode || ''}
              onChange={(e) => handleAddressChange('LegalAddress', 'postcode', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Код региона</label>
            <input
              type="text"
              className="form-input"
              value={legalAddress.region_code || ''}
              onChange={(e) => handleAddressChange('LegalAddress', 'region_code', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Наименование региона</label>
            <input
              type="text"
              className="form-input"
              value={legalAddress.region || ''}
              onChange={(e) => handleAddressChange('LegalAddress', 'region', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Город</label>
            <input
              type="text"
              className="form-input"
              value={legalAddress.city || ''}
              onChange={(e) => handleAddressChange('LegalAddress', 'city', e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Улица</label>
            <input
              type="text"
              className="form-input"
              value={legalAddress.street || ''}
              onChange={(e) => handleAddressChange('LegalAddress', 'street', e.target.value)}
            />
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Дом</label>
              <input
                type="text"
                className="form-input"
                value={legalAddress.housing_number || ''}
                onChange={(e) => handleAddressChange('LegalAddress', 'housing_number', e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Строение</label>
              <input
                type="text"
                className="form-input"
                value={legalAddress.building || ''}
                onChange={(e) => handleAddressChange('LegalAddress', 'building', e.target.value)}
              />
            </div>
          </div>
        </div>
      </div>

      <button type="submit" className="form-button" disabled={saving}>
        {saving ? 'Сохранение...' : 'Сохранить'}
      </button>
    </form>
  )
}


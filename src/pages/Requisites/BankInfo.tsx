import { useState, useEffect } from 'react'
import { requisitesApi, Requisites } from '../../api/requisites'
import '../../components/Form/Form.css'

export default function BankInfo() {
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
      console.log('🔵 ЛОГ 1 [ФРОНТЕНД BankInfo] Запрос на загрузку данных...')
      const data = await requisitesApi.get()
      console.log('🟢 ЛОГ 2 [ФРОНТЕНД BankInfo] Данные получены:', data)
      setFormData(data)
    } catch (err) {
      console.error('🔴 ЛОГ [ФРОНТЕНД BankInfo] Ошибка загрузки:', err)
      setError('Не удалось загрузить реквизиты')
    } finally {
      setLoading(false)
    }
  }

  const handleChange = (field: keyof Requisites, value: string) => {
    setFormData((prev) => ({
      ...prev,
      [field]: value,
    }))
    setSuccess(false)
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    try {
      setSaving(true)
      setError(null)
      setSuccess(false)
      
      const dataToSend = {
        BankName: formData.BankName,
        BankCity: formData.BankCity,
        Bic: formData.Bic,
        CorrespondentAccount: formData.CorrespondentAccount,
        PaymentAccount: formData.PaymentAccount,
      }
      
      console.log('🔵 ЛОГ 1 [ФРОНТЕНД BankInfo] Отправка данных:', dataToSend)
      const result = await requisitesApi.update(dataToSend)
      console.log('🟢 ЛОГ 2 [ФРОНТЕНД BankInfo] Ответ от сервера:', result)
      
      if (result && result.data) {
        setFormData(result.data)
      } else {
        await loadRequisites()
      }
      
      setSuccess(true)
      setTimeout(() => setSuccess(false), 3000)
    } catch (err: any) {
      console.error('🔴 ЛОГ [ФРОНТЕНД BankInfo] Ошибка сохранения:', err)
      setError(err.message || 'Не удалось сохранить реквизиты')
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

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

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">Название банка</label>
          <input
            type="text"
            className="form-input"
            value={formData.BankName || ''}
            onChange={(e) => handleChange('BankName', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label className="form-label">к/с</label>
          <input
            type="text"
            className="form-input"
            value={formData.CorrespondentAccount || ''}
            onChange={(e) => handleChange('CorrespondentAccount', e.target.value)}
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">Город банка</label>
          <input
            type="text"
            className="form-input"
            value={formData.BankCity || ''}
            onChange={(e) => handleChange('BankCity', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label className="form-label">р/с</label>
          <input
            type="text"
            className="form-input"
            value={formData.PaymentAccount || ''}
            onChange={(e) => handleChange('PaymentAccount', e.target.value)}
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">БИК</label>
          <input
            type="text"
            className="form-input"
            value={formData.Bic || ''}
            onChange={(e) => handleChange('Bic', e.target.value)}
          />
        </div>
        <div className="form-group"></div>
      </div>

      <button type="submit" className="form-button" disabled={saving}>
        {saving ? 'Сохранение...' : 'Сохранить'}
      </button>
    </form>
  )
}


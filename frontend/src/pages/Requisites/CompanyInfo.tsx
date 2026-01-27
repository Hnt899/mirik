import { useState, useEffect } from 'react'
import { requisitesApi, Requisites } from '../../api/requisites'
import '../../components/Form/Form.css'

export default function CompanyInfo() {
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
      console.log('🔵 ЛОГ 1 [ФРОНТЕНД] Запрос на загрузку данных...')
      const data = await requisitesApi.get()
      console.log('🟢 ЛОГ 2 [ФРОНТЕНД] Данные получены:', data)
      console.log('🟢 ЛОГ 2.1 [ФРОНТЕНД] NameOrganization:', data.NameOrganization)
      setFormData(data)
      console.log('🟢 ЛОГ 3 [ФРОНТЕНД] Данные установлены в state')
    } catch (err) {
      console.error('🔴 ЛОГ [ФРОНТЕНД] Ошибка загрузки реквизитов:', err)
      setError('Не удалось загрузить реквизиты')
    } finally {
      setLoading(false)
    }
  }

  const handleChange = (field: keyof Requisites, value: string | boolean) => {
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
        NameOrganization: formData.NameOrganization,
        ShortNameOrganization: formData.ShortNameOrganization,
        AddressOrganization: formData.AddressOrganization,
        Inn: formData.Inn,
        Kpp: formData.Kpp,
        Okpo: formData.Okpo,
        HeadName: formData.HeadName,
        ChiefAccountantName: formData.ChiefAccountantName,
        AuthorizedPersonName: formData.AuthorizedPersonName,
        SerialNumber: formData.SerialNumber,
        DateSigning: formData.DateSigning,
        Phones: formData.Phones,
        Email: formData.Email,
        IsNds: formData.IsNds,
        IsNds22: formData.IsNds22,
        EdoOperatorCode: formData.EdoOperatorCode,
        EdoId: formData.EdoId,
      }
      
      console.log('🔵 ЛОГ 1 [ФРОНТЕНД] Отправка данных на сохранение:', dataToSend)
      console.log('🔵 ЛОГ 1.1 [ФРОНТЕНД] NameOrganization отправляется:', dataToSend.NameOrganization)
      
      const result = await requisitesApi.update(dataToSend)
      
      console.log('🟢 ЛОГ 2 [ФРОНТЕНД] Ответ от сервера:', result)
      console.log('🟢 ЛОГ 2.1 [ФРОНТЕНД] result.data:', result.data)
      console.log('🟢 ЛОГ 2.2 [ФРОНТЕНД] result.data.NameOrganization:', result.data?.NameOrganization)
      // console.log('🟢 ЛОГ 2.3 [ФРОНТЕНД] result._logs:', result._logs) // Убрано - свойство не существует в типе
      
      // Обновляем данные из ответа сервера
      if (result && result.data) {
        console.log('🟢 ЛОГ 3 [ФРОНТЕНД] Обновление state из ответа сервера')
        console.log('🟢 ЛОГ 3.1 [ФРОНТЕНД] Новое значение NameOrganization:', result.data.NameOrganization)
        console.log('🟢 ЛОГ 3.2 [ФРОНТЕНД] Старое значение в state:', formData.NameOrganization)
        
        // Принудительно обновляем state новыми данными
        const newData = { ...result.data }
        setFormData(newData)
        console.log('🟢 ЛОГ 3.3 [ФРОНТЕНД] Установлено новое значение:', newData.NameOrganization)
        console.log('🟢 ЛОГ 4 [ФРОНТЕНД] State обновлен')
      } else {
        console.log('🟡 ЛОГ 3 [ФРОНТЕНД] Нет данных в ответе, перезагружаем с сервера')
        await loadRequisites()
      }
      
      setSuccess(true)
      setTimeout(() => setSuccess(false), 3000)
    } catch (err: any) {
      console.error('🔴 ЛОГ [ФРОНТЕНД] Ошибка сохранения:', err)
      console.error('🔴 ЛОГ [ФРОНТЕНД] Детали ошибки:', JSON.stringify(err, null, 2))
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
          <label className="form-label">Полное наименование организации</label>
          <input
            type="text"
            className="form-input"
            value={formData.NameOrganization || ''}
            onChange={(e) => handleChange('NameOrganization', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Руководитель</label>
          <input
            type="text"
            className="form-input"
            value={formData.HeadName || ''}
            onChange={(e) => handleChange('HeadName', e.target.value)}
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">Короткое наименование организации</label>
          <input
            type="text"
            className="form-input"
            value={formData.ShortNameOrganization || ''}
            onChange={(e) => handleChange('ShortNameOrganization', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Главный бухгалтер</label>
          <input
            type="text"
            className="form-input"
            value={formData.ChiefAccountantName || ''}
            onChange={(e) => handleChange('ChiefAccountantName', e.target.value)}
            placeholder="Введите имя бухгалтера"
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">Адрес организации</label>
          <input
            type="text"
            className="form-input"
            value={formData.AddressOrganization || ''}
            onChange={(e) => handleChange('AddressOrganization', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Уполномоченное лицо</label>
          <input
            type="text"
            className="form-input"
            value={formData.AuthorizedPersonName || ''}
            onChange={(e) => handleChange('AuthorizedPersonName', e.target.value)}
            placeholder="Введите имя уполномоченного лица"
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">ИНН</label>
          <input
            type="text"
            className="form-input"
            value={formData.Inn || ''}
            onChange={(e) => handleChange('Inn', e.target.value)}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Доверенность №</label>
          <input
            type="text"
            className="form-input"
            value={formData.SerialNumber || ''}
            onChange={(e) => handleChange('SerialNumber', e.target.value)}
            placeholder="Введите номер"
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">КПП</label>
          <input
            type="text"
            className="form-input"
            value={formData.Kpp || ''}
            onChange={(e) => handleChange('Kpp', e.target.value)}
            placeholder="Введите КПП"
          />
        </div>
        <div className="form-group">
          <label className="form-label">Дата подписания</label>
          <input
            type="text"
            className="form-input"
            value={formData.DateSigning || ''}
            onChange={(e) => handleChange('DateSigning', e.target.value)}
            placeholder="DD.MM.YYYY"
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">ОКПО</label>
          <input
            type="text"
            className="form-input"
            value={formData.Okpo || ''}
            onChange={(e) => handleChange('Okpo', e.target.value)}
            placeholder="Введите ОКПО"
          />
        </div>
        <div className="form-group">
          <label className="form-label">Телефоны</label>
          <input
            type="text"
            className="form-input"
            value={formData.Phones || ''}
            onChange={(e) => handleChange('Phones', e.target.value)}
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <div className="form-checkbox-group">
            <input
              type="checkbox"
              className="form-checkbox"
              checked={formData.IsNds || false}
              onChange={(e) => handleChange('IsNds', e.target.checked)}
            />
            <label className="form-checkbox-label">НДС</label>
          </div>
        </div>
        <div className="form-group">
          <label className="form-label">Email</label>
          <input
            type="email"
            className="form-input"
            value={formData.Email || ''}
            onChange={(e) => handleChange('Email', e.target.value)}
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <div className="form-checkbox-group">
            <input
              type="checkbox"
              className="form-checkbox"
              checked={formData.IsNds22 || false}
              onChange={(e) => handleChange('IsNds22', e.target.checked)}
            />
            <label className="form-checkbox-label">Ставка НДС 22%</label>
          </div>
        </div>
        <div className="form-group">
          <label className="form-label">Идентификатор участника ЭДО</label>
          <input
            type="text"
            className="form-input"
            value={formData.EdoId || ''}
            onChange={(e) => handleChange('EdoId', e.target.value)}
          />
        </div>
      </div>

      <div className="form-row">
        <div className="form-group">
          <label className="form-label">Код оператора ЭДО организации</label>
          <input
            type="text"
            className="form-input"
            value={formData.EdoOperatorCode || ''}
            onChange={(e) => handleChange('EdoOperatorCode', e.target.value)}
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


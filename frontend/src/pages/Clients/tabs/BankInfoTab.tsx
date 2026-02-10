import { useState, useEffect } from 'react'
import DateInput from '../../../components/DateInput/DateInput'
import { Client } from '../../../api'
import '../../../components/Form/Form.css'
import './BankInfoTab.css'

interface BankInfoTabProps {
  clientData: Client | null
  isEditMode: boolean
  onSave: (data: any) => Promise<void>
}

export default function BankInfoTab({ clientData, isEditMode, onSave }: BankInfoTabProps) {
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState({
    NameBank: '',
    EdoRegion: '',
    Coefficient: 0,
    PaymentAccount: '',
    CityBank: '',
    ContractComment: '',
    CorrespondentAccount: '',
    EdoOperatorCode: '',
    Bic: '',
    EdoId: '',
    NumberAttorney: '',
    DateAttorney: '',
    ContractNumber: '',
    ContractDate: '',
  })

  useEffect(() => {
    if (clientData) {
      setFormData({
        NameBank: clientData.NameBank || '',
        EdoRegion: clientData.EdoRegion || '',
        Coefficient: clientData.Coefficient || 0,
        PaymentAccount: clientData.PaymentAccount || '',
        CityBank: clientData.CityBank || '',
        ContractComment: clientData.ContractComment || '',
        CorrespondentAccount: clientData.CorrespondentAccount || '',
        EdoOperatorCode: clientData.EdoOperatorCode || '',
        Bic: clientData.Bic || '',
        EdoId: clientData.EdoId || '',
        NumberAttorney: clientData.NumberAttorney || '',
        DateAttorney: clientData.DateAttorney || '',
        ContractNumber: clientData.ContractNumber || '',
        ContractDate: clientData.ContractDate || '',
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
    <div className="bank-info-tab">
      <div className="form-grid-3">
        <div className="form-group">
          <label className="form-label">Наименование банка</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите наименование банка"
            value={formData.NameBank}
            onChange={(e) => setFormData({ ...formData, NameBank: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Регион</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите регион"
            value={formData.EdoRegion}
            onChange={(e) => setFormData({ ...formData, EdoRegion: e.target.value })}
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
          <label className="form-label">Расчетный счет</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите расчетный счет"
            value={formData.PaymentAccount}
            onChange={(e) => setFormData({ ...formData, PaymentAccount: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Город банка</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите город"
            value={formData.CityBank}
            onChange={(e) => setFormData({ ...formData, CityBank: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Комментарий</label>
          <textarea 
            className="form-input" 
            rows={4} 
            placeholder="Введите комментарий"
            value={formData.ContractComment}
            onChange={(e) => setFormData({ ...formData, ContractComment: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Корреспондентский счет</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите корреспондентский счет"
            value={formData.CorrespondentAccount}
            onChange={(e) => setFormData({ ...formData, CorrespondentAccount: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Код оператора ЭДО</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите код"
            value={formData.EdoOperatorCode}
            onChange={(e) => setFormData({ ...formData, EdoOperatorCode: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">БИК</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите БИК"
            value={formData.Bic}
            onChange={(e) => setFormData({ ...formData, Bic: e.target.value })}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Идентификатор участника ЭДО</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите идентификатор"
            value={formData.EdoId}
            onChange={(e) => setFormData({ ...formData, EdoId: e.target.value })}
          />
        </div>
        <div className="form-group full-width">
          <label className="form-label">Доверенность</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите доверенность"
            value={formData.NumberAttorney}
            onChange={(e) => setFormData({ ...formData, NumberAttorney: e.target.value })}
          />
        </div>
        <div className="form-group date-group">
          <label className="form-label">От</label>
          <DateInput
            value={formData.DateAttorney}
            onChange={(value) => setFormData({ ...formData, DateAttorney: value })}
            placeholder="От"
          />
        </div>
        <div className="form-group full-width">
          <label className="form-label">№ договора</label>
          <input 
            type="text" 
            className="form-input" 
            placeholder="Введите номер договора"
            value={formData.ContractNumber}
            onChange={(e) => setFormData({ ...formData, ContractNumber: e.target.value })}
          />
        </div>
        <div className="form-group date-group">
          <label className="form-label">От</label>
          <DateInput
            value={formData.ContractDate}
            onChange={(value) => setFormData({ ...formData, ContractDate: value })}
            placeholder="От"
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

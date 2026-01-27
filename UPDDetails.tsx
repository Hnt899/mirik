import { useState, useEffect } from 'react'
import { utdApi, UTD } from '../../api'
import './UPDDetails.css'

interface UPDDetailsProps {
  id: string
}

export default function UPDDetails({ id }: UPDDetailsProps) {
  const [utd, setUtd] = useState<UTD | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    const loadUtdData = async () => {
      if (!id) return
      try {
        setLoading(true)
        setError(null)
        const data = await utdApi.getById(Number(id))
        setUtd(data)
      } catch (err: any) {
        console.error('Ошибка загрузки данных УПД:', err)
        setError('Не удалось загрузить данные УПД')
      } finally {
        setLoading(false)
      }
    }
    loadUtdData()
  }, [id])

  const formatDate = (dateString?: string) => {
    if (!dateString) return '—'
    try {
      const date = new Date(dateString)
      return date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
    } catch {
      return dateString
    }
  }

  if (loading) {
    return (
      <div className="upd-details">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка данных...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="upd-details">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  if (!utd) {
    return (
      <div className="upd-details">
        <div style={{ padding: '20px', textAlign: 'center' }}>УПД не найдено</div>
      </div>
    )
  }

  return (
    <div className="upd-details">
      <div className="details-grid">
        <div className="detail-item">
          <div className="detail-label">№</div>
          <div className="detail-value">{utd.UPDNumber || utd.ID}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Дата</div>
          <div className="detail-value">{formatDate(utd.CreatedAt)}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Заказ</div>
          <div className="detail-value">{utd.OrderID || '—'}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Название заказа</div>
          <div className="detail-value">{utd.OrderTitle || '—'}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Клиент</div>
          <div className="detail-value">{utd.Client || '—'}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Стоимость без налога</div>
          <div className="detail-value">{utd.CostWithoutTax?.toFixed(2) || '0.00'}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Сумма налога</div>
          <div className="detail-value">{utd.TaxAmount?.toFixed(2) || '0.00'}</div>
        </div>
        <div className="detail-item">
          <div className="detail-label">Стоимость с налогом</div>
          <div className="detail-value">{utd.CostWithTax?.toFixed(2) || '0.00'}</div>
        </div>
      </div>
    </div>
  )
}


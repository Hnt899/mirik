import { useState } from 'react'
import Card from '../../components/Card/Card'
import DateRange from '../../components/DateRange/DateRange'
import ClientSelect from '../../components/ClientSelect/ClientSelect'
import { documentsApi } from '../../api/documents'
import '../../components/Form/Form.css'
import './Documents.css'

export default function Documents() {
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Состояния для УПД
  const [updFromDate, setUpdFromDate] = useState('')
  const [updToDate, setUpdToDate] = useState('')
  const [updClientId, setUpdClientId] = useState<number | null>(null)

  // Состояния для счёта на оплату
  const [invoiceFromDate, setInvoiceFromDate] = useState('')
  const [invoiceToDate, setInvoiceToDate] = useState('')

  // Состояния для товарной накладной
  const [waybillFromDate, setWaybillFromDate] = useState('')
  const [waybillToDate, setWaybillToDate] = useState('')
  const [waybillClientId, setWaybillClientId] = useState<number | null>(null)
  const [waybillOrderId, setWaybillOrderId] = useState<string>('')
  const [waybillAllClients, setWaybillAllClients] = useState(false)


  // Преобразуем дату из DD.MM.YYYY в YYYY-MM-DD для API
  const formatDateForApi = (dateStr: string): string => {
    if (!dateStr || dateStr.trim() === '') return ''
    
    // Если уже в формате YYYY-MM-DD
    if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
    
    // Если в формате DD.MM.YYYY
    const parts = dateStr.split('.')
    if (parts.length === 3) {
      const day = parts[0].padStart(2, '0')
      const month = parts[1].padStart(2, '0')
      const year = parts[2]
      // Преобразуем DD.MM.YYYY в YYYY-MM-DD
      return `${year}-${month}-${day}`
    }
    
    // Пробуем распарсить как обычную дату
    const date = new Date(dateStr)
    if (!isNaN(date.getTime())) {
      return date.toISOString().split('T')[0]
    }
    
    return ''
  }

  const handleGenerateUpd = async () => {
    // Проверяем, что даты не пустые и не только пробелы
    const fromDateTrimmed = updFromDate?.trim() || ''
    const toDateTrimmed = updToDate?.trim() || ''
    
    if (!fromDateTrimmed || !toDateTrimmed) {
      setError('Необходимо указать даты')
      return
    }

    const formattedFromDate = formatDateForApi(fromDateTrimmed)
    const formattedToDate = formatDateForApi(toDateTrimmed)
    
    if (!formattedFromDate || !formattedToDate) {
      setError('Неверный формат дат. Используйте формат ДД.ММ.ГГГГ')
      return
    }

    setLoading(true)
    setError(null)

    try {
      const params = {
        from_date: formattedFromDate,
        to_date: formattedToDate,
        client_id: updClientId || null,
      }
      
      const response = await documentsApi.generateUpd(params)

      // Файл возвращается напрямую в ответе (может быть PDF или ZIP)
      if (response instanceof Blob) {
        const url = window.URL.createObjectURL(response)
        const a = document.createElement('a')
        a.href = url
        // Определяем расширение по типу файла
        const isZip = response.type === 'application/zip' || response.type === 'application/x-zip-compressed'
        const extension = isZip ? '.zip' : '.pdf'
        a.download = 'upd-' + formatDateForApi(updFromDate) + '-' + formatDateForApi(updToDate) + extension
        document.body.appendChild(a)
        a.click()
        window.URL.revokeObjectURL(url)
        document.body.removeChild(a)
      } else if (response.success === false) {
        setError(response.error || 'Ошибка генерации УПД')
      }
    } catch (err: any) {
      setError(err.message || 'Ошибка генерации УПД')
    } finally {
      setLoading(false)
    }
  }

  const handleGenerateInvoice = async () => {
    if (!invoiceFromDate || !invoiceToDate) {
      setError('Необходимо указать даты')
      return
    }

    setLoading(true)
    setError(null)

    try {
      const response = await documentsApi.generateInvoice({
        from_date: formatDateForApi(invoiceFromDate),
        to_date: formatDateForApi(invoiceToDate),
      })

      // Файл возвращается напрямую в ответе
      if (response instanceof Blob) {
        const url = window.URL.createObjectURL(response)
        const a = document.createElement('a')
        a.href = url
        a.download = 'invoice-' + formatDateForApi(invoiceFromDate) + '-' + formatDateForApi(invoiceToDate) + '.docx'
        document.body.appendChild(a)
        a.click()
        window.URL.revokeObjectURL(url)
        document.body.removeChild(a)
      } else if (response.success === false) {
        setError(response.error || 'Ошибка генерации счёта на оплату')
      }
    } catch (err: any) {
      setError(err.message || 'Ошибка генерации счёта на оплату')
    } finally {
      setLoading(false)
    }
  }

  const handleGenerateWaybill = async () => {
    if (!waybillFromDate || !waybillToDate) {
      setError('Необходимо указать даты')
      return
    }

    setLoading(true)
    setError(null)

    try {
      const params: any = {
        from_date: formatDateForApi(waybillFromDate),
        to_date: formatDateForApi(waybillToDate),
      }

      if (waybillAllClients) {
        params.all_clients = true
      } else if (waybillClientId) {
        params.client_id = waybillClientId
      }

      if (waybillOrderId) {
        params.order_id = parseInt(waybillOrderId)
      }

      const response = await documentsApi.generateWaybill(params)

      // Файл возвращается напрямую в ответе
      if (response instanceof Blob) {
        const url = window.URL.createObjectURL(response)
        const a = document.createElement('a')
        a.href = url
        a.download = 'waybill-' + formatDateForApi(waybillFromDate) + '-' + formatDateForApi(waybillToDate) + '.docx'
        document.body.appendChild(a)
        a.click()
        window.URL.revokeObjectURL(url)
        document.body.removeChild(a)
      } else if (response.success === false) {
        setError(response.error || 'Ошибка генерации товарной накладной')
      }
    } catch (err: any) {
      setError(err.message || 'Ошибка генерации товарной накладной')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="documents-page">
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
          {error}
        </div>
      )}
      <div className="documents-cards">
        <Card title="Сформировать УПД">
          <DateRange
            label="Период"
            fromDate={updFromDate}
            toDate={updToDate}
            onChange={(from, to) => {
              setUpdFromDate(from)
              setUpdToDate(to)
            }}
            required
          />
          <div className="form-group">
            <label className="form-label">Выбор клиента</label>
            <ClientSelect
              value={updClientId}
              onChange={setUpdClientId}
              placeholder="Выберите клиента"
              allowAll={true}
            />
          </div>
          <button
            className="form-button generate-button"
            onClick={handleGenerateUpd}
            disabled={loading}
          >
            {loading ? 'Формирование...' : 'Сформировать +'}
          </button>
        </Card>

        <Card title="Сформировать счёт на оплату услуг">
          <DateRange
            label="Период"
            fromDate={invoiceFromDate}
            toDate={invoiceToDate}
            onChange={(from, to) => {
              setInvoiceFromDate(from)
              setInvoiceToDate(to)
            }}
            required
          />
          <button
            className="form-button generate-button"
            onClick={handleGenerateInvoice}
            disabled={loading}
          >
            {loading ? 'Формирование...' : 'Сформировать +'}
          </button>
        </Card>

        <Card title="Сформировать товарную накладную">
          <DateRange
            label="Период"
            fromDate={waybillFromDate}
            toDate={waybillToDate}
            onChange={(from, to) => {
              setWaybillFromDate(from)
              setWaybillToDate(to)
            }}
            required
          />
          <div className="form-group">
            <label className="form-label">По клиенту</label>
            <ClientSelect
              value={waybillClientId}
              onChange={(id) => {
                setWaybillClientId(id)
                setWaybillAllClients(false)
              }}
              placeholder="Выберите клиента"
              allowAll={true}
            />
          </div>
          <div className="form-group">
            <label className="form-label">По номеру заказа</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите номер"
              value={waybillOrderId}
              onChange={(e) => setWaybillOrderId(e.target.value)}
            />
          </div>
          <div className="form-checkbox-group">
            <input
              type="checkbox"
              className="form-checkbox"
              id="all-clients"
              checked={waybillAllClients}
              onChange={(e) => {
                setWaybillAllClients(e.target.checked)
                if (e.target.checked) {
                  setWaybillClientId(null)
                }
              }}
            />
            <label className="form-checkbox-label" htmlFor="all-clients">
              По всем клиентам
            </label>
          </div>
          <button
            className="form-button generate-button"
            onClick={handleGenerateWaybill}
            disabled={loading}
          >
            {loading ? 'Формирование...' : 'Сформировать +'}
          </button>
        </Card>
      </div>
    </div>
  )
}

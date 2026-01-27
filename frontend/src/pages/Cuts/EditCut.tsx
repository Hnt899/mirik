import { useMemo, useState, useEffect, useRef } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Card from '../../components/Card/Card'
import DateRange from '../../components/DateRange/DateRange'
import Table from '../../components/Table/Table'
import { cuttingApi, Cutting } from '../../api'
import DateInput from '../../components/DateInput/DateInput'
import '../../components/Form/Form.css'
import './EditCut.css'

export default function EditCut() {
  const navigate = useNavigate()
  const { id } = useParams<{ id: string }>()
  const cuttingId = id ? parseInt(id) : null
  
  // Флаг для предотвращения двойного создания раскроя (из-за StrictMode)
  const isCreatingRef = useRef(false)
  
  const [cutting, setCutting] = useState<Cutting | null>(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [ordersLoading, setOrdersLoading] = useState(false)
  const [ordersInCutting, setOrdersInCutting] = useState<any[]>([])
  const [hasUncutOrders, setHasUncutOrders] = useState(false)
  const [uncutLoading, setUncutLoading] = useState(false)
  const [uncutOrders, setUncutOrders] = useState<any[]>([])
  const [selectedUncutOrderIds, setSelectedUncutOrderIds] = useState<number[]>([])
  const [uncutFrom, setUncutFrom] = useState('')
  const [uncutTo, setUncutTo] = useState('')
  
  // Состояние формы
  const [formData, setFormData] = useState({
    taskNumber: '',
    date: '',
    comment: '',
    pcs: '',
    m2: '',
  })

  const formatDateForApi = (dateStr: string): string | null => {
    if (!dateStr) return null
    if (dateStr.match(/^\d{2}\.\d{2}\.\d{4}$/)) {
      const parts = dateStr.split('.')
      return `${parts[2]}-${parts[1]}-${parts[0]}`
    }
    if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) return dateStr
    return null
  }
  
  // Преобразуем дату из YYYY-MM-DD в формат для DateInput (DD.MM.YYYY)
  const formatDateForInput = (dateStr: string | null | undefined): string => {
    if (!dateStr) return ''
    // Если уже в формате YYYY-MM-DD, преобразуем в DD.MM.YYYY для DateInput
    if (dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) {
      const parts = dateStr.split('-')
      return `${parts[2]}.${parts[1]}.${parts[0]}`
    }
    return dateStr
  }
  
  const refreshOrdersInCutting = async (cid: number) => {
    try {
      setOrdersLoading(true)
      const resp = await cuttingApi.getOrders(cid)
      setOrdersInCutting(resp.data || [])
    } catch (e) {
      console.error('Ошибка загрузки заказов в раскрое:', e)
      setOrdersInCutting([])
    } finally {
      setOrdersLoading(false)
    }
  }
  
  // Загрузка данных раскроя
  useEffect(() => {
    async function loadData() {
      try {
        setLoading(true)
        // /cuts/create: создаём новый раскрой и редиректим на /cuts/edit/:id
        if (!cuttingId) {
          // Защита от двойного создания из-за StrictMode
          if (isCreatingRef.current) {
            return
          }
          isCreatingRef.current = true
          
          try {
            const created = await cuttingApi.create()
            const newId = created?.data?.ID
            if (newId) {
              navigate(`/cuts/edit/${newId}`, { replace: true })
              return
            }
            throw new Error('Не удалось создать раскрой')
          } finally {
            // Сбрасываем флаг через небольшую задержку, чтобы избежать повторного создания
            setTimeout(() => {
              isCreatingRef.current = false
            }, 1000)
          }
        }

        const cuttingData = await cuttingApi.getById(cuttingId)
        setCutting(cuttingData)
        
        // Заполняем форму данными
        setFormData({
          taskNumber: cuttingData.TaskNumber.toString(),
          date: formatDateForInput(cuttingData.Date || ''),
          comment: cuttingData.Comment || '',
          pcs: cuttingData.Pcs.toString(),
          m2: cuttingData.M2.toFixed(2),
        })

        await refreshOrdersInCutting(cuttingId)
      } catch (error) {
        console.error('Ошибка загрузки данных раскроя:', error)
        alert('Не удалось загрузить данные раскроя')
        isCreatingRef.current = false // Сбрасываем флаг при ошибке
      } finally {
        setLoading(false)
      }
    }
    
    loadData()
  }, [cuttingId, navigate])
  
  // Обработчик сохранения
  const handleSave = async () => {
    if (!cuttingId) return
    
    try {
      setSaving(true)
      
      const updateData: { Comment?: string } = {}
      
      // Обновляем комментарий, если он изменился
      if (formData.comment !== (cutting?.Comment || '')) {
        updateData.Comment = formData.comment
      }
      
      // Если есть изменения, отправляем запрос
      if (Object.keys(updateData).length > 0) {
        await cuttingApi.update(cuttingId, updateData)
        alert('Раскрой успешно сохранён!')
        
        // Обновляем данные из БД
        const updatedCutting = await cuttingApi.getById(cuttingId)
        setCutting(updatedCutting)
        setFormData(prev => ({
          ...prev,
          comment: updatedCutting.Comment || '',
        }))
      } else {
        alert('Нет изменений для сохранения')
      }
    } catch (error) {
      console.error('Ошибка сохранения раскроя:', error)
      alert(`Ошибка при сохранении раскроя: ${error instanceof Error ? error.message : 'Неизвестная ошибка'}`)
    } finally {
      setSaving(false)
    }
  }

  const ordersColumns = [
    { key: 'number', label: '№' },
    { key: 'totalPcs', label: 'Всего шт.' },
    { key: 'totalM2', label: 'Всего, м2' },
    { key: 'taskNumber', label: '№ задания' },
    { key: 'date', label: 'Дата' },
    { key: 'client', label: 'Клиент' },
  ]

  const ordersData = useMemo(() => {
    return (ordersInCutting || []).map((row: any, idx: number) => ({
      number: idx + 1,
      totalPcs: String(row.totalPcs ?? ''),
      totalM2: typeof row.totalM2 === 'number' ? row.totalM2.toFixed(2) : String(row.totalM2 ?? ''),
      taskNumber: String(row.taskNumber ?? ''),
      date: String(row.date ?? ''),
      client: String(row.client ?? ''),
    }))
  }, [ordersInCutting])

  const uncutColumns = [
    { key: 'checkbox', label: '' },
    { key: 'taskNumber', label: '№ задания' },
    { key: 'date', label: 'Дата' },
    { key: 'client', label: 'Клиент' },
    { key: 'formula', label: 'Формула' },
    { key: 'quantity', label: 'Кол-во' },
    { key: 'uncut', label: 'Не раскроено' },
  ]

  const uncutData = useMemo(() => {
    return (uncutOrders || []).map((row: any) => {
      const oid = Number(row.id)
      const checked = selectedUncutOrderIds.includes(oid)
      return {
        checkbox: (
          <input
            type="checkbox"
            checked={checked}
            onChange={(e) => {
              const next = e.target.checked
                ? Array.from(new Set([...selectedUncutOrderIds, oid]))
                : selectedUncutOrderIds.filter((x) => x !== oid)
              setSelectedUncutOrderIds(next)
            }}
          />
        ),
        taskNumber: String(row.id ?? ''),
        date: String(row.date ?? ''),
        client: String(row.client ?? ''),
        formula: String(row.formule ?? ''),
        quantity: String(row.count ?? ''),
        uncut: String(row.not_cutted_count ?? ''),
      }
    })
  }, [uncutOrders, selectedUncutOrderIds])

  if (loading) {
    return (
      <div className="edit-cut-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }
  
  if (!cutting) {
    return (
      <div className="edit-cut-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>
          Раскрой не найден
        </div>
      </div>
    )
  }

  return (
    <div className="edit-cut-page">
      <h1 className="edit-cut-title">Редактирование раскроя: {id || '216'}</h1>

      <Card title="Основная информация">
        <div className="edit-cut-form">
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Задание №</label>
              <input
                type="text"
                className="form-input"
                value={formData.taskNumber}
                readOnly
                disabled
              />
            </div>
            <div className="form-group">
              <label className="form-label">Изделий в раскрое</label>
              <input
                type="text"
                className="form-input"
                value={formData.pcs}
                readOnly
                disabled
              />
            </div>
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Дата раскроя</label>
              <DateInput
                value={formData.date}
                onChange={(value) => setFormData(prev => ({ ...prev, date: value }))}
                placeholder="Введите дату раскроя"
              />
            </div>
            <div className="form-group">
              <label className="form-label">м2 в раскрое</label>
              <input
                type="text"
                className="form-input"
                value={formData.m2}
                readOnly
                disabled
              />
            </div>
          </div>
          <div className="form-group">
            <label className="form-label">Комментарий</label>
            <textarea
              className="form-input"
              rows={3}
              value={formData.comment}
              onChange={(e) => setFormData(prev => ({ ...prev, comment: e.target.value }))}
              placeholder="Укажите комментарий"
              maxLength={255}
            />
          </div>
          <button 
            className="form-button" 
            onClick={handleSave}
            disabled={saving}
          >
            {saving ? 'Сохранение...' : 'Сохранить'}
          </button>
        </div>
      </Card>

      <Card title="Заказы в раскрое">
        {ordersLoading ? (
          <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
        ) : ordersData.length === 0 ? (
          <div className="empty-state">
            <div className="empty-icon">🛒</div>
            <div className="empty-text">Здесь будут отображаться заказы в раскрое</div>
          </div>
        ) : (
          <div className="orders-table-wrapper">
            <Table columns={ordersColumns} data={ordersData} selectable={false} />
          </div>
        )}
      </Card>

      <Card title="Нераскроенные заказы за период">
        <div className="uncut-filter">
          <DateRange
            label="Период"
            fromDate={uncutFrom}
            toDate={uncutTo}
            onChange={(from: string, to: string) => {
              setUncutFrom(from)
              setUncutTo(to)
            }}
          />
          <button
            className="form-button apply-button"
            onClick={async () => {
              if (!cuttingId) return
              const fromApi = uncutFrom ? formatDateForApi(uncutFrom) : null
              const toApi = uncutTo ? formatDateForApi(uncutTo) : null
              if (!fromApi && !toApi) {
                alert('Выберите период (хотя бы одну дату)')
                return
              }
              try {
                setUncutLoading(true)
                setSelectedUncutOrderIds([])
                const resp = await cuttingApi.getNoCuttingOrders({
                  from_date_shipment: fromApi || undefined,
                  to_date_shipment: toApi || undefined,
                  cutting_id: cuttingId,
                })
                setUncutOrders(resp.data || [])
                setHasUncutOrders(true)
              } catch (e) {
                console.error('Ошибка загрузки нераскроенных заказов:', e)
                alert('Не удалось загрузить нераскроенные заказы')
              } finally {
                setUncutLoading(false)
              }
            }}
          >
            Применить
          </button>
        </div>
        {!hasUncutOrders ? (
          <div className="empty-state">
            <div className="empty-icon">🛒</div>
            <div className="empty-text">
              Выберите период и здесь будут отобразятся нераскроенные заказы за необходимый период
            </div>
          </div>
        ) : (
          <>
            <div className="uncut-table-wrapper">
              {uncutLoading ? (
                <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
              ) : (
                <Table columns={uncutColumns} data={uncutData} selectable={false} />
              )}
            </div>
            <div style={{ display: 'flex', gap: 12, justifyContent: 'flex-end', marginTop: 12 }}>
              <button
                className="form-button"
                onClick={async () => {
                  if (!cuttingId) return
                  if (selectedUncutOrderIds.length === 0) {
                    alert('Выберите заказы для добавления')
                    return
                  }
                  try {
                    setSaving(true)
                    await cuttingApi.addOrders(cuttingId, selectedUncutOrderIds)
                    await refreshOrdersInCutting(cuttingId)
                    const updatedCutting = await cuttingApi.getById(cuttingId)
                    setCutting(updatedCutting)
                    setFormData(prev => ({
                      ...prev,
                      pcs: updatedCutting.Pcs.toString(),
                      m2: updatedCutting.M2.toFixed(2),
                    }))
                    // удаляем добавленные из списка
                    setUncutOrders(prev => prev.filter((x: any) => !selectedUncutOrderIds.includes(Number(x.id))))
                    setSelectedUncutOrderIds([])
                    alert('Заказы добавлены в раскрой')
                  } catch (e) {
                    console.error('Ошибка добавления заказов в раскрой:', e)
                    alert('Не удалось добавить заказы в раскрой')
                  } finally {
                    setSaving(false)
                  }
                }}
                disabled={saving}
              >
                {saving ? 'Добавление...' : 'Добавить в раскрой'}
              </button>
              <button className="form-button" onClick={() => navigate('/cuts')}>
                Готово
              </button>
            </div>
          </>
        )}
      </Card>
    </div>
  )
}


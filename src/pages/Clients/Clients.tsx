import { useState, useEffect, useCallback, useRef } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import Modal from '../../components/Modal/Modal'
import DateRange from '../../components/DateRange/DateRange'
import { clientsApi, contractsApi, Client, Contract } from '../../api'
import { integrationApi } from '../../api/integration'
import '../../components/Form/Form.css'
import './Clients.css'

export default function Clients() {
  const navigate = useNavigate()
  const [currentPage, setCurrentPage] = useState(1)
  const [clients, setClients] = useState<Client[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [isModalOpen, setIsModalOpen] = useState(false)
  const [selectedClientId, setSelectedClientId] = useState<number | null>(null)
  const [contracts, setContracts] = useState<Contract[]>([])
  const [loadingContracts, setLoadingContracts] = useState(false)
  const [cardFormData, setCardFormData] = useState({
    fromDate: '',
    toDate: '',
    contractId: '',
    dateType: 'date_admission' as 'date_admission' | 'date_shipment',
  })
  const [generatingCard, setGeneratingCard] = useState(false)
  const [uploadingClients, setUploadingClients] = useState(false)
  const [uploadingContracts, setUploadingContracts] = useState(false)
  const fileInputClientsRef = useRef<HTMLInputElement>(null)
  const fileInputContractsRef = useRef<HTMLInputElement>(null)
  const itemsPerPage = 20

  const loadData = useCallback(async () => {
    try {
      setLoading(true)
      setError(null)
      const data = await clientsApi.getAll()
      setClients(data)
    } catch (err) {
      console.error('Ошибка загрузки клиентов:', err)
      setError('Не удалось загрузить клиентов')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    loadData()
  }, [loadData])

  const handleDelete = async (id: number) => {
    if (!window.confirm('Вы уверены, что хотите удалить этого клиента?')) {
      return
    }

    try {
      await clientsApi.delete(id)
      await loadData() // Перезагружаем список
      alert('Клиент успешно удален')
    } catch (err: any) {
      console.error('Ошибка удаления клиента:', err)
      alert(err?.message || 'Не удалось удалить клиента')
    }
  }

  const loadContracts = async (clientId: number) => {
    try {
      setLoadingContracts(true)
      const data = await contractsApi.getByClientId(clientId)
      setContracts(data)
    } catch (err) {
      console.error('Ошибка загрузки договоров:', err)
      setContracts([])
    } finally {
      setLoadingContracts(false)
    }
  }

  const handleUploadClientsJson = async (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    if (!file) return

    try {
      setUploadingClients(true)
      const text = await file.text()
      const jsonData = JSON.parse(text)

      // Проверяем, массив ли это или один объект
      const items = Array.isArray(jsonData) ? jsonData : [jsonData]
      
      // Извлекаем все ID для проверки
      const ids = items.map((item: any) => item.id).filter((id: any) => id !== undefined)
      
      if (ids.length === 0) {
        alert('В JSON файле не найдено поле "id"')
        return
      }

      // Проверяем существование ID
      const checkResult = await integrationApi.checkIds('clients', ids)
      
      if (checkResult.existingIds.length > 0) {
        const confirmMessage = `Найдено ${checkResult.existingIds.length} существующих клиентов с ID: ${checkResult.existingIds.join(', ')}\n\nВы точно хотите перезаписать данные этих клиентов?`
        if (!window.confirm(confirmMessage)) {
          return
        }
      }

      // Загружаем данные
      const result = await integrationApi.uploadClients(jsonData)
      
      // Безопасный доступ к результатам
      const results = result.results || {}
      const created = results.created || 0
      const updated = results.updated || 0
      const errors = results.errors || []
      
      alert(`Успешно!\n${result.message || 'Данные загружены'}\n\nСоздано: ${created}\nОбновлено: ${updated}${errors.length > 0 ? `\n\nОшибки:\n${errors.join('\n')}` : ''}`)
      
      // Перезагружаем список клиентов
      await loadData()
      
    } catch (error: any) {
      console.error('Ошибка загрузки контрагентов:', error)
      alert(`Ошибка: ${error.message || 'Не удалось загрузить контрагентов'}`)
    } finally {
      setUploadingClients(false)
      if (fileInputClientsRef.current) {
        fileInputClientsRef.current.value = ''
      }
    }
  }

  const handleUploadContractsJson = async (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    if (!file) return

    try {
      setUploadingContracts(true)
      const text = await file.text()
      const jsonData = JSON.parse(text)

      // Проверяем, массив ли это или один объект
      const items = Array.isArray(jsonData) ? jsonData : [jsonData]
      
      // Извлекаем все ContractID для проверки
      const ids = items.map((item: any) => item.ContractID).filter((id: any) => id !== undefined)
      
      if (ids.length === 0) {
        alert('В JSON файле не найдено поле "ContractID"')
        return
      }

      // Проверяем существование ID
      const checkResult = await integrationApi.checkIds('contracts', ids)
      
      if (checkResult.existingIds.length > 0) {
        const confirmMessage = `Найдено ${checkResult.existingIds.length} существующих договоров с ID: ${checkResult.existingIds.join(', ')}\n\nВы точно хотите перезаписать данные этих договоров?`
        if (!window.confirm(confirmMessage)) {
          return
        }
      }

      // Загружаем данные
      const result = await integrationApi.uploadContracts(jsonData)
      
      // Безопасный доступ к результатам
      const results = result.results || {}
      const created = results.created || 0
      const updated = results.updated || 0
      const errors = results.errors || []
      
      alert(`Успешно!\n${result.message || 'Данные загружены'}\n\nСоздано: ${created}\nОбновлено: ${updated}${errors.length > 0 ? `\n\nОшибки:\n${errors.join('\n')}` : ''}`)
      
      // Перезагружаем список клиентов (чтобы обновить данные)
      await loadData()
      
    } catch (error: any) {
      console.error('Ошибка загрузки договоров:', error)
      alert(`Ошибка: ${error.message || 'Не удалось загрузить договоры'}`)
    } finally {
      setUploadingContracts(false)
      if (fileInputContractsRef.current) {
        fileInputContractsRef.current.value = ''
      }
    }
  }

  const handleGenerateCard = async () => {
    if (!selectedClientId) {
      console.error('selectedClientId не установлен')
      alert('Ошибка: не выбран клиент')
      return
    }
    
    if (!cardFormData.fromDate || !cardFormData.toDate) {
      alert('Пожалуйста, выберите период')
      return
    }

    console.log('Генерация карточки клиента:', {
      clientId: selectedClientId,
      fromDate: cardFormData.fromDate,
      toDate: cardFormData.toDate,
      dateType: cardFormData.dateType,
      contractId: cardFormData.contractId || 'не выбран',
    })

    try {
      setGeneratingCard(true)
      const blob = await clientsApi.generateCard(
        selectedClientId,
        cardFormData.fromDate,
        cardFormData.toDate,
        cardFormData.dateType,
        cardFormData.contractId ? Number(cardFormData.contractId) : undefined
      )
      
      console.log('Файл получен, размер:', blob.size, 'байт')
      
      if (blob.size === 0) {
        throw new Error('Получен пустой файл')
      }
      
      // Создаем ссылку для скачивания
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `Карточка_клиента_${selectedClientId}_${cardFormData.fromDate}_${cardFormData.toDate}.xlsx`
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
      
      setIsModalOpen(false)
      setCardFormData({
        fromDate: '',
        toDate: '',
        contractId: '',
        dateType: 'date_admission',
      })
      alert('Карточка клиента успешно сгенерирована')
    } catch (err: any) {
      console.error('Ошибка генерации карточки:', err)
      console.error('Детали ошибки:', {
        message: err?.message,
        stack: err?.stack,
        name: err?.name,
      })
      alert(err?.message || 'Не удалось сгенерировать карточку клиента. Проверьте консоль для деталей.')
    } finally {
      setGeneratingCard(false)
    }
  }

  const columns = [
    { key: 'number', label: '№' },
    { key: 'client', label: 'Клиент', searchable: true },
    { key: 'address', label: 'Адрес', searchable: true },
    { key: 'type0', label: 'Типа 0', searchable: true },
    { key: 'type1', label: 'Типа 1', searchable: true },
    { key: 'creditLine', label: 'Кредитная линия', searchable: true },
    { key: 'actions', label: '' },
  ]

  const getClientTypeLabel = (type: number) => {
    const types: { [key: number]: string } = {
      0: 'ИП',
      1: 'ООО',
      2: 'Физ. лицо',
    }
    return types[type] || String(type)
  }

  // Преобразуем все клиенты в формат для таблицы (ДО фильтрации и пагинации)
  const allTableData = clients.map((item, index) => ({
    number: index + 1, // Номер будет пересчитан в Table с учетом пагинации
    client: item.Name || item.FullName || '',
    address: item.Address || '',
    type0: item.ClientType === 0 ? '1' : '0',
    type1: item.ClientType === 1 ? '1' : '0',
    creditLine: item.Credit !== null && item.Credit !== undefined ? item.Credit.toFixed(2) : '0.00',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => navigate(`/clients/edit/${item.ID}`)}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button 
          className="action-button delete" 
          onClick={() => handleDelete(item.ID)}
          title="Удалить"
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
        <button 
          className="action-button kk" 
          onClick={() => {
            setSelectedClientId(item.ID)
            setIsModalOpen(true)
            loadContracts(item.ID)
          }} 
          title="КК"
        >
          <img src="/kk.svg" alt="КК" />
        </button>
      </div>
    ),
  }))

  // Передаем ВСЕ данные в Table, он сам отфильтрует по всем данным и применит пагинацию
  const data = allTableData
  // Общее количество страниц будет пересчитано на основе отфильтрованных данных
  // Но так как Table не возвращает количество отфильтрованных записей, используем все данные
  // В будущем можно улучшить, добавив callback для получения количества отфильтрованных записей
  const totalPages = Math.ceil(allTableData.length / itemsPerPage)

  if (loading) {
    return (
      <div className="clients-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="clients-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="clients-page">
      <div className="clients-header">
        <h1 className="clients-title">Клиенты</h1>
        <div style={{ display: 'flex', gap: '10px' }}>
          <input
            ref={fileInputClientsRef}
            type="file"
            accept=".json"
            style={{ display: 'none' }}
            onChange={handleUploadClientsJson}
            disabled={uploadingClients}
          />
          <button
            className="header-button"
            onClick={() => fileInputClientsRef.current?.click()}
            disabled={uploadingClients}
          >
            {uploadingClients ? 'Загрузка...' : 'Создать клиента из JSON'}
          </button>
          <input
            ref={fileInputContractsRef}
            type="file"
            accept=".json"
            style={{ display: 'none' }}
            onChange={handleUploadContractsJson}
            disabled={uploadingContracts}
          />
          <button
            className="header-button"
            onClick={() => fileInputContractsRef.current?.click()}
            disabled={uploadingContracts}
          >
            {uploadingContracts ? 'Загрузка...' : 'Создать договор из JSON'}
          </button>
          <button className="header-button primary" onClick={() => navigate('/clients/create')}>
            Добавить +
          </button>
        </div>
      </div>

      <div className="clients-table-wrapper">
        <Table 
          columns={columns} 
          data={data} 
          selectable={false}
          itemsPerPage={itemsPerPage}
          currentPage={currentPage}
          onPageChange={setCurrentPage}
        />
      </div>

      {totalPages > 1 && (
        <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
      )}

      <Modal 
        isOpen={isModalOpen} 
        onClose={() => {
          setIsModalOpen(false)
          setSelectedClientId(null)
          setCardFormData({
            fromDate: '',
            toDate: '',
            contractId: '',
            dateType: 'date_admission',
          })
        }} 
        title="Карточка клиента за период"
      >
        <div className="client-card-modal">
          <div className="form-group">
            <label className="form-label">Период</label>
            <DateRange 
              label="" 
              fromDate={cardFormData.fromDate}
              toDate={cardFormData.toDate}
              onChange={(fromDate, toDate) => {
                setCardFormData({ ...cardFormData, fromDate, toDate })
              }}
              required
            />
          </div>
          <div className="form-group">
            <label className="form-label">Выберите договор</label>
            <select 
              className="form-input"
              value={cardFormData.contractId}
              onChange={(e) => setCardFormData({ ...cardFormData, contractId: e.target.value })}
              disabled={loadingContracts}
            >
              <option value="">Все договоры</option>
              {contracts.map((contract) => (
                <option key={contract.ID} value={contract.ID}>
                  {contract.Name || `Договор №${contract.ID}`}
                </option>
              ))}
            </select>
          </div>
          <div className="form-radio-group">
            <label className="form-radio-label">
              <input 
                type="radio" 
                name="dateType" 
                value="date_admission" 
                checked={cardFormData.dateType === 'date_admission'}
                onChange={(e) => setCardFormData({ ...cardFormData, dateType: e.target.value as 'date_admission' | 'date_shipment' })}
              />
              <span>По дате приёма</span>
            </label>
            <label className="form-radio-label">
              <input 
                type="radio" 
                name="dateType" 
                value="date_shipment"
                checked={cardFormData.dateType === 'date_shipment'}
                onChange={(e) => setCardFormData({ ...cardFormData, dateType: e.target.value as 'date_admission' | 'date_shipment' })}
              />
              <span>По дате отгрузки</span>
            </label>
          </div>
          <button 
            className="form-button full-width" 
            onClick={handleGenerateCard}
            disabled={generatingCard || !cardFormData.fromDate || !cardFormData.toDate}
          >
            {generatingCard ? 'Генерация...' : 'Создать'}
          </button>
        </div>
      </Modal>
    </div>
  )
}


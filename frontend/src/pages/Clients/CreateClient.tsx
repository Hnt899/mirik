import { useState, useEffect } from 'react'
import { useParams, useNavigate, useSearchParams } from 'react-router-dom'
import Tabs from '../../components/Tabs/Tabs'
import Table from '../../components/Table/Table'
import Modal from '../../components/Modal/Modal'
import DateInput from '../../components/DateInput/DateInput'
import { clientsApi, contractsApi, paymentsApi, Client, Contract, Payment } from '../../api'
import { territorialGroupsApi, type TerritorialGroup } from '../../api/territorialGroups'
import '../../components/Form/Form.css'
import ClientInfoTab from './tabs/ClientInfoTab'
import LegalAddressTab from './tabs/LegalAddressTab'
import ConsigneeAddressTab from './tabs/ConsigneeAddressTab'
import ManagerInfoTab from './tabs/ManagerInfoTab'
import BankInfoTab from './tabs/BankInfoTab'
import BalancesTab from './tabs/BalancesTab'
import './CreateClient.css'

export default function CreateClient() {
  const { id } = useParams<{ id?: string }>()
  const navigate = useNavigate()
  const [searchParams, setSearchParams] = useSearchParams()
  const isEditMode = !!id

  const [topActiveTab, setTopActiveTab] = useState('contracts')
  const [bottomActiveTab, setBottomActiveTab] = useState('client-info')
  const [clientData, setClientData] = useState<Client | null>(null)
  const [contracts, setContracts] = useState<Contract[]>([])
  const [payments, setPayments] = useState<Payment[]>([])
  const [territorialGroups, setTerritorialGroups] = useState<TerritorialGroup[]>([])

  // Инициализируем loading как true только в режиме редактирования
  const [loading, setLoading] = useState(isEditMode)
  const [error, setError] = useState<string | null>(null)
  const [isContractModalOpen, setIsContractModalOpen] = useState(false)
  const [isPaymentModalOpen, setIsPaymentModalOpen] = useState(false)
  const [savingContract, setSavingContract] = useState(false)
  const [savingPayment, setSavingPayment] = useState(false)
  const [editingContractId, setEditingContractId] = useState<number | null>(null)
  const [editingPaymentId, setEditingPaymentId] = useState<number | null>(null)

  // Загружаем территориальные группы
  useEffect(() => {
    const loadTerritorialGroups = async () => {
      try {
        const data = await territorialGroupsApi.getAll()
        // Убеждаемся, что data - это массив
        setTerritorialGroups(Array.isArray(data) ? data : [])
      } catch (err) {
        console.error('Ошибка загрузки территориальных групп:', err)
        // В случае ошибки устанавливаем пустой массив
        setTerritorialGroups([])
      }
    }
    loadTerritorialGroups()
  }, [])

  // Загружаем данные клиента, договоры и платежи
  useEffect(() => {
    if (isEditMode && id) {
      const loadData = async () => {
        try {
          setLoading(true)
          setError(null)
          
          const [client, clientContracts, clientPayments] = await Promise.all([
            clientsApi.getById(Number(id)),
            contractsApi.getByClientId(Number(id)).catch(err => {
              console.warn('Ошибка загрузки договоров:', err)
              return []
            }),
            paymentsApi.getByClientId(Number(id)).catch(err => {
              console.warn('Ошибка загрузки платежей:', err)
              return []
            }),
          ])
          
          setClientData(client)
          setContracts(clientContracts)
          setPayments(clientPayments)
          
          // Проверяем, есть ли параметр editContract в URL для автоматического открытия модалки
          const editContractId = searchParams.get('editContract')
          if (editContractId) {
            const contractId = Number(editContractId)
            const contract = clientContracts.find(c => c.ID === contractId)
            if (contract) {
              setEditingContractId(contractId)
              setContractFormData({
                Name: contract.Name || '',
                DateStart: contract.DateStart || '',
                DateEnd: contract.DateEnd || '',
                Cash: contract.Cash || 0,
                SummaryCash: contract.SummaryCash || 0,
              })
              setIsContractModalOpen(true)
              // Убираем параметр из URL
              searchParams.delete('editContract')
              setSearchParams(searchParams)
            }
          }
        } catch (err: any) {
          console.error('Ошибка загрузки данных клиента:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные клиента'
          setError(errorMessage)
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id, searchParams, setSearchParams])

  const topTabs = [
    { id: 'contracts', label: 'Договоры' },
    { id: 'payments', label: 'Платежи' },
  ]

  const bottomTabs = [
    { id: 'client-info', label: 'Информация о клиенте' },
    { id: 'legal-address', label: 'Юридический адрес' },
    { id: 'consignee-address', label: 'Адрес грузополучателя' },
    { id: 'manager-info', label: 'Информация о руководителе' },
    { id: 'bank-info', label: 'Информация о банке и ЭДО' },
    { id: 'balances', label: 'Остатки' },
  ]

  const formatDate = (dateStr?: string) => {
    if (!dateStr) return '(не задано)'
    try {
      const date = new Date(dateStr)
      return date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
    } catch {
      return dateStr
    }
  }

  const contractsColumns = [
    { key: 'number', label: '№' },
    { key: 'contractNumber', label: 'Номер' },
    { key: 'dateStart', label: 'Дата начала' },
    { key: 'dateEnd', label: 'Дата окончания' },
    { key: 'name', label: 'Название договора' },
    { key: 'sum', label: 'Сумма' },
    { key: 'debt', label: 'Долг' },
    { key: 'actions', label: '' },
  ]

  const paymentsColumns = [
    { key: 'number', label: '№' },
    { key: 'date', label: 'Дата' },
    { key: 'documentNumber', label: '№ документа' },
    { key: 'sum', label: 'Сумма' },
    { key: 'status', label: 'Статус' },
    { key: 'contract', label: 'Договор' },
    { key: 'comment', label: 'Комментарий' },
    { key: 'relatesToOrders', label: 'Относится к заказам' },
    { key: 'actions', label: '' },
  ]

  const contractsData = contracts.map((contract, index) => ({
    number: index + 1,
    contractNumber: contract.ID || '',
    dateStart: formatDate(contract.DateStart),
    dateEnd: formatDate(contract.DateEnd),
    name: contract.Name || '(не задано)',
    sum: contract.SummaryCash !== null && contract.SummaryCash !== undefined ? contract.SummaryCash.toFixed(2) : '(не задано)',
    debt: contract.Debt !== null && contract.Debt !== undefined ? contract.Debt.toFixed(2) : '0.00',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => {
            setEditingContractId(contract.ID)
            setContractFormData({
              Name: contract.Name || '',
              DateStart: contract.DateStart || '',
              DateEnd: contract.DateEnd || '',
              Cash: contract.Cash || 0,
              SummaryCash: contract.SummaryCash || 0,
            })
            setIsContractModalOpen(true)
          }}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button 
          className="action-button delete" 
          title="Удалить"
          onClick={async (e) => {
            e.stopPropagation()
            if (window.confirm('Вы уверены, что хотите удалить этот договор?')) {
              try {
                await contractsApi.delete(contract.ID)
                const updatedContracts = await contractsApi.getByClientId(Number(id))
                setContracts(updatedContracts)
                alert('Договор успешно удален')
              } catch (err: any) {
                console.error('Ошибка удаления договора:', err)
                alert(err?.message || 'Не удалось удалить договор')
              }
            }
          }}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
        <button 
          className="action-button w-button"
          onClick={async () => {
            try {
              const blob = await contractsApi.exportWord(contract.ID)
              const url = window.URL.createObjectURL(blob)
              const a = document.createElement('a')
              a.href = url
              a.download = `Договор_${contract.ID}.docx`
              document.body.appendChild(a)
              a.click()
              document.body.removeChild(a)
              window.URL.revokeObjectURL(url)
            } catch (err: any) {
              console.error('Ошибка экспорта договора в Word:', err)
              alert(err?.message || 'Не удалось экспортировать договор в Word')
            }
          }}
          title="Экспорт договора в Word"
        >
          W
        </button>
      </div>
    ),
  }))

  const paymentsData = payments.map((payment, index) => ({
    number: index + 1,
    date: formatDate(payment.Date),
    documentNumber: payment.Number || '',
    sum: payment.Sum !== null && payment.Sum !== undefined ? payment.Sum.toFixed(2) : '0.00',
    status: payment.Status !== null && payment.Status !== undefined ? String(payment.Status) : '0',
    contract: payment.ContractID || '',
    comment: payment.Comment || '',
    relatesToOrders: payment.OrderID ? String(payment.OrderID) : 'Нет заказов',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          onClick={() => {
            setEditingPaymentId(payment.ID)
            setPaymentFormData({
              Date: payment.Date || '',
              Number: payment.Number || '',
              Sum: payment.Sum || 0,
              Status: payment.Status || 0,
              Type: payment.Type || 0,
              ContractID: payment.ContractID,
              Comment: payment.Comment || '',
            })
            setIsPaymentModalOpen(true)
          }}
          title="Редактировать"
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button 
          className="action-button delete" 
          title="Удалить"
          onClick={async (e) => {
            e.stopPropagation()
            if (window.confirm('Вы уверены, что хотите удалить этот платеж?')) {
              try {
                await paymentsApi.delete(payment.ID)
                const updatedPayments = await paymentsApi.getByClientId(Number(id))
                setPayments(updatedPayments)
                alert('Платеж успешно удален')
              } catch (err: any) {
                console.error('Ошибка удаления платежа:', err)
                alert(err?.message || 'Не удалось удалить платеж')
              }
            }
          }}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  const totalSum = contracts.reduce((sum, contract) => {
    return sum + (contract.SummaryCash || 0)
  }, 0)

  const [contractFormData, setContractFormData] = useState({
    Name: '',
    DateStart: '',
    DateEnd: '',
    Cash: 0,
    SummaryCash: 0,
  })

  const [paymentFormData, setPaymentFormData] = useState({
    Date: '',
    Number: '',
    Sum: 0,
    Status: 0,
    Type: 0,
    ContractID: undefined as number | undefined,
    Comment: '',
  })

  const handleAddContract = async () => {
    if (!id) return
    
    try {
      setSavingContract(true)
      
      if (editingContractId) {
        // Редактирование существующего договора
        console.log('🔵 Редактирование договора ID:', editingContractId, 'Данные:', contractFormData)
        const result = await contractsApi.update(editingContractId, {
          Name: contractFormData.Name,
          DateStart: contractFormData.DateStart,
          DateEnd: contractFormData.DateEnd,
          Cash: contractFormData.Cash,
          SummaryCash: contractFormData.SummaryCash,
        })
        console.log('🟢 Результат обновления договора:', result)
        alert('Договор успешно обновлен')
      } else {
        // Создание нового договора
        await contractsApi.create({
          ClientID: Number(id),
          Name: contractFormData.Name,
          DateStart: contractFormData.DateStart,
          DateEnd: contractFormData.DateEnd,
          Cash: contractFormData.Cash,
          SummaryCash: contractFormData.SummaryCash,
        })
        alert('Договор успешно создан')
      }
      
      // Обновляем список договоров
      const updatedContracts = await contractsApi.getByClientId(Number(id))
      console.log('🟢 Обновленный список договоров:', updatedContracts)
      setContracts(updatedContracts)
      
      setIsContractModalOpen(false)
      setEditingContractId(null)
      setContractFormData({
        Name: '',
        DateStart: '',
        DateEnd: '',
        Cash: 0,
        SummaryCash: 0,
      })
    } catch (err: any) {
      console.error('Ошибка сохранения договора:', err)
      alert(err?.message || 'Не удалось сохранить договор')
    } finally {
      setSavingContract(false)
    }
  }

  const handleAddPayment = async () => {
    if (!id) return
    
    try {
      setSavingPayment(true)
      
      if (editingPaymentId) {
        // Редактирование существующего платежа
        console.log('🔵 Редактирование платежа ID:', editingPaymentId, 'Данные:', paymentFormData)
        const result = await paymentsApi.update(editingPaymentId, {
          Date: paymentFormData.Date,
          Number: paymentFormData.Number,
          Sum: paymentFormData.Sum,
          Status: paymentFormData.Status,
          Type: paymentFormData.Type,
          ContractID: paymentFormData.ContractID,
          Comment: paymentFormData.Comment,
        })
        console.log('🟢 Результат обновления платежа:', result)
        alert('Платеж успешно обновлен')
      } else {
        // Создание нового платежа
        await paymentsApi.create({
          ClientID: Number(id),
          Date: paymentFormData.Date,
          Number: paymentFormData.Number,
          Sum: paymentFormData.Sum,
          Status: paymentFormData.Status,
          Type: paymentFormData.Type,
          ContractID: paymentFormData.ContractID,
          Comment: paymentFormData.Comment,
        })
        alert('Платеж успешно создан')
      }
      
      // Обновляем список платежей
      const updatedPayments = await paymentsApi.getByClientId(Number(id))
      console.log('🟢 Обновленный список платежей:', updatedPayments)
      setPayments(updatedPayments)
      
      setIsPaymentModalOpen(false)
      setEditingPaymentId(null)
      setPaymentFormData({
        Date: '',
        Number: '',
        Sum: 0,
        Status: 0,
        Type: 0,
        ContractID: undefined,
        Comment: '',
      })
    } catch (err: any) {
      console.error('Ошибка создания платежа:', err)
      alert(err?.message || 'Не удалось создать платеж')
    } finally {
      setSavingPayment(false)
    }
  }

  if (loading) {
    return (
      <div className="create-client-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="create-client-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="edit-client-page">
      <h1 className="edit-client-title">
        {isEditMode && clientData ? `Редактировать карточку клиента: ${clientData.Name || clientData.FullName || ''}` : 'Добавить клиента'}
      </h1>
      
      {isEditMode && (
        <div className="top-table-wrapper">
          <div className="edit-client-top-section">
            <Tabs tabs={topTabs} activeTab={topActiveTab} onTabChange={setTopActiveTab} />
            <div className="top-actions">
              {topActiveTab === 'contracts' && (
                <button className="add-button-link" onClick={() => {
                  setEditingContractId(null)
                  setContractFormData({
                    Name: '',
                    DateStart: '',
                    DateEnd: '',
                    Cash: 0,
                    SummaryCash: 0,
                  })
                  setIsContractModalOpen(true)
                }}>
                  Добавить договор <span className="add-button-plus">+</span>
                </button>
              )}
              {topActiveTab === 'payments' && (
                <button className="add-button-link" onClick={() => {
                  setEditingPaymentId(null)
                  setPaymentFormData({
                    Date: '',
                    Number: '',
                    Sum: 0,
                    Status: 0,
                    Type: 0,
                    ContractID: undefined,
                    Comment: '',
                  })
                  setIsPaymentModalOpen(true)
                }}>
                  Добавить платеж <span className="add-button-plus">+</span>
                </button>
              )}
            </div>
          </div>
          <div className="top-table-content">
            {topActiveTab === 'contracts' && (
              <>
                <Table columns={contractsColumns} data={contractsData} selectable={false} />
                {contracts.length > 0 && (
                  <div style={{ marginTop: '20px', textAlign: 'right', fontSize: '18px', fontWeight: 'bold' }}>
                    Итого: {totalSum.toFixed(2)}
                  </div>
                )}
              </>
            )}
            {topActiveTab === 'payments' && (
              <Table columns={paymentsColumns} data={paymentsData} selectable={false} />
            )}
          </div>
        </div>
      )}

      <div className="edit-client-bottom-tabs-wrapper">
        <Tabs tabs={bottomTabs} activeTab={bottomActiveTab} onTabChange={setBottomActiveTab} />
      </div>
      <div className="edit-client-bottom-content-wrapper">
        {bottomActiveTab === 'client-info' && (
          <ClientInfoTab 
            clientData={clientData} 
            territorialGroups={territorialGroups}
            isEditMode={isEditMode}
            onSave={async (data) => {
              try {
                if (isEditMode && id) {
                  await clientsApi.update(Number(id), data)
                  const updated = await clientsApi.getById(Number(id))
                  setClientData(updated)
                  alert('Клиент успешно обновлен')
                } else {
                  const result = await clientsApi.create(data)
                  if (result && result.data && result.data.ID) {
                    alert('Клиент успешно создан')
                    navigate(`/clients/edit/${result.data.ID}`)
                  } else {
                    console.error('Неожиданный формат ответа при создании клиента:', result)
                    alert('Клиент создан, но произошла ошибка при переходе к редактированию. Обновите страницу.')
                  }
                }
              } catch (err: any) {
                console.error('Ошибка сохранения клиента:', err)
                const errorMessage = err?.message || err?.response?.data?.message || 'Не удалось сохранить клиента'
                alert(errorMessage)
                throw err
              }
            }}
          />
        )}
        {bottomActiveTab === 'legal-address' && (
          <LegalAddressTab 
            addressData={clientData?.LegalAddress}
            isEditMode={isEditMode}
            onSave={async (data) => {
              if (isEditMode && id && clientData) {
                await clientsApi.update(Number(id), { LegalAddress: data })
                const updated = await clientsApi.getById(Number(id))
                setClientData(updated)
                alert('Адрес успешно обновлен')
              }
            }}
          />
        )}
        {bottomActiveTab === 'consignee-address' && (
          <ConsigneeAddressTab 
            addressData={clientData?.DeliveryAddressEntity}
            isEditMode={isEditMode}
            onSave={async (data) => {
              if (isEditMode && id && clientData) {
                await clientsApi.update(Number(id), { DeliveryAddressEntity: data })
                const updated = await clientsApi.getById(Number(id))
                setClientData(updated)
                alert('Адрес успешно обновлен')
              }
            }}
          />
        )}
        {bottomActiveTab === 'manager-info' && (
          <ManagerInfoTab 
            clientData={clientData}
            isEditMode={isEditMode}
            onSave={async (data) => {
              if (isEditMode && id) {
                await clientsApi.update(Number(id), data)
                const updated = await clientsApi.getById(Number(id))
                setClientData(updated)
                alert('Информация о руководителе успешно обновлена')
              }
            }}
          />
        )}
        {bottomActiveTab === 'bank-info' && (
          <BankInfoTab 
            clientData={clientData}
            isEditMode={isEditMode}
            onSave={async (data) => {
              if (isEditMode && id) {
                await clientsApi.update(Number(id), data)
                const updated = await clientsApi.getById(Number(id))
                setClientData(updated)
                alert('Информация о банке успешно обновлена')
              }
            }}
          />
        )}
        {bottomActiveTab === 'balances' && (
          <BalancesTab 
            clientData={clientData}
            isEditMode={isEditMode}
            onSave={async (data) => {
              if (isEditMode && id) {
                await clientsApi.update(Number(id), data)
                const updated = await clientsApi.getById(Number(id))
                setClientData(updated)
                alert('Остатки успешно обновлены')
              }
            }}
          />
        )}
      </div>

      {/* Модальное окно для добавления договора */}
      <Modal
        isOpen={isContractModalOpen}
        onClose={() => {
          setIsContractModalOpen(false)
          setEditingContractId(null)
        }}
        title={editingContractId ? "Редактировать договор" : "Добавить договор"}
      >
        <div className="form-grid-2">
          <div className="form-group">
            <label className="form-label">Название договора</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите название"
              value={contractFormData.Name}
              onChange={(e) => setContractFormData({ ...contractFormData, Name: e.target.value })}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Дата начала</label>
            <DateInput
              value={contractFormData.DateStart}
              onChange={(value) => setContractFormData({ ...contractFormData, DateStart: value })}
              placeholder="Выберите дату"
            />
          </div>
          <div className="form-group">
            <label className="form-label">Дата окончания</label>
            <DateInput
              value={contractFormData.DateEnd}
              onChange={(value) => setContractFormData({ ...contractFormData, DateEnd: value })}
              placeholder="Выберите дату"
            />
          </div>
          <div className="form-group">
            <label className="form-label">Нал/безнал</label>
            <select
              className="form-input"
              value={contractFormData.Cash}
              onChange={(e) => setContractFormData({ ...contractFormData, Cash: Number(e.target.value) })}
            >
              <option value="0">НАЛ</option>
              <option value="1">БЕЗНАЛ</option>
            </select>
          </div>
          <div className="form-group">
            <label className="form-label">Сумма</label>
            <input
              type="number"
              className="form-input"
              placeholder="Введите сумму"
              value={contractFormData.SummaryCash}
              onChange={(e) => setContractFormData({ ...contractFormData, SummaryCash: parseFloat(e.target.value) || 0 })}
            />
          </div>
        </div>
        <div style={{ marginTop: '20px', display: 'flex', gap: '10px', justifyContent: 'flex-end' }}>
          <button
            className="form-button"
            onClick={() => setIsContractModalOpen(false)}
            style={{ background: '#ccc', color: '#333' }}
          >
            Отмена
          </button>
          <button
            className="form-button"
            onClick={handleAddContract}
            disabled={savingContract}
          >
            {savingContract ? 'Сохранение...' : (editingContractId ? 'Сохранить' : 'Добавить')}
          </button>
        </div>
      </Modal>

      {/* Модальное окно для добавления платежа */}
      <Modal
        isOpen={isPaymentModalOpen}
        onClose={() => {
          setIsPaymentModalOpen(false)
          setEditingPaymentId(null)
        }}
        title={editingPaymentId ? "Редактировать платеж" : "Добавить платеж"}
      >
        <div className="form-grid-2">
          <div className="form-group">
            <label className="form-label">Дата</label>
            <DateInput
              value={paymentFormData.Date}
              onChange={(value) => setPaymentFormData({ ...paymentFormData, Date: value })}
              placeholder="Выберите дату"
              required
            />
          </div>
          <div className="form-group">
            <label className="form-label">№ документа</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите номер документа"
              value={paymentFormData.Number}
              onChange={(e) => setPaymentFormData({ ...paymentFormData, Number: e.target.value })}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Сумма</label>
            <input
              type="number"
              className="form-input"
              placeholder="Введите сумму"
              value={paymentFormData.Sum}
              onChange={(e) => setPaymentFormData({ ...paymentFormData, Sum: parseFloat(e.target.value) || 0 })}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Тип</label>
            <select
              className="form-input"
              value={paymentFormData.Type}
              onChange={(e) => setPaymentFormData({ ...paymentFormData, Type: Number(e.target.value) })}
            >
              <option value="0">НАЛ</option>
              <option value="1">БЕЗНАЛ</option>
            </select>
          </div>
          <div className="form-group">
            <label className="form-label">Статус</label>
            <input
              type="number"
              className="form-input"
              placeholder="Введите статус"
              value={paymentFormData.Status}
              onChange={(e) => setPaymentFormData({ ...paymentFormData, Status: Number(e.target.value) || 0 })}
            />
          </div>
          <div className="form-group">
            <label className="form-label">Договор</label>
            <select
              className="form-input"
              value={paymentFormData.ContractID || ''}
              onChange={(e) => setPaymentFormData({ ...paymentFormData, ContractID: e.target.value ? Number(e.target.value) : undefined })}
            >
              <option value="">Выбрать</option>
              {contracts.map((contract) => (
                <option key={contract.ID} value={contract.ID}>
                  {contract.Name || `Договор №${contract.ID}`}
                </option>
              ))}
            </select>
          </div>
          <div className="form-group full-width">
            <label className="form-label">Комментарий</label>
            <input
              type="text"
              className="form-input"
              placeholder="Введите комментарий"
              value={paymentFormData.Comment}
              onChange={(e) => setPaymentFormData({ ...paymentFormData, Comment: e.target.value })}
            />
          </div>
        </div>
        <div style={{ marginTop: '20px', display: 'flex', gap: '10px', justifyContent: 'flex-end' }}>
          <button
            className="form-button"
            onClick={() => {
              setIsPaymentModalOpen(false)
              setEditingPaymentId(null)
            }}
            style={{ background: '#ccc', color: '#333' }}
          >
            Отмена
          </button>
          <button
            className="form-button"
            onClick={handleAddPayment}
            disabled={savingPayment || !paymentFormData.Date}
          >
            {savingPayment ? 'Сохранение...' : (editingPaymentId ? 'Сохранить' : 'Добавить')}
          </button>
        </div>
      </Modal>
    </div>
  )
}


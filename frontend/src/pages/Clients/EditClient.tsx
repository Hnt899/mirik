import { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import Tabs from '../../components/Tabs/Tabs'
import Table from '../../components/Table/Table'
import ClientInfoTab from './tabs/ClientInfoTab'
import LegalAddressTab from './tabs/LegalAddressTab'
import ConsigneeAddressTab from './tabs/ConsigneeAddressTab'
import ManagerInfoTab from './tabs/ManagerInfoTab'
import BankInfoTab from './tabs/BankInfoTab'
import BalancesTab from './tabs/BalancesTab'
import { clientsApi, Client, contractsApi, paymentsApi } from '../../api'
import { territorialGroupsApi, type TerritorialGroup } from '../../api/territorialGroups'
import './EditClient.css'

export default function EditClient() {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [topActiveTab, setTopActiveTab] = useState('contracts')
  const [bottomActiveTab, setBottomActiveTab] = useState('client-info')
  const [clientData, setClientData] = useState<Client | null>(null)
  const [territorialGroups, setTerritorialGroups] = useState<TerritorialGroup[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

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

  const contractsColumns = [
    { key: 'number', label: '№' },
    { key: 'startDate', label: 'Дата начала' },
    { key: 'endDate', label: 'Дата окончания' },
    { key: 'name', label: 'Название договора' },
    { key: 'amount', label: 'Сумма' },
    { key: 'debt', label: 'Долг' },
    { key: 'actions', label: '' },
  ]

  const contractsData = Array.from({ length: 7 }, (_, i) => ({
    number: i + 1,
    startDate: 'Дата',
    endDate: 'Дата',
    name: 'Название',
    amount: 'Сумма',
    debt: 'Долг',
    actions: (
      <div className="table-actions">
        <button className="action-button edit" title="Редактировать">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M11.333 2a2.667 2.667 0 0 1 3.777 3.777L5.11 15.777 1.333 16l.223-3.777L11.333 2z" stroke="currentColor" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        </button>
        <button className="action-button delete" title="Удалить">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M2 4h12M6 4V2a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v2m2 0v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4h8z" stroke="currentColor" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        </button>
        <button 
          className="action-button w-button"
          onClick={async () => {
            if (!id) return
            
            const fromDate = prompt('Введите начальную дату (YYYY-MM-DD):', new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0])
            if (!fromDate) return
            
            const toDate = prompt('Введите конечную дату (YYYY-MM-DD):', new Date().toISOString().split('T')[0])
            if (!toDate) return
            
            try {
              const blob = await clientsApi.exportWord(Number(id), fromDate, toDate)
              const url = window.URL.createObjectURL(blob)
              const a = document.createElement('a')
              a.href = url
              a.download = `Заказы_клиента_${id}_${fromDate}_${toDate}.docx`
              document.body.appendChild(a)
              a.click()
              document.body.removeChild(a)
              window.URL.revokeObjectURL(url)
            } catch (err: any) {
              console.error('Ошибка экспорта Word:', err)
              alert(err?.message || 'Не удалось экспортировать в Word')
            }
          }}
        >
          W
        </button>
      </div>
    ),
  }))

  const paymentsColumns = [
    { key: 'number', label: '№' },
    { key: 'startDate', label: 'Дата начала', searchable: true },
    { key: 'docNumber', label: '№ документа', searchable: true },
    { key: 'amount', label: 'Сумма', searchable: true },
    { key: 'status', label: 'Статус', searchable: true },
    { key: 'contract', label: 'Договор', searchable: true },
    { key: 'comment', label: 'Комментарий', searchable: true },
    { key: 'relatedOrders', label: 'Относится к заказам', searchable: true },
    { key: 'actions', label: '' },
  ]

  const paymentsData = Array.from({ length: 8 }, (_, i) => ({
    number: i + 1,
    startDate: 'Дата',
    docNumber: 'Номер',
    amount: 'Сумма',
    status: 'Статус',
    contract: 'Договор',
    comment: 'Комментарий',
    relatedOrders: 'Номер заказа',
    actions: (
      <div className="table-actions">
        <button className="action-button edit" title="Редактировать">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M11.333 2a2.667 2.667 0 0 1 3.777 3.777L5.11 15.777 1.333 16l.223-3.777L11.333 2z" stroke="currentColor" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        </button>
        <button className="action-button delete" title="Удалить">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M2 4h12M6 4V2a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v2m2 0v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4h8z" stroke="currentColor" strokeWidth="1.5" fill="none" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        </button>
      </div>
    ),
  }))

  // Загружаем данные клиента и территориальных групп
  useEffect(() => {
    const loadData = async () => {
      if (!id) {
        setError('ID клиента не указан')
        setLoading(false)
        return
      }

      try {
        setLoading(true)
        setError(null)

        const [clientResponse, groupsResponse] = await Promise.all([
          clientsApi.getById(Number(id)),
          territorialGroupsApi.getAll(),
        ])

        setClientData(clientResponse)
        setTerritorialGroups(groupsResponse)
      } catch (err: any) {
        console.error('Ошибка загрузки данных клиента:', err)
        setError(err.message || 'Не удалось загрузить данные клиента')
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [id])

  // Функция сохранения данных клиента
  const handleSaveClientInfo = async (data: any) => {
    if (!id) return

    try {
      const response = await clientsApi.update(Number(id), data)
      if (response.success) {
        // Обновляем локальные данные
        const updatedClient = await clientsApi.getById(Number(id))
        setClientData(updatedClient)
        alert('Данные клиента успешно сохранены')
      } else {
        throw new Error(response.message || 'Ошибка сохранения')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения данных клиента:', err)
      throw err
    }
  }

  // Функция сохранения юридического адреса
  const handleSaveLegalAddress = async (data: any) => {
    if (!id) return

    try {
      const response = await clientsApi.update(Number(id), { LegalAddress: data })
      if (response.success) {
        const updatedClient = await clientsApi.getById(Number(id))
        setClientData(updatedClient)
        alert('Юридический адрес успешно сохранен')
      } else {
        throw new Error(response.message || 'Ошибка сохранения')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения юридического адреса:', err)
      throw err
    }
  }

  // Функция сохранения адреса грузополучателя
  const handleSaveConsigneeAddress = async (data: any) => {
    if (!id) return

    try {
      const response = await clientsApi.update(Number(id), { DeliveryAddressEntity: data })
      if (response.success) {
        const updatedClient = await clientsApi.getById(Number(id))
        setClientData(updatedClient)
        alert('Адрес грузополучателя успешно сохранен')
      } else {
        throw new Error(response.message || 'Ошибка сохранения')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения адреса грузополучателя:', err)
      throw err
    }
  }

  // Функция сохранения информации о руководителе
  const handleSaveManagerInfo = async (data: any) => {
    if (!id) return

    try {
      const response = await clientsApi.update(Number(id), data)
      if (response.success) {
        const updatedClient = await clientsApi.getById(Number(id))
        setClientData(updatedClient)
        alert('Информация о руководителе успешно сохранена')
      } else {
        throw new Error(response.message || 'Ошибка сохранения')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения информации о руководителе:', err)
      throw err
    }
  }

  // Функция сохранения информации о банке
  const handleSaveBankInfo = async (data: any) => {
    if (!id) return

    try {
      const response = await clientsApi.update(Number(id), data)
      if (response.success) {
        const updatedClient = await clientsApi.getById(Number(id))
        setClientData(updatedClient)
        alert('Информация о банке успешно сохранена')
      } else {
        throw new Error(response.message || 'Ошибка сохранения')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения информации о банке:', err)
      throw err
    }
  }

  // Функция сохранения остатков
  const handleSaveBalances = async (data: any) => {
    if (!id) return

    try {
      const response = await clientsApi.update(Number(id), data)
      if (response.success) {
        const updatedClient = await clientsApi.getById(Number(id))
        setClientData(updatedClient)
        alert('Остатки успешно сохранены')
      } else {
        throw new Error(response.message || 'Ошибка сохранения')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения остатков:', err)
      throw err
    }
  }

  if (loading) {
    return (
      <div className="edit-client-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="edit-client-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  if (!clientData) {
    return (
      <div className="edit-client-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Клиент не найден</div>
      </div>
    )
  }

  const clientDisplayName = clientData.FullName || clientData.Name || 'Клиент'

  return (
    <div className="edit-client-page">
      <h1 className="edit-client-title">Редактировать карточку клиента: {clientDisplayName}</h1>
      
      <div className="top-table-wrapper">
        <div className="edit-client-top-section">
          <Tabs tabs={topTabs} activeTab={topActiveTab} onTabChange={setTopActiveTab} />
          <div className="top-actions">
            {topActiveTab === 'contracts' && (
              <button className="add-button-link" onClick={() => {}}>
                Добавить договор <span className="add-button-plus">+</span>
              </button>
            )}
            {topActiveTab === 'payments' && (
              <button className="add-button-link" onClick={() => {}}>
                Добавить платеж <span className="add-button-plus">+</span>
              </button>
            )}
          </div>
        </div>
        <div className="top-table-content">
          {topActiveTab === 'contracts' && (
            <Table columns={contractsColumns} data={contractsData} selectable={false} />
          )}
          {topActiveTab === 'payments' && (
            <Table columns={paymentsColumns} data={paymentsData} selectable={false} />
          )}
        </div>
      </div>

      <div className="edit-client-bottom-tabs-wrapper">
        <Tabs tabs={bottomTabs} activeTab={bottomActiveTab} onTabChange={setBottomActiveTab} />
      </div>
      <div className="edit-client-bottom-content-wrapper">
        {bottomActiveTab === 'client-info' && (
          <ClientInfoTab
            clientData={clientData}
            territorialGroups={territorialGroups}
            isEditMode={true}
            onSave={handleSaveClientInfo}
          />
        )}
        {bottomActiveTab === 'legal-address' && (
          <LegalAddressTab
            addressData={clientData.LegalAddress}
            isEditMode={true}
            onSave={handleSaveLegalAddress}
          />
        )}
        {bottomActiveTab === 'consignee-address' && (
          <ConsigneeAddressTab
            addressData={clientData.DeliveryAddressEntity}
            isEditMode={true}
            onSave={handleSaveConsigneeAddress}
          />
        )}
        {bottomActiveTab === 'manager-info' && (
          <ManagerInfoTab
            clientData={clientData}
            isEditMode={true}
            onSave={handleSaveManagerInfo}
          />
        )}
        {bottomActiveTab === 'bank-info' && (
          <BankInfoTab
            clientData={clientData}
            isEditMode={true}
            onSave={handleSaveBankInfo}
          />
        )}
        {bottomActiveTab === 'balances' && (
          <BalancesTab
            clientData={clientData}
            isEditMode={true}
            onSave={handleSaveBalances}
          />
        )}
      </div>
    </div>
  )
}


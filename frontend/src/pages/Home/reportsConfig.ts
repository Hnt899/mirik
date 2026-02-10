import { ReportModalField } from '../../components/ReportModal/ReportModal'

export interface ReportConfig {
  id: string
  name: string
  actionUrl: string
  fields: ReportModalField[]
}

// Базовый URL бэкенда
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://glass-admin.local/api/v1'
const BACKEND_URL = API_BASE_URL.replace(/\/api\/v1\/?$/, '') + '/admin/report'

export const reportsConfig: ReportConfig[] = [
  {
    id: 'delivery',
    name: 'Доставка',
    actionUrl: `${BACKEND_URL}/delivery`,
    fields: [
      {
        type: 'date',
        name: 'delivery',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_delivery',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'contracts',
    name: 'Реестр договоров',
    actionUrl: `${BACKEND_URL}/contracts`,
    fields: [
      {
        type: 'date',
        name: 'contracts',
        label: 'Период',
        required: true,
      },
    ],
  },
  {
    id: 'glasses',
    name: 'Стёкла',
    actionUrl: `${BACKEND_URL}/glasses`,
    fields: [
      {
        type: 'date',
        name: 'material',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_material',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'order-shift-task',
    name: 'Задание в цех',
    actionUrl: `${BACKEND_URL}/order-shift-task-excel-file`,
    fields: [
      {
        type: 'order',
        name: 'order_id_shift_task',
        label: 'По номеру заказа',
        placeholder: 'Введите номер заказа',
        required: true,
      },
    ],
  },
  {
    id: 'services',
    name: 'Услуги',
    actionUrl: `${BACKEND_URL}/services`,
    fields: [
      {
        type: 'date',
        name: 'material',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_material',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'reconciliation-type-0',
    name: 'Акт сверки заказов типо 0',
    actionUrl: `${BACKEND_URL}/reconciliation-report-type-zero`,
    fields: [
      {
        type: 'date',
        name: 'reconciliation_report',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_reconciliation_report',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'reconciliation-type-1',
    name: 'Акт сверки заказов типа 1',
    actionUrl: `${BACKEND_URL}/reconciliation-report-type-one`,
    fields: [
      {
        type: 'date',
        name: 'reconciliation_report',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_reconciliation_report',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'materials-type-0',
    name: 'Материалы заказов типа 0',
    actionUrl: `${BACKEND_URL}/materials?order_type=0`,
    fields: [
      {
        type: 'date',
        name: 'material',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_material',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
      {
        type: 'order',
        name: 'order_id_material',
        label: 'По номеру заказа',
        placeholder: 'Введите номер заказа',
        required: false,
      },
    ],
  },
  {
    id: 'materials-type-1',
    name: 'Материалы заказов типа 1',
    actionUrl: `${BACKEND_URL}/materials?order_type=1`,
    fields: [
      {
        type: 'date',
        name: 'material',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_material',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
      {
        type: 'order',
        name: 'order_id_material',
        label: 'По номеру заказа',
        placeholder: 'Введите номер заказа',
        required: false,
      },
    ],
  },
  {
    id: 'volume-var-1',
    name: 'Объем производства вар -1',
    actionUrl: `${BACKEND_URL}/volumn-prodaction`,
    fields: [
      {
        type: 'date',
        name: 'volumn_prodaction',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_volumn_producation',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'volume-var-2',
    name: 'Объем производства вар -2',
    actionUrl: `${BACKEND_URL}/volumn-prodaction-type-two`,
    fields: [
      {
        type: 'date',
        name: 'volumn_prodaction_type_two',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_volumn_producation_type_two',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
  {
    id: 'register-invoices',
    name: 'Реестр счетов-фактур',
    actionUrl: `${BACKEND_URL}/register-invoicest`,
    fields: [
      {
        type: 'date',
        name: 'register_invoicest',
        label: 'Период',
        required: true,
      },
    ],
  },
  {
    id: 'materials-cancelling',
    name: 'Списание материалов',
    actionUrl: `${BACKEND_URL}/materials-cancelling`,
    fields: [
      {
        type: 'date',
        name: 'material',
        label: 'Период',
        required: true,
      },
      {
        type: 'client',
        name: 'client_id_material',
        label: 'По клиенту',
        placeholder: 'Выберите клиента',
        required: false,
      },
    ],
  },
]

import './Functions.css'
import { integrationApi } from '../../api/integration'
import { useState } from 'react'

export default function Functions() {
  const [loading, setLoading] = useState<string | null>(null)

  const functions = [
    'Экспорт данных по счетам-фактурам в DBF',
    'Экспорт данных по отгрузке в DBF',
    'Экспорт данных по ВСЕМ заказам + материалы + изделия',
    'Экспорт СФ за период в xml',
  ]

  const handleDownload = async (type: 'contracts' | 'invoices' | 'clients' | 'writeoffs', filename: string) => {
    try {
      setLoading(type)
      let blob: Blob
      
      switch (type) {
        case 'contracts':
          blob = await integrationApi.downloadContracts()
          break
        case 'invoices':
          blob = await integrationApi.downloadInvoices()
          break
        case 'clients':
          blob = await integrationApi.downloadClients()
          break
        case 'writeoffs':
          blob = await integrationApi.downloadWriteoffs()
          break
      }

      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = filename
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
    } catch (error) {
      console.error(`Ошибка при скачивании ${type}:`, error)
      alert('Произошла ошибка при скачивании файла')
    } finally {
      setLoading(null)
    }
  }

  return (
    <div className="functions-container">
      <h1 className="functions-title">Функции</h1>
      <div className="functions-page">
        <div className="functions-list">
          {functions.map((func, index) => (
            <div key={index} className="function-item">
              <span>{func}</span>
              <span className="function-icon">+</span>
            </div>
          ))}

          {/* Новые кнопки интеграции */}
          <div 
            className="function-item" 
            onClick={() => handleDownload('contracts', 'contracts.json')}
            style={{ cursor: 'pointer' }}
          >
            <span>Договоры (Contracts)</span>
            <span className="function-icon">
              {loading === 'contracts' ? '...' : '+'}
            </span>
          </div>

          <div 
            className="function-item" 
            onClick={() => handleDownload('invoices', 'invoices.json')}
            style={{ cursor: 'pointer' }}
          >
            <span>Счета (Invoices)</span>
            <span className="function-icon">
              {loading === 'invoices' ? '...' : '+'}
            </span>
          </div>

          <div 
            className="function-item" 
            onClick={() => handleDownload('clients', 'kontragenty.json')}
            style={{ cursor: 'pointer' }}
          >
            <span>Контрагенты (Kontrahent)</span>
            <span className="function-icon">
              {loading === 'clients' ? '...' : '+'}
            </span>
          </div>

          <div 
            className="function-item" 
            onClick={() => handleDownload('writeoffs', 'writeoffs.json')}
            style={{ cursor: 'pointer' }}
          >
            <span>Списания (Writeoffs)</span>
            <span className="function-icon">
              {loading === 'writeoffs' ? '...' : '+'}
            </span>
          </div>

        </div>
      </div>
    </div>
  )
}

import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { utdApi } from '../../api'
import Card from '../../components/Card/Card'
import FileUpload from '../../components/FileUpload/FileUpload'
import './Templates.css'

export default function UPDTemplates() {
  const navigate = useNavigate()
  const [uploading, setUploading] = useState<{ pdf: boolean; xlsx: boolean }>({ pdf: false, xlsx: false })
  const [message, setMessage] = useState<{ type: 'success' | 'error' | null; text: string }>({ type: null, text: '' })
  const [pdfFile, setPdfFile] = useState<{ name: string; size: string } | null>(null)
  const [xlsxFile, setXlsxFile] = useState<{ name: string; size: string } | null>(null)
  const [useForBoth, setUseForBoth] = useState<{ pdf: boolean; xlsx: boolean }>({ pdf: false, xlsx: false })

  const handleDownloadTemplate = async (type: 'pdf' | 'xlsx') => {
    try {
      const blob = await utdApi.downloadTemplate(type)
      const extension = 'xlsx'
      const fileName = `utd_template.${extension}`
      
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = fileName
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
    } catch (err) {
      console.error(`Ошибка скачивания шаблона ${type}:`, err)
      setMessage({ type: 'error', text: `Ошибка при скачивании шаблона ${type.toUpperCase()}` })
      setTimeout(() => setMessage({ type: null, text: '' }), 5000)
    }
  }

  const handleFileSelect = async (type: 'pdf' | 'xlsx', file: File) => {
    // Валидация расширения файла - только XLSX
    const extension = 'xlsx'
    const fileName = file.name.toLowerCase()
    
    if (!fileName.endsWith(`.${extension}`)) {
      setMessage({ 
        type: 'error', 
        text: `Можно загружать только файлы с расширением .${extension}` 
      })
      setTimeout(() => setMessage({ type: null, text: '' }), 5000)
      return
    }

    // Показываем выбранный файл
    const fileSize = (file.size / 1024).toFixed(2) + ' КБ'
    if (type === 'pdf') {
      setPdfFile({ name: file.name, size: fileSize })
    } else {
      setXlsxFile({ name: file.name, size: fileSize })
    }

    try {
      setUploading(prev => ({ ...prev, [type]: true }))
      setMessage({ type: null, text: '' })

      const useForBothValue = useForBoth[type]
      const response = await utdApi.uploadTemplate(type, file, useForBothValue)
      
      if (response.success) {
        setMessage({ 
          type: 'success', 
          text: response.message || `Шаблон ${type.toUpperCase()} успешно загружен${useForBothValue ? ' для обоих форматов' : ''}` 
        })
        setTimeout(() => setMessage({ type: null, text: '' }), 5000)
      } else {
        throw new Error(response.message || 'Неизвестная ошибка')
      }
    } catch (err: any) {
      console.error(`Ошибка загрузки шаблона ${type}:`, err)
      const errorMessage = err.message || `Ошибка при загрузке шаблона ${type.toUpperCase()}`
      setMessage({ 
        type: 'error', 
        text: errorMessage
      })
      setTimeout(() => setMessage({ type: null, text: '' }), 5000)
      // Убираем файл при ошибке
      if (type === 'pdf') {
        setPdfFile(null)
      } else {
        setXlsxFile(null)
      }
    } finally {
      setUploading(prev => ({ ...prev, [type]: false }))
    }
  }

  return (
    <div className="templates-page">
      {message.type && (
        <div className={`message ${message.type}`} style={{ 
          padding: '12px 16px', 
          borderRadius: '4px', 
          marginBottom: '16px',
          backgroundColor: message.type === 'success' ? '#d4edda' : '#f8d7da',
          color: message.type === 'success' ? '#155724' : '#721c24',
          border: `1px solid ${message.type === 'success' ? '#c3e6cb' : '#f5c6cb'}`
        }}>
          {message.text}
        </div>
      )}

      <div className="templates-cards">
        <Card title="Шаблон XLSX">
          <div className="template-content">
            <FileUpload
              onFileSelect={(file) => handleFileSelect('xlsx', file)}
              onFileRemove={() => setXlsxFile(null)}
              uploadedFile={xlsxFile ? { ...xlsxFile, progress: uploading.xlsx ? 50 : undefined } : undefined}
              accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
              formatsText="Поддерживаемые форматы: xlsx"
            />
            <div style={{ marginTop: '12px', marginBottom: '12px' }}>
              <label style={{ display: 'flex', alignItems: 'center', cursor: 'pointer', fontSize: '14px' }}>
                <input
                  type="checkbox"
                  checked={useForBoth.xlsx}
                  onChange={(e) => setUseForBoth(prev => ({ ...prev, xlsx: e.target.checked }))}
                  style={{ marginRight: '8px', cursor: 'pointer' }}
                />
                <span>Использовать этот шаблон для обоих форматов (PDF и XLSX)</span>
              </label>
            </div>
            <div className="template-actions">
              <button 
                className="template-button secondary"
                onClick={() => handleDownloadTemplate('xlsx')}
                disabled={uploading.xlsx}
              >
                Скачать текущий шаблон
              </button>
              <button 
                className="template-button"
                onClick={() => {
                  const input = document.createElement('input')
                  input.type = 'file'
                  input.accept = '.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                  input.onchange = (e) => {
                    const file = (e.target as HTMLInputElement).files?.[0]
                    if (file) {
                      handleFileSelect('xlsx', file)
                    }
                  }
                  input.click()
                }}
                disabled={uploading.xlsx}
              >
                {uploading.xlsx ? 'Загрузка...' : 'Загрузить новый шаблон'}
              </button>
            </div>
          </div>
        </Card>

        <Card title="Шаблон PDF">
          <div className="template-content">
            <FileUpload
              onFileSelect={(file) => handleFileSelect('pdf', file)}
              onFileRemove={() => setPdfFile(null)}
              uploadedFile={pdfFile ? { ...pdfFile, progress: uploading.pdf ? 50 : undefined } : undefined}
              accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
              formatsText="Поддерживаемые форматы: xlsx"
            />
            <div style={{ marginTop: '12px', marginBottom: '12px' }}>
              <label style={{ display: 'flex', alignItems: 'center', cursor: 'pointer', fontSize: '14px' }}>
                <input
                  type="checkbox"
                  checked={useForBoth.pdf}
                  onChange={(e) => setUseForBoth(prev => ({ ...prev, pdf: e.target.checked }))}
                  style={{ marginRight: '8px', cursor: 'pointer' }}
                />
                <span>Использовать этот шаблон для обоих форматов (PDF и XLSX)</span>
              </label>
            </div>
            <div className="template-actions">
              <button 
                className="template-button secondary"
                onClick={() => handleDownloadTemplate('pdf')}
                disabled={uploading.pdf}
              >
                Скачать текущий шаблон
              </button>
              <button 
                className="template-button"
                onClick={() => {
                  const input = document.createElement('input')
                  input.type = 'file'
                  input.accept = '.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                  input.onchange = (e) => {
                    const file = (e.target as HTMLInputElement).files?.[0]
                    if (file) {
                      handleFileSelect('pdf', file)
                    }
                  }
                  input.click()
                }}
                disabled={uploading.pdf}
              >
                {uploading.pdf ? 'Загрузка...' : 'Загрузить новый шаблон'}
              </button>
            </div>
          </div>
        </Card>
      </div>

      <Card title="Доступные переменные">
        <div className="variables-content">
          <div className="variables-column">
            <div className="variable-item">%НОМЕР_ЗАКАЗА%</div>
            <div className="variable-item">%НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ%</div>
            <div className="variable-item">%АДРЕС_ОРГАНИЗАЦИИ%</div>
            <div className="variable-item">%ИНН_ПРОДАВЦА%</div>
            <div className="variable-item">%ГРУЗООТПРАВИТЕЛЬ%</div>
            <div className="variable-item">%ГРУЗОПОЛУЧАТЕЛЬ%</div>
            <div className="variable-item">%ПРД%</div>
            <div className="variable-item">%ДОКУМЕНТ_ОТГРУЗКИ%</div>
            <div className="variable-item">%ДАТА_ОТГРУЗКИ%</div>
            <div className="variable-item">%ПОКУПАТЕЛЬ%</div>
            <div className="variable-item">%АДРЕС_ПОКУПАТЕЛЯ%</div>
            <div className="variable-item">%ИНН_ПОКУПАТЕЛЯ%</div>
            <div className="variable-item">%НАЗВАНИЕ_ВАЛЮТЫ%</div>
            <div className="variable-item">%КОД_ВАЛЮТЫ%</div>
          </div>
          <div className="variables-column">
            <div className="variable-section-title">*Переменные товаров</div>
            <div className="variable-item">%НАИМЕНОВАНИЕ_ТОВАРА%</div>
            <div className="variable-item">%КОД_ТОВАРА%</div>
            <div className="variable-item">%ЕД_ИЗМ_КОД%</div>
            <div className="variable-item">%ЕД_ИЗМ_ЗНАЧЕНИЕ%</div>
            <div className="variable-item">%КОЛИЧЕСТВО%</div>
            <div className="variable-item">%ЦЕНА_ЗА_ЕД_ИЗМ%</div>
            <div className="variable-item">%СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО%</div>
            <div className="variable-item">%НАЛОГОВАЯ_СТАВКА%</div>
            <div className="variable-item">%СУММА_НАЛОГА%</div>
            <div className="variable-item">%ОБЩАЯ_СТОИМОСТЬ%</div>
            <div className="variable-item">%ПЕРЕЧЕНЬ_ТОВАРОВ% - для вставки таблицы товаров (только в Excel)</div>
          </div>
        </div>
      </Card>
    </div>
  )
}

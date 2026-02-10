import { useState } from 'react'
import { useParams } from 'react-router-dom'
import Modal from '../../components/Modal/Modal'
import FileUpload from '../../components/FileUpload/FileUpload'
import { ordersApi, ApiError } from '../../api'
import '../../components/Form/Form.css'
import './ImportXlsxModal.css'

interface ImportXlsxModalProps {
  isOpen: boolean
  onClose: () => void
  onSuccess?: () => void // Callback после успешного импорта
}

export default function ImportXlsxModal({ isOpen, onClose, onSuccess }: ImportXlsxModalProps) {
  const { id } = useParams<{ id: string }>()
  const orderId = id ? parseInt(id) : null
  
  const [uploadedFile, setUploadedFile] = useState<File | null>(null)
  const [uploading, setUploading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const handleFileSelect = (file: File) => {
    // Проверяем расширение файла
    const fileExt = file.name.split('.').pop()?.toLowerCase()
    if (!fileExt || !['xlsx', 'xls'].includes(fileExt)) {
      setError('Файл должен быть в формате XLSX или XLS')
      return
    }
    
    setUploadedFile(file)
    setError(null)
  }

  const handleFileRemove = () => {
    setUploadedFile(null)
    setError(null)
  }

  const handleImport = async () => {
    if (!uploadedFile || !orderId) {
      setError('Выберите файл для импорта')
      return
    }

    try {
      setUploading(true)
      setError(null)
      
      const result = await ordersApi.importXlsx(orderId, uploadedFile)
      
      if (result.success) {
        alert('Товары успешно импортированы!')
        onSuccess?.() // Обновляем список товаров
        onClose()
        setUploadedFile(null)
      } else {
        setError('Ошибка импорта: ' + (result.message || 'Неизвестная ошибка'))
      }
    } catch (error: any) {
      console.error('Ошибка импорта XLSX:', error)
      
      let errorMessage = 'Ошибка импорта файла'
      
      if (error instanceof Error) {
        // Обрабатываем специальный формат ошибки от бэкенда
        if (error.message.includes('PRODUCT_FORMULE=') && error.message.includes('|GRAND_DELIMITER|')) {
          const match = error.message.match(/PRODUCT_FORMULE=(.+?)\|GRAND_DELIMITER\|/)
          if (match) {
            const missingProducts = match[1]
            errorMessage = `Ошибка: Возможно файл не того формата или одного из стеклопакетов нет в базе. Отсутствующие продукты: ${missingProducts}`
          } else {
            errorMessage = 'Ошибка: Возможно файл не того формата или одного из стеклопакетов нет в базе.'
          }
        } else if (error.message) {
          errorMessage = error.message
        }
      } else if ((error as ApiError).message) {
        errorMessage = (error as ApiError).message
      }
      
      setError(errorMessage)
    } finally {
      setUploading(false)
    }
  }

  return (
    <Modal isOpen={isOpen} onClose={onClose} title="Импорт xlsx">
      <div className="import-xlsx-form">
        {/* Инструкция по формату файла */}
        <div className="import-instructions">
          <h3 className="section-title">Формат файла</h3>
          <div className="instructions-content">
            <p className="instructions-text">
              Файл должен содержать следующие столбцы:
            </p>
            <ul className="instructions-list">
              <li><strong>Столбец A:</strong> номер строки (число)</li>
              <li><strong>Столбец B:</strong> комментарий (текст, опционально)</li>
              <li><strong>Столбец C:</strong> ширина в мм (число)</li>
              <li><strong>Столбец D:</strong> высота в мм (число)</li>
              <li><strong>Столбец E:</strong> количество (число)</li>
              <li><strong>Столбец F:</strong> формула продукта (текст, название из прайс-листа)</li>
            </ul>
            
            <div className="instructions-warning">
              <strong>⚠️ Важно:</strong>
              <ul>
                <li>В формулах используйте <strong>кириллическую букву "М"</strong>, не латинскую "M"</li>
                <li>В формулах со скобками используйте <strong>"Bl"</strong> (B+L), не "B1" (B+1)</li>
                <li>Формулы должны точно совпадать с названиями в прайс-листе</li>
                <li>Все числа должны быть в числовом формате</li>
              </ul>
            </div>

            <div className="instructions-example">
              <p className="instructions-text"><strong>Пример правильного оформления:</strong></p>
              <img 
                src="/image.png" 
                alt="Пример файла XLSX" 
                className="example-image"
                style={{
                  width: '100%',
                  maxWidth: '800px',
                  border: '1px solid #ddd',
                  borderRadius: '4px',
                  marginTop: '10px'
                }}
              />
            </div>
          </div>
        </div>

        <h3 className="section-title" style={{ marginTop: '20px' }}>Загрузите документ</h3>
        {uploadedFile ? (
          <FileUpload
            uploadedFile={{
              name: uploadedFile.name,
              size: `${(uploadedFile.size / 1024 / 1024).toFixed(1)} мб`,
            }}
            onFileRemove={handleFileRemove}
          />
        ) : (
          <FileUpload onFileSelect={handleFileSelect} />
        )}
        
        {error && (
          <div style={{ 
            marginTop: '10px', 
            padding: '10px', 
            backgroundColor: '#fee', 
            color: '#c33',
            borderRadius: '4px',
            fontSize: '14px'
          }}>
            {error}
          </div>
        )}
        
        <div className="modal-actions" style={{ marginTop: '20px' }}>
          <button 
            className="form-button secondary" 
            onClick={onClose}
            disabled={uploading}
          >
            Отмена
          </button>
          <button 
            className="form-button" 
            onClick={handleImport}
            disabled={!uploadedFile || uploading}
          >
            {uploading ? 'Импорт...' : 'Импортировать'}
          </button>
        </div>
      </div>
    </Modal>
  )
}


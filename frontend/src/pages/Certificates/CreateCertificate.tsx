import { useState, useEffect } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { certificatesApi } from '../../api'
import '../../components/Form/Form.css'
import './CreateCertificate.css'

interface CertificateRow {
  id: number
  manufacturer: string
  fileName: string
}

export default function CreateCertificate() {
  const navigate = useNavigate()
  const { id } = useParams<{ id?: string }>()
  const isEditMode = !!id

  const [formData, setFormData] = useState({
    name: '',
    total_glass_certificate: '',
    other_materials_teakol_id: '',
    other_materials_butyl_id: '',
    other_materials_sito_id: '',
    other_materials_frame_id: '',
  })

  const [floatRows, setFloatRows] = useState<CertificateRow[]>([{ id: 1, manufacturer: '', fileName: '' }])
  const [energyRows, setEnergyRows] = useState<CertificateRow[]>([{ id: 1, manufacturer: '', fileName: '' }])
  const [multiRows, setMultiRows] = useState<CertificateRow[]>([{ id: 1, manufacturer: '', fileName: '' }])
  const [tintedRows, setTintedRows] = useState<CertificateRow[]>([{ id: 1, manufacturer: '', fileName: '' }])

  const [loading, setLoading] = useState(isEditMode)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Загружаем данные для редактирования
  useEffect(() => {
    if (isEditMode && id) {
      const loadData = async () => {
        try {
          setLoading(true)
          setError(null)
          console.log('Загрузка сертификата с ID:', id)
          const response = await certificatesApi.get(Number(id))
          console.log('Ответ API:', response)
          
          if (response && response.success && response.data) {
            const certificate = response.data
            console.log('Данные сертификата:', certificate)
            setFormData({
              name: certificate.name || '',
              total_glass_certificate: certificate.total_glass_certificate || '',
              other_materials_teakol_id: certificate.other_materials_teakol_id || '',
              other_materials_butyl_id: certificate.other_materials_butyl_id || '',
              other_materials_sito_id: certificate.other_materials_sito_id || '',
              other_materials_frame_id: certificate.other_materials_frame_id || '',
            })
            
            // Загружаем сертификаты производителей
            if (certificate.float_certificates && certificate.float_certificates.length > 0) {
              setFloatRows(certificate.float_certificates.map((cert, index) => ({
                id: cert.id || Date.now() + index,
                manufacturer: cert.manufacturer_name || '',
                fileName: cert.certificate || '',
              })))
            } else {
              setFloatRows([{ id: 1, manufacturer: '', fileName: '' }])
            }
            
            if (certificate.energo_certificates && certificate.energo_certificates.length > 0) {
              setEnergyRows(certificate.energo_certificates.map((cert, index) => ({
                id: cert.id || Date.now() + index + 1000,
                manufacturer: cert.manufacturer_name || '',
                fileName: cert.certificate || '',
              })))
            } else {
              setEnergyRows([{ id: 1, manufacturer: '', fileName: '' }])
            }
            
            if (certificate.multi_certificates && certificate.multi_certificates.length > 0) {
              setMultiRows(certificate.multi_certificates.map((cert, index) => ({
                id: cert.id || Date.now() + index + 2000,
                manufacturer: cert.manufacturer_name || '',
                fileName: cert.certificate || '',
              })))
            } else {
              setMultiRows([{ id: 1, manufacturer: '', fileName: '' }])
            }
            
            if (certificate.tonir_certificates && certificate.tonir_certificates.length > 0) {
              setTintedRows(certificate.tonir_certificates.map((cert, index) => ({
                id: cert.id || Date.now() + index + 3000,
                manufacturer: cert.manufacturer_name || '',
                fileName: cert.certificate || '',
              })))
            } else {
              setTintedRows([{ id: 1, manufacturer: '', fileName: '' }])
            }
          } else {
            console.error('Неверный формат ответа:', response)
            setError('Данные сертификата не получены')
          }
        } catch (err: any) {
          console.error('Ошибка загрузки сертификата:', err)
          const errorMessage = err?.message || err?.toString() || 'Не удалось загрузить данные сертификата'
          setError(errorMessage)
        } finally {
          setLoading(false)
        }
      }
      loadData()
    }
  }, [isEditMode, id])

  const addRow = (setter: React.Dispatch<React.SetStateAction<CertificateRow[]>>) => {
    setter((prev) => [...prev, { id: Date.now(), manufacturer: '', fileName: '' }])
  }

  const removeRow = (
    setter: React.Dispatch<React.SetStateAction<CertificateRow[]>>,
    id: number
  ) => {
    setter((prev) => (prev.length > 1 ? prev.filter((r) => r.id !== id) : prev))
  }

  // Обработчик загрузки файла для строк сертификатов производителей
  const handleFileUpload = async (
    setter: React.Dispatch<React.SetStateAction<CertificateRow[]>>,
    rowId: number
  ) => {
    const input = document.createElement('input')
    input.type = 'file'
    input.accept = '.pdf,.doc,.docx,.jpg,.jpeg,.png'
    input.onchange = async (e) => {
      const file = (e.target as HTMLInputElement).files?.[0]
      if (!file) return

      try {
        // Загружаем файл на сервер
        const response = await certificatesApi.uploadFile(file)
        
        if (response.success) {
          // Сохраняем имя файла с сервера
          const fileName = response.fileName
          
          // Обновляем имя файла в строке
          setter((prev) =>
            prev.map((r) => (r.id === rowId ? { ...r, fileName } : r))
          )
        } else {
          throw new Error('Ошибка загрузки файла')
        }
      } catch (err: any) {
        console.error('Ошибка загрузки файла:', err)
        alert('Не удалось загрузить файл: ' + (err.message || 'Неизвестная ошибка'))
      }
    }
    input.click()
  }

  // Обработчик загрузки файла для основных полей
  const handleMainFileUpload = async (
    fieldName: keyof typeof formData
  ) => {
    const input = document.createElement('input')
    input.type = 'file'
    input.accept = '.pdf,.doc,.docx,.jpg,.jpeg,.png'
    input.onchange = async (e) => {
      const file = (e.target as HTMLInputElement).files?.[0]
      if (!file) return

      try {
        // Загружаем файл на сервер
        const response = await certificatesApi.uploadFile(file)
        
        if (response.success) {
          // Сохраняем имя файла с сервера
          const fileName = response.fileName

          // Обновляем имя файла в форме
          setFormData((prev) => ({ ...prev, [fieldName]: fileName }))
        } else {
          throw new Error('Ошибка загрузки файла')
        }
      } catch (err: any) {
        console.error('Ошибка загрузки файла:', err)
        alert('Не удалось загрузить файл: ' + (err.message || 'Неизвестная ошибка'))
      }
    }
    input.click()
  }

  // Обработчик скачивания файла
  const handleDownloadFile = async (fileName: string) => {
    if (!fileName || !fileName.trim()) {
      alert('Имя файла не указано')
      return
    }

    try {
      const blob = await certificatesApi.downloadFile(fileName)
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = fileName
      document.body.appendChild(a)
      a.click()
      document.body.removeChild(a)
      window.URL.revokeObjectURL(url)
    } catch (err: any) {
      console.error('Ошибка скачивания файла:', err)
      alert('Не удалось скачать файл: ' + (err.message || 'Неизвестная ошибка'))
    }
  }

  const handleSave = async () => {
    if (!formData.name.trim()) {
      alert('Введите наименование сертификата')
      return
    }

    try {
      setSaving(true)
      setError(null)

      // Фильтруем пустые сертификаты производителей
      const floatCerts = floatRows
        .filter(r => r.manufacturer.trim() !== '')
        .map(r => ({
          manufacturer_name: r.manufacturer,
          certificate: r.fileName,
        }))
      
      const energoCerts = energyRows
        .filter(r => r.manufacturer.trim() !== '')
        .map(r => ({
          manufacturer_name: r.manufacturer,
          certificate: r.fileName,
        }))
      
      const multiCerts = multiRows
        .filter(r => r.manufacturer.trim() !== '')
        .map(r => ({
          manufacturer_name: r.manufacturer,
          certificate: r.fileName,
        }))
      
      const tonirCerts = tintedRows
        .filter(r => r.manufacturer.trim() !== '')
        .map(r => ({
          manufacturer_name: r.manufacturer,
          certificate: r.fileName,
        }))

      const data = {
        name: formData.name,
        total_glass_certificate: formData.total_glass_certificate || undefined,
        other_materials_teakol_id: formData.other_materials_teakol_id || undefined,
        other_materials_butyl_id: formData.other_materials_butyl_id || undefined,
        other_materials_sito_id: formData.other_materials_sito_id || undefined,
        other_materials_frame_id: formData.other_materials_frame_id || undefined,
        float_certificates: floatCerts.length > 0 ? floatCerts : undefined,
        energo_certificates: energoCerts.length > 0 ? energoCerts : undefined,
        multi_certificates: multiCerts.length > 0 ? multiCerts : undefined,
        tonir_certificates: tonirCerts.length > 0 ? tonirCerts : undefined,
      }

      if (isEditMode && id) {
        await certificatesApi.update(Number(id), data)
        alert('Сертификат успешно обновлен')
        navigate('/certificates')
      } else {
        await certificatesApi.create(data)
        alert('Сертификат успешно создан')
        navigate('/certificates')
      }
    } catch (err: any) {
      console.error('Ошибка сохранения сертификата:', err)
      const errorMessage = err.message || 'Не удалось сохранить сертификат'
      setError(errorMessage)
      alert(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return (
      <div className="create-certificate-page">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  const renderSection = (
    title: string,
    rows: CertificateRow[],
    setRows: React.Dispatch<React.SetStateAction<CertificateRow[]>>
  ) => (
    <div className="certificate-section">
      <h3 className="section-title">{title}</h3>
      {rows.map((row) => (
        <div key={row.id} className="certificate-row">
          <input
            type="text"
            className="form-input"
            placeholder="Производитель"
            value={row.manufacturer}
            onChange={(e) => {
              setRows((prev) =>
                prev.map((r) => (r.id === row.id ? { ...r, manufacturer: e.target.value } : r))
              )
            }}
          />
          {row.fileName ? (
            <span
              className="form-input"
              style={{ 
                cursor: 'pointer', 
                color: '#4a90e2', 
                textDecoration: 'underline',
                display: 'flex',
                alignItems: 'center',
                padding: '10px 12px',
                border: '1px solid #d0d0d0',
                borderRadius: '4px',
                backgroundColor: '#f5f5f5'
              }}
              onClick={() => handleDownloadFile(row.fileName)}
              title="Нажмите для скачивания файла"
            >
              {row.fileName}
            </span>
          ) : (
            <input
              type="text"
              className="form-input"
              placeholder="Наименование файла"
              value={row.fileName}
              onChange={(e) => {
                setRows((prev) =>
                  prev.map((r) => (r.id === row.id ? { ...r, fileName: e.target.value } : r))
                )
              }}
            />
          )}
          <button 
            className="upload-button" 
            type="button"
            onClick={() => handleFileUpload(setRows, row.id)}
          >
            Загрузить файл
          </button>
          <button
            className="remove-button"
            onClick={() => removeRow(setRows, row.id)}
            type="button"
          >
            ✕
          </button>
        </div>
      ))}
      <button
        type="button"
        className="add-certificate-link"
        onClick={() => addRow(setRows)}
      >
        Добавить сертификат +
      </button>
    </div>
  )

  return (
    <div className="create-certificate-page">
      <h1 className="create-certificate-title">
        {isEditMode ? 'Редактировать сертификат' : 'Добавить сертификат'}
      </h1>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#f8d7da', color: '#721c24', borderRadius: '4px' }}>
          {error}
          <button 
            onClick={() => window.location.reload()} 
            style={{ marginLeft: '10px', padding: '4px 8px', cursor: 'pointer' }}
          >
            Обновить страницу
          </button>
        </div>
      )}
      <div className="create-form-wrapper">
        <div className="form">
        <div className="form-group">
          <label className="form-label">Наименование</label>
          <input
            type="text"
            className="form-input"
            placeholder="Введите наименование"
            value={formData.name}
            onChange={(e) => setFormData({ ...formData, name: e.target.value })}
          />
        </div>

        <div className="certificates-grid">
          {renderSection('Стекло флоат', floatRows, setFloatRows)}
          {renderSection('Стекло энергосберегающее', energyRows, setEnergyRows)}
          {renderSection('Стекло мультифункциональное', multiRows, setMultiRows)}
          {renderSection('Стекло тонированное', tintedRows, setTintedRows)}
        </div>

        <div className="certificate-section">
          <h3 className="section-title">Общий сертификат на стеклопакеты</h3>
          <div className="file-upload-row">
            {formData.total_glass_certificate ? (
              <span
                className="form-input"
                style={{ 
                  cursor: 'pointer', 
                  color: '#4a90e2', 
                  textDecoration: 'underline',
                  display: 'flex',
                  alignItems: 'center',
                  padding: '10px 12px',
                  border: '1px solid #d0d0d0',
                  borderRadius: '4px',
                  backgroundColor: '#f5f5f5',
                  flex: 1
                }}
                onClick={() => handleDownloadFile(formData.total_glass_certificate!)}
                title="Нажмите для скачивания файла"
              >
                {formData.total_glass_certificate}
              </span>
            ) : (
              <input
                type="text"
                className="form-input"
                placeholder="Наименование файла"
                value={formData.total_glass_certificate}
                onChange={(e) => setFormData({ ...formData, total_glass_certificate: e.target.value })}
              />
            )}
            <button 
              className="upload-button" 
              type="button"
              onClick={() => handleMainFileUpload('total_glass_certificate')}
            >
              Загрузить файл
            </button>
          </div>
        </div>

        <div className="files-grid">
          <div className="file-upload-item">
            <label className="form-label">Теокол</label>
            <div className="file-upload-row">
              {formData.other_materials_teakol_id ? (
                <span
                  className="form-input"
                  style={{ 
                    cursor: 'pointer', 
                    color: '#4a90e2', 
                    textDecoration: 'underline',
                    display: 'flex',
                    alignItems: 'center',
                    padding: '10px 12px',
                    border: '1px solid #d0d0d0',
                    borderRadius: '4px',
                    backgroundColor: '#f5f5f5',
                    flex: 1
                  }}
                  onClick={() => handleDownloadFile(formData.other_materials_teakol_id!)}
                  title="Нажмите для скачивания файла"
                >
                  {formData.other_materials_teakol_id}
                </span>
              ) : (
                <input
                  type="text"
                  className="form-input"
                  placeholder="Наименование файла"
                  value={formData.other_materials_teakol_id}
                  onChange={(e) => setFormData({ ...formData, other_materials_teakol_id: e.target.value })}
                />
              )}
              <button 
                className="upload-button" 
                type="button"
                onClick={() => handleMainFileUpload('other_materials_teakol_id')}
              >
                Загрузить файл
              </button>
            </div>
          </div>
          <div className="file-upload-item">
            <label className="form-label">Бутил</label>
            <div className="file-upload-row">
              {formData.other_materials_butyl_id ? (
                <span
                  className="form-input"
                  style={{ 
                    cursor: 'pointer', 
                    color: '#4a90e2', 
                    textDecoration: 'underline',
                    display: 'flex',
                    alignItems: 'center',
                    padding: '10px 12px',
                    border: '1px solid #d0d0d0',
                    borderRadius: '4px',
                    backgroundColor: '#f5f5f5',
                    flex: 1
                  }}
                  onClick={() => handleDownloadFile(formData.other_materials_butyl_id!)}
                  title="Нажмите для скачивания файла"
                >
                  {formData.other_materials_butyl_id}
                </span>
              ) : (
                <input
                  type="text"
                  className="form-input"
                  placeholder="Наименование файла"
                  value={formData.other_materials_butyl_id}
                  onChange={(e) => setFormData({ ...formData, other_materials_butyl_id: e.target.value })}
                />
              )}
              <button 
                className="upload-button" 
                type="button"
                onClick={() => handleMainFileUpload('other_materials_butyl_id')}
              >
                Загрузить файл
              </button>
            </div>
          </div>
          <div className="file-upload-item">
            <label className="form-label">Сито</label>
            <div className="file-upload-row">
              {formData.other_materials_sito_id ? (
                <span
                  className="form-input"
                  style={{ 
                    cursor: 'pointer', 
                    color: '#4a90e2', 
                    textDecoration: 'underline',
                    display: 'flex',
                    alignItems: 'center',
                    padding: '10px 12px',
                    border: '1px solid #d0d0d0',
                    borderRadius: '4px',
                    backgroundColor: '#f5f5f5',
                    flex: 1
                  }}
                  onClick={() => handleDownloadFile(formData.other_materials_sito_id!)}
                  title="Нажмите для скачивания файла"
                >
                  {formData.other_materials_sito_id}
                </span>
              ) : (
                <input
                  type="text"
                  className="form-input"
                  placeholder="Наименование файла"
                  value={formData.other_materials_sito_id}
                  onChange={(e) => setFormData({ ...formData, other_materials_sito_id: e.target.value })}
                />
              )}
              <button 
                className="upload-button" 
                type="button"
                onClick={() => handleMainFileUpload('other_materials_sito_id')}
              >
                Загрузить файл
              </button>
            </div>
          </div>
          <div className="file-upload-item">
            <label className="form-label">Рамка</label>
            <div className="file-upload-row">
              {formData.other_materials_frame_id ? (
                <span
                  className="form-input"
                  style={{ 
                    cursor: 'pointer', 
                    color: '#4a90e2', 
                    textDecoration: 'underline',
                    display: 'flex',
                    alignItems: 'center',
                    padding: '10px 12px',
                    border: '1px solid #d0d0d0',
                    borderRadius: '4px',
                    backgroundColor: '#f5f5f5',
                    flex: 1
                  }}
                  onClick={() => handleDownloadFile(formData.other_materials_frame_id!)}
                  title="Нажмите для скачивания файла"
                >
                  {formData.other_materials_frame_id}
                </span>
              ) : (
                <input
                  type="text"
                  className="form-input"
                  placeholder="Наименование файла"
                  value={formData.other_materials_frame_id}
                  onChange={(e) => setFormData({ ...formData, other_materials_frame_id: e.target.value })}
                />
              )}
              <button 
                className="upload-button" 
                type="button"
                onClick={() => handleMainFileUpload('other_materials_frame_id')}
              >
                Загрузить файл
              </button>
            </div>
          </div>
        </div>

        <button 
          className="form-button" 
          onClick={handleSave}
          disabled={saving}
        >
          {saving ? 'Сохранение...' : 'Сохранить'}
        </button>
        </div>
      </div>
    </div>
  )
}


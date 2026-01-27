import { useState, useEffect, useRef } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { permissionsApi } from '../../api/permissions'
import { ApiError } from '../../api/client'
import '../../components/Form/Form.css'
import './CreateForms.css'
import './Settings.css'

export default function EditPermission() {
  const navigate = useNavigate()
  const { name } = useParams<{ name: string }>()
  const [isCreateOpen, setIsCreateOpen] = useState(false)
  const createAreaRef = useRef<HTMLDivElement | null>(null)
  const [permissionName, setPermissionName] = useState('')
  const [description, setDescription] = useState('')
  const [ruleName, setRuleName] = useState<string>('')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [success, setSuccess] = useState(false)

  const createMenuItems = [
    { label: 'создать аккаунт', path: '/settings/create-account' },
    { label: 'создать роль', path: '/settings/create-role' },
    { label: 'создать разрешение', path: '/settings/create-permission' },
    { label: 'создать правило', path: '/settings/create-rule' },
  ]

  useEffect(() => {
    const onMouseDown = (e: MouseEvent) => {
      if (!isCreateOpen) return
      const target = e.target as Node
      if (createAreaRef.current && !createAreaRef.current.contains(target)) {
        setIsCreateOpen(false)
      }
    }
    document.addEventListener('mousedown', onMouseDown)
    return () => document.removeEventListener('mousedown', onMouseDown)
  }, [isCreateOpen])

  useEffect(() => {
    loadPermission()
  }, [name])

  const loadPermission = async () => {
    if (!name) {
      setError('Имя разрешения не указано')
      setLoading(false)
      return
    }

    try {
      setLoading(true)
      setError(null)

      const decodedName = decodeURIComponent(name)
      const result = await permissionsApi.get(decodedName)

      if (result.success === false) {
        setError(result.message || 'Разрешение не найдено')
        return
      }

      if (result.data) {
        setPermissionName(result.data.name || '')
        setDescription(result.data.description || '')
        setRuleName(result.data.ruleName || '')
      } else {
        setError('Разрешение не найдено')
      }
    } catch (err: any) {
      console.error('Ошибка загрузки разрешения:', err)
      const apiError = err as ApiError
      setError(apiError.message || 'Не удалось загрузить разрешение')
    } finally {
      setLoading(false)
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!name) {
      setError('Имя разрешения не указано')
      return
    }

    try {
      setSaving(true)
      setError(null)
      setSuccess(false)

      const decodedName = decodeURIComponent(name)
      const result = await permissionsApi.update(decodedName, {
        name: permissionName.trim() || decodedName,
        description: description.trim() || undefined,
        ruleName: ruleName || null,
      })

      setSuccess(true)
      setTimeout(() => {
        navigate('/settings')
      }, 1000)
    } catch (err: any) {
      console.error('Ошибка обновления разрешения:', err)
      const apiError = err as ApiError
      let errorMessage = apiError.message || 'Не удалось обновить разрешение'
      if (apiError.errors) {
        errorMessage += ': ' + Object.values(apiError.errors).flat().join(', ')
      }
      setError(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  const decodedName = name ? decodeURIComponent(name) : ''

  return (
    <div className="settings-page">
      <h1 className="settings-page-title">Настройки</h1>
      <div className="settings-tabs-wrapper">
        <div className="settings-tabs-inner">
          <button className="settings-tab" onClick={() => navigate('/settings')}>
            Пользователи
          </button>
          <button className="settings-tab" onClick={() => navigate('/settings')}>
            Роли
          </button>
          <button className="settings-tab" onClick={() => navigate('/settings')}>
            Разрешения
          </button>
          <button className="settings-tab" onClick={() => navigate('/settings')}>
            Правила
          </button>
          <div className="settings-create" ref={createAreaRef}>
            <button
              className={`settings-create-button active ${isCreateOpen ? 'open' : ''}`}
              onClick={() => setIsCreateOpen((v) => !v)}
              type="button"
            >
              Создать <span className="settings-create-caret">▼</span>
            </button>
            {isCreateOpen && (
              <div className="settings-create-menu">
                {createMenuItems.map((item) => (
                  <button
                    key={item.path}
                    className="settings-create-item"
                    type="button"
                    onClick={() => {
                      setIsCreateOpen(false)
                      navigate(item.path)
                    }}
                  >
                    {item.label}
                  </button>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>
      <div className="settings-content-wrapper">
        <div className="create-form-page">
          <h2 className="create-form-title">Редактировать разрешение</h2>
          <form className="form" onSubmit={handleSubmit}>
            {error && (
              <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
                {error}
              </div>
            )}
            {success && (
              <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#efe', color: '#0a0', borderRadius: '4px' }}>
                Разрешение успешно обновлено! Перенаправление...
              </div>
            )}
            <div className="form-group">
              <label className="form-label">Имя</label>
              <input
                type="text"
                className="form-input"
                placeholder="Введите имя"
                value={permissionName}
                onChange={(e) => {
                  setPermissionName(e.target.value)
                  setError(null)
                  setSuccess(false)
                }}
                disabled={saving}
                required
              />
            </div>
            <div className="form-group">
              <label className="form-label">Описание</label>
              <input
                type="text"
                className="form-input"
                placeholder="Введите описание"
                value={description}
                onChange={(e) => {
                  setDescription(e.target.value)
                  setError(null)
                  setSuccess(false)
                }}
                disabled={saving}
              />
            </div>
            <div className="form-group">
              <label className="form-label">Правило</label>
              <input
                type="text"
                className="form-input"
                placeholder="Введите название правила (необязательно)"
                value={ruleName}
                onChange={(e) => {
                  setRuleName(e.target.value)
                  setError(null)
                }}
                disabled={saving}
              />
            </div>
            <div className="form-actions">
              <button 
                type="submit" 
                className="form-button" 
                disabled={saving}
              >
                {saving ? 'Сохранение...' : 'Сохранить'}
              </button>
              <button 
                type="button" 
                className="form-button" 
                onClick={() => navigate('/settings')}
                disabled={saving}
                style={{ marginLeft: '10px', backgroundColor: '#6c757d' }}
              >
                Отмена
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  )
}

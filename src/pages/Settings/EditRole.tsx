import { useState, useEffect, useRef } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { rolesApi } from '../../api/roles'
import { usersApi } from '../../api/users'
import { ApiError } from '../../api/client'
import '../../components/Form/Form.css'
import './CreateForms.css'
import './Settings.css'

export default function EditRole() {
  const navigate = useNavigate()
  const { name } = useParams<{ name: string }>()
  const [isCreateOpen, setIsCreateOpen] = useState(false)
  const createAreaRef = useRef<HTMLDivElement | null>(null)
  const [roleName, setRoleName] = useState('')
  const [description, setDescription] = useState('')
  const [ruleName, setRuleName] = useState<string>('')
  const [selectedUserIds, setSelectedUserIds] = useState<number[]>([])
  const [allUsers, setAllUsers] = useState<Array<{ id: number; username: string; email: string }>>([])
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
    loadRole()
    loadUsers()
  }, [name])
  
  const loadUsers = async () => {
    try {
      const response = await usersApi.getList(1, 1000) // Загружаем до 1000 пользователей
      if (response.success && response.data) {
        setAllUsers(response.data.map(u => ({ id: u.id, username: u.username, email: u.email })))
      }
    } catch (err) {
      console.error('Ошибка загрузки пользователей:', err)
    }
  }

  const loadRole = async () => {
    if (!name) {
      setError('Имя роли не указано')
      setLoading(false)
      return
    }

    try {
      setLoading(true)
      setError(null)

      const decodedName = decodeURIComponent(name)
      const result = await rolesApi.get(decodedName)

      if (result.success === false) {
        setError(result.message || 'Роль не найдена')
        return
      }

      if (result.data) {
        setRoleName(result.data.name || '')
        setDescription(result.data.description || '')
        setRuleName(result.data.ruleName || '')
        setSelectedUserIds(result.data.userIds || [])
      } else {
        setError('Роль не найдена')
      }
    } catch (err: any) {
      console.error('Ошибка загрузки роли:', err)
      const apiError = err as ApiError
      setError(apiError.message || 'Не удалось загрузить роль')
    } finally {
      setLoading(false)
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!name) {
      setError('Имя роли не указано')
      return
    }

    try {
      setSaving(true)
      setError(null)
      setSuccess(false)

      const decodedName = decodeURIComponent(name)
      const result = await rolesApi.update(decodedName, {
        name: roleName.trim() || decodedName,
        description: description.trim() || undefined,
        ruleName: ruleName || null,
        userIds: selectedUserIds,
      })

      setSuccess(true)
      setTimeout(() => {
        navigate('/settings')
      }, 1000)
    } catch (err: any) {
      console.error('Ошибка обновления роли:', err)
      const apiError = err as ApiError
      let errorMessage = apiError.message || 'Не удалось обновить роль'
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
          <h2 className="create-form-title">Редактировать роль</h2>
          <form className="form" onSubmit={handleSubmit}>
            {error && (
              <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
                {error}
              </div>
            )}
            {success && (
              <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#efe', color: '#0a0', borderRadius: '4px' }}>
                Роль успешно обновлена! Перенаправление...
              </div>
            )}
            <div className="form-group">
              <label className="form-label">Имя</label>
              <input
                type="text"
                className="form-input"
                placeholder="Введите имя"
                value={roleName}
                onChange={(e) => {
                  setRoleName(e.target.value)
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
            <div className="form-group">
              <label className="form-label">Пользователи с этой ролью</label>
              <div style={{ 
                border: '1px solid #ddd', 
                borderRadius: '4px', 
                padding: '8px', 
                minHeight: '100px', 
                maxHeight: '200px', 
                overflowY: 'auto',
                backgroundColor: '#fff'
              }}>
                {allUsers.length === 0 ? (
                  <div style={{ color: '#999', padding: '8px' }}>Загрузка пользователей...</div>
                ) : (
                  allUsers.map((user) => (
                    <label
                      key={user.id}
                      style={{
                        display: 'block',
                        padding: '8px',
                        cursor: 'pointer',
                        borderRadius: '4px',
                        marginBottom: '4px',
                        backgroundColor: selectedUserIds.includes(user.id) ? '#e3f2fd' : 'transparent',
                      }}
                      onMouseEnter={(e) => {
                        if (!selectedUserIds.includes(user.id)) {
                          e.currentTarget.style.backgroundColor = '#f5f5f5'
                        }
                      }}
                      onMouseLeave={(e) => {
                        if (!selectedUserIds.includes(user.id)) {
                          e.currentTarget.style.backgroundColor = 'transparent'
                        }
                      }}
                    >
                      <input
                        type="checkbox"
                        checked={selectedUserIds.includes(user.id)}
                        onChange={(e) => {
                          if (e.target.checked) {
                            setSelectedUserIds([...selectedUserIds, user.id])
                          } else {
                            setSelectedUserIds(selectedUserIds.filter(id => id !== user.id))
                          }
                          setError(null)
                          setSuccess(false)
                        }}
                        disabled={saving}
                        style={{ marginRight: '8px' }}
                      />
                      <span>
                        {user.username} {user.email && `(${user.email})`}
                      </span>
                    </label>
                  ))
                )}
              </div>
              {selectedUserIds.length > 0 && (
                <div style={{ marginTop: '8px', fontSize: '14px', color: '#666' }}>
                  Выбрано пользователей: {selectedUserIds.length}
                </div>
              )}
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

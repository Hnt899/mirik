import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { usersApi } from '../../api/users'
import { ApiError } from '../../api/client'
import '../../components/Form/Form.css'
import './CreateForms.css'
import './Settings.css'

export default function CreateAccount() {
  const navigate = useNavigate()
  const [isCreateOpen, setIsCreateOpen] = useState(false)
  const createAreaRef = useRef<HTMLDivElement | null>(null)
  const [email, setEmail] = useState('')
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [loading, setLoading] = useState(false)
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

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    
    if (!email.trim() || !username.trim()) {
      setError('E-mail и имя пользователя обязательны')
      return
    }

    try {
      setLoading(true)
      setError(null)
      setSuccess(false)

      // Если пароль не указан, генерируем случайный
      const userPassword = password.trim() || generateRandomPassword()

      const result = await usersApi.create({
        email: email.trim(),
        username: username.trim(),
        password: userPassword,
      })

      setSuccess(true)
      setTimeout(() => {
        navigate('/settings')
      }, 1000)
    } catch (err: any) {
      console.error('Ошибка создания пользователя:', err)
      const apiError = err as ApiError
      let errorMessage = apiError.message || 'Не удалось создать пользователя'
      if (apiError.errors) {
        errorMessage += ': ' + Object.values(apiError.errors).flat().join(', ')
      }
      setError(errorMessage)
    } finally {
      setLoading(false)
    }
  }

  const generateRandomPassword = (): string => {
    const length = 12
    const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'
    let password = ''
    for (let i = 0; i < length; i++) {
      password += charset.charAt(Math.floor(Math.random() * charset.length))
    }
    return password
  }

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
              Создать аккаунт <span className="settings-create-caret">▼</span>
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
          <h2 className="create-form-title">Создать аккаунт</h2>
          <form className="form" onSubmit={handleSubmit}>
            {error && (
              <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
                {error}
              </div>
            )}
            {success && (
              <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#efe', color: '#0a0', borderRadius: '4px' }}>
                Пользователь успешно создан! Перенаправление...
              </div>
            )}
            <div className="form-warning">
              <span className="warning-icon">⚠</span>
              <span>Данные для входа будут отправлены пользователю на почту. Если Вы не укажете пароль, он будет сгенерирован автоматически.</span>
            </div>
            <div className="form-group">
              <label className="form-label">E-mail</label>
              <input
                type="email"
                className="form-input"
                placeholder="Введите e-mail"
                value={email}
                onChange={(e) => {
                  setEmail(e.target.value)
                  setError(null)
                  setSuccess(false)
                }}
                disabled={loading}
                required
              />
            </div>
            <div className="form-group">
              <label className="form-label">Имя пользователя</label>
              <input
                type="text"
                className="form-input"
                placeholder="Введите имя пользователя"
                value={username}
                onChange={(e) => {
                  setUsername(e.target.value)
                  setError(null)
                  setSuccess(false)
                }}
                disabled={loading}
                required
              />
            </div>
            <div className="form-group">
              <label className="form-label">Пароль</label>
              <input
                type="password"
                className="form-input"
                placeholder="Введите пароль (необязательно)"
                value={password}
                onChange={(e) => {
                  setPassword(e.target.value)
                  setError(null)
                }}
                disabled={loading}
              />
            </div>
            <div className="form-actions">
              <button 
                type="submit" 
                className="form-button" 
                disabled={loading || !email.trim() || !username.trim()}
              >
                {loading ? 'Сохранение...' : 'Сохранить'}
              </button>
              <button 
                type="button" 
                className="form-button" 
                onClick={() => navigate('/settings')}
                disabled={loading}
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

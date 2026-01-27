import { useState, useEffect, useRef } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { usersApi, type User, type UpdateUserData } from '../../api/users'
import { ApiError } from '../../api/client'
import Tabs from '../../components/Tabs/Tabs'
import AccountDetailsTab from './tabs/AccountDetailsTab'
import ProfileTab from './tabs/ProfileTab'
import InformationTab from './tabs/InformationTab'
import AssignmentsTab from './tabs/AssignmentsTab'
import './CreateForms.css'
import './Settings.css'
import './EditUser.css'

export default function EditUser() {
  const navigate = useNavigate()
  const { id } = useParams<{ id: string }>()
  const [isCreateOpen, setIsCreateOpen] = useState(false)
  const createAreaRef = useRef<HTMLDivElement | null>(null)
  const [activeTab, setActiveTab] = useState('account')
  const [userData, setUserData] = useState<User | null>(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [success, setSuccess] = useState(false)

  const tabs = [
    { id: 'account', label: 'Детали аккаунта' },
    { id: 'profile', label: 'Профиль' },
    { id: 'information', label: 'Информация' },
    { id: 'assignments', label: 'Назначения' },
  ]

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
    loadUser()
  }, [id])

  const loadUser = async () => {
    if (!id) {
      setError('ID пользователя не указан')
      setLoading(false)
      return
    }

    try {
      setLoading(true)
      setError(null)

      const result = await usersApi.get(Number(id))

      if (result.data) {
        setUserData(result.data)
      } else {
        setError('Пользователь не найден')
      }
    } catch (err: any) {
      console.error('Ошибка загрузки пользователя:', err)
      const apiError = err as ApiError
      setError(apiError.message || 'Не удалось загрузить пользователя')
    } finally {
      setLoading(false)
    }
  }

  const handleSave = async (data: UpdateUserData) => {
    if (!id) {
      throw new Error('ID пользователя не указан')
    }

    try {
      setSaving(true)
      setError(null)
      setSuccess(false)

      const result = await usersApi.update(Number(id), data)

      // Обновляем данные пользователя после успешного сохранения
      if (result.data) {
        setUserData(result.data)
      }

      setSuccess(true)
      setTimeout(() => {
        setSuccess(false)
      }, 2000)
    } catch (err: any) {
      console.error('Ошибка обновления пользователя:', err)
      const apiError = err as ApiError
      let errorMessage = apiError.message || 'Не удалось обновить пользователя'
      if (apiError.errors) {
        errorMessage += ': ' + Object.values(apiError.errors).flat().join(', ')
      }
      throw new Error(errorMessage)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  if (error && !userData) {
    return (
      <div className="settings-page">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>
          Ошибка: {error}
        </div>
      </div>
    )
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
        <div className="edit-user-page">
          <div className="edit-user-header">
            <h2 className="edit-user-title">Редактировать пользователя</h2>
            {success && (
              <div className="edit-user-success">
                Данные успешно сохранены!
              </div>
            )}
          </div>
          <Tabs tabs={tabs} activeTab={activeTab} onTabChange={setActiveTab} />
          <div className="edit-user-content">
            {activeTab === 'account' && (
              <AccountDetailsTab
                userData={userData}
                onSave={handleSave}
                saving={saving}
              />
            )}
            {activeTab === 'profile' && (
              <ProfileTab
                userData={userData}
                onSave={handleSave}
                saving={saving}
              />
            )}
            {activeTab === 'information' && (
              <InformationTab userData={userData} />
            )}
            {activeTab === 'assignments' && (
              <AssignmentsTab
                userData={userData}
                onSave={handleSave}
                saving={saving}
              />
            )}
          </div>
        </div>
      </div>
    </div>
  )
}

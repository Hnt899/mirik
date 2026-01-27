import { useState, useEffect } from 'react'
import { User, UpdateUserData } from '../../../api/users'
import '../../../components/Form/Form.css'

interface AccountDetailsTabProps {
  userData: User | null
  onSave: (data: UpdateUserData) => Promise<void>
  saving: boolean
}

export default function AccountDetailsTab({ userData, onSave, saving }: AccountDetailsTabProps) {
  const [username, setUsername] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (userData) {
      setUsername(userData.username || '')
      setEmail(userData.email || '')
      setPassword('')
    }
  }, [userData])

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)

    if (!username.trim() || !email.trim()) {
      setError('Имя пользователя и e-mail обязательны')
      return
    }

    const updateData: UpdateUserData = {
      username: username.trim(),
      email: email.trim(),
    }

    if (password.trim()) {
      updateData.password = password.trim()
    }

    try {
      await onSave(updateData)
      setPassword('') // Очищаем пароль после успешного сохранения
    } catch (err: any) {
      setError(err.message || 'Ошибка сохранения')
    }
  }

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
          {error}
        </div>
      )}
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
          }}
          disabled={saving}
          required
        />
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
          }}
          disabled={saving}
          required
        />
      </div>
      <div className="form-group">
        <label className="form-label">Новый пароль</label>
        <input
          type="password"
          className="form-input"
          placeholder="Оставьте пустым, чтобы не менять пароль"
          value={password}
          onChange={(e) => {
            setPassword(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-actions">
        <button
          type="submit"
          className="form-button"
          disabled={saving || !username.trim() || !email.trim()}
        >
          {saving ? 'Сохранение...' : 'Сохранить'}
        </button>
      </div>
    </form>
  )
}

import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../contexts/AuthContext'
import { ApiError } from '../../api/client'
import './Login.css'

export default function Login() {
  const navigate = useNavigate()
  const { login, isAuthenticated, loading } = useAuth()
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [rememberMe, setRememberMe] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [isSubmitting, setIsSubmitting] = useState(false)

  // Если уже авторизован, перенаправляем на главную
  useEffect(() => {
    if (!loading && isAuthenticated) {
      navigate('/', { replace: true })
    }
  }, [isAuthenticated, loading, navigate])

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)

    if (!username.trim() || !password.trim()) {
      setError('Введите имя пользователя и пароль')
      return
    }

    try {
      setIsSubmitting(true)
      await login(username.trim(), password, rememberMe)
      // После успешного входа перенаправление произойдет через useEffect
      navigate('/', { replace: true })
    } catch (err: any) {
      console.error('Ошибка входа:', err)
      const apiError = err as ApiError
      
      // Более информативное сообщение об ошибке
      let errorMessage = apiError.message || 'Неверное имя пользователя или пароль'
      
      // Если это таймаут или сетевая ошибка, добавляем дополнительные инструкции
      if (apiError.name === 'Timeout' || apiError.name === 'Network Error' || apiError.name === 'CORS Error') {
        errorMessage = `${errorMessage}\n\nПроверьте:\n• Запущен ли сервер (XAMPP/Apache)\n• Откройте http://glass-admin.local в браузере\n• Проверьте настройки в файле .env`
      }
      
      setError(errorMessage)
    } finally {
      setIsSubmitting(false)
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  return (
    <div className="login-page">
      <div className="login-box">
        <div className="login-logo">
          <b>Admin</b>LTE
        </div>
        <div className="card">
          <div className="card-body login-card-body">
            <p className="login-box-msg">Войдите, чтобы начать сеанс</p>

            <form onSubmit={handleSubmit}>
              {error && (
                <div className="alert alert-danger" role="alert">
                  {error}
                </div>
              )}

              <div className="input-group mb-3">
                <input
                  type="text"
                  className="form-control"
                  placeholder="Логин"
                  value={username}
                  onChange={(e) => {
                    setUsername(e.target.value)
                    setError(null)
                  }}
                  disabled={isSubmitting}
                  autoFocus
                  required
                />
                <div className="input-group-append">
                  <div className="input-group-text">
                    <span className="fas fa-user"></span>
                  </div>
                </div>
              </div>

              <div className="input-group mb-3">
                <input
                  type="password"
                  className="form-control"
                  placeholder="Пароль"
                  value={password}
                  onChange={(e) => {
                    setPassword(e.target.value)
                    setError(null)
                  }}
                  disabled={isSubmitting}
                  required
                />
                <div className="input-group-append">
                  <div className="input-group-text">
                    <span className="fas fa-lock"></span>
                  </div>
                </div>
              </div>

              <div className="row">
                <div className="col-8">
                  <div className="icheck-primary">
                    <input
                      type="checkbox"
                      id="remember"
                      checked={rememberMe}
                      onChange={(e) => setRememberMe(e.target.checked)}
                      disabled={isSubmitting}
                    />
                    <label htmlFor="remember">Запомнить меня</label>
                  </div>
                </div>
                <div className="col-4">
                  <button
                    type="submit"
                    className="btn btn-primary btn-block"
                    disabled={isSubmitting || !username.trim() || !password.trim()}
                  >
                    {isSubmitting ? 'Вход...' : 'Войти'}
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  )
}

import { createContext, useContext, useState, useEffect, ReactNode } from 'react'
import { authApi, type AuthUser } from '../api/auth'
import { ApiError } from '../api/client'

interface AuthContextType {
  user: AuthUser | null
  loading: boolean
  login: (username: string, password: string, rememberMe?: boolean) => Promise<void>
  logout: () => Promise<void>
  checkAuth: () => Promise<void>
  isAuthenticated: boolean
}

const AuthContext = createContext<AuthContextType | undefined>(undefined)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null)
  const [loading, setLoading] = useState(true)

  const checkAuth = async () => {
    try {
      setLoading(true)
      const response = await authApi.check()
      if (response.authenticated && response.data) {
        setUser(response.data)
      } else {
        setUser(null)
      }
    } catch (error) {
      console.error('Ошибка проверки авторизации:', error)
      setUser(null)
    } finally {
      setLoading(false)
    }
  }

  const login = async (username: string, password: string, rememberMe: boolean = false) => {
    try {
      setLoading(true)
      const response = await authApi.login({ username, password, rememberMe })
      if (response.success && response.data) {
        setUser(response.data)
      } else {
        throw new Error(response.message || 'Ошибка входа')
      }
    } catch (error) {
      const apiError = error as ApiError
      throw new Error(apiError.message || 'Ошибка входа')
    } finally {
      setLoading(false)
    }
  }

  const logout = async () => {
    try {
      setLoading(true)
      await authApi.logout()
      setUser(null)
    } catch (error) {
      console.error('Ошибка выхода:', error)
      // Даже если запрос не удался, очищаем состояние
      setUser(null)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    checkAuth()
  }, [])

  const value: AuthContextType = {
    user,
    loading,
    login,
    logout,
    checkAuth,
    isAuthenticated: !!user,
  }

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (context === undefined) {
    throw new Error('useAuth must be used within an AuthProvider')
  }
  return context
}

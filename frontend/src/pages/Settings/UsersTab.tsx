import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import Pagination from '../../components/Pagination/Pagination'
import { usersApi, type User } from '../../api/users'
import { ApiError } from '../../api/client'

export default function UsersTab() {
  const navigate = useNavigate()
  const [users, setUsers] = useState<User[]>([])
  const [loading, setLoading] = useState(true)
  const [currentPage, setCurrentPage] = useState(1)
  const [totalPages, setTotalPages] = useState(1)
  const [search, setSearch] = useState('')
  const pageSize = 15

  const loadUsers = async () => {
    try {
      setLoading(true)
      const response = await usersApi.getList(currentPage, pageSize, search)
      setUsers(response.data)
      setTotalPages(response.pagination.totalPages)
    } catch (error) {
      console.error('Ошибка загрузки пользователей:', error)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadUsers()
  }, [currentPage, search])

  const handleDelete = async (id: number) => {
    if (!confirm('Вы уверены, что хотите удалить этого пользователя?')) {
      return
    }

    try {
      await usersApi.delete(id)
      await loadUsers()
    } catch (error) {
      console.error('Ошибка удаления пользователя:', error)
      alert('Не удалось удалить пользователя')
    }
  }


  const columns = [
    { key: 'username', label: 'Имя пользователя', searchable: true },
    { key: 'email', label: 'E-mail', searchable: true },
    { key: 'ipRegistration', label: 'IP при регистрации', searchable: true },
    { key: 'registrationTime', label: 'Время регистрации', searchable: true },
    { key: 'lastLoginTime', label: 'Время последнего захода', searchable: true },
    { key: 'lastLoginIp', label: 'IP последнего входа', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = users.map((user, index) => ({
    username: user.username,
    email: user.email,
    ipRegistration: user.ipRegistration || '(не задано)',
    registrationTime: user.registrationTime || '-',
    lastLoginTime: user.lastLoginTime || 'Никогда',
    lastLoginIp: user.lastLoginIp || '(не задано)',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          title="Редактировать"
          onClick={() => navigate(`/settings/users/edit/${user.id}`)}
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          title="Удалить"
          onClick={() => handleDelete(user.id)}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  if (users.length === 0) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', color: '#666' }}>
        Пользователей пока нет
      </div>
    )
  }

  return (
    <div>
      <Table columns={columns} data={data} />
      <Pagination currentPage={currentPage} totalPages={totalPages} onPageChange={setCurrentPage} />
    </div>
  )
}


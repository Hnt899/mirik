import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import { rolesApi, type Role } from '../../api/roles'
import '../../components/Table/Table.css'

export default function RolesTab() {
  const navigate = useNavigate()
  const [roles, setRoles] = useState<Role[]>([])
  const [loading, setLoading] = useState(true)

  const loadRoles = async () => {
    try {
      setLoading(true)
      const response = await rolesApi.getList()
      setRoles(response.data)
    } catch (error) {
      console.error('Ошибка загрузки ролей:', error)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadRoles()
  }, [])

  const handleDelete = async (name: string) => {
    if (!confirm('Вы уверены, что хотите удалить эту роль?')) {
      return
    }

    try {
      const result = await rolesApi.delete(name)
      if (result.success === false) {
        alert(result.message || 'Не удалось удалить роль')
        return
      }
      await loadRoles()
    } catch (error: any) {
      console.error('Ошибка удаления роли:', error)
      alert(error.message || 'Не удалось удалить роль')
    }
  }

  const columns = [
    { key: 'name', label: 'Имя', searchable: true },
    { key: 'description', label: 'Описание', searchable: true },
    { key: 'ruleName', label: 'Название правила', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = roles.map((role) => ({
    name: role.name,
    description: role.description || '',
    ruleName: role.ruleName || '(не задано)',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          title="Редактировать"
          onClick={() => navigate(`/settings/roles/edit/${encodeURIComponent(role.name)}`)}
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          title="Удалить"
          onClick={() => handleDelete(role.name)}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  if (roles.length === 0) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', color: '#666' }}>
        Ролей пока нет
      </div>
    )
  }

  return <Table columns={columns} data={data} />
}


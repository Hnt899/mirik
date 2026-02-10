import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import { permissionsApi, type Permission } from '../../api/permissions'
import '../../components/Table/Table.css'

export default function PermissionsTab() {
  const navigate = useNavigate()
  const [permissions, setPermissions] = useState<Permission[]>([])
  const [loading, setLoading] = useState(true)

  const loadPermissions = async () => {
    try {
      setLoading(true)
      const response = await permissionsApi.getList()
      setPermissions(response.data)
    } catch (error) {
      console.error('Ошибка загрузки разрешений:', error)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadPermissions()
  }, [])

  const handleDelete = async (name: string) => {
    if (!confirm('Вы уверены, что хотите удалить это разрешение?')) {
      return
    }

    try {
      const result = await permissionsApi.delete(name)
      if (result.success === false) {
        alert(result.message || 'Не удалось удалить разрешение')
        return
      }
      await loadPermissions()
    } catch (error: any) {
      console.error('Ошибка удаления разрешения:', error)
      alert(error.message || 'Не удалось удалить разрешение')
    }
  }

  const columns = [
    { key: 'name', label: 'Имя', searchable: true },
    { key: 'description', label: 'Описание', searchable: true },
    { key: 'ruleName', label: 'Название правила', searchable: true },
    { key: 'actions', label: '' },
  ]

  const data = permissions.map((permission) => ({
    name: permission.name,
    description: permission.description || '',
    ruleName: permission.ruleName || '(не задано)',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          title="Редактировать"
          onClick={() => navigate(`/settings/permissions/edit/${encodeURIComponent(permission.name)}`)}
        >
          <img src="/edit.svg" alt="Редактировать" />
        </button>
        <button
          className="action-button delete"
          title="Удалить"
          onClick={() => handleDelete(permission.name)}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  if (permissions.length === 0) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', color: '#666' }}>
        Разрешений пока нет
      </div>
    )
  }

  return <Table columns={columns} data={data} />
}


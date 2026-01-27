import { useState, useEffect } from 'react'
import { User, UpdateUserData, UserAssignments } from '../../../api/users'
import { rolesApi, type Role } from '../../../api/roles'
import { permissionsApi, type Permission } from '../../../api/permissions'
import '../../../components/Form/Form.css'
import './AssignmentsTab.css'

interface AssignmentsTabProps {
  userData: User | null
  onSave: (data: UpdateUserData) => Promise<void>
  saving: boolean
}

export default function AssignmentsTab({ userData, onSave, saving }: AssignmentsTabProps) {
  const [availableRoles, setAvailableRoles] = useState<Role[]>([])
  const [availablePermissions, setAvailablePermissions] = useState<Permission[]>([])
  const [selectedRoles, setSelectedRoles] = useState<string[]>([])
  const [selectedPermissions, setSelectedPermissions] = useState<string[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    loadData()
  }, [])

  useEffect(() => {
    if (userData?.assignments) {
      setSelectedRoles(userData.assignments.roles || [])
      setSelectedPermissions(userData.assignments.permissions || [])
    }
  }, [userData])

  const loadData = async () => {
    try {
      setLoading(true)
      const [rolesResponse, permissionsResponse] = await Promise.all([
        rolesApi.getList(),
        permissionsApi.getList(),
      ])
      setAvailableRoles(rolesResponse.data)
      setAvailablePermissions(permissionsResponse.data)
    } catch (err: any) {
      console.error('Ошибка загрузки данных:', err)
      setError('Не удалось загрузить роли и разрешения')
    } finally {
      setLoading(false)
    }
  }

  const handleRoleToggle = (roleName: string) => {
    setSelectedRoles((prev) =>
      prev.includes(roleName)
        ? prev.filter((r) => r !== roleName)
        : [...prev, roleName]
    )
    setError(null)
  }

  const handlePermissionToggle = (permissionName: string) => {
    setSelectedPermissions((prev) =>
      prev.includes(permissionName)
        ? prev.filter((p) => p !== permissionName)
        : [...prev, permissionName]
    )
    setError(null)
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)

    const assignmentsData: UserAssignments = {
      roles: selectedRoles,
      permissions: selectedPermissions,
    }

    const updateData: UpdateUserData = {
      assignments: assignmentsData,
    }

    try {
      await onSave(updateData)
    } catch (err: any) {
      setError(err.message || 'Ошибка сохранения')
    }
  }

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
          {error}
        </div>
      )}

      <div className="assignments-section">
        <h3 className="assignments-section-title">Роли</h3>
        <div className="assignments-list">
          {availableRoles.length === 0 ? (
            <div className="assignments-empty">Ролей пока нет</div>
          ) : (
            availableRoles.map((role) => (
              <label key={role.name} className="assignment-item">
                <input
                  type="checkbox"
                  checked={selectedRoles.includes(role.name)}
                  onChange={() => handleRoleToggle(role.name)}
                  disabled={saving}
                />
                <span className="assignment-label">
                  <strong>{role.name}</strong>
                  {role.description && <span className="assignment-description"> - {role.description}</span>}
                </span>
              </label>
            ))
          )}
        </div>
      </div>

      <div className="assignments-section">
        <h3 className="assignments-section-title">Разрешения</h3>
        <div className="assignments-list">
          {availablePermissions.length === 0 ? (
            <div className="assignments-empty">Разрешений пока нет</div>
          ) : (
            availablePermissions.map((permission) => (
              <label key={permission.name} className="assignment-item">
                <input
                  type="checkbox"
                  checked={selectedPermissions.includes(permission.name)}
                  onChange={() => handlePermissionToggle(permission.name)}
                  disabled={saving}
                />
                <span className="assignment-label">
                  <strong>{permission.name}</strong>
                  {permission.description && <span className="assignment-description"> - {permission.description}</span>}
                </span>
              </label>
            ))
          )}
        </div>
      </div>

      <div className="form-actions">
        <button
          type="submit"
          className="form-button"
          disabled={saving}
        >
          {saving ? 'Сохранение...' : 'Сохранить'}
        </button>
      </div>
    </form>
  )
}

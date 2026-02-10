import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import Table from '../../components/Table/Table'
import { rulesApi, type Rule } from '../../api/rules'
import '../../components/Table/Table.css'

export default function RulesTab() {
  const navigate = useNavigate()
  const [rules, setRules] = useState<Rule[]>([])
  const [loading, setLoading] = useState(true)

  const loadRules = async () => {
    try {
      setLoading(true)
      const response = await rulesApi.getList()
      setRules(response.data)
    } catch (error) {
      console.error('Ошибка загрузки правил:', error)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadRules()
  }, [])

  const handleDelete = async (name: string) => {
    if (!confirm('Вы уверены, что хотите удалить это правило?')) {
      return
    }

    try {
      console.log('Удаление правила. Имя:', name)
      console.log('Закодированное имя:', encodeURIComponent(name))
      const result = await rulesApi.delete(name)
      if (result.success === false) {
        alert(result.message || 'Не удалось удалить правило')
        return
      }
      await loadRules()
    } catch (error: any) {
      console.error('Ошибка удаления правила:', error)
      console.error('Имя правила:', name)
      alert(error.message || 'Не удалось удалить правило')
    }
  }

  const columns = [
    { key: 'name', label: 'Имя', searchable: true },
    { key: 'className', label: 'Класс' },
    { key: 'createdAt', label: 'Дата создания' },
    { key: 'updatedAt', label: 'Дата редактирования' },
    { key: 'actions', label: '' },
  ]

  const data = rules.map((rule) => ({
    name: rule.name,
    className: rule.className,
    createdAt: rule.createdAt || '-',
    updatedAt: rule.updatedAt || '-',
    actions: (
      <div className="table-actions">
        <button
          className="action-button edit"
          title="Просмотр"
          onClick={() => navigate(`/settings/rules/edit/${encodeURIComponent(rule.name)}`)}
        >
          <img src="/edit.svg" alt="Просмотр" />
        </button>
        <button
          className="action-button delete"
          title="Удалить"
          onClick={() => handleDelete(rule.name)}
        >
          <img src="/delete.svg" alt="Удалить" />
        </button>
      </div>
    ),
  }))

  if (loading) {
    return <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
  }

  if (rules.length === 0) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', color: '#666' }}>
        Правил пока нет
      </div>
    )
  }

  return <Table columns={columns} data={data} />
}


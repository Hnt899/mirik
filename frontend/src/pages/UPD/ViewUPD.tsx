import { useState, useEffect } from 'react'
import { useParams } from 'react-router-dom'
import Tabs from '../../components/Tabs/Tabs'
import UPDDetails from './UPDDetails'
import UPDProducts from './UPDProducts'
import { utdApi } from '../../api'
import Layout from '../../components/Layout/Layout'
import './ViewUPD.css'
import './UPD.css'

export default function ViewUPD() {
  const { id } = useParams<{ id: string }>()
  const [activeTab, setActiveTab] = useState('details')
  const [needsActualization, setNeedsActualization] = useState(false)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const loadUtdData = async () => {
      if (!id) return
      try {
        setLoading(true)
        const utd = await utdApi.getById(Number(id))
        setNeedsActualization(utd.NeedsActualization || false)
      } catch (err) {
        console.error('Ошибка загрузки УПД:', err)
      } finally {
        setLoading(false)
      }
    }
    loadUtdData()
  }, [id])

  const tabs = [
    { id: 'details', label: 'Детальная информация' },
    { id: 'products', label: 'Товары в заказе' },
  ]

  return (
    <Layout breadcrumbs={['Главная', 'Справочники', 'УПД', id || '']}>
      <div className="view-upd-page">
        <h1 className="view-upd-title">УПД: {id}</h1>
        {!loading && needsActualization && (
          <div className="upd-warning-banner">
            <span className="upd-warning-banner-icon">⚠</span>
            <span className="upd-warning-banner-text">
              УПД и заказ имеют различия. Необходима актуализация.
            </span>
          </div>
        )}
        <div className="view-upd-tabs-wrapper">
          <Tabs tabs={tabs} activeTab={activeTab} onTabChange={setActiveTab} />
        </div>
        <div className="view-upd-content-wrapper">
          {activeTab === 'details' && <UPDDetails id={id || ''} />}
          {activeTab === 'products' && <UPDProducts id={id || ''} />}
        </div>
      </div>
    </Layout>
  )
}


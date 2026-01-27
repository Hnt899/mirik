import { useState, useEffect } from 'react'
import Table from '../../components/Table/Table'
import { utdApi, UTDProduct } from '../../api'
import './UPDProducts.css'

interface UPDProductsProps {
  id: string
}

export default function UPDProducts({ id }: UPDProductsProps) {
  const [products, setProducts] = useState<UTDProduct[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    const loadProducts = async () => {
      try {
        setLoading(true)
        setError(null)
        const data = await utdApi.getProducts(Number(id))
        setProducts(data)
      } catch (err) {
        console.error('Ошибка загрузки товаров УПД:', err)
        setError('Не удалось загрузить товары')
      } finally {
        setLoading(false)
      }
    }

    if (id) {
      loadProducts()
    }
  }, [id])

  const columns = [
    { key: 'number', label: '№' },
    { key: 'name', label: 'Наименование товара' },
    { key: 'quantity', label: 'Количество' },
    { key: 'unitPrice', label: 'Цена за единицу' },
    { key: 'costWithoutTax', label: 'Стоимость без налога-всего' },
    { key: 'taxRate', label: 'Налоговая ставка' },
    { key: 'taxAmount', label: 'Сумма налога' },
    { key: 'costWithTax', label: 'Стоимость с налогом-всего' },
  ]

  const data = products.map((product, index) => ({
    number: product.number || index + 1,
    name: product.name || '',
    quantity: product.quantity.toFixed(2),
    unitPrice: product.unitPrice.toFixed(2),
    costWithoutTax: product.costWithoutTax.toFixed(2),
    taxRate: product.taxRate ? `${product.taxRate}%` : '0%',
    taxAmount: product.taxAmount.toFixed(2),
    costWithTax: product.costWithTax.toFixed(2),
  }))

  const totalCost = products.reduce((sum, product) => sum + product.costWithTax, 0)

  if (loading) {
    return (
      <div className="upd-products">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка товаров...</div>
      </div>
    )
  }

  if (error) {
    return (
      <div className="upd-products">
        <div style={{ padding: '20px', textAlign: 'center', color: 'red' }}>{error}</div>
      </div>
    )
  }

  return (
    <div className="upd-products">
      <div className="upd-products-table-wrapper">
        <Table columns={columns} data={data} selectable={false} />
      </div>
      <div className="upd-products-total">
        <span>ВСЕГО: {totalCost.toFixed(2)}</span>
      </div>
    </div>
  )
}


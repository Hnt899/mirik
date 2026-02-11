import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { orderProductsApi, priceListApi, ordersApi, ProductInOrder, PriceListItem, Order } from '../../api'
import AddProductDrawer from './AddProductDrawer'
import ReplaceFormulaModal from './ReplaceFormulaModal'
import '../../components/Form/Form.css'
import './OrderProducts.css'

interface OrderProductsProps {
  orderNumber: number
  coefficient?: number | null // Коэффициент для пересчета в реальном времени
}

export default function OrderProducts({ orderNumber, coefficient }: OrderProductsProps) {
  const navigate = useNavigate()
  const [products, setProducts] = useState<ProductInOrder[]>([])
  const [loading, setLoading] = useState(true)
  const [selectedProducts, setSelectedProducts] = useState<Set<number>>(new Set())
  const [isAddDrawerOpen, setIsAddDrawerOpen] = useState(false)
  const [isReplaceModalOpen, setIsReplaceModalOpen] = useState(false)
  const [editingProduct, setEditingProduct] = useState<ProductInOrder | null>(null)
  const [order, setOrder] = useState<Order | null>(null)

  // Загрузка товаров и данных заказа
  useEffect(() => {
    async function loadData() {
      try {
        setLoading(true)
        const [productsData, orderData] = await Promise.all([
          orderProductsApi.getProducts(orderNumber),
          ordersApi.getById(orderNumber),
        ])
        setProducts(productsData)
        setOrder(orderData)
      } catch (error) {
        console.error('Ошибка загрузки данных:', error)
      } finally {
        setLoading(false)
      }
    }
    loadData()
  }, [orderNumber])

  // Перезагрузка товаров при изменении коэффициента (если он был сохранен)
  useEffect(() => {
    if (coefficient === null && order) {
      // Коэффициент сброшен (после сохранения), перезагружаем товары из БД
      reloadProducts()
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [coefficient])

  // Перезагрузка товаров
  const reloadProducts = async () => {
    try {
      const productsData = await orderProductsApi.getProducts(orderNumber)
      console.log('Товары загружены из API:', productsData)
      // Логируем комментарии для каждого товара
      productsData.forEach((product, index) => {
        console.log(`Товар #${index + 1} (ID: ${product.ID}): Comment = "${product.Comment}" (тип: ${typeof product.Comment})`)
      })
      setProducts(productsData)
    } catch (error) {
      console.error('Ошибка загрузки товаров:', error)
    }
  }

  // Обработчик обновления товара
  const handleUpdateProduct = async (productId: number, productData: {
    productId: number
    width: number
    height: number
    quantity: number
    comment?: string
  }) => {
    try {
      // Валидация данных перед отправкой
      if (!productData.productId || productData.productId <= 0) {
        alert('Выберите формулу (товар)')
        return
      }
      
      if (!productData.width || productData.width <= 0) {
        alert('Введите ширину')
        return
      }
      
      if (!productData.height || productData.height <= 0) {
        alert('Введите высоту')
        return
      }
      
      if (!productData.quantity || productData.quantity <= 0) {
        alert('Введите количество')
        return
      }

      // Убеждаемся, что все значения - числа
      const requestData = {
        ProductID: Number(productData.productId),
        Width: Number(productData.width),
        Height: Number(productData.height),
        Quantity: Number(productData.quantity),
        Comment: productData.comment || '',
      }

      console.log('Отправка данных для обновления товара:', requestData)
      console.log('Комментарий:', requestData.Comment, typeof requestData.Comment)

      await orderProductsApi.updateProduct(orderNumber, productId, requestData)
      await reloadProducts()
      setIsAddDrawerOpen(false)
      setEditingProduct(null)
    } catch (error: any) {
      console.error('Ошибка обновления товара:', error)
      alert(`Ошибка обновления товара: ${error?.message || 'Неизвестная ошибка'}`)
    }
  }

  // Обработчик добавления товара
  const handleAddProduct = async (productData: {
    productId: number
    width: number
    height: number
    quantity: number
    comment?: string
  }) => {
    try {
      // Валидация данных перед отправкой
      if (!productData.productId || productData.productId <= 0) {
        alert('Выберите формулу (товар)')
        return
      }
      
      if (!productData.width || productData.width <= 0) {
        alert('Введите ширину')
        return
      }
      
      if (!productData.height || productData.height <= 0) {
        alert('Введите высоту')
        return
      }
      
      if (!productData.quantity || productData.quantity <= 0) {
        alert('Введите количество')
        return
      }

      // Убеждаемся, что все значения - числа
      const requestData = {
        ProductID: Number(productData.productId),
        Width: Number(productData.width),
        Height: Number(productData.height),
        Quantity: Number(productData.quantity),
        Comment: productData.comment || '',
      }

      console.log('Отправка данных товара:', requestData)
      console.log('Типы данных:', {
        ProductID: typeof requestData.ProductID,
        Width: typeof requestData.Width,
        Height: typeof requestData.Height,
        Quantity: typeof requestData.Quantity,
      })

      await orderProductsApi.addProduct(orderNumber, requestData)
      await reloadProducts()
      setIsAddDrawerOpen(false)
    } catch (error: any) {
      console.error('Ошибка добавления товара:', error)
      alert(`Ошибка добавления товара: ${error?.message || 'Неизвестная ошибка'}`)
    }
  }

  // Обработчик удаления товара
  const handleDeleteProduct = async (productId: number) => {
    if (!confirm('Вы уверены, что хотите удалить этот товар?')) {
      return
    }
    try {
      await orderProductsApi.deleteProduct(orderNumber, productId)
      await reloadProducts()
      setSelectedProducts(prev => {
        const newSet = new Set(prev)
        newSet.delete(productId)
        return newSet
      })
    } catch (error: any) {
      console.error('Ошибка удаления товара:', error)
      alert(`Ошибка удаления товара: ${error?.message || 'Неизвестная ошибка'}`)
    }
  }

  // Обработчик выбора товара
  const handleToggleProduct = (productId: number) => {
    setSelectedProducts(prev => {
      const newSet = new Set(prev)
      if (newSet.has(productId)) {
        newSet.delete(productId)
      } else {
        newSet.add(productId)
      }
      return newSet
    })
  }

  // Обработчик "Выбрать всё"
  const handleSelectAll = () => {
    if (selectedProducts.size === products.length) {
      setSelectedProducts(new Set())
    } else {
      setSelectedProducts(new Set(products.map(p => p.ID)))
    }
  }

  // Обработчик замены формулы
  const handleReplaceFormula = async (priceListId: number) => {
    if (selectedProducts.size === 0) {
      alert('Выберите товары для замены формулы')
      return
    }
    
    // Сохраняем выбранные товары в переменную перед отправкой
    const productIdsArray = Array.from(selectedProducts)
    
    console.log('Замена формулы для товаров:', {
      orderNumber,
      productIds: productIdsArray,
      priceListId,
    })
    
    try {
      await orderProductsApi.changeFormula(orderNumber, productIdsArray, priceListId)
      await reloadProducts()
      setSelectedProducts(new Set())
      setIsReplaceModalOpen(false)
      alert('Формула успешно заменена!')
    } catch (error: any) {
      console.error('Ошибка замены формулы:', error)
      alert(`Ошибка замены формулы: ${error?.message || 'Неизвестная ошибка'}`)
    }
  }

  // Функция для расчета цены с учетом коэффициента
  const getPriceWithCoefficient = (product: ProductInOrder): number => {
    // Если передан коэффициент из поля ввода (еще не сохранен), используем его
    // Иначе используем коэффициент из товара
    const effectiveCoefficient = coefficient !== null && coefficient !== undefined 
      ? coefficient 
      : (product.Coefficient || 1)
    
    // Price теперь базовая цена (без коэффициента) из API
    const basePrice = product.Price
    
    // Возвращаем цену с коэффициентом
    return basePrice * effectiveCoefficient
  }

  // Функция для расчета суммы с учетом коэффициента
  const getSumWithCoefficient = (product: ProductInOrder): number => {
    const effectiveCoefficient = coefficient !== null && coefficient !== undefined 
      ? coefficient 
      : (product.Coefficient || 1)
    
    // Вычисляем базовую сумму: Sum уже с коэффициентом из API, делим на старый коэффициент
    // Если коэффициент не задан или равен 0, используем Sum как есть
    const oldCoefficient = product.Coefficient && product.Coefficient > 0 ? product.Coefficient : 1
    const baseSum = product.Sum / oldCoefficient
    
    // Возвращаем сумму с новым коэффициентом
    return baseSum * effectiveCoefficient
  }

  // Расчет общей суммы с учетом коэффициента
  const totalSum = products.reduce((sum, product) => sum + getSumWithCoefficient(product), 0)

  if (loading) {
    return (
      <div className="order-products">
        <div style={{ padding: '20px', textAlign: 'center' }}>Загрузка...</div>
      </div>
    )
  }

  return (
    <div className="order-products">
      <div className="products-header">
        <h2 className="products-title">Товары</h2>
        <div className="products-actions">
          <button className="action-link" onClick={() => setIsReplaceModalOpen(true)}>
            Заменить формулу
          </button>
          <button className="action-link" onClick={() => setIsAddDrawerOpen(true)}>
            Добавить товар +
          </button>
          <button className="action-link" onClick={handleSelectAll}>
            {selectedProducts.size === products.length ? 'Снять выделение' : 'Выбрать все'}
          </button>
        </div>
      </div>

      {products.length === 0 ? (
        <div className="empty-state">
          <div className="empty-icon">🛒✓</div>
          <div className="empty-text">Здесь будут отображаться товары в заказе</div>
        </div>
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px', width: '100%', alignSelf: 'flex-start' }}>
          <div className="products-list">
            {products.map((product, index) => (
              <div key={product.ID} className={`product-item ${selectedProducts.has(product.ID) ? 'selected' : ''}`}>
                <div className="product-item-header">
                  <input
                    type="checkbox"
                    className="product-checkbox"
                    checked={selectedProducts.has(product.ID)}
                    onChange={() => handleToggleProduct(product.ID)}
                  />
                  <span className="product-number">#{index + 1}</span>
                  <span className="product-formula">{product.ProductName}</span>
                  <div className="product-actions">
                    <button
                      className="action-button layout"
                      title="Расклад"
                      onClick={() => {
                        navigate(`/orders/${orderNumber}/products/${product.ID}/layout`)
                      }}
                    >
                      <img src="/p.svg" alt="Расклад" />
                    </button>
                    <button
                      className="action-button edit"
                      title="Редактировать"
                      onClick={() => {
                        setEditingProduct(product)
                        setIsAddDrawerOpen(true)
                      }}
                    >
                      <img src="/edit.svg" alt="Редактировать" />
                    </button>
                    <button
                      className="action-button delete"
                      title="Удалить"
                      onClick={() => handleDeleteProduct(product.ID)}
                    >
                      <img src="/delete.svg" alt="Удалить" />
                    </button>
                  </div>
                </div>
                <div className="product-item-body">
                  <div className="product-field">
                    <span className="field-label">Ширина:</span>
                    <span className="field-value">{product.Width} ММ</span>
                  </div>
                  <div className="product-field">
                    <span className="field-label">Высота:</span>
                    <span className="field-value">{product.Height} ММ</span>
                  </div>
                  <div className="product-field">
                    <span className="field-label">Кол-во:</span>
                    <span className="field-value">{product.Quantity}</span>
                  </div>
                  <div className="product-field">
                    <span className="field-label">Площадь:</span>
                    <span className="field-value">{product.Square} м²</span>
                  </div>
                  <div className="product-field">
                    <span className="field-label">Цена:</span>
                    <span className="field-value">
                      {getPriceWithCoefficient(product).toFixed(2)} Р
                    </span>
                  </div>
                  <div className="product-field">
                    <span className="field-label">Сумма:</span>
                    <span className="field-value">
                      {getSumWithCoefficient(product).toFixed(2)} Р
                    </span>
                  </div>
                  <div className="product-field" style={{ gridColumn: '1 / -1' }}>
                    <span className="field-label">Комментарий:</span>
                    <span className="field-value" style={{ minHeight: '20px' }}>
                      {product.Comment || '(нет комментария)'}
                    </span>
                  </div>
                </div>
              </div>
            ))}
          </div>

          <div className="products-total">
            <span>ВСЕГО: {totalSum.toFixed(2)} Р</span>
          </div>
        </div>
      )}

      <button className="form-button save-button" onClick={() => navigate('/orders')}>
        Сохранить
      </button>

      <AddProductDrawer
        isOpen={isAddDrawerOpen}
        onClose={() => {
          setIsAddDrawerOpen(false)
          setEditingProduct(null)
        }}
        onAdd={handleAddProduct}
        onUpdate={handleUpdateProduct}
        orderId={orderNumber}
        order={order}
        editingProduct={editingProduct}
      />
      <ReplaceFormulaModal
        isOpen={isReplaceModalOpen}
        onClose={() => setIsReplaceModalOpen(false)}
        onReplace={handleReplaceFormula}
      />
    </div>
  )
}

import { useState, useEffect } from 'react'
import Drawer from '../../components/Drawer/Drawer'
import FormulaSelect from '../../components/FormulaSelect/FormulaSelect'
import { priceListApi, PriceListItem, Order } from '../../api'
import '../../components/Form/Form.css'
import './AddProductDrawer.css'

interface AddProductDrawerProps {
  isOpen: boolean
  onClose: () => void
  onAdd: (productData: {
    productId: number
    width: number
    height: number
    quantity: number
    comment?: string
  }) => void
  orderId: number
  order: Order | null
  editingProduct?: {
    ID: number
    ProductID: number
    Width: number
    Height: number
    Quantity: number
    Comment?: string
  } | null
  onUpdate?: (productId: number, productData: {
    productId: number
    width: number
    height: number
    quantity: number
    comment?: string
  }) => void
}

export default function AddProductDrawer({ isOpen, onClose, onAdd, orderId, order, editingProduct, onUpdate }: AddProductDrawerProps) {
  const [formulas, setFormulas] = useState<PriceListItem[]>([])
  const [formData, setFormData] = useState({
    productId: '',
    width: '',
    height: '',
    quantity: '',
    comment: '',
  })
  
  // Заполняем форму при редактировании
  useEffect(() => {
    if (editingProduct && isOpen) {
      setFormData({
        productId: editingProduct.ProductID.toString(),
        width: editingProduct.Width.toString(),
        height: editingProduct.Height.toString(),
        quantity: editingProduct.Quantity.toString(),
        comment: editingProduct.Comment || '',
      })
    } else if (!editingProduct && isOpen) {
      // Сброс формы при добавлении нового товара
      setFormData({
        productId: '',
        width: '',
        height: '',
        quantity: '',
        comment: '',
      })
    }
  }, [editingProduct, isOpen])
  
  // Расчетные поля
  const [calculated, setCalculated] = useState({
    area: 0,
    price: 0,
    sum: 0,
  })

  // Загрузка формул для расчетов
  useEffect(() => {
    if (isOpen) {
      loadFormulas()
    }
  }, [isOpen])

  const loadFormulas = async () => {
    try {
      const data = await priceListApi.getAll()
      setFormulas(data)
    } catch (error) {
      console.error('Ошибка загрузки формул:', error)
    }
  }

  // Расчеты на основе формул из бэка
  useEffect(() => {
    calculateFields()
  }, [formData.productId, formData.width, formData.height, formData.quantity, order, formulas])

  const calculateFields = () => {
    const width = parseFloat(formData.width) || 0
    const height = parseFloat(formData.height) || 0
    const quantity = parseFloat(formData.quantity) || 0
    const productId = parseInt(formData.productId) || 0

    // Площадь одной единицы (м²) = ширина * высота / 1000000
    const oneSquare = width * height / 1000000
    
    // Площадь всего = площадь одной * количество
    const area = Math.round(oneSquare * quantity * 100) / 100

    // Определяем цену: если площадь одной единицы > 0.2 м², то цена за м², иначе цена за штуку
    const selectedFormula = formulas.find(f => f.ID === productId)
    let price = 0
    if (selectedFormula) {
      if (oneSquare > 0.2) {
        price = selectedFormula.PricePerMetr || 0
      } else {
        price = selectedFormula.PricePerPiece || 0
      }
    }

    // Коэффициент из заказа или клиента (используем RightCoefficient если есть, иначе Coefficient, иначе 1)
    const coefficient = order?.RightCoefficient || order?.Coefficient || 1

    // Сумма: если площадь одной <= 0.2, то цена * коэффициент * количество
    // Иначе: площадь * количество * цена * коэффициент
    let sum = 0
    if (quantity > 0) {
      if (oneSquare <= 0.2) {
        sum = price * coefficient * quantity
      } else {
        sum = Math.round(area * price * coefficient * 100) / 100
      }
    }

    setCalculated({
      area,
      price,
      sum,
    })
  }

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    
    // Валидация: проверяем, что productId не пустой и является валидным числом
    const productId = parseInt(formData.productId)
    if (!formData.productId || isNaN(productId) || productId <= 0) {
      alert('Выберите формулу')
      return
    }
    
    const width = parseFloat(formData.width)
    const height = parseFloat(formData.height)
    const quantity = parseFloat(formData.quantity)
    
    if (isNaN(width) || width <= 0) {
      alert('Введите корректную ширину')
      return
    }
    
    if (isNaN(height) || height <= 0) {
      alert('Введите корректную высоту')
      return
    }
    
    if (isNaN(quantity) || quantity <= 0) {
      alert('Введите корректное количество')
      return
    }

    const productData = {
      productId,
      width,
      height,
      quantity,
      comment: formData.comment,
    }

    console.log('Данные формы перед отправкой:', productData)

    if (editingProduct && onUpdate) {
      // Режим редактирования
      onUpdate(editingProduct.ID, productData)
    } else {
      // Режим добавления
      onAdd(productData)
    }

    // Сброс формы
    setFormData({
      productId: '',
      width: '',
      height: '',
      quantity: '',
      comment: '',
    })
  }

  return (
    <Drawer isOpen={isOpen} onClose={onClose} title={editingProduct ? "Редактировать товар" : "Добавить товар в заказ"}>
      <form className="add-product-form" onSubmit={handleSubmit}>
        <div className="form-group">
          <label className="form-label">Выберите формулу</label>
          <FormulaSelect
            value={formData.productId}
            onChange={(value) => {
              console.log('FormulaSelect onChange:', value, typeof value)
              setFormData(prev => ({ ...prev, productId: value }))
            }}
            placeholder="Выбрать"
            className="form-input"
          />
          {formData.productId && (
            <div style={{ fontSize: '12px', color: '#666', marginTop: '4px' }}>
              Выбрано: ID {formData.productId}
            </div>
          )}
        </div>
        <div className="form-group">
          <label className="form-label">Ширина, ММ</label>
          <input
            type="number"
            step="1"
            className="form-input"
            placeholder="Введите ширину"
            value={formData.width}
            onChange={(e) => setFormData(prev => ({ ...prev, width: e.target.value }))}
            required
          />
        </div>
        <div className="form-group">
          <label className="form-label">Высота, ММ</label>
          <input
            type="number"
            step="1"
            className="form-input"
            placeholder="Введите высоту"
            value={formData.height}
            onChange={(e) => setFormData(prev => ({ ...prev, height: e.target.value }))}
            required
          />
        </div>
        <div className="form-group">
          <label className="form-label">Количество</label>
          <input
            type="number"
            step="1"
            className="form-input"
            placeholder="Введите количество"
            value={formData.quantity}
            onChange={(e) => setFormData(prev => ({ ...prev, quantity: e.target.value }))}
            required
          />
        </div>
        <div className="form-group">
          <label className="form-label">Площадь, м²</label>
          <input
            type="text"
            className="form-input"
            value={calculated.area.toFixed(2)}
            readOnly
            style={{ backgroundColor: '#f5f5f5' }}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Цена, Р</label>
          <input
            type="text"
            className="form-input"
            value={calculated.price.toFixed(2)}
            readOnly
            style={{ backgroundColor: '#f5f5f5' }}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Сумма</label>
          <input
            type="text"
            className="form-input"
            value={calculated.sum.toFixed(2)}
            readOnly
            style={{ backgroundColor: '#f5f5f5' }}
          />
        </div>
        <div className="form-group">
          <label className="form-label">Комментарий</label>
          <textarea
            className="form-input"
            rows={4}
            placeholder="Введите комментарий"
            value={formData.comment}
            onChange={(e) => setFormData(prev => ({ ...prev, comment: e.target.value }))}
          />
        </div>
        <button type="submit" className="form-button">
          {editingProduct ? 'Сохранить изменения' : 'Добавить товар'}
        </button>
      </form>
    </Drawer>
  )
}

import { useState, useEffect } from 'react'
import Modal from '../../components/Modal/Modal'
import FormulaSelect from '../../components/FormulaSelect/FormulaSelect'
import '../../components/Form/Form.css'
import './ReplaceFormulaModal.css'

interface ReplaceFormulaModalProps {
  isOpen: boolean
  onClose: () => void
  onReplace: (priceListId: number) => void
}

export default function ReplaceFormulaModal({ isOpen, onClose, onReplace }: ReplaceFormulaModalProps) {
  const [selectedFormulaId, setSelectedFormulaId] = useState('')

  useEffect(() => {
    if (!isOpen) {
      setSelectedFormulaId('')
    }
  }, [isOpen])

  const handleReplace = () => {
    if (!selectedFormulaId) {
      alert('Выберите формулу')
      return
    }
    onReplace(parseInt(selectedFormulaId))
  }

  return (
    <Modal isOpen={isOpen} onClose={onClose} title="Заменить формулу">
      <div className="replace-formula-form">
        <div className="form-group">
          <label className="form-label">Выберите формулу</label>
          <FormulaSelect
            value={selectedFormulaId}
            onChange={setSelectedFormulaId}
            placeholder="Выбрать"
            className="form-input"
          />
        </div>
        <button className="form-button replace-button" onClick={handleReplace}>
          Заменить
        </button>
      </div>
    </Modal>
  )
}

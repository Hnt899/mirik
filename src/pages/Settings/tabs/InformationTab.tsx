import { User } from '../../../api/users'
import '../../../components/Form/Form.css'
import './InformationTab.css'

interface InformationTabProps {
  userData: User | null
}

export default function InformationTab({ userData }: InformationTabProps) {
  if (!userData) {
    return <div>Загрузка...</div>
  }

  return (
    <div className="information-tab">
      <div className="info-section">
        <h3 className="info-section-title">Регистрация</h3>
        <div className="info-row">
          <span className="info-label">IP регистрации:</span>
          <span className="info-value">{userData.ipRegistration || 'Не указан'}</span>
        </div>
        <div className="info-row">
          <span className="info-label">Время регистрации:</span>
          <span className="info-value">{userData.registrationTime || 'Не указано'}</span>
        </div>
      </div>

      <div className="info-section">
        <h3 className="info-section-title">Последний вход</h3>
        <div className="info-row">
          <span className="info-label">Время последнего входа:</span>
          <span className="info-value">{userData.lastLoginTime || 'Никогда'}</span>
        </div>
        <div className="info-row">
          <span className="info-label">IP последнего входа:</span>
          <span className="info-value">{userData.lastLoginIp || 'Не указан'}</span>
        </div>
      </div>

      <div className="info-section">
        <h3 className="info-section-title">Статус</h3>
        <div className="info-row">
          <span className="info-label">Подтвержден:</span>
          <span className={`info-value ${userData.isConfirmed ? 'status-confirmed' : 'status-unconfirmed'}`}>
            {userData.isConfirmed ? 'Да' : 'Нет'}
          </span>
        </div>
        <div className="info-row">
          <span className="info-label">Заблокирован:</span>
          <span className={`info-value ${userData.isBlocked ? 'status-blocked' : 'status-active'}`}>
            {userData.isBlocked ? 'Да' : 'Нет'}
          </span>
        </div>
        {userData.passwordAge !== null && userData.passwordAge !== undefined && (
          <div className="info-row">
            <span className="info-label">Возраст пароля (дней):</span>
            <span className="info-value">{userData.passwordAge}</span>
          </div>
        )}
      </div>
    </div>
  )
}

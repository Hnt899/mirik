import { useState, useEffect } from 'react'
import { User, UpdateUserData, UserProfile } from '../../../api/users'
import '../../../components/Form/Form.css'

interface ProfileTabProps {
  userData: User | null
  onSave: (data: UpdateUserData) => Promise<void>
  saving: boolean
}

export default function ProfileTab({ userData, onSave, saving }: ProfileTabProps) {
  const [name, setName] = useState('')
  const [publicEmail, setPublicEmail] = useState('')
  const [website, setWebsite] = useState('')
  const [location, setLocation] = useState('')
  const [gravatarEmail, setGravatarEmail] = useState('')
  const [bio, setBio] = useState('')
  const [timezone, setTimezone] = useState('')
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (userData?.profile) {
      setName(userData.profile.name || '')
      setPublicEmail(userData.profile.publicEmail || '')
      setWebsite(userData.profile.website || '')
      setLocation(userData.profile.location || '')
      setGravatarEmail(userData.profile.gravatarEmail || '')
      setBio(userData.profile.bio || '')
      setTimezone(userData.profile.timezone || '')
    } else {
      setName('')
      setPublicEmail('')
      setWebsite('')
      setLocation('')
      setGravatarEmail('')
      setBio('')
      setTimezone('')
    }
  }, [userData])

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)

    const profileData: UserProfile = {
      name: name.trim() || undefined,
      publicEmail: publicEmail.trim() || undefined,
      website: website.trim() || undefined,
      location: location.trim() || undefined,
      gravatarEmail: gravatarEmail.trim() || undefined,
      bio: bio.trim() || undefined,
      timezone: timezone.trim() || undefined,
    }

    const updateData: UpdateUserData = {
      profile: profileData,
    }

    try {
      await onSave(updateData)
    } catch (err: any) {
      setError(err.message || 'Ошибка сохранения')
    }
  }

  return (
    <form className="form" onSubmit={handleSubmit}>
      {error && (
        <div style={{ padding: '12px', marginBottom: '16px', backgroundColor: '#fee', color: '#c00', borderRadius: '4px' }}>
          {error}
        </div>
      )}
      <div className="form-group">
        <label className="form-label">Имя</label>
        <input
          type="text"
          className="form-input"
          placeholder="Введите имя"
          value={name}
          onChange={(e) => {
            setName(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-group">
        <label className="form-label">Публичный e-mail</label>
        <input
          type="email"
          className="form-input"
          placeholder="Введите публичный e-mail"
          value={publicEmail}
          onChange={(e) => {
            setPublicEmail(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-group">
        <label className="form-label">Веб-сайт</label>
        <input
          type="url"
          className="form-input"
          placeholder="Введите URL веб-сайта"
          value={website}
          onChange={(e) => {
            setWebsite(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-group">
        <label className="form-label">Местоположение</label>
        <input
          type="text"
          className="form-input"
          placeholder="Введите местоположение"
          value={location}
          onChange={(e) => {
            setLocation(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-group">
        <label className="form-label">Gravatar e-mail</label>
        <input
          type="email"
          className="form-input"
          placeholder="Введите e-mail для Gravatar"
          value={gravatarEmail}
          onChange={(e) => {
            setGravatarEmail(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-group">
        <label className="form-label">Часовой пояс</label>
        <input
          type="text"
          className="form-input"
          placeholder="Введите часовой пояс"
          value={timezone}
          onChange={(e) => {
            setTimezone(e.target.value)
            setError(null)
          }}
          disabled={saving}
        />
      </div>
      <div className="form-group">
        <label className="form-label">Биография</label>
        <textarea
          className="form-input"
          placeholder="Введите биографию"
          value={bio}
          onChange={(e) => {
            setBio(e.target.value)
            setError(null)
          }}
          disabled={saving}
          rows={5}
        />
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

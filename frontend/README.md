# Админ-панель для управления заказами

Веб-приложение для управления заказами, клиентами, договорами и генерации документов (УПД, счета, накладные).

## 📋 Описание проекта

Проект состоит из двух частей:
- **Backend (Yii2/PHP)** - REST API и бизнес-логика
- **Frontend (React/TypeScript/Vite)** - современный SPA интерфейс

### Основные возможности

- 📦 Управление заказами (создание, редактирование, фильтрация, поиск)
- 👥 Управление клиентами и договорами
- 📄 Генерация документов (УПД, счета на оплату, товарные накладные)
- ✂️ Управление заданиями на раскрой
- 📊 Отчёты (13 различных отчётов)
- ⚙️ Настройки (пользователи, роли, разрешения, правила RBAC)
- 🔐 Аутентификация и авторизация

---

## 🏗️ Архитектура

### Структура проекта

```
verstka/
├── src/                          # Frontend (React + TypeScript + Vite)
│   ├── api/                      # API клиенты
│   ├── components/               # Переиспользуемые компоненты
│   ├── pages/                    # Страницы приложения
│   ├── contexts/                 # React Context (AuthContext)
│   └── App.tsx                   # Главный роутер
│
└── ПП/web/glass.dvizh.net/public_html/  # Backend (Yii2)
    ├── backend/                  # Backend приложение
    │   ├── web/                  # Web root
    │   │   ├── index.php         # Entry point
    │   │   └── storage/          # Хранилище файлов
    │   ├── controllers/api/       # REST API контроллеры
    │   ├── services/             # Бизнес-логика
    │   └── strategy/             # Паттерн Strategy (генерация документов)
    ├── common/                   # Общий код
    │   ├── models/               # ActiveRecord модели
    │   └── filters/              # Фильтры (CORS, API Key)
    └── console/                  # Console приложение
        └── migrations/           # Миграции БД
```

### Технологический стек

**Frontend:**
- React 18+ с TypeScript
- Vite (сборщик и dev-сервер)
- React Router (маршрутизация)
- Кастомный API клиент (fetch-based)

**Backend:**
- Yii2 Framework (PHP 8.1+)
- MySQL
- PhpOffice/PhpWord (генерация Word)
- PhpOffice/PhpSpreadsheet (генерация Excel/XLSX)

**API:**
- REST API (`/api/v1/`)
- Аутентификация: X-API-Key header + Session cookies
- CORS настроен для cross-domain запросов

---

## 🚀 Быстрый старт

### Требования

- **Backend:** PHP 8.1+, MySQL 5.7+, Apache/Nginx
- **Frontend:** Node.js 18+, npm/yarn
- **Опционально:** XAMPP (для локальной разработки)

### Установка

#### 1. Backend (Yii2)

```bash
cd ПП/web/glass.dvizh.net/public_html

# Установка зависимостей
composer install

# Инициализация окружения (выбрать Production для продакшена)
php init --env=Production --overwrite=All

# Настройка БД в common/config/main-local.php
# (или через переменные окружения: DB_HOST, DB_USER, DB_PASSWORD, DB_NAME)

# Применение миграций
php yii migrate --interactive=0
```

#### 2. Frontend (React)

```bash
cd ПП/web/glass.dvizh.net/public_html/frontend

# Установка зависимостей
npm install

# Создание .env файла (скопировать из .env.example)
cp .env.example .env

# Редактирование .env:
# VITE_API_BASE_URL=http://glass-admin.local/api/v1
# VITE_API_KEY=your_api_key_here
```

### Запуск

#### Backend

```bash
# Через Apache/Nginx (production)
# Настроить виртуальный хост на backend/web/

# Или через встроенный PHP сервер (development)
cd ПП/web/glass.dvizh.net/public_html/backend/web
php -S localhost:8080
```

#### Frontend

```bash
# Development
npm run dev
# Откроется на http://localhost:5173

# Production build
npm run build
# Собранные файлы в dist/
```

---

## ⚙️ Конфигурация

### Переменные окружения

#### Backend

Установите на сервере (через systemd, PHP-FPM pool или .env):

```bash
# База данных
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=glass_dvizh_db
DB_USER=glass_dvizh_db_user
DB_PASSWORD=your_secure_password

# API
API_KEY=your_secure_api_key

# CORS (для production)
ALLOWED_ORIGINS=https://admin.example.com,https://www.example.com

# Cookie (для cross-domain)
COOKIE_SECURE=true
COOKIE_SAME_SITE=None
COOKIE_DOMAIN=.example.com
```

**Важно:** Создайте `*-local.php` файлы из `.example` шаблонов:
- `common/config/main-local.php.example` → `main-local.php`
- `common/config/params-local.php.example` → `params-local.php`
- `backend/config/main-local.php.example` → `main-local.php`

#### Frontend

Создайте `.env` в корне проекта:

```env
VITE_API_BASE_URL=http://glass-admin.local/api/v1
VITE_API_KEY=your_api_key_here
```

Для production создайте `.env.production`:

```env
VITE_API_BASE_URL=https://api.example.com/api/v1
VITE_API_KEY=your_production_api_key
```

### Конфигурация БД

Файл: `common/config/main-local.php`

```php
'db' => [
    'dsn' => getenv('DB_DSN') ?: ('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . (getenv('DB_NAME') ?: 'glass_dvizh_db')),
    'username' => getenv('DB_USER') ?: 'glass_dvizh_db_user',
    'password' => getenv('DB_PASSWORD') ?: '',
    'charset' => 'utf8',
],
```

---

## 📡 API Документация

### Базовый URL

```
http://glass-admin.local/api/v1
```

### Аутентификация

Все запросы требуют заголовок:
```
X-API-Key: your_api_key_here
```

Исключения (без API ключа):
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/auth/check`

### Основные endpoints

#### Заказы

```
GET    /api/v1/orders                    # Список заказов
GET    /api/v1/orders/search             # Поиск с фильтрами
GET    /api/v1/orders/{id}               # Получить заказ
POST   /api/v1/orders/create             # Создать заказ
PUT    /api/v1/orders/{id}/update        # Обновить заказ
GET    /api/v1/orders/{id}/schet         # Скачать счёт (DOCX)
POST   /api/v1/orders/{id}/utd           # Создать УПД
GET    /api/v1/orders/{id}/utd/download-all  # Скачать УПД (ZIP)
```

#### Клиенты

```
GET    /api/v1/clients                   # Список клиентов
GET    /api/v1/clients/{id}               # Получить клиента
POST   /api/v1/clients/create             # Создать клиента
PUT    /api/v1/clients/{id}/update        # Обновить клиента
```

#### Документы

```
POST   /api/v1/documents/generate-upd    # Генерация УПД
POST   /api/v1/documents/generate-invoice # Генерация счёта
POST   /api/v1/documents/generate-waybill # Генерация накладной
```

#### Раскрои

```
GET    /api/v1/cutting                   # Список заданий
GET    /api/v1/cutting/{id}/sticker       # Данные стикера
DELETE /api/v1/cutting/{id}/delete        # Удалить задание
```

#### Настройки (RBAC)

```
GET    /api/v1/users                     # Список пользователей
POST   /api/v1/users/{id}/block           # Заблокировать пользователя
GET    /api/v1/roles                     # Список ролей
GET    /api/v1/permissions               # Список разрешений
GET    /api/v1/rules                     # Список правил
```

Полная документация API: см. `PRODUCTION_PATCHES_APPLIED.md` (раздел "API Endpoints")

---

## 📄 Генерация документов

### УПД (Универсальный передаточный документ)

УПД создаётся в трёх форматах:
- **PDF** - через PhpSpreadsheet + Mpdf
- **XLSX** - через PhpSpreadsheet
- **XML** - через XmlMaker

Файлы сохраняются в `backend/web/storage/` и доступны для скачивания через API.

### Счёт на оплату

Генерируется в формате **DOCX** через PhpOffice/PhpWord.

### Товарная накладная

Генерируется через `Order::exportWord()` в формате **DOCX**.

---

## 🔐 Безопасность

### Production готовность

Проект подготовлен к production с применением следующих патчей:

1. ✅ **Секреты вынесены в переменные окружения**
   - БД пароль, API ключ, cookieValidationKey из `getenv()`
   - Созданы `.example` шаблоны

2. ✅ **Debug отключён в production**
   - `YII_DEBUG=false` в prod entrypoint
   - Debug/Gii модули отключены

3. ✅ **CORS ограничен whitelist**
   - Убрано разрешение всех доменов (`*`)
   - Whitelist из `ALLOWED_ORIGINS` env var

4. ✅ **Session cookies настроены**
   - `Secure`, `SameSite`, `domain` из env
   - Поддержка cross-domain

5. ✅ **Storage директория защищена**
   - Автоинициализация при bootstrap
   - Защита от path traversal

6. ✅ **Windows debug логи удалены**
   - Все `file_put_contents` заменены на `Yii::info/warning/error`

Подробности: см. `PRODUCTION_PATCHES_APPLIED.md`

---

## 🗄️ База данных

### Миграции

```bash
# Применить все миграции
php yii migrate --interactive=0

# Откатить последнюю миграцию
php yii migrate/down

# История миграций
php yii migrate/history
```

### Основные таблицы

- `orders` - заказы
- `clients` - клиенты
- `contracts` - договоры
- `products_in_order` - товары в заказе
- `cutting` - задания на раскрой
- `utd` - УПД
- `auth_*` - RBAC таблицы (роли, разрешения, правила)

---

## 🛠️ Разработка

### Структура Frontend

```
src/
├── api/                    # API клиенты
│   ├── config.ts          # Конфигурация API
│   ├── client.ts          # Базовый HTTP клиент
│   └── *.ts               # API модули (orders, clients, etc.)
├── components/            # Переиспользуемые компоненты
│   ├── Layout/            # Layout компонент
│   ├── Sidebar/           # Боковое меню
│   ├── Header/            # Шапка
│   └── Table/             # Таблица данных
├── pages/                 # Страницы
│   ├── Home/              # Главная
│   ├── Orders/            # Заказы
│   ├── Clients/           # Клиенты
│   └── ...
├── contexts/              # React Context
│   └── AuthContext.tsx    # Контекст аутентификации
└── App.tsx                # Главный роутер
```

### Структура Backend

```
backend/
├── controllers/
│   └── api/               # REST API контроллеры
│       ├── BaseApiController.php
│       ├── ApiOrderController.php
│       └── ...
├── services/              # Бизнес-логика
│   ├── MakeUtd.php       # Генерация УПД
│   └── MakeSchet.php    # Генерация счёта
└── strategy/             # Паттерн Strategy
    └── utd/
        ├── PdfMaker.php
        ├── XlsxMaker.php
        └── XmlMaker.php
```

---

## 📝 Деплой

### Production чеклист

- [ ] Переменные окружения установлены на сервере
- [ ] `php init --env=Production --overwrite=All` выполнен
- [ ] `*-local.php` файлы созданы из `.example` шаблонов
- [ ] Миграции применены: `php yii migrate --interactive=0`
- [ ] Права на директории установлены:
  ```bash
  chmod -R 775 backend/runtime backend/web/assets backend/web/storage
  ```
- [ ] `ALLOWED_ORIGINS` установлен для production
- [ ] `VITE_API_KEY` установлен для frontend production build
- [ ] Debug/Gii отключены (проверить `backend/config/main.php`)
- [ ] CORS whitelist настроен (не `*`)

### Команды деплоя

```bash
# Backend
composer install --no-dev --optimize-autoloader
php init --env=Production --overwrite=All
php yii migrate --interactive=0

# Frontend
npm ci
npm run build
# Развернуть dist/ на веб-сервере
```

---

## 🐛 Решение проблем

### CORS ошибки

- Проверьте `ALLOWED_ORIGINS` на backend
- Убедитесь что `VITE_API_BASE_URL` правильный
- Проверьте что `Access-Control-Allow-Credentials: true` установлен

### API ключ не работает

- Проверьте что `API_KEY` установлен на backend
- Проверьте что `VITE_API_KEY` установлен на frontend
- Убедитесь что заголовок `X-API-Key` отправляется

### Файлы не сохраняются

- Проверьте права на `backend/web/storage/`
- Убедитесь что директория существует (создаётся автоматически)

### База данных не подключается

- Проверьте переменные окружения `DB_*`
- Проверьте что MySQL запущен
- Проверьте `common/config/main-local.php`

---

## 📚 Дополнительная документация

- **Production патчи:** `PRODUCTION_PATCHES_APPLIED.md` - детальная информация о применённых патчах для production готовности
- **API документация:** см. раздел "API Документация" выше

---

## 👥 Авторы и лицензия

Проект разработан для управления заказами и генерации документов.

---

**Последнее обновление:** 2025-01-22

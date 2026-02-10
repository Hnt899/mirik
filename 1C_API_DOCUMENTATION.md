# API для интеграции с 1С Бухгалтерией

## Базовый URL
```
https://glass.dvizh.net/api/v1/integration
```

## Аутентификация
Все запросы должны содержать заголовок:
```
X-API-Key: 975317422
```

## Endpoints

### 1. Получить список контрагентов
**GET** `/api/v1/integration/clients`

**Ответ:**
```json
{
  "success": true,
  "timestamp": "2026-01-26 10:30:00",
  "execution_time_ms": 45.23,
  "request_info": {
    "ip": "192.168.1.1",
    "method": "GET",
    "endpoint": "/api/v1/integration/clients"
  },
  "data": [
    {
      "id": 1,
      "client_type": 0,
      "organization_name": "ИП Спешилова Татьяна Николаевна",
      "address": "414004, Россия, г. Астрахань...",
      "delivery_address": "...",
      "kpp": "",
      "inn": "301506534007",
      "phonenumber": "+7 (908) 615-08-20",
      "email": "yco_zakaz@mail.ru",
      "name_bank": "АО \"ТБАНК\"",
      "payment_account": "40817810700019486550",
      "correspondent_account": "30101810145250000974",
      "city_bank": "",
      "bic": "044525974",
      "contract_comment": "",
      "number_attorney": "",
      "date_attorney": null,
      "client": "ИП Спешилова Татьяна Николаевна"
    }
  ],
  "count": 1
}
```

### 2. Получить список договоров
**GET** `/api/v1/integration/contracts`

**Ответ:**
```json
{
  "success": true,
  "timestamp": "2026-01-26 10:30:00",
  "execution_time_ms": 35.12,
  "request_info": {
    "ip": "192.168.1.1",
    "method": "GET",
    "endpoint": "/api/v1/integration/contracts"
  },
  "data": [
    {
      "ContractID": 2,
      "OwnerINN": "301612121001",
      "ContractName": "ЖК Савушкина",
      "StartDate": "2025-01-01",
      "EndDate": "2025-12-31",
      "ContractSum": 150000,
      "VatSign": 1
    }
  ],
  "count": 1
}
```

### 3. Получить список счетов
**GET** `/api/v1/integration/invoices`

**Ответ:**
```json
{
  "success": true,
  "timestamp": "2026-01-26 10:30:00",
  "execution_time_ms": 120.45,
  "request_info": {
    "ip": "192.168.1.1",
    "method": "GET",
    "endpoint": "/api/v1/integration/invoices"
  },
  "data": [
    {
      "OrderID": 1,
      "OrderTitle": "Заказ №1",
      "OrderDate": "2025-01-15",
      "OrderTotalSum": 50000,
      "OwnerINN": "301612121001",
      "OrderStatus": 1,
      "Products": [
        {
          "Formula": "Формула 1",
          "Width": 100,
          "Height": 200,
          "Area": 2.0,
          "Price": 5000,
          "Glasses": ["Стекло 1"],
          "Frames": ["Рама 1"]
        }
      ]
    }
  ],
  "count": 1
}
```

### 4. Создать/Обновить контрагентов
**POST** `/api/v1/integration/upload-clients`

**Заголовки:**
```
Content-Type: application/json
X-API-Key: 975317422
```

**Тело запроса (один объект или массив):**
```json
{
  "id": 40,
  "client_type": 0,
  "organization_name": "ИП Тестовый Клиент",
  "address": "414056, г. Астрахань, ул. Тестовая, д. 40",
  "delivery_address": "414056, г. Астрахань, ул. Тестовая, д. 40",
  "kpp": "",
  "inn": "301612121040",
  "phonenumber": "+7 (927) 560-82-40",
  "email": "test_client_40@example.com",
  "name_bank": "АО \"ТБАНК\"",
  "payment_account": "40817810700019486540",
  "correspondent_account": "30101810145250000974",
  "city_bank": "г. Астрахань",
  "bic": "044525974",
  "contract_comment": "Тестовый клиент",
  "number_attorney": "",
  "date_attorney": "1970-01-01",
  "client": "ИП Тестовый Клиент"
}
```

**Ответ:**
```json
{
  "success": true,
  "message": "Обработано: создано 1, обновлено 0",
  "timestamp": "2026-01-26 10:30:00",
  "execution_time_ms": 125.50,
  "request_info": {
    "ip": "192.168.1.1",
    "method": "POST",
    "endpoint": "/api/v1/integration/upload-clients",
    "items_received": 1
  },
  "results": {
    "created": 1,
    "updated": 0,
    "errors_count": 0,
    "errors": []
  }
}
```

**Логика:**
- Если клиент с указанным `id` уже существует - данные обновляются
- Если клиент с указанным `id` не существует - создается новый

### 5. Создать/Обновить договоры
**POST** `/api/v1/integration/upload-contracts`

**Заголовки:**
```
Content-Type: application/json
X-API-Key: 975317422
```

**Тело запроса (один объект или массив):**
```json
{
  "ContractID": 40,
  "OwnerINN": "301612121040",
  "ContractName": "Договор для тестового клиента 40",
  "StartDate": "2025-01-01",
  "EndDate": "2025-12-31",
  "ContractSum": 200000,
  "VatSign": 1
}
```

**Ответ:**
```json
{
  "success": true,
  "message": "Обработано: создано 1, обновлено 0",
  "timestamp": "2026-01-26 10:30:00",
  "execution_time_ms": 98.30,
  "request_info": {
    "ip": "192.168.1.1",
    "method": "POST",
    "endpoint": "/api/v1/integration/upload-contracts",
    "items_received": 1
  },
  "results": {
    "created": 1,
    "updated": 0,
    "errors_count": 0,
    "errors": []
  }
}
```

**Логика:**
- Клиент ищется по полю `OwnerINN` (ИНН клиента)
- Если договор с указанным `ContractID` уже существует - данные обновляются
- Если договор с указанным `ContractID` не существует - создается новый

## Безопасность

### IP Whitelist
Для методов загрузки (`upload-clients`, `upload-contracts`) можно настроить IP whitelist.
Пока whitelist пустой - разрешены запросы с любых IP адресов.

**Настройка IP whitelist:**
Отредактируйте файл `backend/controllers/api/ApiIntegrationController.php`, метод `behaviors()`:
```php
'allowedIps' => ['192.168.1.100', '10.0.0.50'], // IP адреса серверов 1С
```

### Rate Limiting
Ограничение частоты запросов: **1 запрос в 20 секунд** для методов загрузки.

При превышении лимита возвращается ошибка:
```json
{
  "name": "Too Many Requests",
  "message": "Превышен лимит запросов. Попробуйте через 15 секунд.",
  "code": 0,
  "status": 429
}
```

## Логирование

Все запросы от 1С логируются в отдельный файл:
```
backend/runtime/logs/1c.log
```

Логи содержат:
- IP адрес
- Время запроса
- Данные запроса
- Результат выполнения
- Время выполнения

## Коды ошибок

- **200** - Успешно
- **400** - Ошибка в данных запроса
- **401** - Неверный API ключ
- **403** - IP адрес не в whitelist
- **429** - Превышен лимит запросов
- **500** - Внутренняя ошибка сервера

## Примеры использования

### Пример 1: Получить всех контрагентов
```http
GET https://glass.dvizh.net/api/v1/integration/clients
X-API-Key: 975317422
```

### Пример 2: Создать контрагента
```http
POST https://glass.dvizh.net/api/v1/integration/upload-clients
Content-Type: application/json
X-API-Key: 975317422

{
  "id": 100,
  "client_type": 0,
  "organization_name": "Новый клиент",
  "inn": "123456789012",
  "client": "Новый клиент"
}
```

### Пример 3: Создать договор
```http
POST https://glass.dvizh.net/api/v1/integration/upload-contracts
Content-Type: application/json
X-API-Key: 975317422

{
  "ContractID": 100,
  "OwnerINN": "123456789012",
  "ContractName": "Новый договор",
  "StartDate": "2025-01-01",
  "EndDate": "2025-12-31",
  "ContractSum": 100000,
  "VatSign": 1
}
```

## Важные замечания

1. **Формат дат:** `YYYY-MM-DD` (например, `2025-01-01`)
2. **Пустые даты:** Используйте `1970-01-01` или `null` для пустых дат
3. **VatSign:** `0` = нал, `1` = безнал
4. **client_type:** `0` = ИП, `1` = ООО, `2` = Физ. лицо
5. **Массивы:** Можно отправлять как один объект, так и массив объектов
6. **ID:** При создании можно указать конкретный ID, если он не занят

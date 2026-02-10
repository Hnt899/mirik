<?php

namespace backend\controllers\api;

use Yii;
use common\models\PriceList;
use common\models\Glass;
use common\models\Frame;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;

/**
 * REST API контроллер для работы с номенклатурой
 * Двусторонний обмен необязателен - только GET для получения данных
 */
class ApiPriceListController extends BaseApiController
{

    /**
     * GET /api/v1/price-list - Получить список номенклатуры
     */
    public function actionIndex()
    {
        $priceLists = PriceList::find()->all();
        $result = [];
        
        foreach ($priceLists as $priceList) {
            try {
                $result[] = $this->formatPriceListData($priceList);
            } catch (\Exception $e) {
                // Логируем ошибку, но продолжаем обработку остальных записей
                Yii::error("Ошибка форматирования PriceList ID {$priceList->id}: " . $e->getMessage());
                // Пропускаем проблемную запись или добавляем базовую информацию
                $result[] = [
                    'ID' => (int)$priceList->id,
                    'Name' => $priceList->title ?? '',
                    'FullName' => $priceList->title ?? '',
                    'GlassIds' => [],
                    'FrameIds' => [],
                    'PricePerMetr' => $priceList->price_per_metr !== null ? (float)$priceList->price_per_metr : null,
                    'PricePerPiece' => $priceList->price_per_piece !== null ? (float)$priceList->price_per_piece : null,
                    'IsBilocular' => $priceList->is_bilocular !== null ? (int)$priceList->is_bilocular : null,
                ];
            }
        }
        
        return $result;
    }

    /**
     * GET /api/v1/price-list/{id} - Получить номенклатуру по ID
     */
    public function actionView($id)
    {
        $priceList = PriceList::findOne($id);
        
        if (!$priceList) {
            throw new NotFoundHttpException("Номенклатура с ID {$id} не найдена");
        }
        
        return $this->formatPriceListData($priceList);
    }
    
    /**
     * Форматирование данных номенклатуры для ответа
     */
    private function formatPriceListData($priceList)
    {
        $glassIds = [];
        $frameIds = [];
        
        // Модель PriceList автоматически декодирует JSON в массивы через afterFind()
        // Поэтому проверяем тип данных перед обработкой
        if (!empty($priceList->glass_ids)) {
            if (is_array($priceList->glass_ids)) {
                $glassIds = $priceList->glass_ids;
            } elseif (is_string($priceList->glass_ids)) {
                $decoded = json_decode($priceList->glass_ids, true);
                if (is_array($decoded)) {
                    $glassIds = $decoded;
                }
            }
        }
        
        if (!empty($priceList->frame_ids)) {
            if (is_array($priceList->frame_ids)) {
                $frameIds = $priceList->frame_ids;
            } elseif (is_string($priceList->frame_ids)) {
                $decoded = json_decode($priceList->frame_ids, true);
                if (is_array($decoded)) {
                    $frameIds = $decoded;
                }
            }
        }
        
        // Безопасное получение FullName
        $fullName = '';
        try {
            $fullName = $priceList->getFullName();
        } catch (\Exception $e) {
            // Если getFullName() вызывает ошибку, используем просто title
            Yii::warning("Ошибка получения FullName для PriceList ID {$priceList->id}: " . $e->getMessage());
            $fullName = $priceList->title ?? '';
        }
        
        return [
            'ID' => (int)$priceList->id,
            'Name' => $priceList->title ?? '',
            'FullName' => $fullName,
            'GlassIds' => $glassIds,
            'FrameIds' => $frameIds,
            'PricePerMetr' => $priceList->price_per_metr !== null ? (float)$priceList->price_per_metr : null,
            'PricePerPiece' => $priceList->price_per_piece !== null ? (float)$priceList->price_per_piece : null,
            'IsBilocular' => $priceList->is_bilocular !== null ? (int)$priceList->is_bilocular : null,
        ];
    }

    /**
     * POST /api/v1/price-list - Создать номенклатуру
     */
    public function actionCreate()
    {
        $request = Yii::$app->request;
        
        // Пробуем получить данные из getBodyParams()
        $data = $request->getBodyParams();
        
        // Если getBodyParams() пустой, пробуем распарсить JSON из raw body
        if (empty($data)) {
            $rawBody = $request->getRawBody();
            if (!empty($rawBody)) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }
        
        if (empty($data['Name']) && empty($data['title'])) {
            throw new BadRequestHttpException("Поле Name (название) обязательно");
        }
        
        $priceList = new PriceList();
        $priceList->title = $data['Name'] ?? $data['title'] ?? '';
        
        // Обрабатываем glass_ids
        if (isset($data['GlassIds']) && is_array($data['GlassIds'])) {
            $priceList->glass_ids = array_filter($data['GlassIds'], function($id) {
                return !empty($id);
            });
        } elseif (isset($data['glass_ids']) && is_array($data['glass_ids'])) {
            $priceList->glass_ids = array_filter($data['glass_ids'], function($id) {
                return !empty($id);
            });
        } else {
            $priceList->glass_ids = [];
        }
        
        // Обрабатываем frame_ids
        if (isset($data['FrameIds']) && is_array($data['FrameIds'])) {
            $priceList->frame_ids = array_filter($data['FrameIds'], function($id) {
                return !empty($id);
            });
        } elseif (isset($data['frame_ids']) && is_array($data['frame_ids'])) {
            $priceList->frame_ids = array_filter($data['frame_ids'], function($id) {
                return !empty($id);
            });
        } else {
            $priceList->frame_ids = [];
        }
        
        $priceList->price_per_metr = isset($data['PricePerMetr']) ? (float)$data['PricePerMetr'] : (isset($data['price_per_metr']) ? (float)$data['price_per_metr'] : 0);
        $priceList->price_per_piece = isset($data['PricePerPiece']) ? (float)$data['PricePerPiece'] : (isset($data['price_per_piece']) ? (float)$data['price_per_piece'] : 0);
        $priceList->is_bilocular = isset($data['IsBilocular']) ? (int)$data['IsBilocular'] : (isset($data['is_bilocular']) ? (int)$data['is_bilocular'] : 0);
        
        if ($priceList->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'success' => true,
                'message' => "Номенклатура успешно создана",
                'data' => $this->formatPriceListData($priceList)
            ];
        } else {
            $errors = $priceList->getFirstErrors();
            throw new BadRequestHttpException("Ошибка при создании: " . implode(', ', $errors));
        }
    }

    /**
     * PUT /api/v1/price-list/{id} - Обновить номенклатуру
     */
    public function actionUpdate($id)
    {
        Yii::info("=== Обновление прайс-листа ID: {$id} ===", 'api');
        Yii::info('REQUEST_METHOD: ' . Yii::$app->request->method, 'api');
        Yii::info('REQUEST_URI: ' . Yii::$app->request->url, 'api');
        
        $priceList = PriceList::findOne($id);
        
        if (!$priceList) {
            Yii::error("Прайс-лист с ID {$id} не найден", 'api');
            throw new NotFoundHttpException("Номенклатура с ID {$id} не найдена");
        }
        
        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body для обновления прайс-листа: ' . $rawBody, 'api');
        
        // Всегда пытаемся распарсить JSON из raw body, так как getBodyParams() может работать неправильно
        $data = [];
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            $jsonError = json_last_error();
            if ($jsonError === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info('Данные получены из raw body (ручной парсинг): ' . json_encode($data), 'api');
            } else {
                Yii::info('Ошибка парсинга JSON из raw body: ' . json_last_error_msg() . ' (код: ' . $jsonError . ')', 'api');
                // Если парсинг не удался, пробуем getBodyParams()
                $bodyParams = Yii::$app->request->getBodyParams();
                // Проверяем, не вернул ли getBodyParams() JSON-строку как ключ
                if (!empty($bodyParams) && is_array($bodyParams)) {
                    $firstKey = array_key_first($bodyParams);
                    // Если первый ключ выглядит как JSON-строка, то getBodyParams() работает неправильно
                    if ($firstKey && is_string($firstKey) && (strpos($firstKey, '{') === 0 || strpos($firstKey, '[') === 0)) {
                        Yii::info('getBodyParams() вернул неправильную структуру (JSON как ключ), пытаемся распарсить ключ', 'api');
                        // Пытаемся распарсить ключ как JSON
                        $decodedFromKey = json_decode($firstKey, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decodedFromKey)) {
                            $data = $decodedFromKey;
                            Yii::info('Данные получены из ключа getBodyParams(): ' . json_encode($data), 'api');
                        } else {
                            // Если не получилось, пробуем еще раз rawBody с очисткой
                            $cleanedBody = trim($rawBody);
                            $decoded = json_decode($cleanedBody, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $data = $decoded;
                                Yii::info('Данные получены из raw body (повторный парсинг после очистки): ' . json_encode($data), 'api');
                            }
                        }
                    } else {
                        $data = $bodyParams;
                        Yii::info('Используем getBodyParams() как fallback: ' . json_encode($data), 'api');
                    }
                }
            }
        } else {
            $data = Yii::$app->request->getBodyParams();
            Yii::info('Raw body пустой, используем getBodyParams(): ' . json_encode($data), 'api');
        }
        
        // Логируем итоговые данные для отладки
        Yii::info('Обновление прайс-листа ID ' . $id . ': итоговые данные: ' . json_encode($data), 'api');
        
        if (empty($data)) {
            Yii::error("Данные для обновления пусты", 'api');
            throw new BadRequestHttpException("Данные для обновления не получены");
        }
        
        if (isset($data['Name']) || isset($data['title'])) {
            $priceList->title = $data['Name'] ?? $data['title'] ?? $priceList->title;
        }
        
        if (isset($data['PricePerMetr']) || isset($data['price_per_metr'])) {
            $priceList->price_per_metr = isset($data['PricePerMetr']) ? (float)$data['PricePerMetr'] : (float)$data['price_per_metr'];
        }
        
        if (isset($data['PricePerPiece']) || isset($data['price_per_piece'])) {
            $priceList->price_per_piece = isset($data['PricePerPiece']) ? (float)$data['PricePerPiece'] : (float)$data['price_per_piece'];
        }
        
        if (isset($data['IsBilocular']) || isset($data['is_bilocular'])) {
            $priceList->is_bilocular = isset($data['IsBilocular']) ? (int)$data['IsBilocular'] : (int)$data['is_bilocular'];
        }
        
        if (isset($data['GlassIds']) && is_array($data['GlassIds'])) {
            $priceList->glass_ids = array_filter($data['GlassIds'], function($id) {
                return !empty($id);
            });
        } elseif (isset($data['glass_ids']) && is_array($data['glass_ids'])) {
            $priceList->glass_ids = array_filter($data['glass_ids'], function($id) {
                return !empty($id);
            });
        }
        
        if (isset($data['FrameIds']) && is_array($data['FrameIds'])) {
            $priceList->frame_ids = array_filter($data['FrameIds'], function($id) {
                return !empty($id);
            });
        } elseif (isset($data['frame_ids']) && is_array($data['frame_ids'])) {
            $priceList->frame_ids = array_filter($data['frame_ids'], function($id) {
                return !empty($id);
            });
        }
        
        Yii::info("Сохранение прайс-листа ID {$id}. Данные: title={$priceList->title}, price_per_metr={$priceList->price_per_metr}, price_per_piece={$priceList->price_per_piece}, is_bilocular={$priceList->is_bilocular}", 'api');
        
        if ($priceList->save(false)) {
            Yii::info("Прайс-лист ID {$id} успешно обновлен", 'api');
            return [
                'success' => true,
                'message' => "Номенклатура ID {$id} обновлена",
                'data' => $this->formatPriceListData($priceList)
            ];
        } else {
            $errors = $priceList->getFirstErrors();
            Yii::error("Ошибка сохранения прайс-листа ID {$id}: " . implode(', ', $errors), 'api');
            throw new BadRequestHttpException("Ошибка при обновлении: " . implode(', ', $errors));
        }
    }

    /**
     * DELETE /api/v1/price-list/{id} - Удалить номенклатуру
     */
    public function actionDelete($id)
    {
        $priceList = PriceList::findOne($id);
        
        if (!$priceList) {
            throw new NotFoundHttpException("Номенклатура с ID {$id} не найдена");
        }
        
        if ($priceList->delete()) {
            return [
                'success' => true,
                'message' => "Номенклатура ID {$id} удалена"
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при удалении номенклатуры");
        }
    }

    /**
     * GET /api/v1/price-list/glass - Получить список стекол для выпадающих списков
     */
    public function actionGlass()
    {
        $glasses = Glass::find()->all();
        $result = [];
        
        foreach ($glasses as $glass) {
            $result[] = [
                'id' => (int)$glass->id,
                'name' => $glass->name ?? '',
            ];
        }
        
        return $result;
    }

    /**
     * GET /api/v1/price-list/frames - Получить список рам для выпадающих списков
     */
    public function actionFrames()
    {
        $frames = Frame::find()->all();
        $result = [];
        
        foreach ($frames as $frame) {
            $result[] = [
                'id' => (int)$frame->id,
                'name' => $frame->name ?? '',
            ];
        }
        
        return $result;
    }
}


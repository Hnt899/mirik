<?php

namespace backend\controllers;

use common\models\Glass;
use common\models\PriceList;
use common\models\search\ClientSearch;
use common\models\TerritorialGroups;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yii;
use yii\data\ArrayDataProvider;
use yii\helpers\FileHelper;
use yii\helpers\Json;
use yii\web\Controller;
use common\models\Order;
use common\models\Cutting;
use common\models\Report;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use common\models\search\OrderSearch;
use common\models\search\ReportSearch;
use yii\web\Response;


/**
 * ReportController implements the CRUD actions for Report model.
 */
class ReportController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Отключаем CSRF валидацию для действий отчетов
     * чтобы можно было отправлять формы из React приложения
     */
    public function beforeAction($action)
    {
        // Отключаем CSRF для всех действий отчетов
        // Используем реальные ID действий из контроллера
        // В Yii2 имена действий преобразуются из CamelCase в kebab-case
        $reportActions = [
            'delivery',
            'delivery-combined',
            'delivery-exel',
            'contracts',
            'materials',
            'reconciliation-report',
            'reconciliation-report-type-zero',
            'reconciliation-report-type-one',
            'volumn-prodaction',
            'volumn-prodaction-type-two',
            'register-invoicest',
            'order-shift-task-excel-file',
            'glasses',
            'services',
            'materials-cancelling',
        ];

        if (in_array($action->id, $reportActions)) {
            $this->enableCsrfValidation = false;
        }

        return parent::beforeAction($action);
    }

    /**
     * Lists all Report models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $modelOrder = new Order();

        return $this->render('index', [
            'modelOrder' => $modelOrder,
        ]);
    }


    public function actionOrder()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWord(
                $postData['client_id'],
                date('Y-m-d', strtotime($postData['from_date'])),
                date('Y-m-d', strtotime($postData['to_date']))
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionMaterials($order_type = null)
    {
        try {
            $postData = Yii::$app->request->post();
            
            // Получаем order_type из GET параметра, если не передан в URL
            if ($order_type === null) {
                $order_type = Yii::$app->request->get('order_type');
            }
            
            Yii::info('=== actionMaterials: Начало обработки ===', 'api');
            Yii::info('POST данные: ' . json_encode($postData, JSON_UNESCAPED_UNICODE), 'api');
            Yii::info('order_type: ' . ($order_type ?? 'null'), 'api');

            if (empty($postData)) {
                Yii::error('actionMaterials: POST данные пусты', 'api');
                throw new \Exception('Не получены данные для формирования отчета');
            }

            // Проверяем наличие обязательных полей
            if (empty($postData['from_date_material']) || empty($postData['to_date_material'])) {
                Yii::error('actionMaterials: Отсутствуют даты', 'api');
                throw new \Exception('Не указаны даты начала и конца периода');
            }

            // Преобразуем даты из формата DD.MM.YYYY в YYYY-MM-DD
            $fromDate = $this->parseDate($postData['from_date_material']);
            $toDate = $this->parseDate($postData['to_date_material']);

            if (!$fromDate || !$toDate) {
                Yii::error('actionMaterials: Неверный формат дат', 'api');
                throw new \Exception('Неверный формат дат. Ожидается формат DD.MM.YYYY или YYYY-MM-DD');
            }

            $clientId = isset($postData['client_id_material']) && !empty($postData['client_id_material']) 
                ? (int)$postData['client_id_material'] 
                : null;
            
            $orderId = isset($postData['order_id_material']) && !empty($postData['order_id_material']) 
                ? (int)$postData['order_id_material'] 
                : null;

            // Преобразуем order_type в число, если он передан
            if ($order_type !== null) {
                $order_type = (int)$order_type;
            }

            Yii::info("actionMaterials: Вызов exportWordMaterialNew с параметрами: fromDate={$fromDate}, toDate={$toDate}, clientId=" . ($clientId ?? 'null') . ", orderId=" . ($orderId ?? 'null') . ", order_type=" . ($order_type ?? 'null'), 'api');

            $data = Order::exportWordMaterialNew($fromDate, $toDate, $clientId, $orderId, $order_type);

            if (empty($data) || !isset($data['filePath']) || !file_exists($data['filePath'])) {
                Yii::error('actionMaterials: Файл не был создан или не найден', 'api');
                throw new \Exception('Не удалось создать файл отчета');
            }

            Yii::info('actionMaterials: Файл успешно создан: ' . $data['filePath'], 'api');

            return $this->response
                ->sendFile($data['filePath'], $data['fileName'] ?? 'materials_report.docx', [
                    'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'inline' => false,
                ])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data)) {
                        @unlink($event->data);
                    }
                }, $data['filePath']);

        } catch (\Exception $e) {
            Yii::error('actionMaterials EXCEPTION: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            
            Yii::$app->response->statusCode = 500;
            return $this->render('error', [
                'name' => 'Ошибка формирования отчета',
                'message' => $e->getMessage(),
            ]);
        }
    }
    public function actionReconciliationReport()
    {
        $postData = Yii::$app->request->post();


        //echo '<pre>' . print_r($postData, true) . '</pre>';

        //return;

        if (!empty($postData)) {

            $data = Order::exportWordMaterialReconciliationReport(
                date('Y-m-d', strtotime($postData['from_date_reconciliation_report'])),
                date('Y-m-d', strtotime($postData['to_date_reconciliation_report'])),
                $postData['client_id_reconciliation_report'],
                isset($postData['all_client_reconciliation_report']) ? $postData['all_client_reconciliation_report'] : 0
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionReconciliationReportTypeZero()
    {
        $postData = Yii::$app->request->post();


        //echo '<pre>' . print_r($postData, true) . '</pre>';

        //return;

        if (!empty($postData)) {

            $data = Order::exportWordMaterialReconciliationReportTypeZero(
                date('Y-m-d', strtotime($postData['from_date_reconciliation_report'])),
                date('Y-m-d', strtotime($postData['to_date_reconciliation_report'])),
                $postData['client_id_reconciliation_report'],
                isset($postData['all_client_reconciliation_report']) ? $postData['all_client_reconciliation_report'] : 0
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionReconciliationReportTypeOne()
    {
        $postData = Yii::$app->request->post();


        //echo '<pre>' . print_r($postData, true) . '</pre>';

        //return;

        if (!empty($postData)) {

            $data = Order::exportWordMaterialReconciliationReportTypeOne(
                date('Y-m-d', strtotime($postData['from_date_reconciliation_report'])),
                date('Y-m-d', strtotime($postData['to_date_reconciliation_report'])),
                $postData['client_id_reconciliation_report'],
                isset($postData['all_client_reconciliation_report']) ? $postData['all_client_reconciliation_report'] : 0
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionDelivery()
    {
        $postData = Yii::$app->request->post();
        if (!$postData) $postData = Yii::$app->request->get();

        if (!empty($postData)) {

            //var_dump($postData);

            $start_date = date('Y-m-d', strtotime($postData['delivery_from_date']));
            $end_date = date('Y-m-d', strtotime($postData['delivery_to_date']));

            if (!$start_date && !$end_date) return $this->redirect(['index']);

            $query = Order::find()->joinWith(['client', 'productInOrder', 'productInOrder.product']);
            $query->orderBy(['clients.client' => SORT_ASC]);
            if ($start_date != null && $end_date != null) {
                $query->andWhere(['between', 'orders.date_shipment', $start_date, $end_date]);
            } else if ($start_date != null) {
                $query->andWhere(['orders.date_shipment' => $start_date]);
            } else if ($end_date != null) {
                $query->andWhere(['orders.date_shipment' => $end_date]);
            } else {
                $query->andWhere(['orders.id' => -1]);
            }
            $clients = @$postData['clients'];
            if (!empty($clients)) {
                $query->andWhere(['orders.client_id' => $clients]);
            }
            // Обрабатываем массив клиентов (для множественного выбора)
            $selectedClientIds = [];
            if (isset($postData['client_id_delivery'])) {
                if (is_array($postData['client_id_delivery'])) {
                    $selectedClientIds = array_filter(array_map('intval', $postData['client_id_delivery']));
                } else {
                    $selectedClientIds = [$postData['client_id_delivery']];
                }
            }
            
            // Если выбрано несколько клиентов и это не веб-версия, генерируем ZIP архив
            // Для веб-версии (web=true) возвращаем JSON для отображения на странице
            $isWebVersion = isset($postData['web']) && $postData['web'] === 'true' || isset($postData['web']) && $postData['web'] === true;
            if (count($selectedClientIds) > 1 && !$isWebVersion) {
                return $this->generateDeliveryReportsForMultipleClients($start_date, $end_date, $selectedClientIds);
            }
            
            // Для веб-версии с множественным выбором обрабатываем всех клиентов вместе
            if (count($selectedClientIds) > 1 && $isWebVersion) {
                $query->andWhere(['orders.client_id' => $selectedClientIds]);
            }
            
            // Если выбран один клиент или не выбран ни один, фильтруем по клиентам
            if (!empty($selectedClientIds)) {
                $query->andWhere(['orders.client_id' => $selectedClientIds[0]]);
            } else {
                // Старая логика для совместимости
                $clients = @$postData['clients'];
                if (!empty($clients)) {
                    $query->andWhere(['orders.client_id' => $clients]);
                }
            }
            
            $query->orderBy(['orders.date_shipment' => SORT_ASC]);
            $allorders = $query->asArray()->all();
            //var_dump($query->createCommand()->getRawSql());die();

            //Структурированные данные
            $data = [];
            $orders = [];
            $clients = [];
            $productsThickness = [];
            $products = [];
            $groups_id = [];
            $sizes = [];
            $clients2group = [];

            $total = [];//['itogo' => [], 'groups' => []];

            $reises = [];

            $groups = [];
            $pyramids = [];
            $modelsGroups = TerritorialGroups::find()->joinWith(['territorialPyramids'])->all();
            foreach ($modelsGroups as $modelGroup) {
                $groups[$modelGroup->id] = $modelGroup;
                foreach ($modelGroup->territorialPyramids as $pyramid) {
                    $pyramids[$pyramid->id] = $pyramid;
                }
            }

            //$pproducts = [];

            //Вырезаем лишнюю информацию и заполняем массив входных данных по структуре
            foreach ($allorders as &$order) {
                //@TODO Для отладки 5-я группа у заказов у которых группа не заполнена (убрать)
                if (!$order['territorial_group_id']) {
                    // Проверяем что client существует и является массивом
                    if (isset($order['client']) && is_array($order['client']) && !empty($order['client']['territorial_group_id'])) {
                        $order['territorial_group_id'] = $order['client']['territorial_group_id'];
                    } else {
                        $order['territorial_group_id'] = 9;
                    }
                }

                if (!count($groups[$order['territorial_group_id']]->territorialPyramids)) {
                    continue;
                }

                $groups_id[] = $order['territorial_group_id'];

                unset($order['last_edit_time']);
                unset($order['date_admission']);
                unset($order['title']);
                unset($order['created_at']);
                unset($order['updated_at']);
                unset($order['created_by']);
                unset($order['updated_by']);
                unset($order['total_product_count']);
                unset($order['all_total']);
                unset($order['upd']);
                unset($order['account']);
                unset($order['not_cutted_product_count']);

                $orders[$order['id']] = ['comment' => $order['comment'], 'client_id' => $order['client_id']];

                // Проверяем что client существует и является массивом
                if (!isset($order['client']) || !is_array($order['client'])) {
                    // Пропускаем заказы без клиента
                    continue;
                }

                $client = $order['client'];
                $order['client'] = ['id' => $client['id'], 'name' => $client['client'] ?? ''];
                $clients2group[$order['territorial_group_id']][] = $client['id'];

                $clients[$client['id']] = $client['client'] ?? '';

                foreach ($order['productInOrder'] as $productInOrder) {
                    if (!$productInOrder['count']) continue;

                    //var_dump($productInOrder);die();
                    if (!isset($productsThickness[$productInOrder['product_id']])) {
                        $price_list = PriceList::find()->where(['id' => $productInOrder['product_id']])->one();
                        $productsThickness[$productInOrder['product_id']] = round($price_list->getTotalThickness());

                        //$pproducts[] = $productInOrder['product']['title'].' - '.$price_list->getTotalThickness();
                    }
                    //var_dump($price_list->getTotalThickness());

                    $totalThickness = $productsThickness[$productInOrder['product_id']];
                    $product = [
                        'product_id' => $productInOrder['product_id'],
                        'count' => $productInOrder['count'],
                        'is_bilocular' => $productInOrder['product']['is_bilocular'],
                        'title' => $productInOrder['product']['title'],
                        'totalThickness' => $totalThickness,
                        'order_id' => $order['id'],
                        'client_id' => $client['id'],
                        'reice_id' => $order['delivery'],
                        'width' => @$productInOrder['heigth'] > 2000 ? $productInOrder['heigth'] : $productInOrder['width'],
                        'height' => @$productInOrder['heigth'] > 2000 ? $productInOrder['width'] : $productInOrder['heigth'],
                        'is_height' => @$productInOrder['heigth'] > 2000 ? true : false,
                    ];
                    //var_dump($product);die();
                    $products[$productInOrder['product_id']] = $product;

                    $key = '1k';
                    if ($product['is_bilocular']) $key = '2k';
                    //Разбиваем на территориальные группы, типу стеклопакета и толщине
                    //$data[$order['territorial_group_id']][$key][$totalThickness][] = $product;

                    $dship = $order['date_shipment'];
                    $tg_id = $order['territorial_group_id'];
                    $data[$dship][$tg_id][$client['id']][$key][$totalThickness]['products'][] = $product;

                    if (isset($data[$dship][$tg_id][$client['id']]['count'][$totalThickness]))
                        $data[$dship][$tg_id][$client['id']]['count'][$totalThickness] += $product['count'];
                    else
                        $data[$dship][$tg_id][$client['id']]['count'][$totalThickness] = $product['count'];

                    if (!isset($total[$dship]['itogo'][$totalThickness])) $total[$dship]['itogo'][$totalThickness] = 0;
                    $total[$dship]['itogo'][$totalThickness] += $productInOrder['count'];

                    if (!isset($total[$dship]['groups'][$tg_id][$totalThickness])) $total[$dship]['groups'][$tg_id][$totalThickness] = 0;
                    $total[$dship]['groups'][$tg_id][$totalThickness] += $productInOrder['count'];

                    if (trim($order['comment'])) $data[$dship][$tg_id][$client['id']]['comments'][$totalThickness][] = trim($order['comment']);

                    if (trim($order['delivery'])) $data[$dship][$tg_id][$client['id']]['reice'][$totalThickness][] = $order['delivery'];

                    $data[$dship][$tg_id][$client['id']]['orders'][$totalThickness][] = $order['id'];

                    $data[$dship][$tg_id][$client['id']]['pyramids'][$totalThickness] = [];

                    if (!in_array($totalThickness, $sizes)) $sizes[] = $totalThickness;

                    //Добавляем количество в рейс по типу
                    //$reise = $order['delivery'] ? $order['delivery'] : '0';
                    $reise = 'GO';

                    //if (!isset($reises[$dship][$tg_id][$reise][$totalThickness][$product['width']]['count'])) $reises[$dship][$tg_id][$reise][$totalThickness][$product['width']]['count'] = 0;
                    //$reises[$dship][$tg_id][$reise][$totalThickness][$product['width']]['count'] += $productInOrder['count'];

                    //Добавляем клиента в рейс по типу с количеством
                    if ($reise != 'САМ') {
                        $width = ($product['is_height'] ? 'h' : ''). $product['width'];

                        //Рейс с пометкой самовывоз не учитывается
                        if (!isset($reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']])) $reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']] = 0;
                        $reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']] += $productInOrder['count'];
                    }
                }
                //$order['productInOrder'] = $products;
            }

            //var_dump($pproducts);
            /*$p2products = array_unique($pproducts);
            foreach ($p2products as $product) {
                echo $product.'<br>';
            }*/
            //die();

            sort($sizes);

            //var_dump($reises);die();

            $pyramid_number = [];

            //Расчет пирамид
            //$this->arrangePackages($packages, $packages, $max_width, $max_count);

            foreach ($reises as $day => &$days) {
                $curr_pyramid = 1;

                //Пробежим по дням
                foreach ($days as $g => &$rs) {

                    //Пробежим по группам, если в группе нет пирамид то это самовывоз, пирамиды не считаем
                    if (!$groups[$g]->territorialPyramids) continue;

                    foreach ($rs as &$rc) {
                        //Расчитываем для каждого рейса

                        //Делаем раскладку по стопкам
                        //Расчет стопок с сортировкой по размеру, и режем стопки по толщине, не шире 600 мм, для каждой пирамиды своя
                        $packages_to_calculate = [];

                        /*$packages = [
                            'ТГ1' => ['однокамерные' => [
                                '24' => [
                                    ['quantity' => 34, 'width' => 900],
                                    ['quantity' => 10, 'width' => 500],
                                ],
                                '28' => [['quantity' => 5, 'width' => 1200]],
                                '32' => [['quantity' => 50, 'width' => 1400]]], 'двухкамерные' => []],
                            //...
                        ];

                        // Шаг 1: Создание структуры данных
                        //Это общее количество пирамид
                        /*$pyramids = [
                            ['name' => 'МП1860', 'length' => 1860, 'width' => 480, 'quantity' => 4],
                            ['name' => 'МП1980', 'length' => 1980, 'width' => 340, 'quantity' => 5],
                            ['name' => 'БП2480', 'length' => 2480, 'width' => 660, 'quantity' => 1],
                            ['name' => 'БП2200', 'length' => 2200, 'width' => 570, 'quantity' => 2],
                            ['name' => 'БП2300', 'length' => 2300, 'width' => 600, 'quantity' => 9],
                        ];
                        //Пирамид в рейсе
                        $pyramids = [
                            ['id' => 1, 'name' => 'МП1860', 'length' => 1860, 'thickness' => 480, 'quantity' => 2],
                            ['id' => 2, 'name' => 'МП1980', 'length' => 1980, 'thickness' => 340, 'quantity' => 2],
                            ['id' => 3, 'name' => 'БП2480', 'length' => 2480, 'thickness' => 660, 'quantity' => 1],
                            ['id' => 4, 'name' => 'БП2200', 'length' => 2200, 'thickness' => 570, 'quantity' => 1],
                            ['id' => 5, 'name' => 'БП2300', 'length' => 2300, 'thickness' => 600, 'quantity' => 1],
                        ];*/

                        $calc_piramids = [];
                        $max_width = 0;
                        foreach ($pyramids as $pyramid) {
                            if ($max_width < $pyramid->length) $max_width = $pyramid->length;
                            $calc_piramids[] = [
                                'id' => $pyramid->id,
                                'name' => $pyramid->name,
                                'length' => $pyramid->length,
                                'thickness' => $pyramid->width,
                                'quantity' => $pyramid->count,
                            ];
                        }
                        //var_dump($calc_piramids);die();

                        usort($calc_piramids, function ($a, $b) {
                            return ($b['length'] <=> $a['length']);
                        });
                        $calc_piramids = array_reverse($calc_piramids);
                        //var_dump($calc_piramids);

                        $packages_to_calculate = [];
                        foreach ($rc as $sz => $sz_data) {
                            foreach ($sz_data as $allwidth => $data_clients) {
                                $width = $allwidth;
                                $is_height = false;
                                if (substr("$width", 0, 1) == "h") {
                                    $is_height = true;
                                    $width = substr("$width", 1);
                                    //var_dump($width);die();
                                }
                                if (($width + 70) > $max_width) continue;
                                foreach ($data_clients as $client_id => $client) {
                                    $packages_to_calculate[$sz][] = [
                                        'quantity' => $client,
                                        'width' => $width,
                                        'client_id' => $client_id,
                                        'is_height' => $is_height
                                    ];
                                }
                            }
                        }

                        //Отсортируем по ширине каждый тип и каждого клиента
                        foreach ($packages_to_calculate as $size_id => $packages) {
                            usort($packages_to_calculate[$size_id], function ($a, $b) {
                                return $b['width'] <=> $a['width'];
                            });
                        }
                        //var_dump($packages_to_calculate);

                        $packages = $packages_to_calculate;

                        //var_dump($packages); die();

                        // Шаг 3: Выполнение распределения
                        //$i = 100;
                        while (!empty($packages)) {
                            //echo '<pre>';
                            //var_dump($packages);
                            //echo '</pre>';
                            //$i--;
                            //if (!$i) die();

                            $cargo = $this->arrangePackages($calc_piramids, $packages);
                            //var_dump($cargo);
                            //var_dump($packages);
                            //die();
                            foreach ($cargo as $pyramid => $package) {
                                if (!isset($package['packages'])) continue;
                                //var_dump(@$package);
                                if (!@$package['pyramid_name']) {
                                    //var_dump($package);
                                    die();
                                }

                                foreach ($package['packages'] as $sz => $sz_data) {
                                    $count = [];
                                    $width = [];
                                    //var_dump($sz_data);die();
                                    foreach ($sz_data as $k => $d) {
                                        $count[] = $d['quantity'];
                                        $width[] = $d['width'];
                                    }

                                    $pyramid_number[$day][$curr_pyramid][$sz] = [
                                        'number' => $curr_pyramid,
                                        'name' => $package['pyramid_name'],
                                        'width' => implode(', ', $width),
                                        //'height' => $sz * $count,
                                        'remark' => null,
                                        'count' => implode(', ', $count),
                                        'date' => $day,
                                    ];

                                    //Заполняем клиентов
                                    foreach ($package['clients'] as $client_id) {
                                        $data[$day][$g][$client_id]['pyramids'][$sz][] = count($data) == 1 ? $package['pyramid_name'].'('.$curr_pyramid.')' : $curr_pyramid;
                                    }
                                }
                            }
                            $curr_pyramid++;
                        }
                    }
                }
            }
            //die();

            $groups_id = array_unique($groups_id);
            sort($groups_id);

            foreach ($clients2group as &$c) {
                $c = array_unique($c);
            }

            ksort($clients2group);

            ksort($total);

            //Заполняем полностью тотал
            $full_total = [];
            foreach ($data as $day => $days) {
                $full_total[$day] = [
                    'itogo' => [],
                    'groups' => [],
                ];
                foreach ($sizes as $size) {
                    $full_total[$day]['itogo'][$size] = null;
                    if (isset($total[$day]['itogo'][$size])) $full_total[$day]['itogo'][$size] = $total[$day]['itogo'][$size];
                }
                foreach ($days as $tg_id => $tg_data) {
                    $full_total[$day]['groups'][$tg_id] = [];
                    foreach ($sizes as $size) {
                        $full_total[$day]['groups'][$tg_id][$size] = null;
                        if (isset($total[$day]['groups'][$tg_id][$size])) $full_total[$day]['groups'][$tg_id][$size] = $total[$day]['groups'][$tg_id][$size];
                    }
                }
            }

            // Если запрос с фронтенда (есть delivery_from_date и delivery_to_date), проверяем режим
            // Старая админка открывает страницу без этих параметров
            $hasFromDate = isset($postData['delivery_from_date']) && !empty($postData['delivery_from_date']);
            $hasToDate = isset($postData['delivery_to_date']) && !empty($postData['delivery_to_date']);
            $isWebVersion = isset($postData['web']) && $postData['web'] === 'true' || isset($postData['web']) && $postData['web'] === true;
            $shouldExportExcel = $hasFromDate && $hasToDate && !$isWebVersion;
            
            // Если веб-версия, возвращаем JSON данные
            if ($isWebVersion && $hasFromDate && $hasToDate) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                
                // Проверяем что есть данные
                if (empty($data) || !is_array($data)) {
                    Yii::$app->response->statusCode = 400;
                    return ['success' => false, 'message' => 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.'];
                }
                
                // Подготавливаем данные для веб-версии
                $jgroups = [];
                foreach ($groups as $group) {
                    $jgroups[$group->id]['name'] = $group->name;
                    $jgroups[$group->id]['location'] = $group->location;
                }
                
                return [
                    'success' => true,
                    'data' => [
                        'start_date' => $start_date,
                        'end_date' => $end_date,
                        'orders' => $orders,
                        'clients' => $clients,
                        'clients2group' => $clients2group,
                        'products' => $products,
                        'groups' => $jgroups,
                        'groups_id' => $groups_id,
                        'sizes' => $sizes,
                        'total' => $full_total,
                        'pyramid_number' => $pyramid_number,
                        'data' => $data,
                    ],
                ];
            }
            
            if ($shouldExportExcel) {
                // Проверяем что есть данные для экспорта
                if (empty($data) || !is_array($data)) {
                    Yii::$app->response->format = Response::FORMAT_JSON;
                    Yii::$app->response->statusCode = 400;
                    return ['success' => false, 'message' => 'Нет данных для экспорта. Проверьте выбранный период и наличие заказов.'];
                }
                
                // Подготавливаем данные для экспорта
                $jgroups = [];
                foreach ($groups as $group) {
                    $jgroups[$group->id]['name'] = $group->name;
                    $jgroups[$group->id]['location'] = $group->location;
                }
                
                $packages = [
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'orders' => $orders,
                    'clients' => $clients,
                    'clients2group' => $clients2group,
                    'products' => $products,
                    'groups' => $jgroups,
                    'groups_id' => $groups_id,
                    'sizes' => $sizes,
                    'total' => $full_total,
                    'pyramid_number' => $pyramid_number,
                    'data' => $data,
                ];
                
                // Вызываем метод экспорта напрямую с данными
                return $this->generateDeliveryExcel($packages);
            }

            return $this->render('delivery', [
                'start_date' => $start_date, 'end_date' => $end_date,
                'data' => $data, 'orders' => $orders, 'clients' => $clients, 'products' => $products,
                'groups' => $groups, 'sizes' => $sizes,
                'groups_id' => $groups_id, 'clients2group' => $clients2group,
                'total' => $full_total, 'pyramid_number'  => $pyramid_number,
            ]);

            /*$data = Order::exportWordDelivery(
                date('Y-m-d', strtotime($postData['delivery_from_date'])),
                date('Y-m-d', strtotime($postData['delivery_to_date'])),
                (isset($postData['client_id_delivery']) && !empty($postData['client_id_delivery'])) ? $postData['client_id_delivery'] : null
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);*/
        } else {
            // Если нет данных, возвращаем форму для ввода дат
            return $this->redirect(["index"]);
        }
    }

    protected function arrangePackages($pyramids, &$source_packages) {
        $flights = []; // массив для хранения пирамид
        $used_packages = [];
        $packages = [];
        $is_long = false;

        foreach ($pyramids as $pyramid) {
            //Если пирамиды данного типа кончились
            if (!$pyramid['quantity']) continue;
            //if ($is_long && ($pyramid['length'] < 2300)) continue;

            // Клонируем массив
            $obj = new \ArrayObject($source_packages);
            $packages = $obj->getArrayCopy();

            //Проверяем умещается ли на пирамиду
            $wrong = false;
            $remaining_length1 = $pyramid['length'];
            $remaining_length2 = $pyramid['length'];

            foreach ($packages as $thicknesses) {
                if ($thicknesses[0]['width'] > 2000) $is_long = true;

                if (($remaining_length1 - ($thicknesses[0]['width'] + 70)) >= 0)
                    $remaining_length1 = $remaining_length1 - ($thicknesses[0]['width'] + 70);
                else if (($remaining_length2 - ($thicknesses[0]['width'] + 70)) >= 0)
                    $remaining_length2 = $remaining_length2 - ($thicknesses[0]['width'] + 70);
                else $wrong = true;

            }
            //Если не умещаются пакеты на пирамиду, то берем другую
            if ($wrong) continue;

            //if ($is_long && ($pyramid['length'] < 2300)) continue;

            //var_dump($remaining_length1);
            //var_dump($remaining_length2);

            $flights[$pyramid['id']] = [
                'pyramid_name' => $pyramid['name'],
                'clients' => [],
            ];

            $used_packages = [];

            //Расставляем самые широкие стеклопакеты
            $remaining_length1 = $pyramid['length'];
            $remaining_length2 = $pyramid['length'];

            foreach ($packages as $thickness => $thicknesses) {

                //if ($is_long && ($thicknesses[0]['width'] < 2000)) continue;

                $used_packages[$thickness][] = [
                    'quantity' => 0,
                    'width' => $thicknesses[0]['width'],
                    'is_full' => false,
                    'client_id' => $thicknesses[0]['client_id'],
                    'is_height' => $thicknesses[0]['is_height'],
                ];

                if (($remaining_length1 - $thicknesses[0]['width'] - 70) >= 0) {

                    $remaining_length1 = $remaining_length1 - ($thicknesses[0]['width'] + 70);
                    if ($thicknesses[0]['is_height']) $remaining_length1 = 0;

                } else if (($remaining_length2 - ($thicknesses[0]['width'] + 70)) >= 0) {

                    $remaining_length2 = $remaining_length2 - ($thicknesses[0]['width'] + 70);
                    if ($thicknesses[0]['is_height']) $remaining_length2 = 0;

                }

                if (($thicknesses[0]['quantity'] * $thickness) <= $pyramid['thickness']) {

                    $used_count = $thicknesses[0]['quantity'];
//echo '<hr>';
//echo 'Устанавливается: '.($used_count).'<br>';
//echo 'Количество в установленных: '.($used_packages[$thickness][0]['quantity']).'<br>';
//echo 'Количество в пакете: '.($thicknesses[0]['quantity']).'<br>';
//echo 'Ширина пирамиды: '.($pyramid['thickness']).'<br>';
//echo 'Размер если добавить: '.(($used_packages[$thickness][0]['quantity'] + $thicknesses[0]['quantity']) * $thickness).'<br>';

                    unset($packages[$thickness][0]);
                    $packages[$thickness] = array_values($packages[$thickness]);
                    if (empty($packages[$thickness])) unset($packages[$thickness]);
                    $used_packages[$thickness][0]['quantity'] = $used_count;

                    // Проверка на возможность добавления в стопку еще пакетов
                    if ((($used_count + 1) * $thickness) > $pyramid['thickness'])
                        $used_packages[$thickness][0]['is_full'] = true;

//echo 'Установлено: '.($used_packages[$thickness][0]['quantity']).'<br>';

                } else {

                    $used_count = floor($pyramid['thickness'] / $thickness);
                    $packages[$thickness][0]['quantity'] -= $used_count;
                    $used_packages[$thickness][0]['quantity'] = $used_count;
                    $used_packages[$thickness][0]['is_full'] = true;

                }
            }

            //var_dump($used_packages);
            //var_dump($packages);

            // Обрабатываем оставшиеся стеклопакеты
            // сначала раскладываем по стопкам по ширине пирамиды
            // если стопка полная, то идем в длину
            //$i = 100;
            while (($wrong == false) && (count($packages) > 0) ) {
                //var_dump($pyramid['id']);
                //var_dump($packages);
                /*$i--;
                if (!$i) {
                    var_dump($pyramid);
                    var_dump($packages);
                    die();
                }*/

                $is_install = false;

                foreach ($packages as $thickness => $thicknesses) {

                    //if ($is_long && ($packages[$thickness][0]['width'] < 2000)) continue;

                    //Ищем не полную стопку по клиенту
                    $is_place = false;
                    foreach ($used_packages[$thickness] as $key => $used_package) {
                        if (!$used_package['is_full'] && ($used_package['client_id'] == $packages[$thickness][0]['client_id']) && ($used_package['is_height'] == $packages[$thickness][0]['is_height'])) {
                            //нашли не полную стопку
                            if ((($used_package['quantity'] + $packages[$thickness][0]['quantity']) * $thickness) <= $pyramid['thickness']) {

                                $used_count = $packages[$thickness][0]['quantity'];
//echo '<hr>';
//echo '+Устанавливается: '.($used_count).'<br>';
//echo 'Количество в установленных: '.($used_package['quantity']).'<br>';
//echo 'Количество в пакете: '.($thicknesses[0]['quantity']).'<br>';
//echo 'Ширина пирамиды: '.($pyramid['thickness']).'<br>';
//echo 'Размер если добавить: '.(($used_package['quantity'] + $packages[$thickness][0]['quantity']) * $thickness).'<br>';

                                unset($packages[$thickness][0]);
                                $packages[$thickness] = array_values($packages[$thickness]);
                                if (empty($packages[$thickness])) unset($packages[$thickness]);
                                $used_packages[$thickness][$key]['quantity'] += $used_count;

                                // Проверка на возможность добавления в стопку еще пакетов
                                if ((($used_packages[$thickness][$key]['quantity'] + 1) * $thickness) > $pyramid['thickness'])
                                    $used_packages[$thickness][$key]['is_full'] = true;

//echo 'Установлено: '.($used_packages[$thickness][$key]['quantity']).'<br>';

                                $is_place = true;

                            } else {

                                $used_count = floor(($pyramid['thickness'] - $used_packages[$thickness][$key]['quantity'] * $thickness) / $thickness);
//echo '<hr>';
//echo '-Устанавливается: '.($used_count).'<br>';
//echo 'Количество в установленных: '.($used_package['quantity']).'<br>';
//echo 'Количество в пакете: '.($packages[$thickness][0]['quantity']).'<br>';
//echo 'Ширина пирамиды: '.($pyramid['thickness']).'<br>';
//echo 'Размер если добавить: '.(($used_package['quantity'] + $packages[$thickness][0]['quantity']) * $thickness).'<br>';

                                $packages[$thickness][0]['quantity'] -= $used_count;
                                $used_packages[$thickness][$key]['quantity'] += $used_count;
                                $used_packages[$thickness][$key]['is_full'] = true;

//echo 'Установлено: '.($used_packages[$thickness][$key]['quantity']).'<br>';

                            }

                            $is_install = true;

                            //Если не была закрыта стопка
                            if ($is_place) break;

                        }
                    }

                    //Если нужной стопки не нашлось, то нужно расширять пирамиду по длине
                    if ($is_place) continue;

                    if ($packages[$thickness][0]['is_height']) {
                        //Если ставим высокий стеклопакет

                        if ((($remaining_length1 - ($packages[$thickness][0]['width'] + 70)) >= 0) && ($remaining_length1 == $pyramid['length'])) {

                            $remaining_length1 = 0;

                        } else if ((($remaining_length2 - ($packages[$thickness][0]['width'] + 70)) >= 0) && ($remaining_length2 == $pyramid['length'])) {

                            $remaining_length2 = 0;

                        } else {

                            // В данную пирамиду больше СП не умещается
                            $wrong = true;
                            break;

                        }

                    } else if (($remaining_length1 - ($packages[$thickness][0]['width'] + 70)) >= 0) {

                        $remaining_length1 = $remaining_length1 - ($packages[$thickness][0]['width'] + 70);
                        if ($packages[$thickness][0]['is_height']) $remaining_length1 = 0;

                    } else if (($remaining_length2 - ($packages[$thickness][0]['width'] + 70)) >= 0) {

                        $remaining_length2 = $remaining_length2 - ($packages[$thickness][0]['width'] + 70);
                        if ($packages[$thickness][0]['is_height']) $remaining_length2 = 0;

                    } else {

                        // В данную пирамиду больше СП не умещается
                        $wrong = true;
                        break;

                    }

                    // Расширяем пирамиду по длине
                    $used_packages[$thickness][] = [
                        'quantity' => 0,
                        'width' => $packages[$thickness][0]['width'],
                        'is_full' => false,
                        'client_id' => $packages[$thickness][0]['client_id'],
                        'is_height' => $packages[$thickness][0]['is_height'],
                    ];

                    $key = count($used_packages[$thickness]) - 1;
                    if (($packages[$thickness][0]['quantity'] * $thickness) <= $pyramid['thickness']) {
                        $used_count = $packages[$thickness][0]['quantity'];

//echo '<hr>';
//echo '++Устанавливается: '.($used_count).'<br>';
//echo 'Количество в установленных: '.($used_packages[$thickness][$key]['quantity']).'<br>';
//echo 'Количество в пакете: '.($packages[$thickness][0]['quantity']).'<br>';
//echo 'Ширина пирамиды: '.($pyramid['thickness']).'<br>';
//echo 'Размер если добавить: '.(($used_packages[$thickness][$key]['quantity'] + $packages[$thickness][0]['quantity']) * $thickness).'<br>';

                        unset($packages[$thickness][0]);
                        $packages[$thickness] = array_values($packages[$thickness]);
                        if (empty($packages[$thickness])) unset($packages[$thickness]);
                        $used_packages[$thickness][$key]['quantity'] = $used_count;

                        // Проверка на возможность добавления в стопку еще пакетов
                        if ((($used_count + 1) * $thickness) > $pyramid['thickness'])
                            $used_packages[$thickness][$key]['is_full'] = true;

//echo 'Установлено: '.($used_packages[$thickness][$key]['quantity']).'<br>';

                    } else {

                        $used_count = floor($pyramid['thickness'] / $thickness);

//echo '<hr>';
//echo '--Устанавливается: '.($used_count).'<br>';
//echo 'Количество в установленных: '.($used_packages[$thickness][$key]['quantity']).'<br>';
//echo 'Количество в пакете: '.($packages[$thickness][0]['quantity']).'<br>';
//echo 'Ширина пирамиды: '.($pyramid['thickness']).'<br>';
//echo 'Размер если добавить: '.(($used_packages[$thickness][$key]['quantity'] + $packages[$thickness][0]['quantity']) * $thickness).'<br>';

                        $packages[$thickness][0]['quantity'] -= $used_count;
                        $used_packages[$thickness][$key]['quantity'] = $used_count;
                        $used_packages[$thickness][$key]['is_full'] = true;

//echo 'Установлено: '.($used_packages[$thickness][$key]['quantity']).'<br>';

                    }

                }

                //if (!$is_install) break;
            }

            if ($wrong) {
                //$flights = [];
                continue;
            }

            //var_dump($used_packages);
            //var_dump($packages);
            if (empty($packages)) break;
            //die();
        }
//var_dump($used_packages);
//die();
        if (!empty($used_packages)) {
            //var_dump($used_packages);
            $flights[$pyramid['id']]['packages'] = $used_packages;
            foreach ($used_packages as $thickness => $used_package) {
                foreach ($used_package as $package) {
                    $flights[$pyramid['id']]['clients'][] = $package['client_id'];
                }
            }
            $flights[$pyramid['id']]['clients'] = array_unique($flights[$pyramid['id']]['clients']);
        }

        $source_packages = $packages;

        return $flights;
    }


    static function getColumn(int $column)
    {
        $column_number = $column - 1;
        $column_name = (($t = floor($column_number / 26)) == 0 ? '' : chr(ord('A')+$t-1)).
            chr(ord('A')+floor($column_number % 26));
        return $column_name;
    }
    /**
     * Генерация Excel файла для отчёта "Доставка"
     * @param array|null $packages Данные для экспорта (если null, берутся из POST)
     * @param bool $returnPath Если true, возвращает путь к файлу вместо отправки
     * @return Response|string
     */
    protected function generateDeliveryExcel($packages = null, $returnPath = false)
    {
        // Если данные не переданы, пытаемся получить из POST (для совместимости со старым кодом)
        if ($packages === null) {
            $packagesJson = \Yii::$app->request->post('packages');
            if ($packagesJson) {
                $packages = json_decode($packagesJson, true);
            }
        }
        
        // Проверяем что данные получены
        if (empty($packages) || !is_array($packages)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Не получены данные для экспорта'];
        }
        
        // Извлекаем данные с проверками
        $start_date = $packages['start_date'] ?? null;
        $end_date = $packages['end_date'] ?? null;
        $orders = $packages['orders'] ?? [];
        $clients = $packages['clients'] ?? [];
        $clients2group = $packages['clients2group'] ?? [];
        $products = $packages['products'] ?? [];
        $groups = $packages['groups'] ?? [];
        $groups_id = $packages['groups_id'] ?? [];
        $sizes = $packages['sizes'] ?? [];
        $total = $packages['total'] ?? [];
        $pyramid_number = $packages['pyramid_number'] ?? [];
        $data = $packages['data'] ?? [];
        
        // Проверяем что data не пустой
        if (empty($data) || !is_array($data)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Нет данных для экспорта. Проверьте выбранный период.'];
        }

        $rowSpan = 1;
        if (is_array($data) && count($data) > 1) {
            $rowSpan = 2;
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(date('dmy', strtotime($start_date)));

        $curr_row_number = 1;
        $max_page_count = 45;
        $sheet_page_number = 1;
        $height_row_number_on_page = 1;

        if (is_array($data) && count($data) > 1) {
            $spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman');
            $spreadsheet->getDefaultStyle()->getFont()->setSize(9);

            $sheet->getColumnDimension('A')->setWidth(4.29 + 1.8);
            $sheet->getColumnDimension('B')->setWidth(30.86 + 1.8);

            $column = 2;
            foreach ($data as $day => $days) {
                $sheet->getColumnDimension(self::getColumn($column+1))->setWidth(5.57 + 1.8);
                $sheet->getColumnDimension(self::getColumn($column+2))->setWidth(4.57 + 1.8);
                $sheet->getColumnDimension(self::getColumn($column+3))->setWidth(6.86 + 1.8);
                $sheet->getColumnDimension(self::getColumn($column+4))->setWidth(5.14 + 1.8);
                $sheet->getColumnDimension(self::getColumn($column+5))->setWidth(4.57 + 1.8);
                $sheet->getColumnDimension(self::getColumn($column+6))->setWidth(12.29 + 1.8);
                $column += 6;
            }

            $curr_row_number = 2;
            $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'Отчет по доставке');
            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getFont()->setBold(true);

            $sheet->setCellValue(self::getColumn(4) . $curr_row_number, '');
            $sheet->setCellValue(self::getColumn(5) . $curr_row_number, 'период');
            $sheet->setCellValue(self::getColumn(8) . $curr_row_number, date('d.m.Y', strtotime($start_date)) . '-' . date('d.m.Y', strtotime($end_date)));

            $curr_row_number = 4;
            $sheet->mergeCells(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + 1));
            $sheet->setCellValue(self::getColumn(1) . $curr_row_number, "№\nпп");
            //$sheet->getStyle(self::getColumn(1) . $curr_row_number)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $sheet->mergeCells(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + 1));
            $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'Заказчики');
            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $column = 3;
            foreach ($data as $day => $days) {
                $sheet->mergeCells(self::getColumn($column) . $curr_row_number . ':' . self::getColumn($column + 5) . $curr_row_number);
                $sheet->setCellValue(self::getColumn($column) . $curr_row_number, date('d.m.Y', strtotime($day)));
                $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle(self::getColumn($column) . $curr_row_number . ':' . self::getColumn($column + 5) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column) . $curr_row_number . ':' . self::getColumn($column + 5) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $sheet->setCellValue(self::getColumn($column) . ($curr_row_number + 1), 'СП');
                $sheet->setCellValue(self::getColumn($column + 1) . ($curr_row_number + 1), 'Кол-во');
                $sheet->setCellValue(self::getColumn($column + 2) . ($curr_row_number + 1), '№ заказа');
                $sheet->setCellValue(self::getColumn($column + 3) . ($curr_row_number + 1), '№ пирамиды');
                $sheet->setCellValue(self::getColumn($column + 4) . ($curr_row_number + 1), '№ рейса');
                $sheet->setCellValue(self::getColumn($column + 5) . ($curr_row_number + 1), 'Примечания');

                $sheet->getStyle(self::getColumn($column) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column) . ($curr_row_number + 1))->getFont()->setBold(true);

                $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number + 1))->getFont()->setBold(true);

                $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number + 1))->getFont()->setBold(true);

                $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number + 1))->getFont()->setBold(true);

                $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number + 1))->getFont()->setBold(true);

                $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number + 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number + 1))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number + 1))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number + 1))->getFont()->setBold(true);


                $column += 6;
            }

            $sheet->getStyle('A' . $curr_row_number . ':' . self::getColumn(count($data) * 6 + 2) . ($curr_row_number + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $curr_row_number . ':' . self::getColumn(count($data) * 6 + 2) . ($curr_row_number + 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle('A' . $curr_row_number . ':' . self::getColumn(count($data) * 6 + 2) . ($curr_row_number + 1))->getAlignment()->setWrapText(true);

            $curr_row_number = 6;
        } else {
            $spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman');
            $spreadsheet->getDefaultStyle()->getFont()->setSize(11);

            $sheet->getColumnDimension('A')->setWidth(4.29);
            $sheet->getColumnDimension('B')->setWidth(30.86);

            $sheet->getColumnDimension('C')->setWidth(7.86);
            $sheet->getColumnDimension('D')->setWidth(22.29);
            $sheet->getColumnDimension('E')->setWidth(22.29);
            $sheet->getColumnDimension('F')->setWidth(9.43);
            $sheet->getColumnDimension('G')->setWidth(9);
            $sheet->getColumnDimension('H')->setWidth(22.29);

            $curr_row_number = 3;

            $sheet->setCellValue(self::getColumn(1) . $curr_row_number, "№\nпп");
            $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'Заказчики');
            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $column = 3;

            $sheet->setCellValue(self::getColumn($column) . ($curr_row_number), 'СП');
            $sheet->setCellValue(self::getColumn($column + 1) . ($curr_row_number), 'Кол-во');
            $sheet->setCellValue(self::getColumn($column + 2) . ($curr_row_number), '№ заказа');
            $sheet->setCellValue(self::getColumn($column + 3) . ($curr_row_number), '№ пирамиды');
            $sheet->setCellValue(self::getColumn($column + 4) . ($curr_row_number), '№ рейса');
            $sheet->setCellValue(self::getColumn($column + 5) . ($curr_row_number), 'Примечания');

            $sheet->getStyle(self::getColumn($column) . ($curr_row_number))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column) . ($curr_row_number))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column) . ($curr_row_number))->getFont()->setBold(true);

            $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 1) . ($curr_row_number))->getFont()->setBold(true);

            $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 2) . ($curr_row_number))->getFont()->setBold(true);

            $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 3) . ($curr_row_number))->getFont()->setBold(true);

            $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 4) . ($curr_row_number))->getFont()->setBold(true);

            $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number))->getBorders()->getBottom()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 5) . ($curr_row_number))->getFont()->setBold(true);

            $sheet->getStyle('A' . $curr_row_number . ':' . self::getColumn(8) . ($curr_row_number))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $curr_row_number . ':' . self::getColumn(8) . ($curr_row_number))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle('A' . $curr_row_number . ':' . self::getColumn(8) . ($curr_row_number))->getAlignment()->setWrapText(true);

            $sheet->getRowDimension($curr_row_number)->setRowHeight(40);

            $curr_row_number = 4;
        }

        /*
         * Заполнение Таблицы данных
         */
        foreach ($clients2group as $group_id => $dataclients) {
            $sheet->mergeCells(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(8) . $curr_row_number);
            $sheet->setCellValue(self::getColumn(1) . $curr_row_number, $groups[$group_id]['name'] . ', ' . $groups[$group_id]['location']);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getFont()->setBold(true);
            $sheet->getRowDimension($curr_row_number)->setRowHeight(32);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setWrapText(true);
            $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(8) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $odd = true;

            $num = 1;
            foreach ($dataclients as $client_id) {
                $curr_row_number++;
                $count = 0;
                foreach ($sizes as $ksize => $size) {
                    if ($count) {
                        $curr_row_number++;
                        $odd = !$odd;
                    }

                    $column = 3;

                    foreach ($data as $date_id => $datagroups) {
                        $client = @$data[$date_id][$group_id][$client_id];

                        if ($count == 0) {
                            $sheet->setCellValue(self::getColumn(1) . $curr_row_number, $num);
                            $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                            $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                            $sheet->setCellValue(self::getColumn(2) . $curr_row_number, $clients[$client_id]);
                            $sheet->getStyle(self::getColumn(2) . $curr_row_number, $clients[$client_id])->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                            $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                            if (count($sizes) > 1) {
                                $sheet->mergeCells(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + count($sizes) - 1));
                                $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                                $sheet->mergeCells(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + count($sizes) - 1));
                                $sheet->getStyle(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                            }
                        }

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $size);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, @$client['count'][$size]);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $out = empty(@$client['orders'][$size]) ? '' : implode(', ', array_unique(@$client['orders'][$size]));
                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $out);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $out = empty(@$client['pyramids'][$size]) ? '' : implode(', ', array_unique(@$client['pyramids'][$size]));
                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $out);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $out = empty(@$client['reice'][$size]) ? '' : implode(', ', array_unique(@$client['reice'][$size]));
                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $out);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $out = empty(@$client['comments'][$size]) ? '' : implode(', ', array_unique(@$client['comments'][$size]));
                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $out);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $count++;
                    }
                }
                $num++;
                $curr_row_number++;
            }

            // Печать ИТОГО
            //$curr_row_number++;
            $fisrts_col = true;
            $odd = !$odd;
            $summ = 0;
            foreach ($sizes as $sz) {
                $column = 3;

                if ($fisrts_col) {
                    $sheet->setCellValue(self::getColumn(1) . $curr_row_number, '');
                    $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                    $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'ИТОГО');
                    $sheet->getStyle(self::getColumn(2) . $curr_row_number, $clients[$client_id])->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                    if (count($sizes) > 1) {
                        $sheet->mergeCells(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + count($sizes) - 1));
                        $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        $sheet->mergeCells(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + count($sizes) - 1));
                        $sheet->getStyle(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    }
                    $fisrts_col = false;
                }
                foreach ($total as $date_id => $value) {
                    $count = 0;
                    foreach ($sizes as $size) {
                        if ($size != $sz) continue;
                        if (isset($total[$date_id]['groups'][$group_id][$size])) $itog = $total[$date_id]['groups'][$group_id][$size];
                        else $itog = 0;

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $size);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $summ += intval($itog);
                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $itog);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }
                        $column++;

                        $count++;
                    }
                }
                $odd = !$odd;
                $curr_row_number++;
            }
            $sheet->getStyle(self::getColumn(1) . ($curr_row_number) . ':' . self::getColumn(2 + count($data) * 6) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        /*
         * Заполнение Строки ВСЕГО
         */
        $fisrts_col = true;
        //$odd = !$odd;
        foreach ($sizes as $sz) {
            $column = 3;

            if ($fisrts_col) {
                $sheet->setCellValue(self::getColumn(1) . $curr_row_number, '');
                $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn(1) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'ВСЕГО');
                $sheet->getStyle(self::getColumn(2) . $curr_row_number, $clients[$client_id])->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn(2) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                if (count($sizes) > 1) {
                    $sheet->mergeCells(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + count($sizes) - 1));
                    $sheet->getStyle(self::getColumn(1) . $curr_row_number . ':' . self::getColumn(1) . ($curr_row_number + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                    $sheet->mergeCells(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + count($sizes) - 1));
                    $sheet->getStyle(self::getColumn(2) . $curr_row_number . ':' . self::getColumn(2) . ($curr_row_number + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                }
                $fisrts_col = false;
            }
            foreach ($total as $date_id => $value) {
                $count = 0;
                foreach ($sizes as $size) {
                    if ($size != $sz) continue;
                    if (isset($total[$date_id]['itogo'][$size])) $itog = $total[$date_id]['itogo'][$size];
                    else $itog = 0;

                    $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $size);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    if ($odd) {
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                    }
                    $column++;

                    $sheet->setCellValue(self::getColumn($column) . $curr_row_number, $itog);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    if ($odd) {
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                    }
                    $column++;

                    $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    if ($odd) {
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                    }
                    $column++;

                    $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    if ($odd) {
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                    }
                    $column++;

                    $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    if ($odd) {
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                    }
                    $column++;

                    $sheet->setCellValue(self::getColumn($column) . $curr_row_number, '');
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    if ($odd) {
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                        $sheet->getStyle(self::getColumn($column) . $curr_row_number)->getFill()->getStartColor()->setRGB('D9D9D9');
                    }
                    $column++;

                    $count++;
                }
            }
            $odd = !$odd;
            $curr_row_number++;
        }
        $sheet->getStyle(self::getColumn(1) . ($curr_row_number) . ':' . self::getColumn(2 + count($data) * 6) . ($curr_row_number))->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        $curr_row_number++;
        $curr_row_number++;

        $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'Примечание');

        $curr_row_number++;

        /*
         * Вывод пирамид
         */

        $count_col = 0;
        $column = 1;
        $max_count = 0;

        $odd = false;
        $sheet->getRowDimension($curr_row_number)->setRowHeight(30);
        foreach ($data as $date_id => $datagroups) {
            $curr_row = $curr_row_number;
            $sheet->setCellValue(self::getColumn($column) . $curr_row, '');
            $sheet->getStyle(self::getColumn($column) . $curr_row)->getFont()->setBold(true);
            if (!$max_count) {
                $sheet->getStyle(self::getColumn($column + 0) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn($column + 0) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }

            $sheet->setCellValue(self::getColumn($column + 1) . $curr_row, '');
            if (!$max_count) {
                $sheet->getStyle(self::getColumn($column + 1) . $curr_row)->getFont()->setBold(true);
                $sheet->getStyle(self::getColumn($column + 1) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }

            $sheet->setCellValue(self::getColumn($column + 2) . $curr_row, 'глубина сп');
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getLeft()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getAlignment()->setWrapText(true);

            $sheet->setCellValue(self::getColumn($column + 3) . $curr_row, 'ширина сп');
            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getAlignment()->setWrapText(true);

            $sheet->setCellValue(self::getColumn($column + 4) . $curr_row, 'количество в стопке');
            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getAlignment()->setWrapText(true);

            $sheet->setCellValue(self::getColumn($column + 5) . $curr_row, 'примечание');
            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getFont()->setBold(true);
            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getAlignment()->setWrapText(true);

            foreach ($pyramid_number as $day => $items) {
                foreach ($items as $number) {
                    //if (@$number[array_key_first($number)]['date'] != $date_id) continue;
                    //$count = 0;
                    //$curr_row++;
                    foreach ($sizes as $skey => $size) {
                        $name = null;
                        if (!@$number[$size]['name']) {
                            foreach ($sizes as $sizex) {
                                if (@$number[$sizex]['name']) {
                                    $name = $number[$sizex]['name'];
                                    break;
                                }
                            }
                        } else {
                            $name = $number[$size]['name'];
                        }

                        if ($count) {
                            $curr_row++;
                            $odd = !$odd;
                        }

                        $sheet->setCellValue(self::getColumn($column + 2) . $curr_row, $size);
                        $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getLeft()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }

                        $sheet->setCellValue(self::getColumn($column + 3) . $curr_row, @$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['width']);
                        $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column + 3) . $curr_row)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }

                        $sheet->setCellValue(self::getColumn($column + 4) . $curr_row, @$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['count']);
                        $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column + 4) . $curr_row)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }

                        $sheet->setCellValue(self::getColumn($column + 5) . $curr_row, @$number[array_key_first($number)]['date'] != $date_id ? '' : @$number[$size]['remark']);
                        $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                        if ($odd) {
                            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                            $sheet->getStyle(self::getColumn($column + 5) . $curr_row)->getFill()->getStartColor()->setRGB('D9D9D9');
                        }

                        $count++;

                        if ($curr_row > $max_count) $max_count = $curr_row;
                    }
                    //$curr_row_number++;
                }
            }

            $count_col++;
            $column += 6;
        }

        $curr_row = $curr_row_number + 1;
        $index = 0;
        foreach ($pyramid_number as $items) {
            foreach ($items as $number) {
                //if (!@$number['name']) {
                //    var_dump($number);die();
                //}
                $name = $number[array_key_first($number)]['name'];
                $pnum = $number[array_key_first($number)]['number'];

                $sheet->setCellValue(self::getColumn(1) . $curr_row, $pnum);
                $sheet->getStyle(self::getColumn(1) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                $sheet->getStyle(self::getColumn(1) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $sheet->setCellValue(self::getColumn(2) . $curr_row, $name);
                $sheet->getStyle(self::getColumn(2) . $curr_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle(self::getColumn(2) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                if (!$index) {
                    $sheet->getStyle(self::getColumn(1) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $sheet->getStyle(self::getColumn(1) . $curr_row)->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                    $sheet->getStyle(self::getColumn($column + 2) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                }

                if (count($sizes) > 1) {
                    $sheet->mergeCells(self::getColumn(1) . $curr_row . ':' . self::getColumn(1) . ($curr_row + count($sizes) - 1));
                    $sheet->mergeCells(self::getColumn(2) . $curr_row . ':' . self::getColumn(2) . ($curr_row + count($sizes) - 1));

                    $sheet->getStyle(self::getColumn(1) . $curr_row . ':' . self::getColumn(1) . ($curr_row + count($sizes) - 1))->getBorders()->getRight()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                    $curr_row += count($sizes) - 1;
                }

                $index++;
                $curr_row++;
            }
        }

        //$curr_row++;
        for ($index = 0; $index < count($data); $index++) {
            if (!$index) {
                $sheet->getStyle(self::getColumn(1) . $curr_row . ':' . self::getColumn(6) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            } else {
                $sheet->getStyle(self::getColumn(3 + $index * 6) . $curr_row . ':' . self::getColumn(3 + $index * 6 + 3) . $curr_row)->getBorders()->getTop()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }
        }

        $curr_row_number += ($max_count - $curr_row_number) + 2;

        $sheet->setCellValue(self::getColumn(2) . $curr_row_number, 'Если пакеты высотой более 2000мм то ставим на отдельныю пирамиду длиной от 2300мм');

        for ($i = 1; $i <= $curr_row_number; $i++) {
            if ((count($data) > 1) && ($i == 5)) continue;

            if ($sheet->getRowDimension($i)->getRowHeight() == -1)
                $sheet->getRowDimension($i)->setRowHeight(13.5);
        }

        $fileName = 'Delivery-' . $start_date . '-' . $end_date . '-' . date('Y-m-d-H-i') . '.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        if (ob_get_level()) {
            ob_end_clean();
        }

        // Если нужно вернуть путь, возвращаем его
        if ($returnPath) {
            return $filePath;
        }

        // Используем sendFile для правильной отправки файла и автоматической очистки
        return $this->response
            ->sendFile($filePath)
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    unlink($event->data);
                }
            }, $filePath);
    }
    
    /**
     * Генерация отчетов "Доставка" для нескольких клиентов и упаковка в ZIP
     * @param string $start_date
     * @param string $end_date
     * @param array $clientIds
     * @return Response
     */
    protected function generateDeliveryReportsForMultipleClients($start_date, $end_date, $clientIds)
    {
        $createdFiles = [];
        
        foreach ($clientIds as $clientId) {
            try {
                Yii::info("generateDeliveryReportsForMultipleClients: обработка клиента {$clientId}", 'api');
                
                // Получаем данные для отчета (копируем логику из actionDelivery)
                $query = Order::find()->joinWith(['client', 'productInOrder', 'productInOrder.product']);
                $query->orderBy(['clients.client' => SORT_ASC]);
                if ($start_date != null && $end_date != null) {
                    $query->andWhere(['between', 'orders.date_shipment', $start_date, $end_date]);
                }
                $query->andWhere(['orders.client_id' => $clientId]);
                $query->orderBy(['orders.date_shipment' => SORT_ASC]);
                $allorders = $query->asArray()->all();
                
                Yii::info("generateDeliveryReportsForMultipleClients: найдено заказов для клиента {$clientId}: " . count($allorders), 'api');
                
                if (empty($allorders)) {
                    Yii::warning("generateDeliveryReportsForMultipleClients: клиент {$clientId} не имеет заказов за период", 'api');
                    continue; // Пропускаем клиентов без заказов
                }
                
                // Используем логику из actionDelivery для генерации данных для одного клиента
                // Копируем основную логику обработки заказов
                $data = [];
                $orders = [];
                $clients = [];
                $productsThickness = [];
                $products = [];
                $groups_id = [];
                $sizes = [];
                $clients2group = [];
                $total = [];
                $reises = [];
                $groups = [];
                $pyramids = [];
                
                $modelsGroups = TerritorialGroups::find()->joinWith(['territorialPyramids'])->all();
                foreach ($modelsGroups as $modelGroup) {
                    $groups[$modelGroup->id] = $modelGroup;
                    foreach ($modelGroup->territorialPyramids as $pyramid) {
                        $pyramids[$pyramid->id] = $pyramid;
                    }
                }
                
                // Обрабатываем заказы для клиента (копируем логику из actionDelivery)
                foreach ($allorders as &$order) {
                    if (!$order['territorial_group_id']) {
                        if (isset($order['client']) && is_array($order['client']) && !empty($order['client']['territorial_group_id'])) {
                            $order['territorial_group_id'] = $order['client']['territorial_group_id'];
                        } else {
                            $order['territorial_group_id'] = 9;
                        }
                    }
                    
                    if (!isset($groups[$order['territorial_group_id']]) || !count($groups[$order['territorial_group_id']]->territorialPyramids)) {
                        continue;
                    }
                    
                    $groups_id[] = $order['territorial_group_id'];
                    unset($order['last_edit_time'], $order['date_admission'], $order['title'], 
                          $order['created_at'], $order['updated_at'], $order['created_by'], 
                          $order['updated_by'], $order['total_product_count'], $order['all_total'], 
                          $order['upd'], $order['account'], $order['not_cutted_product_count']);
                    
                    $orders[$order['id']] = ['comment' => $order['comment'], 'client_id' => $order['client_id']];
                    
                    if (!isset($order['client']) || !is_array($order['client'])) {
                        continue;
                    }
                    
                    $client = $order['client'];
                    $order['client'] = ['id' => $client['id'], 'name' => $client['client'] ?? ''];
                    $clients2group[$order['territorial_group_id']][] = $client['id'];
                    $clients[$client['id']] = $client['client'] ?? '';
                    
                    foreach ($order['productInOrder'] as $productInOrder) {
                        if (!$productInOrder['count']) continue;
                        
                        if (!isset($productsThickness[$productInOrder['product_id']])) {
                            $price_list = PriceList::find()->where(['id' => $productInOrder['product_id']])->one();
                            if ($price_list) {
                                $productsThickness[$productInOrder['product_id']] = round($price_list->getTotalThickness());
                            } else {
                                continue;
                            }
                        }
                        
                        $totalThickness = $productsThickness[$productInOrder['product_id']];
                        $product = [
                            'product_id' => $productInOrder['product_id'],
                            'count' => $productInOrder['count'],
                            'is_bilocular' => $productInOrder['product']['is_bilocular'],
                            'title' => $productInOrder['product']['title'],
                            'totalThickness' => $totalThickness,
                            'order_id' => $order['id'],
                            'client_id' => $client['id'],
                            'reice_id' => $order['delivery'],
                            'width' => @$productInOrder['heigth'] > 2000 ? $productInOrder['heigth'] : $productInOrder['width'],
                            'height' => @$productInOrder['heigth'] > 2000 ? $productInOrder['width'] : $productInOrder['heigth'],
                            'is_height' => @$productInOrder['heigth'] > 2000 ? true : false,
                        ];
                        $products[$productInOrder['product_id']] = $product;
                        
                        $key = '1k';
                        if ($product['is_bilocular']) $key = '2k';
                        
                        $dship = $order['date_shipment'];
                        $tg_id = $order['territorial_group_id'];
                        $data[$dship][$tg_id][$client['id']][$key][$totalThickness]['products'][] = $product;
                        
                        if (isset($data[$dship][$tg_id][$client['id']]['count'][$totalThickness]))
                            $data[$dship][$tg_id][$client['id']]['count'][$totalThickness] += $product['count'];
                        else
                            $data[$dship][$tg_id][$client['id']]['count'][$totalThickness] = $product['count'];
                        
                        if (!isset($total[$dship]['itogo'][$totalThickness])) $total[$dship]['itogo'][$totalThickness] = 0;
                        $total[$dship]['itogo'][$totalThickness] += $productInOrder['count'];
                        
                        if (!isset($total[$dship]['groups'][$tg_id][$totalThickness])) $total[$dship]['groups'][$tg_id][$totalThickness] = 0;
                        $total[$dship]['groups'][$tg_id][$totalThickness] += $productInOrder['count'];
                        
                        if (trim($order['comment'])) $data[$dship][$tg_id][$client['id']]['comments'][$totalThickness][] = trim($order['comment']);
                        if (trim($order['delivery'])) $data[$dship][$tg_id][$client['id']]['reice'][$totalThickness][] = $order['delivery'];
                        $data[$dship][$tg_id][$client['id']]['orders'][$totalThickness][] = $order['id'];
                        $data[$dship][$tg_id][$client['id']]['pyramids'][$totalThickness] = [];
                        
                        if (!in_array($totalThickness, $sizes)) $sizes[] = $totalThickness;
                        
                        $reise = 'GO';
                        if ($reise != 'САМ') {
                            $width = ($product['is_height'] ? 'h' : ''). $product['width'];
                            if (!isset($reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']])) 
                                $reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']] = 0;
                            $reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']] += $productInOrder['count'];
                        }
                    }
                }
                
                if (empty($data)) {
                    Yii::warning("generateDeliveryReportsForMultipleClients: клиент {$clientId} не имеет данных после обработки", 'api');
                    continue; // Пропускаем клиентов без данных
                }
                
                Yii::info("generateDeliveryReportsForMultipleClients: данные подготовлены для клиента {$clientId}, генерация Excel...", 'api');
                
                sort($sizes);
                $groups_id = array_unique($groups_id);
                sort($groups_id);
                
                foreach ($clients2group as &$c) {
                    $c = array_unique($c);
                }
                ksort($clients2group);
                ksort($total);
                
                // Расчет пирамид (упрощенная версия - копируем логику из actionDelivery)
                $pyramid_number = [];
                foreach ($reises as $day => &$days) {
                    $curr_pyramid = 1;
                    foreach ($days as $tg_id => &$groups_data) {
                        foreach ($groups_data as $reise => &$reis) {
                            foreach ($reis as $thickness => &$thicks) {
                                foreach ($thicks as $width => &$widths) {
                                    if (!empty($widths)) {
                                        $package = [
                                            'clients' => array_keys($widths),
                                            'pyramid_name' => isset($pyramids[$groups[$tg_id]->territorialPyramids[0]->id]) 
                                                ? $pyramids[$groups[$tg_id]->territorialPyramids[0]->id]->name 
                                                : 'Пирамида',
                                            'width' => $width,
                                            'count' => array_sum($widths),
                                        ];
                                        $pyramid_number[$day][$curr_pyramid][$thickness] = [
                                            'number' => $curr_pyramid,
                                            'name' => $package['pyramid_name'],
                                            'width' => $width,
                                            'count' => $package['count'],
                                            'date' => $day,
                                        ];
                                        foreach ($package['clients'] as $c_id) {
                                            if (isset($data[$day][$tg_id][$c_id]['pyramids'][$thickness])) {
                                                $data[$day][$tg_id][$c_id]['pyramids'][$thickness][] = $curr_pyramid;
                                            }
                                        }
                                        $curr_pyramid++;
                                    }
                                }
                            }
                        }
                    }
                }
                
                // Заполняем full_total
                $full_total = [];
                foreach ($data as $day => $days) {
                    $full_total[$day] = ['itogo' => [], 'groups' => []];
                    foreach ($sizes as $size) {
                        $full_total[$day]['itogo'][$size] = $total[$day]['itogo'][$size] ?? null;
                    }
                    foreach ($days as $tg_id => $tg_data) {
                        $full_total[$day]['groups'][$tg_id] = [];
                        foreach ($sizes as $size) {
                            $full_total[$day]['groups'][$tg_id][$size] = $total[$day]['groups'][$tg_id][$size] ?? null;
                        }
                    }
                }
                
                // Подготавливаем данные для экспорта
                $jgroups = [];
                foreach ($groups as $group) {
                    $jgroups[$group->id]['name'] = $group->name;
                    $jgroups[$group->id]['location'] = $group->location;
                }
                
                $packages = [
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'orders' => $orders,
                    'clients' => $clients,
                    'clients2group' => $clients2group,
                    'products' => $products,
                    'groups' => $jgroups,
                    'groups_id' => $groups_id,
                    'sizes' => $sizes,
                    'total' => $full_total,
                    'pyramid_number' => $pyramid_number,
                    'data' => $data,
                ];
                
                // Генерируем Excel файл для клиента
                $filePath = $this->generateDeliveryExcelFile($packages, $clientId);
                Yii::info("generateDeliveryReportsForMultipleClients: generateDeliveryExcelFile вернул для клиента {$clientId}: " . ($filePath ? $filePath : 'null'), 'api');
                
                if ($filePath && file_exists($filePath)) {
                    Yii::info("generateDeliveryReportsForMultipleClients: файл создан для клиента {$clientId}: {$filePath}", 'api');
                    $client = \common\models\Client::findOne($clientId);
                    $clientName = $client ? ($client->client ?? "Клиент_{$clientId}") : "Клиент_{$clientId}";
                    $clientName = preg_replace('/[^a-zA-Zа-яА-Я0-9\s\-_]/u', '', $clientName);
                    $clientName = mb_substr($clientName, 0, 50);
                    $newFileName = 'Доставка_' . $clientName . '_' . date('Y-m-d', strtotime($start_date)) . '-' . date('Y-m-d', strtotime($end_date)) . '.xlsx';
                    
                    // Переименовываем файл
                    $pathInfo = pathinfo($filePath);
                    $newPath = $pathInfo['dirname'] . DIRECTORY_SEPARATOR . $newFileName;
                    if (rename($filePath, $newPath)) {
                        $createdFiles[] = [
                            'path' => $newPath,
                            'name' => $newFileName
                        ];
                    } else {
                        $createdFiles[] = [
                            'path' => $filePath,
                            'name' => $newFileName
                        ];
                    }
                }
            } catch (\Exception $e) {
                Yii::error("Ошибка генерации отчета для клиента {$clientId}: " . $e->getMessage() . "\n" . $e->getTraceAsString(), 'api');
                continue;
            }
        }
        
        if (empty($createdFiles)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Не удалось создать отчеты ни для одного клиента.'];
        }
        
        // Если создан только один файл, возвращаем его напрямую
        if (count($createdFiles) === 1) {
            $file = $createdFiles[0];
            return $this->response
                ->sendFile($file['path'], $file['name'], [
                    'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'inline' => false,
                ])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data)) {
                        unlink($event->data);
                    }
                }, $file['path']);
        }
        
        // Создаем ZIP архив
        $zipName = 'Доставка_' . date('Y-m-d', strtotime($start_date)) . '-' . date('Y-m-d', strtotime($end_date)) . '_' . date('Y-m-d_H-i-s') . '.zip';
        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;
        
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            // Удаляем созданные файлы
            foreach ($createdFiles as $file) {
                if (file_exists($file['path'])) {
                    unlink($file['path']);
                }
            }
            throw new \Exception("Не удалось создать ZIP архив");
        }
        
        foreach ($createdFiles as $file) {
            if (file_exists($file['path'])) {
                $zip->addFile($file['path'], $file['name']);
            }
        }
        
        $zip->close();
        
        // Удаляем временные Excel файлы
        foreach ($createdFiles as $file) {
            if (file_exists($file['path'])) {
                unlink($file['path']);
            }
        }
        
        if (!file_exists($zipPath)) {
            throw new \Exception("Не удалось создать ZIP архив");
        }
        
        return $this->response
            ->sendFile($zipPath, $zipName, [
                'mimeType' => 'application/zip',
                'inline' => false,
            ])
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    unlink($event->data);
                }
            }, $zipPath);
    }
    
    /**
     * Генерация Excel файла для отчета "Доставка" и возврат пути к файлу (без отправки)
     * Копирует логику из generateDeliveryExcel, но возвращает путь вместо отправки
     * @param array $packages
     * @param int|null $clientId
     * @return string|null Путь к созданному файлу
     */
    protected function generateDeliveryExcelFile($packages, $clientId = null)
    {
        try {
            $start_date = $packages['start_date'] ?? null;
            $end_date = $packages['end_date'] ?? null;
            
            if (empty($packages['data']) || !is_array($packages['data'])) {
                Yii::error("generateDeliveryExcelFile: пустые данные для клиента {$clientId}", 'api');
                return null;
            }
            
            // Вызываем generateDeliveryExcel с параметром returnPath=true
            // Это вернет путь к созданному файлу вместо отправки
            $filePath = $this->generateDeliveryExcel($packages, true);
            
            if ($filePath && file_exists($filePath)) {
                // Переименовываем файл с учетом клиента
                $client = \common\models\Client::findOne($clientId);
                $clientName = $client ? ($client->client ?? "Клиент_{$clientId}") : "Клиент_{$clientId}";
                $clientName = preg_replace('/[^a-zA-Zа-яА-Я0-9\s\-_]/u', '', $clientName);
                $clientName = mb_substr($clientName, 0, 50);
                
                $pathInfo = pathinfo($filePath);
                $newFileName = 'Доставка_' . $clientName . '_' . date('Y-m-d', strtotime($start_date)) . '-' . date('Y-m-d', strtotime($end_date)) . '.xlsx';
                $newPath = $pathInfo['dirname'] . DIRECTORY_SEPARATOR . $newFileName;
                
                if (rename($filePath, $newPath)) {
                    Yii::info("generateDeliveryExcelFile: создан файл {$newPath} для клиента {$clientId}", 'api');
                    return $newPath;
                } else {
                    Yii::warning("generateDeliveryExcelFile: не удалось переименовать файл, используем оригинальный", 'api');
                    return $filePath;
                }
            } else {
                Yii::error("generateDeliveryExcelFile: файл не создан для клиента {$clientId}", 'api');
                return null;
            }
        } catch (\Exception $e) {
            Yii::error("Ошибка генерации Excel файла для клиента {$clientId}: " . $e->getMessage() . "\n" . $e->getTraceAsString(), 'api');
            return null;
        }
    }

    /**
     * Экспорт отчёта "Доставка" в Excel (старый метод для совместимости)
     * @return Response
     */
    public function actionDeliveryExel()
    {
        return $this->generateDeliveryExcel();
    }

    /**
     * Генерация объединенного отчета "Доставка" для нескольких клиентов
     * Объединяет данные всех клиентов, группируя по территориальным группам
     */
    public function actionDeliveryCombined()
    {
        $postData = Yii::$app->request->post();
        if (!$postData) $postData = Yii::$app->request->get();

        if (empty($postData)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Не указаны параметры'];
        }

        // Логируем полученные данные для отладки
        Yii::info("actionDeliveryCombined: получены данные: " . json_encode($postData), 'api');

        // Обрабатываем даты
        $fromDateStr = $postData['delivery_from_date'] ?? '';
        $toDateStr = $postData['delivery_to_date'] ?? '';
        
        // Преобразуем дату из формата YYYY-MM-DD или DD.MM.YYYY
        $start_date = null;
        $end_date = null;
        
        if ($fromDateStr) {
            // Если уже в формате YYYY-MM-DD
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDateStr)) {
                $start_date = $fromDateStr;
            } else {
                // Пробуем преобразовать из других форматов
                $timestamp = strtotime($fromDateStr);
                if ($timestamp !== false) {
                    $start_date = date('Y-m-d', $timestamp);
                }
            }
        }
        
        if ($toDateStr) {
            // Если уже в формате YYYY-MM-DD
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDateStr)) {
                $end_date = $toDateStr;
            } else {
                // Пробуем преобразовать из других форматов
                $timestamp = strtotime($toDateStr);
                if ($timestamp !== false) {
                    $end_date = date('Y-m-d', $timestamp);
                }
            }
        }

        if (!$start_date || !$end_date) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            Yii::error("actionDeliveryCombined: неверные даты. fromDateStr: {$fromDateStr}, toDateStr: {$toDateStr}, start_date: {$start_date}, end_date: {$end_date}", 'api');
            return ['success' => false, 'message' => 'Не указаны даты периода или неверный формат дат'];
        }

        // Обрабатываем массив клиентов
        $selectedClientIds = [];
        if (isset($postData['client_ids'])) {
            if (is_array($postData['client_ids'])) {
                $selectedClientIds = array_filter(array_map('intval', $postData['client_ids']));
            } else {
                $selectedClientIds = [intval($postData['client_ids'])];
            }
        } elseif (isset($postData['client_id_delivery'])) {
            if (is_array($postData['client_id_delivery'])) {
                $selectedClientIds = array_filter(array_map('intval', $postData['client_id_delivery']));
            } else {
                $selectedClientIds = [intval($postData['client_id_delivery'])];
            }
        }

        Yii::info("actionDeliveryCombined: выбрано клиентов: " . count($selectedClientIds) . ", IDs: " . json_encode($selectedClientIds), 'api');

        if (empty($selectedClientIds)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Не выбраны клиенты'];
        }

        return $this->generateCombinedDeliveryReport($start_date, $end_date, $selectedClientIds);
    }

    /**
     * Генерация объединенного отчета "Доставка" для нескольких клиентов
     * Объединяет данные всех клиентов, группируя по территориальным группам
     */
    protected function generateCombinedDeliveryReport($start_date, $end_date, $clientIds)
    {
        // Загружаем данные для всех клиентов одновременно
        $query = Order::find()->joinWith(['client', 'productInOrder', 'productInOrder.product']);
        $query->orderBy(['clients.client' => SORT_ASC]);
        if ($start_date != null && $end_date != null) {
            $query->andWhere(['between', 'orders.date_shipment', $start_date, $end_date]);
        }
        $query->andWhere(['orders.client_id' => $clientIds]);
        $query->orderBy(['orders.date_shipment' => SORT_ASC]);
        $allorders = $query->asArray()->all();

        if (empty($allorders)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Нет данных для отчета. Проверьте выбранный период и наличие заказов.'];
        }

        // Используем ту же логику обработки, что и в actionDelivery
        // Но для всех клиентов одновременно, что автоматически объединит их по территориальным группам
        $data = [];
        $orders = [];
        $clients = [];
        $productsThickness = [];
        $products = [];
        $groups_id = [];
        $sizes = [];
        $clients2group = [];
        $total = [];
        $reises = [];
        $groups = [];
        $pyramids = [];
        
        $modelsGroups = TerritorialGroups::find()->joinWith(['territorialPyramids'])->all();
        foreach ($modelsGroups as $modelGroup) {
            $groups[$modelGroup->id] = $modelGroup;
            foreach ($modelGroup->territorialPyramids as $pyramid) {
                $pyramids[$pyramid->id] = $pyramid;
            }
        }

        // Обрабатываем все заказы (логика из actionDelivery)
        foreach ($allorders as &$order) {
            if (!$order['territorial_group_id']) {
                if (isset($order['client']) && is_array($order['client']) && !empty($order['client']['territorial_group_id'])) {
                    $order['territorial_group_id'] = $order['client']['territorial_group_id'];
                } else {
                    $order['territorial_group_id'] = 9;
                }
            }

            if (!count($groups[$order['territorial_group_id']]->territorialPyramids)) {
                continue;
            }

            $groups_id[] = $order['territorial_group_id'];

            unset($order['last_edit_time'], $order['date_admission'], $order['title'], 
                  $order['created_at'], $order['updated_at'], $order['created_by'], 
                  $order['updated_by'], $order['total_product_count'], $order['all_total'], 
                  $order['upd'], $order['account'], $order['not_cutted_product_count']);

            $orders[$order['id']] = ['comment' => $order['comment'], 'client_id' => $order['client_id']];

            if (!isset($order['client']) || !is_array($order['client'])) {
                continue;
            }

            $client = $order['client'];
            $order['client'] = ['id' => $client['id'], 'name' => $client['client'] ?? ''];
            $clients2group[$order['territorial_group_id']][] = $client['id'];

            $clients[$client['id']] = $client['client'] ?? '';

            foreach ($order['productInOrder'] as $productInOrder) {
                if (!$productInOrder['count']) continue;

                if (!isset($productsThickness[$productInOrder['product_id']])) {
                    $price_list = PriceList::find()->where(['id' => $productInOrder['product_id']])->one();
                    if ($price_list) {
                        $productsThickness[$productInOrder['product_id']] = round($price_list->getTotalThickness());
                    } else {
                        continue;
                    }
                }

                $totalThickness = $productsThickness[$productInOrder['product_id']];
                $product = [
                    'product_id' => $productInOrder['product_id'],
                    'count' => $productInOrder['count'],
                    'is_bilocular' => $productInOrder['product']['is_bilocular'],
                    'title' => $productInOrder['product']['title'],
                    'totalThickness' => $totalThickness,
                    'order_id' => $order['id'],
                    'client_id' => $client['id'],
                    'reice_id' => $order['delivery'],
                    'width' => @$productInOrder['heigth'] > 2000 ? $productInOrder['heigth'] : $productInOrder['width'],
                    'height' => @$productInOrder['heigth'] > 2000 ? $productInOrder['width'] : $productInOrder['heigth'],
                    'is_height' => @$productInOrder['heigth'] > 2000 ? true : false,
                ];
                $products[$productInOrder['product_id']] = $product;

                $key = '1k';
                if ($product['is_bilocular']) $key = '2k';

                $dship = $order['date_shipment'];
                $tg_id = $order['territorial_group_id'];
                $data[$dship][$tg_id][$client['id']][$key][$totalThickness]['products'][] = $product;

                if (isset($data[$dship][$tg_id][$client['id']]['count'][$totalThickness]))
                    $data[$dship][$tg_id][$client['id']]['count'][$totalThickness] += $product['count'];
                else
                    $data[$dship][$tg_id][$client['id']]['count'][$totalThickness] = $product['count'];

                if (!isset($total[$dship]['itogo'][$totalThickness])) $total[$dship]['itogo'][$totalThickness] = 0;
                $total[$dship]['itogo'][$totalThickness] += $productInOrder['count'];

                if (!isset($total[$dship]['groups'][$tg_id][$totalThickness])) $total[$dship]['groups'][$tg_id][$totalThickness] = 0;
                $total[$dship]['groups'][$tg_id][$totalThickness] += $productInOrder['count'];

                if (trim($order['comment'])) $data[$dship][$tg_id][$client['id']]['comments'][$totalThickness][] = trim($order['comment']);

                if (trim($order['delivery'])) $data[$dship][$tg_id][$client['id']]['reice'][$totalThickness][] = $order['delivery'];

                $data[$dship][$tg_id][$client['id']]['orders'][$totalThickness][] = $order['id'];

                $data[$dship][$tg_id][$client['id']]['pyramids'][$totalThickness] = [];

                if (!in_array($totalThickness, $sizes)) $sizes[] = $totalThickness;

                $reise = 'GO';

                if ($reise != 'САМ') {
                    $width = ($product['is_height'] ? 'h' : ''). $product['width'];

                    if (!isset($reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']])) $reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']] = 0;
                    $reises[$dship][$tg_id][$reise][$totalThickness][$width][$product['client_id']] += $productInOrder['count'];
                }
            }
        }

        sort($sizes);

        // Расчет пирамид (копируем логику из actionDelivery)
        $pyramid_number = [];
        foreach ($reises as $day => &$days) {
            $curr_pyramid = 1;

            foreach ($days as $g => &$rs) {
                if (!$groups[$g]->territorialPyramids) continue;

                foreach ($rs as &$rc) {
                    $packages_to_calculate = [];

                    $calc_piramids = [];
                    $max_width = 0;
                    foreach ($pyramids as $pyramid) {
                        if ($max_width < $pyramid->length) $max_width = $pyramid->length;
                        $calc_piramids[] = [
                            'id' => $pyramid->id,
                            'name' => $pyramid->name,
                            'length' => $pyramid->length,
                            'thickness' => $pyramid->width,
                            'quantity' => $pyramid->count,
                        ];
                    }

                    usort($calc_piramids, function ($a, $b) {
                        return ($b['length'] <=> $a['length']);
                    });
                    $calc_piramids = array_reverse($calc_piramids);

                    $packages_to_calculate = [];
                    foreach ($rc as $sz => $sz_data) {
                        foreach ($sz_data as $allwidth => $data_clients) {
                            $width = $allwidth;
                            $is_height = false;
                            if (substr("$width", 0, 1) == "h") {
                                $is_height = true;
                                $width = substr("$width", 1);
                            }
                            if (($width + 70) > $max_width) continue;
                            foreach ($data_clients as $client_id => $client) {
                                $packages_to_calculate[$sz][] = [
                                    'quantity' => $client,
                                    'width' => $width,
                                    'client_id' => $client_id,
                                    'is_height' => $is_height
                                ];
                            }
                        }
                    }

                    foreach ($packages_to_calculate as $size_id => $packages) {
                        usort($packages_to_calculate[$size_id], function ($a, $b) {
                            return $b['width'] <=> $a['width'];
                        });
                    }

                    $packages = $packages_to_calculate;

                    while (!empty($packages)) {
                        $cargo = $this->arrangePackages($calc_piramids, $packages);
                        foreach ($cargo as $pyramid => $package) {
                            if (!isset($package['packages'])) continue;
                            if (!@$package['pyramid_name']) {
                                continue;
                            }

                            foreach ($package['packages'] as $sz => $sz_data) {
                                $count = [];
                                $width = [];
                                foreach ($sz_data as $k => $d) {
                                    $count[] = $d['quantity'];
                                    $width[] = $d['width'];
                                }

                                $pyramid_number[$day][$curr_pyramid][$sz] = [
                                    'number' => $curr_pyramid,
                                    'name' => $package['pyramid_name'],
                                    'width' => implode(', ', $width),
                                    'remark' => null,
                                    'count' => implode(', ', $count),
                                    'date' => $day,
                                ];

                                foreach ($package['clients'] as $client_id) {
                                    $data[$day][$g][$client_id]['pyramids'][$sz][] = count($data) == 1 ? $package['pyramid_name'].'('.$curr_pyramid.')' : $curr_pyramid;
                                }
                            }
                        }
                        $curr_pyramid++;
                    }
                }
            }
        }

        $groups_id = array_unique($groups_id);
        sort($groups_id);

        foreach ($clients2group as &$c) {
            $c = array_unique($c);
        }

        ksort($clients2group);
        ksort($total);

        // Заполняем полностью тотал
        $full_total = [];
        foreach ($data as $day => $days) {
            $full_total[$day] = [
                'itogo' => [],
                'groups' => [],
            ];
            foreach ($sizes as $size) {
                $full_total[$day]['itogo'][$size] = null;
                if (isset($total[$day]['itogo'][$size])) $full_total[$day]['itogo'][$size] = $total[$day]['itogo'][$size];
            }
            foreach ($days as $tg_id => $tg_data) {
                $full_total[$day]['groups'][$tg_id] = [];
                foreach ($sizes as $size) {
                    $full_total[$day]['groups'][$tg_id][$size] = null;
                    if (isset($total[$day]['groups'][$tg_id][$size])) $full_total[$day]['groups'][$tg_id][$size] = $total[$day]['groups'][$tg_id][$size];
                }
            }
        }

        // Проверяем что есть данные
        if (empty($data) || !is_array($data)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Нет данных для экспорта. Проверьте выбранный период и наличие заказов.'];
        }

        // Подготавливаем данные для экспорта
        $jgroups = [];
        foreach ($groups as $group) {
            $jgroups[$group->id]['name'] = $group->name;
            $jgroups[$group->id]['location'] = $group->location;
        }

        $packages = [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'orders' => $orders,
            'clients' => $clients,
            'clients2group' => $clients2group,
            'products' => $products,
            'groups' => $jgroups,
            'groups_id' => $groups_id,
            'sizes' => $sizes,
            'total' => $full_total,
            'pyramid_number' => $pyramid_number,
            'data' => $data,
        ];

        // Генерируем Excel файл
        return $this->generateDeliveryExcel($packages);
    }

    public function actionRegisterInvoicest()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {

            $data = Order::exportWordRegisterInvoicest(
                date('Y-m-d', strtotime($postData['register_invoicest_from_date'])),
                date('Y-m-d', strtotime($postData['register_invoicest_to_date']))
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionContracts()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {

            $data = Order::exportWordContracts(
                date('Y-m-d', strtotime($postData['contracts_from_date'])),
                date('Y-m-d', strtotime($postData['contracts_to_date']))
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionVolumnProdaction()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWordVolumnProduction(
                date('Y-m-d', strtotime($postData['volumn_prodaction_from_date'])),
                date('Y-m-d', strtotime($postData['volumn_prodaction_to_date'])),
                $postData['client_id_volumn_producation'],
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionVolumnProdactionTypeTwo()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWordVolumnProductionTypeTwo(
                date('Y-m-d', strtotime($postData['volumn_prodaction_typ_two_from_date'])),
                date('Y-m-d', strtotime($postData['volumn-prodaction_type_two_to_date'])),
                $postData['client_id_volumn_producation_type_two'],
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionCuttingShiftTaskExcelFile($cutting_id, $is_copy = false){
        $cutting_model = Cutting::findOne($cutting_id);
        if($cutting_model){
            $data = $cutting_model->getCuttingShiftTaskExcelFile($is_copy);

            //$data1 = $data;

            //$GLOBALS['cutting_model'] = $cutting_model;

            //global $data;
            //global $data1;
            if(!$is_copy) {
                return $this->response
                    ->sendFile($data['filePath'])
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        $exp = explode('|', $event->data);
                        if(isset($exp[0]) && file_exists($exp[0])) {
                            unlink($exp[0]);
                        }
                        if(isset($exp[1]) && file_exists($exp[1])) {
                            unlink($exp[1]);
                        }
                        //$this->redirect(array('report/cutting-shift-task-excel-file','cutting_id'=>$GLOBALS['cutting_model']->id, 'is_copy'=>true));
                    }, $data['filePath'] . '|' .$data['filePath2']);
            } else {


                //return '<pre>' . print_r($data1, true) . '</pre>';

                return $this->response
                    ->sendFile($data['filePath2'])
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        $exp = explode('|', $event->data);
                        if(isset($exp[0]) && file_exists($exp[0])) {
                            unlink($exp[0]);
                        }
                        if(isset($exp[1]) && file_exists($exp[1])) {
                            unlink($exp[1]);
                        }
                    }, $data['filePath'] . '|' .$data['filePath2']);
            }
        }
    }

    public function actionGlasses()
    {
        try {
            $postData = Yii::$app->request->post();
            
            Yii::info('=== actionGlasses: Начало обработки ===', 'api');
            Yii::info('POST данные: ' . json_encode($postData, JSON_UNESCAPED_UNICODE), 'api');

            if (empty($postData)) {
                Yii::error('actionGlasses: POST данные пусты', 'api');
                throw new \Exception('Не получены данные для формирования отчета');
            }

            // Проверяем наличие обязательных полей
            if (empty($postData['from_date_material']) || empty($postData['to_date_material'])) {
                Yii::error('actionGlasses: Отсутствуют даты', 'api');
                throw new \Exception('Не указаны даты начала и конца периода');
            }

            // Преобразуем даты из формата DD.MM.YYYY в YYYY-MM-DD
            $fromDate = $this->parseDate($postData['from_date_material']);
            $toDate = $this->parseDate($postData['to_date_material']);

            if (!$fromDate || !$toDate) {
                Yii::error('actionGlasses: Неверный формат дат', 'api');
                throw new \Exception('Неверный формат дат. Ожидается формат DD.MM.YYYY или YYYY-MM-DD');
            }

            $clientId = isset($postData['client_id_material']) && !empty($postData['client_id_material']) 
                ? (int)$postData['client_id_material'] 
                : null;

            Yii::info("actionGlasses: Вызов exportWordGlass с параметрами: fromDate={$fromDate}, toDate={$toDate}, clientId=" . ($clientId ?? 'null'), 'api');

            $data = Order::exportWordGlass($fromDate, $toDate, $clientId);

            if (empty($data) || !isset($data['filePath']) || !file_exists($data['filePath'])) {
                Yii::error('actionGlasses: Файл не был создан или не найден', 'api');
                throw new \Exception('Не удалось создать файл отчета');
            }

            Yii::info('actionGlasses: Файл успешно создан: ' . $data['filePath'], 'api');

            return $this->response
                ->sendFile($data['filePath'], $data['fileName'] ?? 'glasses_report.docx', [
                    'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'inline' => false,
                ])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data)) {
                        @unlink($event->data);
                    }
                }, $data['filePath']);

        } catch (\Exception $e) {
            Yii::error('actionGlasses EXCEPTION: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            
            Yii::$app->response->statusCode = 500;
            return $this->render('error', [
                'name' => 'Ошибка формирования отчета',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Вспомогательный метод для преобразования даты
     * Поддерживает форматы: DD.MM.YYYY и YYYY-MM-DD
     */
    private function parseDate($dateStr)
    {
        if (empty($dateStr)) {
            return null;
        }

        // Если дата уже в формате YYYY-MM-DD
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return $dateStr;
        }

        // Если дата в формате DD.MM.YYYY
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $dateStr, $matches)) {
            return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
        }

        // Пробуем через strtotime
        $timestamp = strtotime($dateStr);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    public function actionServices()
    {
        try {
            $postData = Yii::$app->request->post();
            
            Yii::info('=== actionServices: Начало обработки ===', 'api');
            Yii::info('POST данные: ' . json_encode($postData, JSON_UNESCAPED_UNICODE), 'api');

            if (empty($postData)) {
                Yii::error('actionServices: POST данные пусты', 'api');
                throw new \Exception('Не получены данные для формирования отчета');
            }

            // Проверяем наличие обязательных полей
            if (empty($postData['from_date_material']) || empty($postData['to_date_material'])) {
                Yii::error('actionServices: Отсутствуют даты', 'api');
                throw new \Exception('Не указаны даты начала и конца периода');
            }

            // Преобразуем даты из формата DD.MM.YYYY в YYYY-MM-DD
            $fromDate = $this->parseDate($postData['from_date_material']);
            $toDate = $this->parseDate($postData['to_date_material']);

            if (!$fromDate || !$toDate) {
                Yii::error('actionServices: Неверный формат дат', 'api');
                throw new \Exception('Неверный формат дат. Ожидается формат DD.MM.YYYY или YYYY-MM-DD');
            }

            $clientId = isset($postData['client_id_material']) && !empty($postData['client_id_material']) 
                ? (int)$postData['client_id_material'] 
                : null;

            Yii::info("actionServices: Вызов exportWordServices с параметрами: fromDate={$fromDate}, toDate={$toDate}, clientId=" . ($clientId ?? 'null'), 'api');

            $data = Order::exportWordServices($fromDate, $toDate, $clientId);

            if (empty($data) || !isset($data['filePath']) || !file_exists($data['filePath'])) {
                Yii::error('actionServices: Файл не был создан или не найден', 'api');
                throw new \Exception('Не удалось создать файл отчета');
            }

            Yii::info('actionServices: Файл успешно создан: ' . $data['filePath'], 'api');

            return $this->response
                ->sendFile($data['filePath'], $data['fileName'] ?? 'services_report.docx', [
                    'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'inline' => false,
                ])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data)) {
                        @unlink($event->data);
                    }
                }, $data['filePath']);

        } catch (\Exception $e) {
            Yii::error('actionServices EXCEPTION: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            
            Yii::$app->response->statusCode = 500;
            return $this->render('error', [
                'name' => 'Ошибка формирования отчета',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function actionMaterialsCancelling()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWordMaterialsCancelling(
                date('Y-m-d', strtotime($postData['from_date_material'])),
                date('Y-m-d', strtotime($postData['to_date_material'])),
                isset($postData['client_id_material']) ? $postData['client_id_material'] : null
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        } else {
            // Если нет данных, возвращаем форму для ввода дат
            return $this->redirect(["index"]);
        }
    }

    public function actionOrderShiftTaskExcelFile($is_copy = false){
        $postData = Yii::$app->request->post();
        
        // Проверяем наличие данных
        if (empty($postData)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Не переданы данные для генерации отчёта'];
        }
        
        // Проверяем наличие ID заказа
        if (!isset($postData['order_id_shift_task']) || !is_numeric($postData['order_id_shift_task'])) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Не указан номер заказа'];
        }
        
        $order_id = (int)$postData['order_id_shift_task'];
        $order_model = Order::findOne($order_id);
        
        // Проверяем существование заказа
        if (!$order_model) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 404;
            return ['success' => false, 'message' => 'Заказ с ID ' . $order_id . ' не найден'];
        }
        
        try {
            $data = $order_model->getOrderShiftTaskExcelFile($is_copy);
            
            // Проверяем что данные получены
            if (empty($data) || !isset($data['filePath'])) {
                Yii::$app->response->format = Response::FORMAT_JSON;
                Yii::$app->response->statusCode = 500;
                return ['success' => false, 'message' => 'Ошибка при генерации файла отчёта'];
            }
            
            if (!$is_copy) {
                return $this->response
                    ->sendFile($data['filePath'])
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        $exp = explode('|', $event->data);
                        if (isset($exp[0]) && file_exists($exp[0])) {
                            unlink($exp[0]);
                        }
                        if (isset($exp[1]) && file_exists($exp[1])) {
                            unlink($exp[1]);
                        }
                    }, $data['filePath'] . '|' . (isset($data['filePath2']) ? $data['filePath2'] : ''));
            } else {
                $filePath2 = isset($data['filePath2']) ? $data['filePath2'] : $data['filePath'];
                return $this->response
                    ->sendFile($filePath2)
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        $exp = explode('|', $event->data);
                        if (isset($exp[0]) && file_exists($exp[0])) {
                            unlink($exp[0]);
                        }
                        if (isset($exp[1]) && file_exists($exp[1])) {
                            unlink($exp[1]);
                        }
                    }, $data['filePath'] . '|' . $filePath2);
            }
        } catch (\Exception $e) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 500;
            return ['success' => false, 'message' => 'Ошибка при генерации отчёта: ' . $e->getMessage()];
        }
    }

    public function actionTaskToTheWorkshop($cutting_id){
        $cutting_model = Cutting::findOne($cutting_id);
        if($cutting_model) {
            $data = $cutting_model->getTaskToTheWorkshopExcelFile();
            //return '<pre>' . print_r($data, true) . '</pre>';
            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if(file_exists($event->data)){
                        unlink($event->data);
                    }
                }, $data['filePath']);
        } else {
            return '<pre>' . 'Раскрой не найден' . '</pre>';
        }
    }

    public function actionBarcodeExample(){

        $data = Order::exportBarcode() ;
        //return '<pre>' . print_r($data, true) . '</pre>';
        return $this->response
            ->sendFile($data['filePath'])
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                if(file_exists($event->data['filePath'])){
                    unlink($event->data['filePath']);
                }

                if(file_exists($event->data['barcodeFile'])){
                    unlink($event->data['barcodeFile']);
                }
            }, $data);
    }


    public function actionStickerTest($cutting_id){
        $data = Order::stickerTestNew($cutting_id);
        //if(!$data['stop']) {
            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data['filePath'])) {
                        unlink($event->data['filePath']);
                    }

                    foreach($event->data['files_to_delete'] as $curr_file_path){
                        if(file_exists($curr_file_path)){
                            unlink($curr_file_path);
                        }
                    }


                    //$this->redirect('sticker-test', [
                        //'cutting_id' => $event->data['cutting_id'],
                        //'last_k'    => $event->data['last_k'] + 6
                    //]);
                }, $data);
        //} else {
            //if (file_exists($data['filePath'])) {
            //    unlink($data['filePath']);
            //}
        //}
    }


    public function actionStickerTestNew($cutting_id){
        $files = [];
        $last_k = 0;
        do{
            $data = Order::stickerTest($cutting_id, $last_k);
            $last_k += 6;
            $files[] = '/backend/runtime/' . $data['fileName'];
        } while(!$data['stop']);

        //return '<pre>' . print_r($files, true) . '</pre>';
        return json_encode($files);
    }

    public function actionStickerTestSingleFile($cutting_id){
        $files = [];
        $data = Order::stickerTestNew($cutting_id);
        $files[] = '/backend/runtime/' . $data['fileName'];
        //$last_k = 0;
        //do{
            //$data = Order::stickerTest($cutting_id, $last_k);
            //$last_k += 6;
            //$files[] = '/backend/runtime/' . $data['fileName'];
        //} while(!$data['stop']);

        //return '<pre>' . print_r($files, true) . '</pre>';
        return json_encode($files);
    }

    /**
     * Displays a single Report model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Report model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Report();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Report model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Report model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Report model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Report the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Report::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Вывод клиентов из заказов по определенным датам.
     * @param string $delivery_from_date
     * @param string $delivery_to_date
     * @return string|\yii\web\Response
     */
    public function actionGetClients($delivery_from_date = null, $delivery_to_date = null)
    {
        $searchModel = new OrderSearch();

        $start_date = date('Y-m-d', strtotime($delivery_from_date));
        $end_date = date('Y-m-d', strtotime($delivery_to_date));

        $query = Order::find()->joinWith(['client']);
        $query->orderBy(['clients.client' => SORT_ASC]);
        if ($start_date != null && $end_date != null) {
            $query->andWhere(['between', 'orders.date_shipment', $start_date, $end_date]);
        } else if ($start_date != null) {
            $query->andWhere(['orders.date_shipment' => $start_date]);
        } else if ($end_date != null) {
            $query->andWhere(['orders.date_shipment' => $end_date]);
        } else {
            $query->andWhere(['orders.id' => -1]);
        }
        $query->andFilterWhere(['like', 'clients.client', $searchModel->client_name]);
        $orders = $query->all();

        $ids = [];
        $users = [];
        foreach ($orders as $order) {
            if ($order->client_id) {
                if (!in_array($order->client_id, $ids)) $users[] = ['id' => $order->client_id, 'name' => $order->client->client];
                $ids[] = $order->client_id;
            }
        }

        $dataProvider = new ArrayDataProvider([
            'allModels' => $users,
            'sort' => [
                'attributes' => ['id', 'name'],
            ],
            'pagination' => [
                'pageSize' => 10,
            ],
        ]);

        return $this->renderAjax('clients', ['start_date' => $start_date, 'end_date' => $end_date, 'dataProvider' => $dataProvider, 'searchModel' => $searchModel]);
    }
}

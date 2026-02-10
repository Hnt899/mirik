<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use common\models\ProductRelease;
use yii\web\NotFoundHttpException;

/**
 * ProductReleaseController implements the CRUD actions for ProductRelease model.
 */
class ProductReleaseController extends Controller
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
     * Lists all ProductRelease models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => ProductRelease::find()->orderBy(['date' => SORT_DESC, 'id' => SORT_DESC]),
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single ProductRelease model.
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
     * Creates a new ProductRelease model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new ProductRelease();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // Сохраняем продукты и ингредиенты
                if ($model->save()) {
                    $this->saveProducts($model);
                    $this->saveIngredients($model);
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing ProductRelease model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            if ($model->save()) {
                // Удаляем старые продукты и ингредиенты
                \common\models\ProductReleaseProduct::deleteAll(['release_id' => $model->id]);
                \common\models\ProductReleaseIngredient::deleteAll(['release_id' => $model->id]);
                
                // Сохраняем новые
                $this->saveProducts($model);
                $this->saveIngredients($model);
                
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing ProductRelease model.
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
     * Экспорт документов "Выпуск продукции" в JSON
     * @param int|null $id ID документа (опционально, если не указан - экспорт всех)
     * @return \yii\web\Response
     */
    public function actionExportJson($id = null)
    {
        $data = ProductRelease::exportToJson($id);
        
        return Yii::$app->response->sendFile($data['filePath'], $data['fileName'], [
            'mimeType' => 'application/json',
            'inline' => false,
        ])->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
            // Удаляем временный файл после отправки
            if (file_exists($event->data)) {
                unlink($event->data);
            }
        }, $data['filePath']);
    }

    /**
     * Сохраняет продукты документа
     */
    protected function saveProducts($model)
    {
        $products = $this->request->post('ProductReleaseProduct', []);
        foreach ($products as $productData) {
            if (!empty($productData['formula']) || !empty($productData['quantity_product'])) {
                $product = new \common\models\ProductReleaseProduct();
                $product->release_id = $model->id;
                $product->formula = $productData['formula'] ?? '';
                $product->width = $productData['width'] ?? null;
                $product->height = $productData['height'] ?? null;
                $product->quantity_product = $productData['quantity_product'] ?? 0;
                $product->save();
            }
        }
    }

    /**
     * Сохраняет ингредиенты документа
     */
    protected function saveIngredients($model)
    {
        $ingredients = $this->request->post('ProductReleaseIngredient', []);
        foreach ($ingredients as $ingredientData) {
            if (!empty($ingredientData['ingredient_id']) && !empty($ingredientData['quantity'])) {
                $ingredient = new \common\models\ProductReleaseIngredient();
                $ingredient->release_id = $model->id;
                $ingredient->ingredient_id = $ingredientData['ingredient_id'];
                $ingredient->quantity = $ingredientData['quantity'] ?? 0;
                $ingredient->save();
            }
        }
    }

    /**
     * Finds the ProductRelease model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return ProductRelease the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = ProductRelease::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Запрашиваемая страница не найдена.');
    }
}


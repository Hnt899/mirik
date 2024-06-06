<?php

namespace backend\controllers;

use Yii;
use common\models\Certificate;
use common\models\GlassManufacturerCertificate;
use common\models\search\CertificateSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;

/**
 * FrameController implements the CRUD actions for Frame model.
 */
class CertificateController extends Controller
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
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Frame models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new CertificateSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Frame model.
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
     * Creates a new Frame model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Certificate();

        if ($this->request->isPost) {

            //echo '<pre>' . print_r($_POST, true) . '</pre>';
            //echo '<pre>' . print_r($_FILES, true) . '</pre>';

            //return;

            $model->glass_float_id = UploadedFile::getInstance($model, 'glass_float_id');
            //if ($model->upload()) {
                // file is uploaded successfully
                //return;
            //}

            $model->glass_energo_id = UploadedFile::getInstance($model, 'glass_energo_id');
            //if ($model->upload()) {
                // file is uploaded successfully
                //return;
            //}


            $model->glass_multi_id = UploadedFile::getInstance($model, 'glass_multi_id');


            $model->glass_tonir_id = UploadedFile::getInstance($model, 'glass_tonir_id');



            $model->other_materials_teakol_id = UploadedFile::getInstance($model, 'other_materials_teakol_id');
            //if ($model->upload()) {
            // file is uploaded successfully
            //return;
            //}

            $model->other_materials_butyl_id = UploadedFile::getInstance($model, 'other_materials_butyl_id');
            //if ($model->upload()) {
            // file is uploaded successfully
            //return;
            //}


            $model->other_materials_sito_id = UploadedFile::getInstance($model, 'other_materials_sito_id');


            $model->other_materials_frame_id = UploadedFile::getInstance($model, 'other_materials_frame_id');


            $model->total_glass_certificate = UploadedFile::getInstance($model, 'total_glass_certificate');


            if(
                //$model->uploadGlassFloat() &&
                //$model->uploadGlassEnergo() &&
                //$model->uploadGlassMulti() &&
                //$model->uploadGlassTonir() &&
                $model->uploadTotalGlassCertificate() &&
                $model->uploadOtherMaterialsTeakol() &&
                $model->uploadOtherMaterialsButyl() &&
                $model->uploadOtherMaterialsSito() &&
                $model->uploadOtherMaterialsFrame()
            ) {
                // file is uploaded successfully
                //return;

                $model->name = $_POST['Certificate']['name'];

                /*
                $model->glass_float_id = UploadedFile::getInstance($model, 'glass_float_name');//$model->glass_float_name;
                $model->glass_energo_id = UploadedFile::getInstance($model, 'glass_energo_name');$model->glass_energo_name;
                $model->glass_multi_id = UploadedFile::getInstance($model, 'glass_multi_name');//$model->glass_multi_name;
                $model->glass_tonir_id = UploadedFile::getInstance($model, 'glass_tonir_name');//$model->glass_tonir_name;

                $model->other_materials_teakol_id = UploadedFile::getInstance($model, 'other_materials_teakol_name');//$model->other_materials_teakol_name;
                $model->other_materials_butyl_id = UploadedFile::getInstance($model, 'other_materials_butyl_name');//$model->other_materials_butyl_name;
                $model->other_materials_sito_id = UploadedFile::getInstance($model, 'other_materials_sito_name');//$model->other_materials_sito_name;
                $model->other_materials_frame_id = UploadedFile::getInstance($model, 'other_materials_frame_name');//$model->other_materials_frame_name;
                */


                if($model->save()) {

                    //$command = Yii::$app->db->createCommand();

                    //$command->update('certificates', array(
                        //'glass_float_id'=>$model->glass_float_name,
                    //), ['id' => $model->id])->execute();

                    //$command->update('certificates', array(
                        //'glass_energo_id'=>$model->glass_energo_name,
                    //), ['id' => $model->id]);

                    //$command->update('certificates', array(
                        //'glass_multi_id'=>$model->glass_multi_name,
                    //), ['id' => $model->id])->execute();

                    //$command->update('certificates', array(
                        //'glass_tonir_id'=>$model->glass_tonir_name,
                    //), ['id' => $model->id])->execute();

                    $command = Yii::$app->db->createCommand();

                    $command->update('certificates', array(
                        'total_glass_certificate'=>$model->total_glass_certificate_name,
                    ), ['id' => $model->id])->execute();

                    $command->update('certificates', array(
                        'other_materials_teakol_id'=>$model->other_materials_teakol_name,
                    ), ['id' => $model->id])->execute();

                    $command->update('certificates', array(
                        'other_materials_butyl_id'=>$model->other_materials_butyl_name,
                    ), ['id' => $model->id])->execute();

                    $command->update('certificates', array(
                        'other_materials_sito_id'=>$model->other_materials_sito_name,
                    ), ['id' => $model->id])->execute();

                    $command->update('certificates', array(
                        'other_materials_frame_id'=>$model->other_materials_frame_name,
                    ), ['id' => $model->id])->execute();

                    $command->update('certificates', array(
                        'name'=>$_POST['Certificate']['name'],
                    ), ['id' => $model->id])->execute();


                    if(isset($_POST['GlassManufacturerCertificate']['glass_type']) && is_array($_POST['GlassManufacturerCertificate']['glass_type'])){
                        foreach($_POST['GlassManufacturerCertificate']['glass_type'] as $key_index => $key_value){
                            $gms_model = new GlassManufacturerCertificate;
                            $new_uploading = GlassManufacturerCertificate::uploadCertificateFile($_POST, $_FILES, $model->id, $key_index, $gms_model);
                        }
                    }

                    return $this->redirect(['index']);

                } else {
                    var_dump($model->getErrors());
                }
            }

            //if ($model->load($this->request->post()) && $model->save()) {
                //return $this->redirect(['index']);
            //}
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Frame model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        //echo '<pre>' . print_r($_POST, true) . '</pre>';
        //echo '<pre>' . print_r($_FILES, true) . '</pre>';
        //echo $result;

       // return;


        //if(!empty($_FILES['Certificate']['name']['glass_float_id'])) {
            //$model->glass_float_id = null;
            //$model->glass_float_id = UploadedFile::getInstance($model, 'glass_float_id');
            //var_dump($model->glass_float_name);
            //$model->uploadGlassFloat();

            ////var_dump($model->glass_float_name);

        //} else {
            ////var_dump('NO');
        //}


        ////if ($model->upload()) {
        //// file is uploaded successfully
        ////return;
        ////}
        //if(!empty($_FILES['Certificate']['name']['glass_energo_id'])) {
            //$model->glass_energo_id = UploadedFile::getInstance($model, 'glass_energo_id');
            //$model->uploadGlassEnergo();
        //}
        ////if ($model->upload()) {
        //// file is uploaded successfully
        ////return;
        ////}

        //if(!empty($_FILES['Certificate']['name']['glass_multi_id'])) {
            //$model->glass_multi_id = UploadedFile::getInstance($model, 'glass_multi_id');
            //$model->uploadGlassMulti();
        //}

        //if(!empty($_FILES['Certificate']['name']['glass_tonir_id'])) {
            //$model->glass_tonir_id = UploadedFile::getInstance($model, 'glass_tonir_id');
            //$model->uploadGlassTonir();
        //}

        if(!empty($_FILES['Certificate']['name']['total_glass_certificate'])) {
            $model->total_glass_certificate = UploadedFile::getInstance($model, 'total_glass_certificate');
            $model->uploadTotalGlassCertificate();
        }

        if(!empty($_FILES['Certificate']['name']['other_materials_teakol_id'])) {
            $model->other_materials_teakol_id = UploadedFile::getInstance($model, 'other_materials_teakol_id');
            $model->uploadOtherMaterialsTeakol();
        }
        //if ($model->upload()) {
        // file is uploaded successfully
        //return;
        //}
        if(!empty($_FILES['Certificate']['name']['other_materials_butyl_id'])) {
            $model->other_materials_butyl_id = UploadedFile::getInstance($model, 'other_materials_butyl_id');
            $model->uploadOtherMaterialsButyl();
        }
        //if ($model->upload()) {
        // file is uploaded successfully
        //return;
        //}

        if(!empty($_FILES['Certificate']['name']['other_materials_sito_id'])) {
            $model->other_materials_sito_id = UploadedFile::getInstance($model, 'other_materials_sito_id');
            $model->uploadOtherMaterialsSito();
        }

        if(!empty($_FILES['Certificate']['name']['other_materials_frame_id'])) {
            $model->other_materials_frame_id = UploadedFile::getInstance($model, 'other_materials_frame_id');
            $model->uploadOtherMaterialsFrame();
        }

        if(isset($_POST['Certificate']['name'])) {
            $new_name = $_POST['Certificate']['name'];
        }

        //var_dump($new_name);



        if(

            isset($new_name) && !empty($new_name) ||
            !empty($_FILES)

            //$model->uploadGlassFloat() &&
            //$model->uploadGlassEnergo() &&
            //$model->uploadGlassMulti() &&
            //$model->uploadGlassTonir() &&
            //$model->uploadOtherMaterialsTeakol() &&
            //$model->uploadOtherMaterialsButyl() &&
            //$model->uploadOtherMaterialsSito() &&
            //$model->uploadOtherMaterialsFrame()
        ) {
            // file is uploaded successfully
            //return;

            $model->name = $_POST['Certificate']['name'];



            //if($model->save()) {

                //$command = Yii::$app->db->createCommand();

                //if(!empty($_FILES['Certificate']['name']['glass_float_id'])) {
                    //$command->update('certificates', array(
                        //'glass_float_id' => $model->glass_float_name,
                    //), ['id' => $model->id])->execute();
                //}

                //if(!empty($_FILES['Certificate']['name']['glass_energo_id'])) {
                    //$command->update('certificates', array(
                        //'glass_energo_id' => $model->glass_energo_name,
                    //), ['id' => $model->id])->execute();
                //}


                //if(!empty($_FILES['Certificate']['name']['glass_multi_id'])) {
                    //$command->update('certificates', array(
                        //'glass_multi_id' => $model->glass_multi_name,
                    //), ['id' => $model->id])->execute();
                //}

                //if(!empty($_FILES['Certificate']['name']['glass_tonir_id'])) {
                    //$command->update('certificates', array(
                        //'glass_tonir_id' => $model->glass_tonir_name,
                    //), ['id' => $model->id])->execute();
                //}

                $command = Yii::$app->db->createCommand();

                if(!empty($_FILES['Certificate']['name']['total_glass_certificate'])) {
                    $command->update('certificates', array(
                        'total_glass_certificate' => $model->total_glass_certificate_name,
                    ), ['id' => $model->id])->execute();
                }

                if(!empty($_FILES['Certificate']['name']['other_materials_teakol_id'])) {
                    $command->update('certificates', array(
                        'other_materials_teakol_id' => $model->other_materials_teakol_name,
                    ), ['id' => $model->id])->execute();
                }

                if(!empty($_FILES['Certificate']['name']['other_materials_butyl_id'])) {
                    $command->update('certificates', array(
                        'other_materials_butyl_id' => $model->other_materials_butyl_name,
                    ), ['id' => $model->id])->execute();
                }

                if(!empty($_FILES['Certificate']['name']['other_materials_sito_id'])) {
                    $command->update('certificates', array(
                        'other_materials_sito_id' => $model->other_materials_sito_name,
                    ), ['id' => $model->id])->execute();
                }


                if(!empty($_FILES['Certificate']['name']['other_materials_frame_id'])) {
                    $command->update('certificates', array(
                        'other_materials_frame_id' => $model->other_materials_frame_name,
                    ), ['id' => $model->id])->execute();
                }


                $command->update('certificates', array(
                    'name'=>$_POST['Certificate']['name'],
                ), ['id' => $model->id])->execute();


                $last_cert_ids_arr = [];

                if(isset($_POST['GlassManufacturerCertificate']['glass_type']) && is_array($_POST['GlassManufacturerCertificate']['glass_type'])){
                    foreach($_POST['GlassManufacturerCertificate']['glass_type'] as $key_index => $key_value){
                        if(stripos($key_index, 'id_') === 0){
                            $last_cert_ids_arr[] = substr($key_index, 3);
                        }
                    }
                }

                $gmc_models = GlassManufacturerCertificate::find()
                    ->where(['certificate_id' => $model->id])
                    ->orderBy('id')
                    ->all();

                foreach($gmc_models as $gmc_model_item){
                    if(!in_array($gmc_model_item->id, $last_cert_ids_arr)){
                        $gmc_model_item->delete();
                        //var_dump('DELETED ' . $gmc_model_item->id);
                    } else {
                        $new_uploading = GlassManufacturerCertificate::uploadCertificateFile($_POST, $_FILES, $model->id, 'id_' . $gmc_model_item->id, $gmc_model_item);

                        //var_dump($new_uploading);
                    }
                }


                $new_cert_ids_arr = [];

            if(is_array($_POST['GlassManufacturerCertificate']['glass_type'])){
                foreach($_POST['GlassManufacturerCertificate']['glass_type'] as $key_index => $key_value){
                    if(stripos($key_index, 'HASH_') === 0){
                        $new_cert_ids_arr[] = $key_index;
                    }
                }
            }


            foreach($new_cert_ids_arr as $new_cert_id_item){
                $new_gmc_model = new GlassManufacturerCertificate;
                $new_uploading = GlassManufacturerCertificate::uploadCertificateFile($_POST, $_FILES, $model->id, $new_cert_id_item, $new_gmc_model);
            }



                return $this->redirect(['index']);

            //} else {
                //var_dump($model->getErrors());
            //}
        }



        //if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            //return $this->redirect(['index']);
        //}

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Frame model.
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
     * Finds the Frame model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Frame the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Certificate::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
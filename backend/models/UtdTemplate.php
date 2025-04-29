<?php

namespace backend\models;

use yii\base\Model;
use yii\web\UploadedFile;

class UtdTemplate extends Model
{
    const SCENARIO_PDF = 'pdf';
    const SCENARIO_XML = 'xml';

    public $file;

    public function rules()
    {
        return [
            ['file', 'file', 'extensions' => ['xlsx'], 'on' => self::SCENARIO_PDF, 'skipOnEmpty' => false],
            ['file', 'file', 'extensions' => ['xml'], 'on' => self::SCENARIO_XML, 'skipOnEmpty' => false],
        ];
    }

    public function upload()
    {
        if (!$this->validate()) {
            return false;
        }

        $fileInstance = UploadedFile::getInstance($this, 'file');
    
        $fileInstance->saveAs($this->getPathToExample());
    }

    public function download()
    {
        return \Yii::$app->response->sendFile($this->getPathToExample());
    }

    private function getPathToExample()
    {
        if (static::SCENARIO_XML == $this->scenario) {
            $fileName = 'utd_example.xml';
        }

        if (static::SCENARIO_PDF == $this->scenario) {
            $fileName = 'utd_example.xlsx';
        }

        return \Yii::getAlias("@backend/web/templates/$fileName");
    }
}
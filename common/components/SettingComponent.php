<?php

namespace common\components;

use common\models\Settings;
use yii\base\Component;

class SettingComponent extends Component
{
    private $_attributes;

    public function init() {
        parent::init();
        /** @var Settings[] $entity */
        $settings = Settings::find()->all();

        foreach ($settings as $setting) {
            $this->_attributes[$setting->key] = $setting->value;
        }
    }

    public function get($name) {
        if (array_key_exists($name, $this->_attributes))
            return $this->_attributes[$name];

        return false;
    }
}
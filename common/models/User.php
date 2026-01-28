<?php

namespace common\models;

use Da\User\Model\Profile;
use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * User model
 *
 * @property integer $id
 * @property string $username
 * @property string $password_hash
 * @property string $password_reset_token
 * @property string $verification_token
 * @property string $email
 * @property string $auth_key
 * @property integer $status
 * @property integer $created_at
 * @property integer $updated_at
 * @property string $password write-only password
 *
 * @property Profile $profile
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    /**
     * Переопределяем find() чтобы избежать автоматического фильтра по status
     * если колонка не существует
     */
    public static function find()
    {
        $query = parent::find();
        
        // Проверяем наличие колонки status перед использованием
        // Используем прямой SQL запрос для проверки, чтобы избежать кэширования схемы
        try {
            $db = static::getDb();
            $tableName = static::tableName();
            
            // Проверяем наличие колонки status через SHOW COLUMNS
            $columns = $db->createCommand("SHOW COLUMNS FROM `{$tableName}` LIKE 'status'")->queryAll();
            $hasStatusColumn = !empty($columns);
            
            // Если колонки status нет, возвращаем запрос без фильтра
            if (!$hasStatusColumn) {
                return $query;
            }
        } catch (\Exception $e) {
            // Если ошибка, возвращаем запрос без фильтра
            Yii::error('Ошибка проверки колонки status в таблице user: ' . $e->getMessage(), 'user');
        }
        
        return $query;
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'user';
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProfile()
    {
        return $this->hasOne(Profile::class, ['user_id' => 'id']);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $rules = [];
        
        // Проверяем наличие колонки status безопасным способом
        try {
            $tableSchema = $this->getTableSchema();
            if ($tableSchema && $tableSchema->getColumn('status') !== null) {
                $rules[] = ['status', 'default', 'value' => self::STATUS_INACTIVE];
                $rules[] = ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]];
            }
        } catch (\Exception $e) {
            // Если таблица не существует или ошибка получения схемы, просто не добавляем правила для status
        }
        
        return $rules;
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        // Используем прямой SQL запрос чтобы избежать проверки схемы таблицы
        $db = static::getDb();
        $tableName = static::tableName();
        
        // Сначала пробуем найти без условия status (более универсально)
        try {
            // Проверяем наличие колонки status через SHOW COLUMNS
            $columns = $db->createCommand("SHOW COLUMNS FROM `{$tableName}` LIKE 'status'")->queryAll();
            $hasStatusColumn = !empty($columns);
            
            $sql = "SELECT * FROM `{$tableName}` WHERE `id` = :id LIMIT 1";
            $row = $db->createCommand($sql, [':id' => $id])->queryOne();
            
            if ($row !== false && $row !== null) {
                $model = new static();
                $model->setAttributes($row, false);
                // Проверяем status после создания модели, только если колонка существует
                if ($hasStatusColumn && isset($row['status']) && $row['status'] != self::STATUS_ACTIVE) {
                    // Пользователь не активен, возвращаем null
                    return null;
                }
                return $model;
            }
        } catch (\Exception $e) {
            // Если таблица не существует или ошибка, возвращаем null
            Yii::error('Ошибка поиска пользователя по ID: ' . $e->getMessage(), 'user');
        }
        
        return null;
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        throw new NotSupportedException('"findIdentityByAccessToken" is not implemented.');
    }

    /**
     * Finds user by username
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username)
    {
        // Используем прямой SQL запрос чтобы избежать проверки схемы таблицы
        $db = static::getDb();
        $tableName = static::tableName();
        
        // Сначала пробуем найти без условия status (более универсально)
        try {
            // Проверяем наличие колонки status через SHOW COLUMNS
            $columns = $db->createCommand("SHOW COLUMNS FROM `{$tableName}` LIKE 'status'")->queryAll();
            $hasStatusColumn = !empty($columns);
            
            $sql = "SELECT * FROM `{$tableName}` WHERE `username` = :username LIMIT 1";
            $row = $db->createCommand($sql, [':username' => $username])->queryOne();
            
            if ($row !== false && $row !== null) {
                $model = new static();
                $model->setAttributes($row, false);
                // Проверяем status после создания модели, только если колонка существует
                if ($hasStatusColumn && isset($row['status']) && $row['status'] != self::STATUS_ACTIVE) {
                    // Пользователь не активен, возвращаем null
                    return null;
                }
                return $model;
            }
        } catch (\Exception $e) {
            // Если таблица не существует или ошибка, возвращаем null
            Yii::error('Ошибка поиска пользователя: ' . $e->getMessage(), 'user');
        }
        
        return null;
    }

    /**
     * Finds user by password reset token
     *
     * @param string $token password reset token
     * @return static|null
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }

        // Используем прямой SQL запрос чтобы избежать проверки схемы таблицы
        $db = static::getDb();
        $tableName = static::tableName();
        
        try {
            // Сначала пробуем найти без условия status
            $sql = "SELECT * FROM `{$tableName}` WHERE `password_reset_token` = :token LIMIT 1";
            $row = $db->createCommand($sql, [':token' => $token])->queryOne();
            
            if ($row !== false && $row !== null) {
                $model = new static();
                $model->setAttributes($row, false);
                // Проверяем status после создания модели, если колонка существует
                if (isset($row['status']) && $row['status'] != self::STATUS_ACTIVE) {
                    // Пользователь не активен, возвращаем null
                    return null;
                }
                return $model;
            }
        } catch (\Exception $e) {
            // Если таблица не существует, возвращаем null
            Yii::error('Ошибка поиска пользователя по токену: ' . $e->getMessage(), 'user');
        }
        
        return null;
    }

    /**
     * Finds user by verification email token
     *
     * @param string $token verify email token
     * @return static|null
     */
    public static function findByVerificationToken($token) {
        // Используем прямой SQL запрос чтобы избежать проверки схемы таблицы
        $db = static::getDb();
        $tableName = static::tableName();
        
        try {
            // Сначала пробуем найти без условия status
            $sql = "SELECT * FROM `{$tableName}` WHERE `verification_token` = :token LIMIT 1";
            $row = $db->createCommand($sql, [':token' => $token])->queryOne();
            
            if ($row !== false && $row !== null) {
                $model = new static();
                $model->setAttributes($row, false);
                // Проверяем status после создания модели, если колонка существует
                if (isset($row['status']) && $row['status'] != self::STATUS_INACTIVE) {
                    // Пользователь не в статусе неактивен, возвращаем null
                    return null;
                }
                return $model;
            }
        } catch (\Exception $e) {
            // Если таблица не существует, возвращаем null
            Yii::error('Ошибка поиска пользователя по токену верификации: ' . $e->getMessage(), 'user');
        }
        
        return null;
    }

    /**
     * Finds out if password reset token is valid
     *
     * @param string $token password reset token
     * @return bool
     */
    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }

        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire = Yii::$app->params['user.passwordResetTokenExpire'];
        return $timestamp + $expire >= time();
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->getPrimaryKey();
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    /**
     * Validates password
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Generates password hash from password and sets it to the model
     *
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    /**
     * Generates "remember me" authentication key
     */
    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    /**
     * Generates new password reset token
     */
    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Generates new token for email verification
     */
    public function generateEmailVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Removes password reset token
     */
    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    /**
     * Проверяет, является ли пользователь администратором
     * Используется модулем Da\User для проверки доступа
     * 
     * @return bool
     */
    public function getIsAdmin()
    {
        if (!$this->id) {
            return false;
        }
        
        try {
            $auth = Yii::$app->authManager;
            $userRoles = $auth->getRolesByUser($this->id);
            
            // Проверяем наличие роли "admin" или "administrator"
            return isset($userRoles['admin']) || isset($userRoles['administrator']);
        } catch (\Exception $e) {
            Yii::error('Ошибка проверки роли администратора: ' . $e->getMessage(), 'user');
            return false;
        }
    }
}

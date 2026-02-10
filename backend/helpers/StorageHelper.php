<?php

namespace backend\helpers;

use Yii;
use yii\helpers\FileHelper;

/**
 * Helper для работы с директорией storage
 * Обеспечивает создание и проверку прав на директорию для хранения файлов
 */
class StorageHelper
{
    /**
     * Убеждается, что директория storage существует и доступна для записи
     * Вызывается автоматически при bootstrap приложения
     * 
     * @return string Путь к директории storage
     * @throws \yii\base\Exception Если не удалось создать директорию
     */
    public static function ensureStorageExists()
    {
        $storagePath = Yii::getAlias('@backend/web/storage');
        
        if (!is_dir($storagePath)) {
            try {
                FileHelper::createDirectory($storagePath, 0775, true);
                Yii::info("Storage directory created: {$storagePath}", 'api');
            } catch (\Exception $e) {
                Yii::error("Failed to create storage directory: {$storagePath}. Error: " . $e->getMessage(), 'api');
                throw $e;
            }
        }
        
        if (!is_writable($storagePath)) {
            Yii::warning("Storage directory is not writable: {$storagePath}. Attempting to fix permissions...", 'api');
            // Пытаемся исправить права (может не сработать в зависимости от настроек сервера)
            @chmod($storagePath, 0775);
            
            if (!is_writable($storagePath)) {
                Yii::error("Storage directory is still not writable after chmod: {$storagePath}. Please check filesystem permissions manually.", 'api');
            } else {
                Yii::info("Storage directory permissions fixed: {$storagePath}", 'api');
            }
        }
        
        return $storagePath;
    }
    
    /**
     * Проверяет безопасность пути (защита от path traversal)
     * 
     * @param string $filename Имя файла
     * @return bool true если путь безопасен
     */
    public static function isPathSafe($filename)
    {
        // Запрещаем путь с .. или /
        if (strpos($filename, '..') !== false || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            return false;
        }
        
        // Запрещаем абсолютные пути
        if (strpos($filename, DIRECTORY_SEPARATOR) === 0) {
            return false;
        }
        
        return true;
    }
}

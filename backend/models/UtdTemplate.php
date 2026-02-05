<?php

namespace backend\models;

use yii\base\Model;
use yii\web\UploadedFile;
use Yii;

class UtdTemplate extends Model
{
    const SCENARIO_PDF = 'pdf';
    const SCENARIO_XLSX = 'xlsx';

    public $file;

    public function rules()
    {
        return [
            // Используем строковые значения для совместимости
            ['file', 'file', 'extensions' => ['xlsx'], 'on' => 'pdf', 'skipOnEmpty' => false],
            ['file', 'file', 'extensions' => ['xlsx'], 'on' => 'xlsx', 'skipOnEmpty' => false],
        ];
    }

    public function upload()
    {
        // ВАЖНО: Если файл уже установлен в модели (передан из контроллера), используем его
        // Иначе пытаемся получить файл из запроса
        if (!$this->file) {
            Yii::info('Файл не установлен в модели, пытаемся получить из запроса через getInstanceByName("file")', 'api');
            $fileInstance = UploadedFile::getInstanceByName('file');
            
            if (!$fileInstance) {
                // Пробуем альтернативные способы получения файла
                Yii::warning('getInstanceByName("file") вернул null, пробуем getInstance()', 'api');
                $fileInstance = UploadedFile::getInstance($this, 'file');
                
                if (!$fileInstance) {
                    // Проверяем, есть ли файлы в $_FILES
                    Yii::warning('getInstance() также вернул null. $_FILES: ' . json_encode($_FILES), 'api');
                    Yii::error('Файл не получен из запроса (все методы вернули null)', 'api');
                    return false;
                }
            }
            
            // Устанавливаем файл в модель
            $this->file = $fileInstance;
            Yii::info('Файл получен из запроса: name=' . $fileInstance->name . ', size=' . $fileInstance->size . ', type=' . $fileInstance->type, 'api');
        } else {
            Yii::info('Файл уже установлен в модели: name=' . $this->file->name . ', size=' . $this->file->size . ', type=' . $this->file->type, 'api');
        }
        
        $fileInstance = $this->file;
        
        // Валидируем файл
        if (!$this->validate()) {
            $errors = $this->getErrors();
            Yii::error('Ошибка валидации шаблона: ' . json_encode($errors) . ', сценарий: ' . $this->scenario, 'api');
            return false;
        }

        $targetPath = $this->getPathToExample();
        
        // Создаем директорию, если её нет
        $targetDir = dirname($targetPath);
        if (!is_dir($targetDir)) {
            Yii::info("Создание директории для шаблонов: {$targetDir}", 'api');
            try {
                \yii\helpers\FileHelper::createDirectory($targetDir, 0775, true);
                Yii::info("Директория создана: {$targetDir}, права: " . (is_dir($targetDir) ? substr(sprintf('%o', fileperms($targetDir)), -4) : 'не создана'), 'api');
            } catch (\Exception $e) {
                Yii::error("Не удалось создать директорию {$targetDir}: " . $e->getMessage(), 'api');
                return false;
            }
        }
        
        // Проверяем, что директория существует и доступна для записи
        if (!is_dir($targetDir)) {
            Yii::error("Директория не существует после создания: {$targetDir}", 'api');
            return false;
        }
        
        // Проверяем, существует ли старый файл (только для логирования)
        $oldFileExists = file_exists($targetPath);
        $oldFileSize = 0;
        $oldFileMTime = 0;
        $oldFileHash = null;
        
        if ($oldFileExists) {
            clearstatcache(true, $targetPath);
            $oldFileSize = filesize($targetPath);
            $oldFileMTime = filemtime($targetPath);
            $oldFileHash = md5_file($targetPath);
            Yii::info("Старый файл существует: размер={$oldFileSize} байт, изменен=" . date('Y-m-d H:i:s', $oldFileMTime) . ", hash=" . substr($oldFileHash, 0, 8), 'api');
        }
        
        Yii::info("Загрузка шаблона: сценарий={$this->scenario}, файл={$fileInstance->name}, размер={$fileInstance->size}, путь={$targetPath}", 'api');
        
        // Проверяем права на запись в директорию
        $targetDir = dirname($targetPath);
        if (!is_writable($targetDir)) {
            Yii::error("Директория не доступна для записи: {$targetDir}, права: " . (is_dir($targetDir) ? substr(sprintf('%o', fileperms($targetDir)), -4) : 'директория не существует'), 'api');
            return false;
        }
        
        // Вычисляем hash нового файла ПЕРЕД удалением старого
        $newFileHash = null;
        if (file_exists($fileInstance->tempName)) {
            $newFileHash = md5_file($fileInstance->tempName);
            Yii::info("Hash нового файла (из временного): " . substr($newFileHash, 0, 8), 'api');
        }
        
        // ПРИНУДИТЕЛЬНО удаляем старый файл перед сохранением нового
        $oldFileWasDeleted = false;
        if ($oldFileExists) {
            // Сравниваем hash только если оба файла существуют
            if ($newFileHash && $oldFileHash && $newFileHash === $oldFileHash) {
                Yii::info("Новый файл идентичен старому (hash совпадает). Пропускаем загрузку.", 'api');
                return true; // Файл уже актуален, не нужно перезаписывать
            }
            
            if (unlink($targetPath)) {
                Yii::info("Старый файл удален перед загрузкой нового: {$targetPath}", 'api');
                clearstatcache(true, $targetPath);
                $oldFileWasDeleted = true;
                $oldFileExists = false; // Помечаем, что старого файла больше нет
            } else {
                Yii::warning("Не удалось удалить старый файл перед загрузкой: {$targetPath}, права: " . (file_exists($targetPath) ? substr(sprintf('%o', fileperms($targetPath)), -4) : 'файл не существует'), 'api');
                // Не возвращаем false, пробуем сохранить поверх
            }
        }
        
        // Сохраняем новый файл
        Yii::info("Попытка сохранить файл: {$targetPath}", 'api');
        Yii::info("Информация о файле перед сохранением: name={$fileInstance->name}, size={$fileInstance->size}, tempName={$fileInstance->tempName}, error={$fileInstance->error}", 'api');
        
        // Проверяем, что временный файл существует
        if (!file_exists($fileInstance->tempName)) {
            Yii::error("Временный файл не существует: {$fileInstance->tempName}", 'api');
            return false;
        }
        
        // Проверяем размер временного файла
        $tempFileSize = filesize($fileInstance->tempName);
        Yii::info("Размер временного файла: {$tempFileSize} байт", 'api');
        
        if ($fileInstance->saveAs($targetPath)) {
            // Проверяем, что файл действительно сохранен
            clearstatcache(true, $targetPath); // Очищаем кеш stat
            $newFileSize = filesize($targetPath);
            $newFileMTime = filemtime($targetPath);
            $savedFileHash = md5_file($targetPath);
            
            Yii::info("Шаблон успешно сохранен: {$targetPath}, новый размер={$newFileSize} байт, изменен=" . date('Y-m-d H:i:s', $newFileMTime) . ", hash=" . substr($savedFileHash, 0, 8), 'api');
            
            // Проверяем, что файл действительно изменился (только если старый файл не был удален)
            // Если старый файл был удален, то проверка не нужна - файл точно новый
            if (!$oldFileWasDeleted && $oldFileHash) {
                if ($oldFileSize == $newFileSize && $oldFileHash === $savedFileHash) {
                    Yii::warning("Файл шаблона не изменился после сохранения (hash совпадает). Возможно, загружен тот же файл.", 'api');
                    // Не возвращаем false - файл сохранен успешно, просто он идентичен старому
                } else {
                    Yii::info("Файл шаблона успешно обновлен: размер изменился с {$oldFileSize} на {$newFileSize} байт, hash изменился", 'api');
                }
            } else {
                Yii::info("Файл шаблона успешно сохранен (старый файл был удален перед сохранением)", 'api');
            }
            
            return true;
        } else {
            $error = error_get_last();
            $targetDir = dirname($targetPath);
            Yii::error("Не удалось сохранить файл шаблона: {$targetPath}", 'api');
            Yii::error("Ошибка PHP: " . ($error ? $error['message'] : 'неизвестная ошибка'), 'api');
            Yii::error("Права директории: " . (is_dir($targetDir) ? substr(sprintf('%o', fileperms($targetDir)), -4) : 'директория не существует'), 'api');
            Yii::error("Права файла (если существует): " . (file_exists($targetPath) ? substr(sprintf('%o', fileperms($targetPath)), -4) : 'файл не существует'), 'api');
            Yii::error("Директория доступна для записи: " . (is_writable($targetDir) ? 'да' : 'нет'), 'api');
            return false;
        }
    }

    public function download()
    {
        $filePath = $this->getPathToExample();
        
        // Проверяем существование и валидность файла
        $isValidXlsx = false;
        if (file_exists($filePath)) {
            $fileSize = filesize($filePath);
            if ($fileSize !== false && $fileSize > 0) {
                $fileHandle = fopen($filePath, 'rb');
                if ($fileHandle) {
                    $header = fread($fileHandle, 4);
                    fclose($fileHandle);
                    
                    // XLSX файлы начинаются с PK\x03\x04 (ZIP формат)
                    if ($header === "\x50\x4b\x03\x04") {
                        $isValidXlsx = true;
                    } else {
                        Yii::warning("Файл шаблона не является валидным XLSX файлом: {$filePath}, заголовок: " . bin2hex($header), 'api');
                    }
                }
            }
        }
        
        // Если файл не найден или невалидный, используем fallback
        if (!$isValidXlsx) {
            if ($this->scenario === 'xlsx' || $this->scenario === self::SCENARIO_XLSX) {
                $fallbackPath = \Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                if (file_exists($fallbackPath)) {
                    $fileHandle = fopen($fallbackPath, 'rb');
                    if ($fileHandle) {
                        $header = fread($fileHandle, 4);
                        fclose($fileHandle);
                        
                        if ($header === "\x50\x4b\x03\x04") {
                            Yii::info("Используем fallback шаблон (основной шаблон): {$fallbackPath}", 'api');
                            $filePath = $fallbackPath;
                            $isValidXlsx = true;
                        }
                    }
                }
            }
            
            if (!$isValidXlsx) {
                throw new \yii\web\NotFoundHttpException("Валидный XLSX шаблон не найден. Файл {$filePath} существует, но не является валидным XLSX файлом. Пожалуйста, загрузите новый шаблон через интерфейс.");
            }
        }
        
        // Финальная проверка размера
        $fileSize = filesize($filePath);
        if ($fileSize === false || $fileSize == 0) {
            throw new \yii\web\NotFoundHttpException("Файл шаблона пустой или поврежден: {$filePath}");
        }
        
        $fileName = 'utd_template.xlsx';
        $mimeType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        
        return \Yii::$app->response->sendFile($filePath, $fileName, [
            'mimeType' => $mimeType,
            'inline' => false,
        ]);
    }

    private function getPathToExample()
    {
        // Используем строковые значения для совместимости
        // Нормализуем сценарий (приводим к строке и lowercase для надежности)
        $scenario = is_string($this->scenario) ? strtolower(trim($this->scenario)) : '';
        
        if ($scenario === 'xlsx' || $scenario === strtolower(self::SCENARIO_XLSX)) {
            $fileName = 'utd_example_xlsx.xlsx';
        } elseif ($scenario === 'pdf' || $scenario === strtolower(self::SCENARIO_PDF)) {
            $fileName = 'utd_example.xlsx';
        } else {
            Yii::error("Неизвестный сценарий: '{$this->scenario}' (тип: " . gettype($this->scenario) . ")", 'api');
            throw new \Exception("Неизвестный сценарий: {$this->scenario}");
        }

        return \Yii::getAlias("@backend/web/templates/$fileName");
    }
}
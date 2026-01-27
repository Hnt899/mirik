<?php
/**
 * Скрипт для проверки формата плейсхолдеров в шаблонах Word
 * 
 * Использование:
 * php check_template_placeholders.php [путь_к_шаблону]
 * 
 * Пример:
 * php check_template_placeholders.php backend/web/template_word/Different_sticker_count/stickers_test_new_template_5.docx
 */

require __DIR__ . '/../vendor/autoload.php';

use Yii;
use yii\helpers\FileHelper;

// Получаем путь к шаблону из аргументов командной строки
$templatePath = isset($argv[1]) ? $argv[1] : null;

if (!$templatePath) {
    echo "Использование: php check_template_placeholders.php [путь_к_шаблону]\n";
    echo "Пример: php check_template_placeholders.php backend/web/template_word/Different_sticker_count/stickers_test_new_template_5.docx\n";
    exit(1);
}

// Получаем полный путь
$fullPath = __DIR__ . '/../' . $templatePath;
if (!file_exists($fullPath)) {
    echo "ОШИБКА: Файл не найден: {$fullPath}\n";
    exit(1);
}

echo "Проверка шаблона: {$fullPath}\n";
echo str_repeat("=", 80) . "\n\n";

// DOCX файл - это ZIP архив
$zip = new ZipArchive();
if ($zip->open($fullPath) !== TRUE) {
    echo "ОШИБКА: Не удалось открыть DOCX файл как ZIP архив\n";
    exit(1);
}

// Проверяем файл document.xml (основное содержимое документа)
$documentXml = $zip->getFromName('word/document.xml');
if (!$documentXml) {
    echo "ОШИБКА: Не удалось прочитать word/document.xml\n";
    $zip->close();
    exit(1);
}

echo "=== АНАЛИЗ ПЛЕЙСХОЛДЕРОВ ===\n\n";

// Ищем все плейсхолдеры в формате ${...}
// Удаляем XML-теги Word из результатов
preg_match_all('/\$\{([^}]+)\}/', $documentXml, $matches);
$placeholders = $matches[1];

// Очищаем плейсхолдеры от XML-тегов Word
$cleanedPlaceholders = [];
foreach ($placeholders as $placeholder) {
    // Удаляем все XML-теги
    $cleaned = preg_replace('/<[^>]+>/', '', $placeholder);
    // Удаляем лишние пробелы
    $cleaned = trim($cleaned);
    if (!empty($cleaned)) {
        $cleanedPlaceholders[] = $cleaned;
    }
}
$placeholders = array_unique($cleanedPlaceholders);

if (empty($placeholders)) {
    echo "⚠ ПРЕДУПРЕЖДЕНИЕ: Не найдено плейсхолдеров в формате {\$...}\n\n";
} else {
    echo "✓ Найдено плейсхолдеров в формате {\$...}: " . count($placeholders) . "\n";
    echo "Примеры:\n";
    $uniquePlaceholders = array_unique($placeholders);
    foreach (array_slice($uniquePlaceholders, 0, 10) as $placeholder) {
        echo "  - {\$" . $placeholder . "}\n";
    }
    if (count($uniquePlaceholders) > 10) {
        echo "  ... и еще " . (count($uniquePlaceholders) - 10) . " уникальных плейсхолдеров\n";
    }
    echo "\n";
}

// Ищем формулы Excel (начинаются с =${)
preg_match_all('/=\$\{([^}]+)\}/', $documentXml, $formulaMatches);
$formulas = $formulaMatches[1];

if (!empty($formulas)) {
    echo "❌ ОШИБКА: Найдены формулы Excel (начинаются с =): " . count($formulas) . "\n";
    echo "Эти формулы НЕ БУДУТ заменены PhpWord TemplateProcessor!\n\n";
    echo "Найденные формулы:\n";
    $uniqueFormulas = array_unique($formulas);
    foreach ($uniqueFormulas as $formula) {
        echo "  - ={\$" . $formula . "}\n";
    }
    echo "\n";
    echo "РЕШЕНИЕ: Замените в Word шаблоне все ={\$ на {\$ (уберите знак = в начале)\n";
    echo "Используйте: Ctrl+H (Найти и заменить)\n";
    echo "  Найти: ={\$\n";
    echo "  Заменить на: {\$\n\n";
} else {
    echo "✓ Формулы Excel не найдены (это хорошо!)\n\n";
}

// Ищем опечатки (S{ вместо ${)
preg_match_all('/S\{([^}]+)\}/', $documentXml, $typoMatches);
$typos = $typoMatches[1];

if (!empty($typos)) {
    echo "❌ ОШИБКА: Найдены опечатки (S{ вместо {\$): " . count($typos) . "\n";
    echo "Эти плейсхолдеры НЕ БУДУТ заменены!\n\n";
    echo "Найденные опечатки:\n";
    $uniqueTypos = array_unique($typos);
    foreach ($uniqueTypos as $typo) {
        echo "  - S{" . $typo . "}\n";
    }
    echo "\n";
    echo "РЕШЕНИЕ: Замените в Word шаблоне все S{ на {\$ (замените S на \$)\n";
    echo "Используйте: Ctrl+H (Найти и заменить)\n";
    echo "  Найти: S{\n";
    echo "  Заменить на: {\$\n\n";
} else {
    echo "✓ Опечатки (S{ вместо {\$) не найдены\n\n";
}

// Ищем плейсхолдеры с пробелами (glass size n 1 вместо glass_size_n_1)
preg_match_all('/\$\{([^}]*\s+[^}]+)\}/', $documentXml, $spaceMatches);
$spacePlaceholders = $spaceMatches[1];
// Очищаем от XML-тегов
$cleanedSpacePlaceholders = [];
foreach ($spacePlaceholders as $sp) {
    $cleaned = preg_replace('/<[^>]+>/', '', $sp);
    $cleaned = trim($cleaned);
    if (!empty($cleaned) && preg_match('/\s/', $cleaned)) {
        $cleanedSpacePlaceholders[] = $cleaned;
    }
}
$spacePlaceholders = array_unique($cleanedSpacePlaceholders);

if (!empty($spacePlaceholders)) {
    echo "ℹ ИНФОРМАЦИЯ: Найдены плейсхолдеры с пробелами: " . count($spacePlaceholders) . "\n";
    echo "Примеры:\n";
    $uniqueSpaces = array_unique($spacePlaceholders);
    foreach (array_slice($uniqueSpaces, 0, 5) as $spacePlaceholder) {
        echo "  - {\$" . $spacePlaceholder . "}\n";
    }
    echo "\n";
    echo "ПРИМЕЧАНИЕ: Плейсхолдеры с пробелами могут работать, но лучше использовать подчеркивания\n";
    echo "Например: 'glass size n 1' → 'glass_size_n_1'\n\n";
} else {
    echo "✓ Плейсхолдеры с пробелами не найдены (используются подчеркивания)\n\n";
}

// Проверяем основные плейсхолдеры, которые используются в коде
$expectedPlaceholders = [
    'glass_formule_n_',
    'a_n_n_',
    'glass_size_n_',
    'c_ns_n_',
    'nio_n_',
    'g_w_n_',
    'ship_date_n_',
    'comment_n_',
    'e_c_n_',
];

echo "=== ПРОВЕРКА ОЖИДАЕМЫХ ПЛЕЙСХОЛДЕРОВ ===\n\n";

foreach ($expectedPlaceholders as $expected) {
    $found = false;
    $foundVariants = [];
    
    // Ищем точное совпадение
    foreach ($placeholders as $placeholder) {
        if (strpos($placeholder, $expected) === 0) {
            $found = true;
            $foundVariants[] = $placeholder;
            break;
        }
    }
    
    // Если не найдено, ищем варианты с двойным подчеркиванием
    if (!$found) {
        $expectedDouble = str_replace('_n_', '__n_', $expected);
        foreach ($placeholders as $placeholder) {
            if (strpos($placeholder, $expectedDouble) === 0) {
                $foundVariants[] = $placeholder;
            }
        }
    }
    
    if ($found) {
        echo "✓ Найден плейсхолдер: {$expected}*\n";
    } else if (!empty($foundVariants)) {
        echo "⚠ Найден вариант с двойным подчеркиванием: " . implode(', ', array_slice($foundVariants, 0, 3)) . "\n";
        echo "  Ожидался: {$expected}*\n";
    } else {
        echo "⚠ НЕ найден плейсхолдер: {$expected}*\n";
    }
}

echo "\n=== ВАЖНОЕ ЗАМЕЧАНИЕ ===\n\n";
echo "Если плейсхолдеры используют двойное подчеркивание (__n_1 вместо _n_1),\n";
echo "нужно либо:\n";
echo "1. Изменить код, чтобы использовать двойное подчеркивание\n";
echo "2. Или изменить шаблон Word, заменив __n_ на _n_\n\n";

echo "\n" . str_repeat("=", 80) . "\n";
echo "Проверка завершена.\n";

$zip->close();

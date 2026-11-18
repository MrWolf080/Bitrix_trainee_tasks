
<?php

use Bitrix\Main\Loader;

// Подключаем тренировочный модуль
if (Loader::includeModule('dev.site')) {

    // Подключаем модуль инфоблоков
    if (Loader::includeModule('iblock')) {

        // Создаём экземпляр обработчика
        $iblockHandler = new \Dev\Site\Handlers\Iblock();

        // Обработка перед добавлением элемента
        AddEventHandler(
            'iblock',
            'OnBeforeIBlockElementAdd',
            [$iblockHandler, 'OnBeforeIBlockElementAddHandler']
        );

        // Обработка после добавления элемента
        AddEventHandler(
            'iblock',
            'OnAfterIBlockElementAdd',
            [$iblockHandler, 'onAfterAdd']
        );

        // Обработка после изменения элемента
        AddEventHandler(
            'iblock',
            'OnAfterIBlockElementUpdate',
            [$iblockHandler, 'onAfterUpdate']
        );
    }
}

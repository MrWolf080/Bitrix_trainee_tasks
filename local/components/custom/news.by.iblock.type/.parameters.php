<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock')) {
    return;
}

$iblockTypes = [];
$typeResult = CIBlockType::GetList(['SORT' => 'ASC'], ['=ACTIVE' => 'Y']);
while ($type = $typeResult->Fetch()) {
    $typeInfo = CIBlockType::GetByIDLang($type['ID'], LANGUAGE_ID);
    $iblockTypes[$type['ID']] = sprintf('%s (%s)', $typeInfo['NAME'], $type['ID']);
}

$arComponentParameters = [
    'GROUPS' => [
        'DATA' => ['NAME' => 'Источник данных', 'SORT' => 100],
        'FILTER' => ['NAME' => 'Фильтрация', 'SORT' => 200],
        'DISPLAY' => ['NAME' => 'Отображение', 'SORT' => 300],
    ],
    'PARAMETERS' => [
        'IBLOCK_TYPE' => [
            'PARENT' => 'DATA',
            'NAME' => 'Тип инфоблока',
            'TYPE' => 'LIST',
            'VALUES' => $iblockTypes,
            'DEFAULT' => '',
            'REQUIRED' => 'Y',
        ],
        'IBLOCK_ID' => [
            'PARENT' => 'DATA',
            'NAME' => 'ID инфоблока (необязательно)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'ACTIVE_ONLY' => [
            'PARENT' => 'FILTER',
            'NAME' => 'Только активные элементы',
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y',
            'VALUE' => 'Y',
        ],
        'FILTER' => [
            'PARENT' => 'FILTER',
            'NAME' => 'Дополнительный фильтр (массив)',
            'TYPE' => 'STRING',
            'MULTIPLE' => 'N',
            'DEFAULT' => '',
        ],
        'SORT_FIELD' => [
            'PARENT' => 'DISPLAY',
            'NAME' => 'Поле сортировки',
            'TYPE' => 'LIST',
            'VALUES' => ['SORT' => 'SORT', 'NAME' => 'NAME', 'ID' => 'ID', 'DATE_CREATE' => 'DATE_CREATE'],
            'DEFAULT' => 'SORT',
        ],
        'SORT_ORDER' => [
            'PARENT' => 'DISPLAY',
            'NAME' => 'Направление сортировки',
            'TYPE' => 'LIST',
            'VALUES' => ['ASC' => 'По возрастанию', 'DESC' => 'По убыванию'],
            'DEFAULT' => 'ASC',
        ],
        'ELEMENTS_PER_PAGE' => [
            'PARENT' => 'DISPLAY',
            'NAME' => 'Количество элементов (0 — без ограничения)',
            'TYPE' => 'STRING',
            'DEFAULT' => '0',
        ],
        'CACHE_TIME' => ['DEFAULT' => 36000000],
    ],
];

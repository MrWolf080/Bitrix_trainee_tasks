<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');

$APPLICATION->SetTitle('Тест компонента');

$APPLICATION->IncludeComponent(
    'custom:news.by.iblock.type',
    '',
    [
        'IBLOCK_TYPE' => 'test_content',
        'ACTIVE_ONLY' => 'Y',
        'SORT_FIELD' => 'SORT',
        'SORT_ORDER' => 'ASC',
        'ELEMENTS_PER_PAGE' => 0,
        'CACHE_TIME' => 0,
        'FILTER' => [
            '=NAME' => 'Новость 30',
        ],
    ]
);

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php');
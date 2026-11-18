<?php

namespace Dev\Site\Agents;

class Iblock
{
    public static function clearOldLogs()
    {
        // Подключаем модуль инфоблоков
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
        }

        // Находим инфоблок LOG
        $iblock = \CIBlock::GetList(
            [],
            [
                '=CODE' => 'LOG',
                'CHECK_PERMISSIONS' => 'N'
            ]
        )->Fetch();

        // Если LOG не найден, повторяем запуск позже
        if (!$iblock) {
            return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
        }

        $logIblockId = (int)$iblock['ID'];

        // Получаем записи журнала, начиная с самой новой
        $result = \CIBlockElement::GetList(
            [
                'ACTIVE_FROM' => 'DESC',
                'ID' => 'DESC'
            ],
            [
                'IBLOCK_ID' => $logIblockId,
                'CHECK_PERMISSIONS' => 'N'
            ],
            false,
            false,
            ['ID']
        );

        $counter = 0;

        while ($element = $result->Fetch()) {

            // Первые 10 записей оставляем
            if ($counter < 10) {
                $counter++;
                continue;
            }

            // Остальные удаляем
            \CIBlockElement::Delete(
                (int)$element['ID']
            );
        }

        // Возвращаем вызов агента для следующего запуска
        return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
    }
}

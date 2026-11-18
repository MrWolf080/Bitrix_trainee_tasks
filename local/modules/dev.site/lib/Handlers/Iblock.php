<?php

namespace Dev\Site\Handlers;


class Iblock
{
    /**
     * Записывает добавление или изменение элемента в инфоблок LOG.
     * Вызывается событиями OnAfterIBlockElementAdd и OnAfterIBlockElementUpdate.
     */
    public function onAfterAdd(&$arFields)
    {
        $this->addLog($arFields, true);
    }

    public function onAfterUpdate(&$arFields)
    {
        $this->addLog($arFields, false);
    }

    public function addLog(&$arFields, $isAdd = false)
    {
        if (empty($arFields['ID']) || empty($arFields['IBLOCK_ID'])) {
            return;
        }

        $logIblockId = $this->getLogIblockId();
        if ($logIblockId <= 0) {
            return;
        }

        $sourceIblockId = (int)$arFields['IBLOCK_ID'];

        // Не логируем сам инфоблок LOG, иначе возникнет рекурсия.
        if ($sourceIblockId === $logIblockId) {
            return;
        }

        // Получаем актуальные данные элемента после сохранения.
        $element = \CIBlockElement::GetList(
            [],
            [
                'ID' => (int)$arFields['ID'],
                'IBLOCK_ID' => $sourceIblockId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            [
                'ID',
                'IBLOCK_ID',
                'NAME',
                'DATE_CREATE',
                'TIMESTAMP_X',
                'IBLOCK_SECTION_ID',
            ]
        )->Fetch();

        if (!$element) {
            return;
        }

        $sourceIblock = \CIBlock::GetByID($sourceIblockId)->Fetch();
        if (!$sourceIblock) {
            return;
        }

        // Раздел LOG должен иметь имя и CODE исходного инфоблока.
        $logSectionId = $this->getLogSectionId($logIblockId, $sourceIblock);
        if ($logSectionId <= 0) {
            return;
        }

        $description = $this->getElementDescription($element, $sourceIblock);

        // Для добавления используем дату создания, для обновления — дату изменения.
        $activeFrom = $isAdd
            ? $element['DATE_CREATE']
            : $element['TIMESTAMP_X'];

        // В журнале одна запись на исходный элемент.
        // Раздел LOG указывает исходный инфоблок, NAME — ID исходного элемента.
        $existingLog = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $logIblockId,
                'IBLOCK_SECTION_ID' => $logSectionId,
                '=NAME' => (string)$element['ID'],
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();

        $fields = [
            'IBLOCK_ID' => $logIblockId,
            'IBLOCK_SECTION_ID' => $logSectionId,
            'NAME' => (string)$element['ID'],
            'ACTIVE' => 'Y',
            'ACTIVE_FROM' => $activeFrom,
            'PREVIEW_TEXT' => $description,
            'PREVIEW_TEXT_TYPE' => 'text',
        ];

        if ($existingLog) {
            $logElement = new \CIBlockElement();
            $result = $logElement->Update((int)$existingLog['ID'], $fields);
        } else {
            $fields['PROPERTY_VALUES'] = [];
            $logElement = new \CIBlockElement();
            $result = $logElement->Add($fields);
        }

        if (!$result) {
            // Ошибку можно посмотреть в журнале PHP/Битрикса.
            AddMessage2Log($logElement->LAST_ERROR, 'dev.site addLog');
        }
    }

    /** Возвращает ID инфоблока с символьным кодом LOG. */
    private function getLogIblockId()
    {
        $iblock = \CIBlock::GetList(
            [],
            [
                '=CODE' => 'LOG',
                'CHECK_PERMISSIONS' => 'N',
            ]
        )->Fetch();

        return $iblock ? (int)$iblock['ID'] : 0;
    }

    /** Находит раздел исходного инфоблока в LOG или создаёт его. */
    private function getLogSectionId($logIblockId, $sourceIblock)
    {
        $filter = [
            'IBLOCK_ID' => (int)$logIblockId,
            '=NAME' => $sourceIblock['NAME'],
            'CHECK_PERMISSIONS' => 'N',
        ];

        if (!empty($sourceIblock['CODE'])) {
            $filter['=CODE'] = $sourceIblock['CODE'];
        }

        $section = \CIBlockSection::GetList([], $filter, false, ['ID'])->Fetch();
        if ($section) {
            return (int)$section['ID'];
        }

        $newSection = new \CIBlockSection();
        $sectionFields = [
            'IBLOCK_ID' => (int)$logIblockId,
            'NAME' => $sourceIblock['NAME'],
            'ACTIVE' => 'Y',
        ];

        if (!empty($sourceIblock['CODE'])) {
            $sectionFields['CODE'] = $sourceIblock['CODE'];
        }

        $sectionId = $newSection->Add($sectionFields);
        if (!$sectionId) {
            AddMessage2Log($newSection->LAST_ERROR, 'dev.site getLogSectionId');
            return 0;
        }

        return (int)$sectionId;
    }

    /** Формирует путь: инфоблок -> разделы от родителя к ребёнку -> элемент. */
    private function getElementDescription($element, $sourceIblock)
    {
        $parts = [$sourceIblock['NAME']];
        $sections = $this->getSectionPath(
            (int)$element['IBLOCK_SECTION_ID'],
            (int)$element['IBLOCK_ID']
        );

        foreach ($sections as $section) {
            $parts[] = $section['NAME'];
        }

        $parts[] = $element['NAME'];

        return implode(' -> ', $parts);
    }



    private function getSectionPath($sectionId, $sourceIblockId)
    {
        // Условие остановки рекурсии
        if ((int)$sectionId <= 0) {
            return [];
        }

        // Получаем текущий раздел
        $section = \CIBlockSection::GetList(
            [],
            [
                'ID' => (int)$sectionId,
                'IBLOCK_ID' => (int)$sourceIblockId,
                'CHECK_PERMISSIONS' => 'N'
            ],
            false,
            ['ID', 'NAME', 'IBLOCK_SECTION_ID']
        )->Fetch();

        if (!$section) {
            return [];
        }

        // Сначала получаем родителей
        $path = $this->getSectionPath(
            (int)$section['IBLOCK_SECTION_ID'],
            $sourceIblockId
        );

        // Затем добавляем текущий раздел
        $path[] = $section;

        return $path;
    }



    function OnBeforeIBlockElementAddHandler(&$arFields)
    {
        $iQuality = 95;
        $iWidth = 1000;
        $iHeight = 1000;
        /*
         * Получаем пользовательские свойства
         */
        $dbIblockProps = \Bitrix\Iblock\PropertyTable::getList(array(
            'select' => array('*'),
            'filter' => array('IBLOCK_ID' => $arFields['IBLOCK_ID'])
        ));
        /*
         * Выбираем только свойства типа ФАЙЛ (F)
         */
        $arUserFields = [];
        while ($arIblockProps = $dbIblockProps->Fetch()) {
            if ($arIblockProps['PROPERTY_TYPE'] == 'F') {
                $arUserFields[] = $arIblockProps['ID'];
            }
        }
        /*
         * Перебираем и масштабируем изображения
         */
        foreach ($arUserFields as $iFieldId) {
            foreach ($arFields['PROPERTY_VALUES'][$iFieldId] as &$file) {
                if (!empty($file['VALUE']['tmp_name'])) {
                    $sTempName = $file['VALUE']['tmp_name'] . '_temp';
                    $res = \CAllFile::ResizeImageFile(
                        $file['VALUE']['tmp_name'],
                        $sTempName,
                        array("width" => $iWidth, "height" => $iHeight),
                        BX_RESIZE_IMAGE_PROPORTIONAL_ALT,
                        false,
                        $iQuality);
                    if ($res) {
                        rename($sTempName, $file['VALUE']['tmp_name']);
                    }
                }
            }
        }

        if ($arFields['CODE'] == 'brochures') {
            $RU_IBLOCK_ID = \Only\Site\Helpers\IBlock::getIblockID('DOCUMENTS', 'CONTENT_RU');
            $EN_IBLOCK_ID = \Only\Site\Helpers\IBlock::getIblockID('DOCUMENTS', 'CONTENT_EN');
            if ($arFields['IBLOCK_ID'] == $RU_IBLOCK_ID || $arFields['IBLOCK_ID'] == $EN_IBLOCK_ID) {
                \CModule::IncludeModule('iblock');
                $arFiles = [];
                foreach ($arFields['PROPERTY_VALUES'] as $id => &$arValues) {
                    $arProp = \CIBlockProperty::GetByID($id, $arFields['IBLOCK_ID'])->Fetch();
                    if ($arProp['PROPERTY_TYPE'] == 'F' && $arProp['CODE'] == 'FILE') {
                        $key_index = 0;
                        while (isset($arValues['n' . $key_index])) {
                            $arFiles[] = $arValues['n' . $key_index++];
                        }
                    } elseif ($arProp['PROPERTY_TYPE'] == 'L' && $arProp['CODE'] == 'OTHER_LANG' && $arValues[0]['VALUE']) {
                        $arValues[0]['VALUE'] = null;
                        if (!empty($arFiles)) {
                            $OTHER_IBLOCK_ID = $RU_IBLOCK_ID == $arFields['IBLOCK_ID'] ? $EN_IBLOCK_ID : $RU_IBLOCK_ID;
                            $arOtherElement = \CIBlockElement::GetList([],
                                [
                                    'IBLOCK_ID' => $OTHER_IBLOCK_ID,
                                    'CODE' => $arFields['CODE']
                                ], false, false, ['ID'])
                                ->Fetch();
                            if ($arOtherElement) {
                                /** @noinspection PhpDynamicAsStaticMethodCallInspection */
                                \CIBlockElement::SetPropertyValues($arOtherElement['ID'], $OTHER_IBLOCK_ID, $arFiles, 'FILE');
                            }
                        }
                    } elseif ($arProp['PROPERTY_TYPE'] == 'E') {
                        $elementIds = [];
                        foreach ($arValues as &$arValue) {
                            if ($arValue['VALUE']) {
                                $elementIds[] = $arValue['VALUE'];
                                $arValue['VALUE'] = null;
                            }
                        }
                        if (!empty($arFiles && !empty($elementIds))) {
                            $rsElement = \CIBlockElement::GetList([],
                                [
                                    'IBLOCK_ID' => \Only\Site\Helpers\IBlock::getIblockID('PRODUCTS', 'CATALOG_' . $RU_IBLOCK_ID == $arFields['IBLOCK_ID'] ? '_RU' : '_EN'),
                                    'ID' => $elementIds
                                ], false, false, ['ID', 'IBLOCK_ID', 'NAME']);
                            while ($arElement = $rsElement->Fetch()) {
                                /** @noinspection PhpDynamicAsStaticMethodCallInspection */
                                \CIBlockElement::SetPropertyValues($arElement['ID'], $arElement['IBLOCK_ID'], $arFiles, 'FILE');
                            }
                        }
                    }
                }
            }
        }
    }

}

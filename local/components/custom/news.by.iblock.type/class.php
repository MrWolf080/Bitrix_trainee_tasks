<?php

use Bitrix\Main\Loader;

/**
 * Компонент получения новостей одного или нескольких инфоблоков.
 * Вся логика получения и подготовки данных находится в этом классе.
 */
class NewsByIblockTypeComponent extends CBitrixComponent
{
    private const ALLOWED_SORT_FIELDS = ['SORT', 'NAME', 'ID', 'DATE_CREATE'];
    private const ALLOWED_FILTER_FIELDS = [
        'ID', 'NAME', 'ACTIVE', 'DATE_ACTIVE_FROM', 'DATE_ACTIVE_TO',
        'SORT', 'CODE', 'XML_ID', 'CREATED_BY', 'MODIFIED_BY', 'TAGS',
    ];

    public function onPrepareComponentParams($params)
    {
        $params['IBLOCK_TYPE'] = trim((string)($params['IBLOCK_TYPE'] ?? ''));
        $params['IBLOCK_ID'] = trim((string)($params['IBLOCK_ID'] ?? ''));
        $params['ACTIVE_ONLY'] = ($params['ACTIVE_ONLY'] ?? 'Y') === 'Y' ? 'Y' : 'N';
        $params['SORT_FIELD'] = strtoupper((string)($params['SORT_FIELD'] ?? 'SORT'));
        $params['SORT_ORDER'] = strtoupper((string)($params['SORT_ORDER'] ?? 'ASC'));
        $params['ELEMENTS_PER_PAGE'] = (int)($params['ELEMENTS_PER_PAGE'] ?? 0);
        $params['CACHE_TIME'] = (int)($params['CACHE_TIME'] ?? 36000000);
        $params['FILTER'] = $params['FILTER'] ?? [];

        return $params;
    }

    public function executeComponent()
    {
        try {
            $this->validateParameters();
            $this->arParams['FILTER'] = $this->normalizeFilter($this->arParams['FILTER']);

            if (!Loader::includeModule('iblock')) {
                throw new RuntimeException('Не удалось подключить модуль «Информационные блоки».');
            }

            $this->arResult = [
                'ITEMS' => [],
                'IBLOCKS' => [],
                'ERRORS' => [],
            ];

            $iblocks = $this->getIblocks();
            foreach ($iblocks as $iblock) {
                $iblockId = (int)$iblock['ID'];
                $this->arResult['IBLOCKS'][$iblockId] = $iblock;
                $this->arResult['ITEMS'][$iblockId] = $this->getElements($iblockId);
            }

            $this->includeComponentTemplate();
        } catch (Throwable $exception) {
            $this->arResult = [
                'ITEMS' => [],
                'IBLOCKS' => [],
                'ERRORS' => [$exception->getMessage()],
            ];
            ShowError(htmlspecialcharsbx($exception->getMessage()));
        }
    }

    private function validateParameters(): void
    {
        if ($this->arParams['IBLOCK_TYPE'] === '') {
            throw new InvalidArgumentException('Не задан обязательный параметр IBLOCK_TYPE.');
        }

        if ($this->arParams['IBLOCK_ID'] !== '' && !ctype_digit($this->arParams['IBLOCK_ID'])) {
            throw new InvalidArgumentException('IBLOCK_ID должен быть положительным целым числом.');
        }

        if ($this->arParams['IBLOCK_ID'] !== '' && (int)$this->arParams['IBLOCK_ID'] <= 0) {
            throw new InvalidArgumentException('IBLOCK_ID должен быть больше нуля.');
        }

        if (!in_array($this->arParams['SORT_FIELD'], self::ALLOWED_SORT_FIELDS, true)) {
            throw new InvalidArgumentException('Недопустимое поле сортировки.');
        }

        if (!in_array($this->arParams['SORT_ORDER'], ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException('SORT_ORDER может быть только ASC или DESC.');
        }

        if ($this->arParams['ELEMENTS_PER_PAGE'] < 0) {
            throw new InvalidArgumentException('ELEMENTS_PER_PAGE не может быть отрицательным.');
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function getIblocks(): array
    {
        $filter = [
            '=TYPE' => $this->arParams['IBLOCK_TYPE'],
            '=ACTIVE' => 'Y',
        ];

        if ($this->arParams['IBLOCK_ID'] !== '') {
            $filter['=ID'] = (int)$this->arParams['IBLOCK_ID'];
        }

        $result = CIBlock::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], $filter);
        $iblocks = [];
        while ($iblock = $result->Fetch()) {
            $iblocks[] = $iblock;
        }

        if ($this->arParams['IBLOCK_ID'] !== '' && !$iblocks) {
            throw new RuntimeException('Инфоблок не найден, неактивен или не относится к указанному типу.');
        }

        return $iblocks;
    }

    /** @return array<int, array<string, mixed>> */
    private function getElements(int $iblockId): array
    {
        $filter = $this->arParams['FILTER'];
        $filter['IBLOCK_ID'] = $iblockId;

        if ($this->arParams['ACTIVE_ONLY'] === 'Y') {
            $filter['ACTIVE'] = 'Y';
        }

        $limit = $this->arParams['ELEMENTS_PER_PAGE'];
        $result = CIBlockElement::GetList(
            [$this->arParams['SORT_FIELD'] => $this->arParams['SORT_ORDER'], 'ID' => 'ASC'],
            $filter,
            false,
            $limit > 0 ? ['nTopCount' => $limit] : false,
            ['*', 'PROPERTY_*']
        );

        $items = [];
        while ($element = $result->GetNextElement()) {
            $fields = $element->GetFields();
            $fields['PROPERTIES'] = $element->GetProperties();
            $items[] = $fields;
        }

        return $items;
    }

    /**
     * Принимает фильтр как ассоциативный массив либо JSON-строку.
     * Разрешены стандартные поля элемента и PROPERTY_<CODE>.
     */
    private function normalizeFilter($filter): array
    {
        if (is_string($filter) && trim($filter) !== '') {
            $decoded = json_decode($filter, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                throw new InvalidArgumentException('FILTER должен быть корректным JSON-объектом или массивом.');
            }
            $filter = $decoded;
        }

        if ($filter === null || $filter === '') {
            return [];
        }

        if (!is_array($filter)) {
            throw new InvalidArgumentException('FILTER должен быть массивом.');
        }

        $normalized = [];
        foreach ($filter as $field => $value) {
            if (!is_string($field) || $field === '') {
                throw new InvalidArgumentException('Ключ фильтра должен быть непустой строкой.');
            }

            $field = strtoupper($field);
            $plainField = ltrim($field, '=><!%');
            $isProperty = (bool)preg_match('/^PROPERTY_[A-Z0-9_]+$/', $plainField);
            if (!$isProperty && !in_array($plainField, self::ALLOWED_FILTER_FIELDS, true)) {
                throw new InvalidArgumentException(sprintf('Поле «%s» недоступно для фильтрации.', $field));
            }

            if (is_array($value) || is_object($value) || is_resource($value)) {
                throw new InvalidArgumentException(sprintf('Значение фильтра «%s» должно быть скалярным.', $field));
            }

            $normalized[$field] = $value;
        }

        return $normalized;
    }
}

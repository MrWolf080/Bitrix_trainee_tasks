<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (!empty($arResult['ERRORS'])) {
    return;
}
?>
<div class="news-by-iblock">
    <?php if (empty($arResult['ITEMS'])): ?>
        <p class="news-by-iblock__empty">Элементы не найдены.</p>
    <?php endif; ?>

    <?php foreach ($arResult['ITEMS'] as $iblockId => $items): ?>
        <?php $iblock = $arResult['IBLOCKS'][$iblockId] ?? []; ?>
        <section class="news-by-iblock__group" data-iblock-id="<?= (int)$iblockId ?>">
            <h2 class="news-by-iblock__title">
                <?= htmlspecialcharsbx($iblock['NAME'] ?? ('Инфоблок #' . $iblockId)) ?>
            </h2>

            <?php if (!$items): ?>
                <p class="news-by-iblock__empty">В этом инфоблоке нет элементов.</p>
            <?php else: ?>
                <ul class="news-by-iblock__list">
                    <?php foreach ($items as $item): ?>
                        <li class="news-by-iblock__item">
                            <strong><?= htmlspecialcharsbx($item['NAME'] ?? '') ?></strong>
                            <?php if (!empty($item['PREVIEW_TEXT'])): ?>
                                <div><?= $item['PREVIEW_TEXT_TYPE'] === 'html'
                                    ? $item['PREVIEW_TEXT']
                                    : nl2br(htmlspecialcharsbx($item['PREVIEW_TEXT'])) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

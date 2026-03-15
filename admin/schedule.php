<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

const ADMIN_MODULE_NAME = 'vit.doctor.schedule';

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

/** @global \CUser $USER */
/** @global \CMain $APPLICATION */

IncludeModuleLangFile(__FILE__);

if (!$USER->IsAdmin()) {
    $APPLICATION->AuthForm(GetMessage('ACCESS_DENIED'));
}

if (!Loader::includeModule(ADMIN_MODULE_NAME)) {
    $APPLICATION->AuthForm(GetMessage('ACCESS_DENIED'));
}

if (!Loader::includeModule('vit.doctor')) {
    $APPLICATION->AuthForm(GetMessage('VIT_DOCTOR_SCHEDULE_ERROR_VIT_DOCTOR'));
}

$APPLICATION->SetTitle(GetMessage('VIT_DOCTOR_SCHEDULE_PAGE_TITLE'));

\CUtil::InitJSCore();

$modulePath = '/local/modules/vit.doctor.schedule';
$cssPath = $modulePath . '/admin/assets/schedule.css';
$jsPath = $modulePath . '/admin/assets/schedule.js';

$asset = \Bitrix\Main\Page\Asset::getInstance();
if (file_exists($_SERVER['DOCUMENT_ROOT'] . $jsPath)) {
    $asset->addJs($jsPath);
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

$scheduleCssFile = $_SERVER['DOCUMENT_ROOT'] . $cssPath;
$scheduleCss = is_file($scheduleCssFile) ? file_get_contents($scheduleCssFile) : '';
?>

<?php if ($scheduleCss): ?><style><?= $scheduleCss ?></style><?php endif ?>

<div class="vds-schedule" id="vds-schedule">
    <div class="vds-schedule__header">
        <h2 class="vds-schedule__title"><?= GetMessage('VIT_DOCTOR_SCHEDULE_PAGE_TITLE'); ?></h2>
        <p class="vds-schedule__desc"><?= GetMessage('VIT_DOCTOR_SCHEDULE_PAGE_DESC'); ?></p>
    </div>

    <div class="vds-schedule__doctor-row" data-select-msg="<?= htmlspecialchars(GetMessage('VIT_DOCTOR_SCHEDULE_SELECT_DOCTOR')); ?>">
        <label for="vds-doctor-select"><?= GetMessage('VIT_DOCTOR_SCHEDULE_DOCTOR'); ?>:</label>
        <select id="vds-doctor-select" class="vds-schedule__doctor-select"></select>
        <button type="button" class="vds-btn vds-btn--primary" id="vds-doctor-save-btn"><?= GetMessage('VIT_DOCTOR_SCHEDULE_SAVE_DOCTOR'); ?></button>
    </div>

    <div class="vds-schedule__table-wrap">
    <table class="vds-schedule__table">
        <thead>
            <tr>
                <th><?= GetMessage('VIT_DOCTOR_SCHEDULE_DAY'); ?></th>
                <th><?= GetMessage('VIT_DOCTOR_SCHEDULE_WORK_DAY'); ?></th>
                <th><?= GetMessage('VIT_DOCTOR_SCHEDULE_TIME_START'); ?></th>
                <th><?= GetMessage('VIT_DOCTOR_SCHEDULE_TIME_END'); ?></th>
                <th><?= GetMessage('VIT_DOCTOR_SCHEDULE_DURATION'); ?></th>
            </tr>
        </thead>
        <tbody id="vds-schedule-tbody">
            <tr><td colspan="5"><?= GetMessage('VIT_DOCTOR_SCHEDULE_LOADING'); ?></td></tr>
        </tbody>
    </table>
    </div>

    <div class="vds-schedule__actions">
        <button type="button" class="vds-btn vds-btn--primary" id="vds-generate-btn">
            <?= GetMessage('VIT_DOCTOR_SCHEDULE_GENERATE'); ?>
        </button>
    </div>

    <div class="vds-schedule__message" id="vds-message" style="display: none;"></div>
</div>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';

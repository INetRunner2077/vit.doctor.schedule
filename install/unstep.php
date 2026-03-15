<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

if (!check_bitrix_sessid()) {
    return;
}

echo CAdminMessage::ShowNote(Loc::getMessage('VIT_DOCTOR_SCHEDULE_UNINSTALL_OK'));
?>

<form action="<?= $APPLICATION->GetCurPage(); ?>">
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID; ?>">
    <input type="submit" name="" value="<?= Loc::getMessage('VIT_DOCTOR_SCHEDULE_MOD_BACK'); ?>">
</form>

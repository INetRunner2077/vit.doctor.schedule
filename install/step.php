<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

if (!check_bitrix_sessid()) {
    return;
}

if ($exception = $APPLICATION->GetException()) {
    echo CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('VIT_DOCTOR_SCHEDULE_INSTALL_ERROR'),
        'DETAILS' => $exception->GetString(),
        'HTML' => true,
    ]);
} else {
    echo CAdminMessage::ShowNote(Loc::getMessage('VIT_DOCTOR_SCHEDULE_INSTALL_OK'));
}
?>

<form action="<?= $APPLICATION->GetCurPage(); ?>">
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID; ?>">
    <input type="submit" name="" value="<?= Loc::getMessage('VIT_DOCTOR_SCHEDULE_MOD_BACK'); ?>">
</form>

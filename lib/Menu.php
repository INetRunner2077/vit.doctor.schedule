<?php

declare(strict_types=1);

namespace Vit\Doctor\Schedule;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

class Menu
{
    public static function onBuildGlobalMenu(&$aGlobalMenu, &$aModuleMenu): void
    {
        if (!$aGlobalMenu['global_menu_services']) {
            return;
        }

        if (!ModuleManager::isModuleInstalled('vit.doctor')) {
            return;
        }

        $aModuleMenu[] = [
            'parent_menu' => 'global_menu_services',
            'sort' => 100,
            'text' => Loc::getMessage('VIT_DOCTOR_SCHEDULE_MENU_TITLE'),
            'title' => Loc::getMessage('VIT_DOCTOR_SCHEDULE_MENU_TITLE'),
            'url' => 'vit_doctor_schedule.php?lang=' . LANGUAGE_ID,
            'icon' => 'sys_menu_icon',
        ];
    }
}

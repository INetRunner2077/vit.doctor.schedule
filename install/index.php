<?php

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\IO\File;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

class vit_doctor_schedule extends CModule
{
    public $MODULE_ID = 'vit.doctor.schedule';

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('VIT_DOCTOR_SCHEDULE_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('VIT_DOCTOR_SCHEDULE_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('VIT_DOCTOR_SCHEDULE_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('VIT_DOCTOR_SCHEDULE_PARTNER_URI');
    }

    public function getPath($notDocumentRoot = false)
    {
        if ($notDocumentRoot) {
            return str_ireplace(Application::getDocumentRoot(), '', dirname(__DIR__));
        }
        return dirname(__DIR__);
    }

    public function InstallDB()
    {
        return true;
    }

    public function UnInstallDB()
    {
        return true;
    }

    public function InstallFiles()
    {
        $modulePath = $this->getPath();
        $sourceFile = new File($modulePath . '/admin/vit_doctor_schedule.php');
        $targetPath = Application::getDocumentRoot() . '/bitrix/admin/vit_doctor_schedule.php';

        if ($sourceFile->isExists()) {
            $content = $sourceFile->getContents();
            File::putFileContents($targetPath, $content);
        }

        return true;
    }

    public function UnInstallFiles()
    {
        $targetFile = new File(Application::getDocumentRoot() . '/bitrix/admin/vit_doctor_schedule.php');
        if ($targetFile->isExists()) {
            $targetFile->delete();
        }

        return true;
    }

    public function InstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->registerEventHandler(
            'main',
            'OnBuildGlobalMenu',
            $this->MODULE_ID,
            'Vit\\Doctor\\Schedule\\Menu',
            'onBuildGlobalMenu',
            100
        );
        return true;
    }

    public function UnInstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->unRegisterEventHandler(
            'main',
            'OnBuildGlobalMenu',
            $this->MODULE_ID,
            'Vit\\Doctor\\Schedule\\Menu',
            'onBuildGlobalMenu'
        );
        return true;
    }

    public function DoInstall()
    {
        global $APPLICATION;

        if (!ModuleManager::isModuleInstalled('vit.doctor')) {
            $APPLICATION->ThrowException(Loc::getMessage('VIT_DOCTOR_SCHEDULE_INSTALL_ERROR_VIT_DOCTOR'));
            return false;
        }

        ModuleManager::registerModule($this->MODULE_ID);
        Loader::includeModule($this->MODULE_ID);

        $this->InstallDB();
        $this->InstallFiles();
        $this->InstallEvents();

        $APPLICATION->IncludeAdminFile(
            Loc::getMessage('VIT_DOCTOR_SCHEDULE_INSTALL_TITLE'),
            $this->getPath() . '/install/step.php'
        );
    }

    public function DoUninstall()
    {
        global $APPLICATION;

        $this->UnInstallEvents();
        $this->UnInstallFiles();
        Loader::includeModule($this->MODULE_ID);
        $this->UnInstallDB();
        ModuleManager::unRegisterModule($this->MODULE_ID);

        $APPLICATION->IncludeAdminFile(
            Loc::getMessage('VIT_DOCTOR_SCHEDULE_UNINSTALL_TITLE'),
            $this->getPath() . '/install/unstep.php'
        );
    }
}

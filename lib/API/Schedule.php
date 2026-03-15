<?php

declare(strict_types=1);

namespace Vit\Doctor\Schedule\API;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Loader;

class Schedule extends Controller
{
    public function configureActions()
    {
        return [
            'weekGet' => ['prefilters' => [], 'postfilters' => []],
            'weekSave' => ['prefilters' => [], 'postfilters' => []],
            'generate' => ['prefilters' => [], 'postfilters' => []],
            'doctorGet' => ['prefilters' => [], 'postfilters' => []],
            'doctorSave' => ['prefilters' => [], 'postfilters' => []],
        ];
    }

    public function doctorGetAction()
    {
        if (!Loader::includeModule('vit.doctor') || !Loader::includeModule('iblock')) {
            return ['doctors' => [], 'doctorId' => 0, 'error' => 'Module not loaded'];
        }

        $doctorId = (int) Option::get('vit.doctor', 'doctor', 0);
        $iblockId = \Vit\Doctor\Helper::getIblockIdByCode('vd-doctors');
        if (!$iblockId) {
            return ['doctors' => [], 'doctorId' => $doctorId, 'error' => 'Iblock vd-doctors not found'];
        }

        $doctors = [];
        $res = \CIBlockElement::GetList(
            ['NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'],
            false,
            false,
            ['ID', 'NAME']
        );
        while ($row = $res->GetNext()) {
            $doctors[] = ['id' => (int) $row['ID'], 'name' => $row['NAME']];
        }

        return ['doctors' => $doctors, 'doctorId' => $doctorId, 'error' => null];
    }

    public function doctorSaveAction(int $doctorId)
    {
        if (!Loader::includeModule('vit.doctor')) {
            return ['success' => false, 'error' => 'Module not loaded'];
        }

        $doctorId = (int) $doctorId;
        if ($doctorId <= 0) {
            Option::delete('vit.doctor', ['name' => 'doctor']);
            return ['success' => true, 'error' => null];
        }

        $iblockId = \Vit\Doctor\Helper::getIblockIdByCode('vd-doctors');
        if (!$iblockId) {
            return ['success' => false, 'error' => 'Iblock vd-doctors not found'];
        }

        $el = \CIBlockElement::GetByID($doctorId)->GetNext();
        if (!$el || (int) $el['IBLOCK_ID'] !== (int) $iblockId) {
            return ['success' => false, 'error' => 'Doctor not found'];
        }

        Option::set('vit.doctor', 'doctor', $doctorId);
        return ['success' => true, 'error' => null];
    }

    public function weekGetAction()
    {
        if (!Loader::includeModule('vit.doctor.schedule')) {
            return ['days' => [], 'error' => 'Module not loaded'];
        }

        return ['days' => $this->getDefaultDays(), 'error' => null];
    }

    public function weekSaveAction()
    {
        if (!Loader::includeModule('vit.doctor.schedule')) {
            return ['success' => false, 'error' => 'Module not loaded'];
        }

        $doctorId = (int) Option::get('vit.doctor', 'doctor', 0);
        if ($doctorId <= 0) {
            return ['success' => false, 'error' => 'Doctor not configured'];
        }

        return ['success' => true, 'error' => null];
    }

    public function generateAction()
    {
        if (!Loader::includeModule('vit.doctor.schedule')) {
            return ['success' => false, 'count' => 0, 'error' => 'Module not loaded'];
        }

        $request = Context::getCurrent()->getRequest();
        $data = $request->getPost('data');
        $days = [];

        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $days = is_array($decoded['days'] ?? null) ? $decoded['days'] : [];
        } elseif (is_array($request->getPost('days'))) {
            $days = $request->getPost('days');
        }

        try {
            $count = \Vit\Doctor\Schedule\ScheduleGenerator::generate($days);
            return ['success' => true, 'count' => $count, 'error' => null];
        } catch (\Exception $e) {
            return ['success' => false, 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    private function getDefaultDays(): array
    {
        $days = [];
        for ($i = 1; $i <= 7; $i++) {
            $days[$i] = [
                'dayOfWeek' => $i,
                'timeStart' => '',
                'timeEnd' => '',
                'duration' => 30,
                'id' => 0,
            ];
        }
        return $days;
    }
}

<?php

declare(strict_types=1);

namespace Vit\Doctor\Schedule;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Iblock\Elements\ElementVddoctorsTable;
use Vit\Doctor\ORM\ScheduleTable;

class ScheduleGenerator
{
    private const DAYS_AHEAD = 7;

    public static function generate(?array $days = null): int
    {
        Loader::includeModule('vit.doctor');
        Loader::includeModule('iblock');

        $doctorId = (int) Option::get('vit.doctor', 'doctor', 0);
        if ($doctorId <= 0) {
            throw new \RuntimeException('Doctor not configured in vit.doctor module');
        }

        $template = self::buildTemplateFromDays($days ?? []);
        $addressIds = self::getDoctorAddressIds($doctorId);
        if (empty($addressIds)) {
            throw new \RuntimeException('Doctor has no addresses');
        }

        $connection = Application::getConnection();
        $tableName = ScheduleTable::getTableName();
        $connection->queryExecute("DELETE FROM `{$tableName}` WHERE DOCTOR_ID = " . (int) $doctorId);

        $count = 0;
        $now = new \DateTimeImmutable('now');
        $endDate = $now->modify('+' . self::DAYS_AHEAD . ' days');

        for ($date = $now; $date <= $endDate; $date = $date->modify('+1 day')) {
            $dayOfWeek = (int) $date->format('N');
            if (!isset($template[$dayOfWeek]) || empty($template[$dayOfWeek]['timeStart']) || empty($template[$dayOfWeek]['timeEnd'])) {
                continue;
            }

            $timeStart = $template[$dayOfWeek]['timeStart'];
            $timeEnd = $template[$dayOfWeek]['timeEnd'];
            $duration = (int) ($template[$dayOfWeek]['duration'] ?? 30);
            if ($duration <= 0) {
                $duration = 30;
            }

            $dateStr = $date->format('Y-m-d');
            $slots = self::buildSlots($dateStr, $timeStart, $timeEnd, $duration);

            foreach ($addressIds as $addressId) {
                foreach ($slots as $slot) {
                    ScheduleTable::add([
                        'DOCTOR_ID' => $doctorId,
                        'ADDRESS_ID' => $addressId,
                        'START_PERIOD' => new DateTime($slot['start'], 'Y-m-d H:i:s'),
                        'END_PERIOD' => new DateTime($slot['end'], 'Y-m-d H:i:s'),
                        'DURATION' => $duration * 60,
                    ]);
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Строит шаблон недели по данным, пришедшим из админки.
     *
     * @param array<int, array<string, mixed>> $days
     */
    private static function buildTemplateFromDays(array $days): array
    {
        $template = [];

        foreach ($days as $dayData) {
            $day = (int) ($dayData['dayOfWeek'] ?? 0);
            if ($day < 1 || $day > 7) {
                continue;
            }

            $timeStart = trim((string) ($dayData['timeStart'] ?? ''));
            $timeEnd = trim((string) ($dayData['timeEnd'] ?? ''));
            if ($timeStart === '' || $timeEnd === '') {
                continue;
            }

            $duration = (int) ($dayData['duration'] ?? 30);
            if ($duration <= 0) {
                $duration = 30;
            }

            $template[$day] = [
                'timeStart' => $timeStart,
                'timeEnd' => $timeEnd,
                'duration' => $duration,
            ];
        }

        return $template;
    }

    private static function getDoctorAddressIds(int $doctorId): array
    {
        $ids = self::fetchAddressIdsFromOrm($doctorId, true);
        if (empty($ids)) {
            $ids = self::fetchAddressIdsFromOrm($doctorId, false);
        }
        if (empty($ids)) {
            $ids = self::fetchAddressIdsFromProperty($doctorId);
        }
        return $ids;
    }

    private static function fetchAddressIdsFromOrm(int $doctorId, bool $onlyActiveAddresses): array
    {
        $filter = ['=ID' => $doctorId, '=ACTIVE' => 'Y'];
        if ($onlyActiveAddresses) {
            $filter['ADDRESS.ELEMENT.ACTIVE'] = 'Y';
        }

        $rows = ElementVddoctorsTable::getList([
            'select' => ['ID', 'ADDRESS_ID' => 'ADDRESS.ELEMENT.ID'],
            'filter' => $filter,
        ])->fetchAll();

        return self::extractAddressIdsFromRows($rows);
    }

    private static function fetchAddressIdsFromProperty(int $doctorId): array
    {
        Loader::includeModule('vit.doctor');
        $iblockId = \Vit\Doctor\Helper::getIblockIdByCode('vd-doctors');
        if (!$iblockId) {
            return [];
        }

        $propId = \Vit\Doctor\Helper::getPropertyIdByCode($iblockId, 'ADDRESS');
        if (!$propId) {
            return [];
        }
        $propId = is_array($propId) ? $propId[0] ?? 0 : $propId;

        $res = \Bitrix\Iblock\ElementPropertyTable::getList([
            'filter' => ['=IBLOCK_ELEMENT_ID' => $doctorId, '=IBLOCK_PROPERTY_ID' => $propId],
            'select' => ['VALUE'],
        ]);

        $ids = [];
        while ($row = $res->fetch()) {
            $v = (int) ($row['VALUE'] ?? 0);
            if ($v > 0) {
                $ids[] = $v;
            }
        }
        return array_unique($ids);
    }

    private static function extractAddressIdsFromRows(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $addrId = $row['ADDRESS_ID'] ?? null;
            if (is_array($addrId)) {
                $ids = array_merge($ids, array_map('intval', $addrId));
            } elseif (is_numeric($addrId) && $addrId > 0) {
                $ids[] = (int) $addrId;
            }
        }
        return array_unique(array_filter($ids));
    }

    private static function buildSlots(string $dateStr, string $timeStart, string $timeEnd, int $durationMinutes): array
    {
        $slots = [];
        $start = \DateTime::createFromFormat('Y-m-d H:i', $dateStr . ' ' . $timeStart);
        $end = \DateTime::createFromFormat('Y-m-d H:i', $dateStr . ' ' . $timeEnd);

        if (!$start || !$end || $start >= $end) {
            return [];
        }

        $interval = new \DateInterval('PT' . $durationMinutes . 'M');
        $current = clone $start;

        while ($current < $end) {
            $slotEnd = (clone $current)->add($interval);
            if ($slotEnd > $end) {
                break;
            }
            $slots[] = [
                'start' => $current->format('Y-m-d H:i:s'),
                'end' => $slotEnd->format('Y-m-d H:i:s'),
            ];
            $current->add($interval);
        }

        return $slots;
    }
}

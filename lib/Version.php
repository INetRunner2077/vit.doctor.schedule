<?php

declare(strict_types=1);

namespace Vit\Doctor\Schedule;

/**
 * Версия модуля vit.doctor.schedule
 */
class Version
{
    public const VERSION = '1.0.0';

    public const VERSION_DATE = '2026-03-13 12:00:00';

    /**
     * Возвращает массив версии в формате Bitrix
     *
     * @return array{ VERSION: string, VERSION_DATE: string }
     */
    public static function getModuleVersion(): array
    {
        return [
            'VERSION' => self::VERSION,
            'VERSION_DATE' => self::VERSION_DATE,
        ];
    }
}

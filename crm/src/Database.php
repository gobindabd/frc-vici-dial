<?php
declare(strict_types=1);

namespace FRC\CRM;

use PDO;

final class Database
{
    public readonly PDO $vici;
    public readonly PDO $crm;

    public function __construct(array $config)
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
        $this->vici = new PDO($config['vicidial_dsn'], $config['vicidial_user'], $config['vicidial_password'], $options);
        $this->crm = new PDO($config['crm_dsn'], $config['crm_user'], $config['crm_password'], $options);
    }
}

<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Email extends BaseConfig
{
    public string $fromEmail  = 'yvr.noreply@gmail.com';
    public string $fromName   = 'Subcons';
    public string $recipients = '';

    public string $protocol   = 'smtp';
    public string $SMTPHost   = 'smtp.gmail.com';
    public string $SMTPUser   = 'yvr.noreply@gmail.com';
    public string $SMTPPass   = 'cljp ydsr axaw svph';
    public int    $SMTPPort   = 587;
    public string $SMTPCrypto = 'tls';

    public string $mailType   = 'html';
    public string $charset    = 'UTF-8';
    public bool   $wordWrap   = true;
    public string $newline    = "\r\n";
    public string $CRLF       = "\r\n";
}

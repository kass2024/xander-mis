<?php

function staff_contract_pdf_url(?string $path): ?string
{
    if ($path === null || !preg_match('~\A/contracts/signed/contract_[0-9]+\.pdf\z~', $path)) {
        return null;
    }

    $file = dirname(__DIR__) . $path;
    if (!is_file($file) || !is_readable($file)) {
        return null;
    }

    $version = hash_file('sha256', $file);
    return $version === false ? null : '..' . $path . '?v=' . substr($version, 0, 16);
}

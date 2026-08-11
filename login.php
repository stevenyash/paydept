<?php
require_once __DIR__ . '/config/config.php';

$referralCode = $_GET['ref'] ?? null;

if ($referralCode && preg_match('/^AMB[A-Z0-9]+_REF$/i', $referralCode)) {
    setcookie("b2h_ref_track", $referralCode, time() + (30 * 24 * 60 * 60), "/");
}

header("Location: /");
exit;

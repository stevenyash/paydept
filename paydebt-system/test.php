<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

require_login();

// Simulate a completed payment
$_SESSION['payment_verified'] = true;
$_SESSION['payment_txn_ref'] = 'MPESA_TEST_123';
$_SESSION['payment_loan_id'] = 'new';
$_SESSION['payment_amount'] = 150;

header("Location: apply.php?txn_ref=MPESA_TEST_123&loan_id=new");
exit;
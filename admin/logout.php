<?php
/**
 * Admin Logout
 */

session_start();
require_once '../includes/Auth.php';
require_once '../config/constants.php';
require_once '../includes/Helper.php';

Auth::logout();
Helper::redirect(ADMIN_URL . 'login.php');
?>
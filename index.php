<?php
require_once __DIR__ . '/inc/helpers.php';
if (current_user()) redirect('dashboard.php');
if (!users_exist()) redirect('login.php');
redirect('login.php');

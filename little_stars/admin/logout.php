<?php
require_once __DIR__ . '/../includes/bootstrap.php';

logout_admin();
session_start();                 // جلسة جديدة لعرض رسالة الخروج فقط
session_regenerate_id(true);
flash('info', 'تم تسجيل الخروج بنجاح.');
redirect('admin/login.php');

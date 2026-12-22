# LITTLE STARS – منصة إدارة المواهب والشخصيات الصغيرة

تطبيق ويب (PHP + MySQL + PDO) لإضافة ملفات تعريفية لشخصيات ومواهب صغيرة (الاسم، العمر، رقم الترتيب، الصورة) وعرضها في **معرض بطاقات** أنيق، مع **لوحة إدارة** كاملة. يعمل محلياً على XAMPP دون اتصال بالإنترنت.

## التشغيل على XAMPP

1. شغّل **Apache** و **MySQL**.
2. انسخ المجلد `little_stars` إلى `C:\xampp\htdocs\`.
3. افتح `http://localhost/phpmyadmin` ← **Import** ← اختر `database/little_stars.sql` ← **Go**
   (ينشئ قاعدة `little_stars_db` والجدول والبيانات التجريبية).
4. افتح **http://localhost/little_stars/** (المعرض العام).
5. لوحة الإدارة: **http://localhost/little_stars/admin/login.php**

| حساب المسؤول التجريبي | |
|---|---|
| اسم المستخدم | `admin` |
| كلمة المرور | `Stars@123` |

المتطلبات: PHP 8.1+ مع `pdo_mysql`, `fileinfo`, `mbstring`, `gd` (مفعّلة افتراضياً في XAMPP). إن كانت لـ MySQL كلمة مرور عدّلها في `config/config.php`.

## عن الصور

الصور التجريبية في `uploads/seed_*.png` **شخصيات كرتونية مرسومة برمجياً** (ليست صوراً حقيقية ولا مولّدة بالذكاء الاصطناعي).
لاستبدالها بصور حقيقية: ادخل لوحة الإدارة ← **إدارة الملفات** ← زر التعديل ← اضغط على الصورة لاستبدالها.
(استخدم صوراً تملك حق استخدامها وبموافقة أولياء الأمور إن كانت لأطفال حقيقيين.)

## الوظائف

| الوظيفة | الملف |
|---|---|
| المعرض العام: بطاقات مرتبة بـ `ORDER BY item_order ASC` + بحث بالاسم + ترتيب حسب الترتيب أو العمر + نافذة تفاصيل + ترقيم صفحات | `index.php` |
| لوحة التحكم: عدد الملفات، متوسط الأعمار، الأصغر/الأكبر، آخر الملفات، توزيع الأعمار | `admin/index.php` |
| إدارة الملفات: جدول مع بحث وترتيب، أسهم تغيير موضع الظهور، تعديل، حذف بتأكيد | `admin/manage.php` |
| إضافة شخصية: تحقق + معاينة الصورة + بطاقة حية + سحب وإفلات | `admin/add.php` |
| تعديل البيانات واستبدال الصورة (القديمة تُحذف بعد نجاح التحديث) | `admin/edit.php` |
| حذف الشخصية (POST + CSRF) ثم حذف صورتها بعد التأكد من حذف السجل | `admin/delete.php` |
| تحريك شخصية للأعلى/الأسفل مع إعادة ترقيم 1..ن داخل Transaction | `admin/move.php` |
| دخول وخروج المسؤول | `admin/login.php`, `admin/logout.php` |

## شرح الملفات

```
little_stars/
├── index.php                  المعرض العام (SELECT + ORDER BY + البحث + عرض البطاقات)
├── admin/                     صفحات الإدارة (كلها محمية بـ require_admin)
├── config/
│   ├── config.php             الإعدادات: قاعدة البيانات، حدود العمر، حجم الرفع، المسار الأساسي
│   └── database.php           اتصال PDO (Prepared Statements حقيقية + FETCH_ASSOC)
├── includes/
│   ├── bootstrap.php          نقطة البدء: الإعدادات + الجلسة + تحميل الدوال
│   ├── functions.php          e() للتهريب، CSRF، التحقق من المدخلات، رفع الصور، الترقيم
│   ├── auth.php               تسجيل دخول المسؤول (password_verify) وحماية الصفحات
│   ├── layout.php             قوالب HTML المشتركة (الرأس، التنقل، النموذج، التذييل)
│   └── icons.php              أيقونات SVG مضمّنة (تعمل دون إنترنت)
├── assets/
│   ├── css/style.css          نظام التصميم (بنفسجي/تركوازي/ذهبي، متجاوب)
│   ├── js/app.js              تنبيهات، نوافذ، معاينة الصورة، تأكيد الحذف
│   └── images/                الأيقونة وصورة بديلة
├── uploads/                   الصور المرفوعة (.htaccess يمنع تنفيذ أي سكربت)
└── database/little_stars.sql  إنشاء القاعدة والجداول + بيانات تجريبية
```

## قاعدة البيانات `little_stars_db`

- **talents**: `id` (PK, AUTO_INCREMENT), `name` VARCHAR(80), `age` TINYINT UNSIGNED (CHECK 1–18), `item_order` INT UNSIGNED, `image` VARCHAR(120), `created_at` DATETIME — مع فهارس على الترتيب والعمر والاسم.
- **admins**: حسابات المسؤولين (كلمة المرور مشفّرة bcrypt).

## المفاهيم التعليمية (Lec4) وأين تجدها

| المفهوم | التطبيق |
|---|---|
| الاتصال بـ PDO | `config/database.php` |
| HTML Form + POST + `multipart/form-data` | `includes/layout.php` (`render_talent_form`) |
| الاسم والعمر ورقم الترتيب | `validate_talent()` في `includes/functions.php` |
| `$_FILES` و `move_uploaded_file()` | `upload_image()` (مع التحقق من النوع الحقيقي والحجم) |
| INSERT بـ Prepared Statements | `admin/add.php` |
| SELECT + `fetchAll` + `FETCH_ASSOC` | `index.php` |
| `foreach` لعرض البطاقات | `index.php`, `admin/manage.php` |
| `ORDER BY` | `index.php` (قائمة بيضاء `$sortOptions`) |
| `htmlspecialchars` | الدالة `e()` تُستخدم عند كل إخراج |

## الأمان

CSRF لكل عمليات POST • تحقق من المدخلات في الخادم (والمتصفح) • النوع الحقيقي للصورة عبر `finfo` + إعادة ترميزها بـ GD • أسماء ملفات عشوائية فريدة • منع تنفيذ الملفات في `uploads/` • قفل مؤقت بعد 5 محاولات دخول خاطئة • `ORDER BY` من قائمة بيضاء فقط.

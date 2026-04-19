# تشغيل المشروع عبر Docker

## التشغيل لأول مرة

شغّل الخدمات:

```powershell
docker compose up -d
```

بعد اكتمال الإقلاع افتح:

```text
http://localhost:8080
```

## ملاحظات مهمة

- الموقع يستخدم نسخة WordPress مستخرجة ببنية غير قياسية، لذلك ملف `docker-compose.yml` يعيد تركيب `wp-content` داخل الحاوية من مجلدات `plugins`, `themes`, `uploads`, `mu-plugins` الموجودة في الجذر.
- قاعدة البيانات تُستورد تلقائيًا من ملف النسخة الاحتياطية عند أول تشغيل فقط.
- أول تشغيل قد يحتاج عدة دقائق لأن ملف SQL كبير نسبيًا.
- إذا أردت إعادة الاستيراد من الصفر:

```powershell
docker compose down -v
docker compose up -d
```

## إذا ظهرت روابط ما زالت تشير إلى النطاق الأصلي

هذا طبيعي أحيانًا مع بيانات Elementor والمحتوى المخزن في قاعدة البيانات. عند الحاجة نفّذ استبدال الروابط بعد تشغيل الحاويات:

```powershell
docker compose --profile tools run --rm wpcli search-replace "https://kahrabni.store" "http://localhost:8080" --skip-columns=guid --allow-root
```

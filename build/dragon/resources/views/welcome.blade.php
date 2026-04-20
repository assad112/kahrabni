<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة Ravency</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .hero {
            background-color: #40f1df;
            color: #2e363e; 
            padding: 60px 20px;
            text-align: center;
        }
        .contact-card {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1 class="display-4">مرحبًا بكم في منصة Ravency</h1>
            <p class="lead">نقدم لكم خدمة حسابات ChatGPT بطريقة سهلة وآمنة لتجربة الذكاء الاصطناعي بأفضل شكل.</p>
        </div>
    </section>

    <!-- About Section -->
    <section class="py-5 text-white" style="background-color:#2e363e">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 mb-4 mb-md-0">
                    <img src="{{ asset('build/assets/logo.png')}}" class="img-fluid rounded" alt="Ravency">
                </div>
                <div class="col-md-6">
                    <h2>عن منصة Ravency</h2>
                    <p>منصة Ravency تهدف إلى تمكين المستخدمين من الوصول إلى حسابات ChatGPT بسهولة وسرعة.  
                    نقدم حلول مبتكرة لإدارة الحسابات ومتابعة استخدامها بطريقة سلسة وآمنة.</p>
                    <p>للاستفسار ومعرفة المزيد عن خدماتنا، يرجى التواصل مع فريق الدعم الخاص بنا.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="py-5" style=" background-color: #40f1df;">
        <div class="container">
            <div class="text-center mb-4">
                <h2>تواصل مع الدعم</h2>
                <p>للحصول على باقي تفاصيل منصة Ravency، يمكنكم التواصل مع الدعم عبر الواتساب:</p>
            </div>
            <div class="row justify-content-center">
                <div class="col-md-6 contact-card text-center">
                    <h5>الواتساب:</h5>
                    <p dir="ltr">+968 7966 8955</p>
                    <h5>لتسليم الأكواد:</h5>
                    <p>منصة <strong>Ravency</strong></p>
                    <a href="https://wa.me/96879668955" target="_blank" class="btn btn-success mt-3">
                        تواصل عبر واتساب
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 text-center text-white" style="background-color:#2e363e">
        &copy; 2025 منصة Ravency. جميع الحقوق محفوظة.
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


@section('title',$title)
<x-guest-layout>
    <!-- شعار المستخدم -->
    <img width="150" class="mt-5" src="{{ !empty($member->account->user->logo) ? _image_path('users', $member->account->user->path, $member->account->user->logo) : asset('build/assets/logo.webp') }}" />
        <nav style="
            position: sticky;
            top: 0;
            background: white;
            padding: 10px;
            display: flex;
            justify-content: center;
            gap: 15px;
            border-bottom: 1px solid #ddd;
            z-index: 999;
        ">
            <a href="#info" class="nav-btn">بيانات التفعيل</a>
            <a href="#info-2" class="nav-btn">التعليمات</a>
            <a href="#support" class="nav-btn">الدعم</a>
            <button id="theme-toggle" class="nav-btn">🌙</button>
        </nav>
        
        <style>
        :root {
    --bg: #ffffff;
    --text: #111;
    --card: #ffffff;
    --border: #ddd;
}

body.dark {
    --bg: #121212;
    --text: #f1f1f1;
    --card: #1e1e1e;
    --border: #333;
}

/* تطبيق الألوان */
body {
    background: var(--bg);
    color: var(--text);
}

.card {
    background: var(--card);
    border-color: var(--border);
}

nav {
    background: var(--card) !important;
    border-bottom: 1px solid var(--border);
}

.nav-btn {
    background: var(--card);
    color: var(--text);
}

.nav-btn:hover {
    background: #0d6efd;
    color: #fff;
}

/* شريط الأخبار */
.news-bar {
    background: var(--card);
    color: var(--text);
}
        .nav-btn {
            padding: 8px 15px;
            border-radius: 8px;
            background: #f0f0f0;
            color: #333;
            text-decoration: none;
            font-weight: bold;
            transition: 0.2s;
        }
        .nav-btn:hover {
            background: #0d6efd;
            color: white;
        }
        html {
            scroll-behavior: smooth;
        }
        .news-bar-container {
                position: relative;
                padding: 12px;
                border-radius: 10px;
                overflow: hidden;
            }
            
            .news-bar {
                position: relative;
                z-index: 2;
                padding: 10px 15px; 
                border-radius: 10px;
            }
            
            /* البوردر المتحرك */
            .news-bar-container::before {
                content: "";
                position: absolute;
                inset: 0;
                padding: 2px; /* سماكة البوردر */
                border-radius: 10px;
                background: linear-gradient(90deg, red, orange, yellow, green, blue, purple, red);
                background-size: 300% 300%;
                animation: borderMove 4s linear infinite;
                z-index: 1;
            
                /* يعمل ماسك ليخلي البوردر فقط */
                -webkit-mask: 
                    linear-gradient(#fff 0 0) content-box, 
                    linear-gradient(#fff 0 0);
                -webkit-mask-composite: xor;
                        mask-composite: exclude;
            }
            
            /* حركة البوردر */
            @keyframes borderMove {
                0% { background-position: 0% 50%; }
                100% { background-position: 300% 50%; }
            }
        </style>
    
            
    

<script>
const toggleBtn = document.getElementById('theme-toggle');

// تحميل الوضع المحفوظ
if (localStorage.getItem('theme') === 'dark') {
    document.body.classList.add('dark');
    toggleBtn.innerText = '☀️';
}

// عند الضغط
toggleBtn.addEventListener('click', () => {
    document.body.classList.toggle('dark');

    if (document.body.classList.contains('dark')) {
        localStorage.setItem('theme', 'dark');
        toggleBtn.innerText = '☀️';
    } else {
        localStorage.setItem('theme', 'light');
        toggleBtn.innerText = '🌙';
    }
});
</script>
    
        <!-- شريط إخباري -->
        <div class="news-bar-container">
            <div class="news-bar">
                {{ $member->account->user->massage }}،
            </div>
        </div>
    <!-- بطاقة بيانات تسجيل الدخول -->
    <div class="card m-3 p-4 text-center" id="info">
        <h2 class="h2 py-3 text-center">بيانات تسجيل الدخول</h2> 

        <!-- رقم الحساب -->
        <label class="form-label fw-semibold">رقم الحساب {{ $member->id }}</label>
        
        @if ($member->expires_at?->isPast())
        
        <label class="form-label fw-semibold"> الاشتراك منتهي
        {{ $member->expires_at }}</label>
        
        @endif
        @if (!$member->expires_at?->isPast())
        
        <label class="form-label fw-semibold"> ينتهي الاشتراك في
        {{ $member->expires_at }}</label>
        
        <!-- البريد الإلكتروني -->
        <div class="mb-4 mx-1 text-center m-auto">
            <label class="form-label fw-semibold">البريد الإلكتروني</label>
            <div class="input-group">
                <input id="email" type="text" readonly value="{{ $member->account->email }}" class="form-control" />
                <button onclick="copyToClipboard('email')" class="btn btn-primary"> 
                    <i class="fa fa-copy"></i> نسخ
                </button>
            </div>  
        </div>
        
        
        <!-- البريد الإلكتروني -->
        <div class="mb-4 mx-1 text-center m-auto">
            <label class="form-label fw-semibold"> كلمة السر</label>
            <div class="input-group">
                <input id="password" type="text" readonly value="{{ $member->account->password }}" class="form-control" />
                <button onclick="copyToClipboard('password')" class="btn btn-primary"> 
                    <i class="fa fa-copy"></i> نسخ
                </button>
            </div>  
        </div>
 

        <!-- رمز OTP -->
        <label class="form-label fw-semibold mb-1">رمز OTP</label> 
        <div class="d-flex justify-content-between">
            <p class="text-center">عدد الاستخدامات المتبقية: {{ $member->max_use - $member->used }}</p> 
            @if( $member->can_more_use == 1)
            <button id="request-more-use" class="btn btn-warning btn-sm">
                <i class="fa fa-plus"></i> طلب المزيد من الاستخدامات
            </button>
            @endif 
        </div>
        <!-- عداد الحصول على الكود قبل الضغط -->
        <p>الوقت المتبقي للحصول على الكود</p>
        <div class="progress" style="height: 25px; width: 50%; margin:auto;">
            <div id="otp-request-bar" class="progress-bar progress-bar-striped bg-info" style="width:100%;">30 ثانية</div>
        </div>

        <!-- زر الحصول على الكود -->
        <button id="refresh-otp" class="btn btn-success my-3">
            <i class="fa fa-refresh"></i> الحصول على الكود
        </button>

        <!-- قسم OTP يظهر بعد الضغط على الزر -->
        <div id="otp-section" style="display:none;">
            <div class="row mb-3">
                <div class="input-group text-center m-auto">
                    <input id="otp-code" type="text" readonly class="form-control" />
                    <button onclick="copyToClipboard('otp-code')" class="btn btn-primary">
                        <i class="fa fa-copy"></i> نسخ
                    </button>
                </div>
            </div>

            <!-- عداد انتهاء صلاحية الكود -->
            <p id="otp-timer-text">
                انتهاء صلاحية الكود خلال: <span id="otp-timer-value">30</span> ثانية
            </p>
            <div class="progress" style="height: 25px; width: 50%; margin:auto;">
                <div id="otp-timer-bar" class="progress-bar progress-bar-striped bg-success" style="width:100%;"></div>
            </div>
        </div>

        <!--<h3 class="mt-3">{{ $member->account->user->massage }}،</h3>-->

        <!-- تسجيل الخروج -->
        <form action="{{ route('account.logout', $member->access_token) }}" method="GET" class="text-right mt-5">
            <button class="btn btn-danger">تسجيل الخروج</button>
        </form>
    </div>
    
        @endif

    <!-- تعليمات -->
    <div class="card m-3" id="info-2">
        <div class="p-3">
            <ul class="list-group">
                <h3>تعليمات تسجيل الدخول في تطبيق CHATGPT</h3>
                <li class="list-group-item text-start"><strong>🚪 سوي تسجيل خروج من حسابك الحالي</strong><br>إذا كنت مسجل دخول على حساب شات، سجل خروج أولاً.</li>
                <li class="list-group-item text-start"><strong>🔐 دخل الحساب الجديد الي عطيناك اياه</strong><br>معلومات الحساب (الإيميل والباسورد) ظاهرة لك فوق في نفس الصفحة.</li>
                <li class="list-group-item text-start"><strong>📲 من خانة "Log in"</strong><br>اختَر "Log in" — وهو آخر خيار يظهر لك داخل تطبيق شات.</li>
                <li class="list-group-item text-start"><strong>🟢 لما يطلب الكود</strong><br>اضغط على الزر الأخضر "إظهار الكود" الموجود بنفس الرابط المرسل لك بالإيميل.</li>
                <li class="list-group-item text-start"><strong>‼ الكود يظهر مرة واحدة فقط ولمدة ٣٠ ثانية!</strong><br>لا تضغط إظهار الكود إلا لما يطلبه منك برنامج شات.</li>
                <li class="list-group-item text-start"><strong>✋ لا تسوي نسخ ولصق</strong><br>الأفضل تكتب البيانات يدويًا.</li>
                <li class="list-group-item text-start"><strong>✅ قبل تأكيد الدخول</strong><br>تأكد إنك كتبت الإيميل والباسورد بشكل صحيح 100%.</li>
            
            </ul>
        </div>
    </div>
    <div class="card m-3" id="support">
        <div class="p-3">
            <ul class="list-group">
                <h3> الدعم</h3>
                @if(!empty($member->account->user->phone))
                    <li class="list-group-item text-start"><strong>📞 تحتاج مساعدة؟</strong><br>تواصل معنا على: <strong>{{ $member->account->user->phone }}</strong></li>
                @endif
                @if(!empty($member->account->user->instagram))
                    <li class="list-group-item text-start"><strong>حساب الانستغرام</strong><br><a href="{{ $member->account->user->instagram }}">{{ $member->account->user->instagram }}</a></li>
                @endif
            </ul>
        </div>
    </div>

    <!-- مودال التنبيه -->
    <div id="warning-modal" style="position: fixed; top:0; left:0; right:0; bottom:0; background: rgba(0,0,0,0.5); display:flex; justify-content:center; align-items:center; z-index:9999;">
        <div style="background:white; padding:20px; border-radius:8px; max-width:400px; text-align:center;">
            <h3 style="font-size:1.8rem; font-weight:bold;"> ﷺ صلّ على النبي محمد </h3>
            <p style="color:#555; font-style:italic;">اللهم صلِّ وسلم وبارك عليه</p>
            <p class="text-danger" style="font-weight:bold; font-size:1.1em;">
                🔒 ملاحظة مهمة:<br>
                سيظهر رمز التحقق لمدة 30 ثانية فقط، لذلك لا تطلب الكود إلا في الوقت الصحيح.
            </p>
            <button id="modal-ok-btn" style="margin-top:15px; padding:10px 20px; background-color:#198754; color:white; border:none; border-radius:5px; cursor:pointer;">موافق</button>
        </div>
    </div>

    <script>
        // إخفاء المودال عند الضغط
        document.getElementById('modal-ok-btn').addEventListener('click', () => {
            document.getElementById('warning-modal').style.display = 'none';
        });

        // النسخ للحافظة
        function copyToClipboard(id) {
            const input = document.getElementById(id);
            input.select();
            input.setSelectionRange(0, 99999);
            document.execCommand("copy");
            alert("تم النسخ!");
        }

        const refreshBtn = document.getElementById('refresh-otp');
        const otpRequestBar = document.getElementById('otp-request-bar');
        const otpSection = document.getElementById('otp-section');
        const otpCodeInput = document.getElementById('otp-code');
        const otpTimerBar = document.getElementById('otp-timer-bar');
        const otpTimerValue = document.getElementById('otp-timer-value');
        let otpCountdown;

        // تحديث عداد الحصول على الكود مع بار
        function updateRequestBar() {
            const now = Math.floor(Date.now() / 1000);
            const secondsLeft = 30 - (now % 30);
            const percent = (secondsLeft / 30) * 100;
            otpRequestBar.style.width = percent + '%';
            otpRequestBar.innerText = secondsLeft + ' ثانية';
        }
        setInterval(updateRequestBar, 1000);
        updateRequestBar();

        // التحقق من إمكانية طلب الكود
        function canRequestOtp() {
            const now = Math.floor(Date.now() / 1000);
            return (30 - (now % 30)) <= 5;
        }

        // طلب الكود
        async function fetchOtp() {
            if (!canRequestOtp()) {
                alert("⏳ يمكنك طلب الكود فقط خلال آخر 5 ثوانٍ من العد.");
                return;
            }
            refreshBtn.disabled = true;
            refreshBtn.innerText = 'جارٍ التحميل...';

            try {
                const response = await fetch(`{{ route('account.otp', $member->access_token) }}`);
                const data = await response.json();
                otpCodeInput.value = data.otp ?? 'غير متاح';
                otpSection.style.display = 'block';
                startOtpCountdown();
            } catch {
                alert("حدث خطأ أثناء الاتصال بالخادم.");
            }

            refreshBtn.disabled = false;
            refreshBtn.innerHTML = '<i class="fa fa-refresh"></i> الحصول على الكود';
        }
        refreshBtn.addEventListener('click', fetchOtp);

        // عداد انتهاء صلاحية OTP لمدة 30 ثانية
        function startOtpCountdown() {
            clearInterval(otpCountdown);
            let totalSeconds = 30;
            let secondsLeft = totalSeconds;

            otpTimerBar.style.width = '100%';
            otpTimerValue.innerText = secondsLeft;

            otpCountdown = setInterval(() => {
                secondsLeft--;
                const percent = (secondsLeft / totalSeconds) * 100;
                otpTimerBar.style.width = percent + '%';
                otpTimerValue.innerText = secondsLeft > 0 ? secondsLeft : 0;
                if (secondsLeft <= 0) {
                    clearInterval(otpCountdown);
                    otpCodeInput.value = 'انتهت الصلاحية';
                }
            }, 1000);
        }
    </script>
    
    
<!-- Dialog لطلب المزيد -->
<form action="{{ route('account.update_member', $member->access_token) }}" method="POST">
    @csrf

    <div id="more-use-dialog" style="
        display:none;
        position: fixed;
        top:0; left:0; right:0; bottom:0;
        background: rgba(0,0,0,0.5);
        justify-content: center;
        align-items: center;
        z-index: 10000;
    ">
        <div style="
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 400px;
            width: 90%;
            text-align: center;
        ">
            <h3>طلب المزيد من الاستخدامات</h3>

            <div class="mb-3 text-start">
                <label for="input-more-use" class="form-label">عدد الاستخدامات الإضافية المطلوبة:</label>
                <input type="number" id="input-more-use" name="more_use" class="form-control" min="1" value="1" required>
            </div>

            <div class="mb-3 text-start">
                <label for="input-member-notes" class="form-label">سبب طلب المزيد:</label>
                <textarea id="input-member-notes" name="member_notes" class="form-control" required rows="3"></textarea>
            </div>

            <div style="margin-top:20px;">
                <button type="submit" class="btn btn-success">إرسال الطلب</button>
                <button type="button" onclick="document.getElementById('more-use-dialog').style.display='none'" class="btn btn-danger">إلغاء</button>
            </div>
        </div>
    </div>
</form>

 
<script>
document.getElementById('request-more-use').addEventListener('click', () => {
    document.getElementById('more-use-dialog').style.display = 'flex';
});
</script>
 

</x-guest-layout>

<x-guest-layout>
      
                <img width="150" class="mt-5" src="{{{ !empty($member->account->user->logo) ? _image_path('users', $member->account->user->path, $member->account->user->logo) : asset('build/assets/logo.webp') }}}" />
                
        <div class="card m-3 text-center">
         
        <h2 class="h2 py-3 text-center">بيانات تسجيل الدخول</h2> 

        
            <!-- Email --> 
                <label class="form-label fw-semibold">رقم الحساب {{ $member->id }} </label>
            <div class="mb-4 mx-3 text-center m-auto ">
                <label for="password" class="form-label fw-semibold">البريد الإلكتروني</label>
             
                <div class="input-group">
                    <input id="email" type="text" readonly
                        value="{{ $member->account->email }}"
                        class="form-control" />
                    <button onclick="copyToClipboard('email')"
                             class="btn btn-primary"> 
                            <i class="fa fa-copy"></i>نسخ
                    </button> 
                </div>  
                
                    <label for="password" class="form-label fw-semibold">كلمة المرور</label>
                    <div class="input-group">
                        <input id="password" type="text" readonly
                            value="{{ $member->account->password }}"
                            class="form-control" />
                        <button onclick="copyToClipboard('password')" type="button"
                                class="btn btn-primary">
                            <i class="fa fa-copy"></i>نسخ
                        </button>
                    </div> 
                    
                <label for="otp-code" class="block font-semibold fw-semibold mb-1">رمز OTP</label>
                
              
                  
                <p>عدد الاستخدامات المتبقية: {{ $member->max_use - $member->used }}</p>
                
                {{-- زر الحصول على الكود --}}
                <button id="refresh-otp" class="btn btn-success my-3">
                    <i class="fa fa-refresh"></i> الحصول على الكود
                </button>
                
                <div class="row">
                    <div class="input-group flex items-center text-center m-auto">
                        <input id="otp-code" type="text" readonly
                               value="{{ $otpCode ?? '----' }}"
                               class="form-control" />
                
                        <button onclick="copyToClipboard('otp-code')" class="btn btn-primary">
                            <i class="fa fa-copy"></i> نسخ
                        </button>
                    </div>
                </div>
                <P>( آخر 5 ثواني اضغط الحصول على الكود)</P>
                {{-- الوقت المتبقي لتغيير الكود --}}
                <p>الوقت المتبقي لتغيير الكود: <span id="live-timer">--</span> ثانية</p>
                <p>انتهاء صلاحية الكود خلال: <span id="otp-timer-value">--</span> ثانية</p>
                
                <h3>{{$member->account->user->massage}}،</h3>


        </div>
          

        <form action="{{ route('account.logout', $member->access_token) }}" method="GET" class="text-right mt-5">
                <button class="btn btn-danger ">  تسجيل الخروج</button>
            </form>

        <div id="copy-toast" 
             class="text-success my-3 opacity-0 transition-opacity duration-300 pointer-events-none">
            تم نسخها إلى الحافظة!
        </div> 
 
        
    </div>
     
        <div class="card m-3">
            <div class="p-3">
                    <ul class="list-group ">
                    <h3> تعليمات تسجيل الدخول في تطبيق CHATGPT</h3>
                      
   <li class="list-group-item text-start">
        <strong>🚪 سوي تسجيل خروج من حسابك الحالي</strong><br>
        إذا كنت مسجل دخول على حساب شات، سجل خروج أولاً.
    </li>

    <li class="list-group-item text-start">
        <strong>🔐 دخل الحساب الجديد الي عطيناك اياه</strong><br>
        معلومات الحساب (الإيميل والباسورد) ظاهرة لك فوق في نفس الصفحة.
    </li>

    <li class="list-group-item text-start">
        <strong>📲 من خانة "Log in"</strong><br>
        اختَر "Log in" — وهو آخر خيار يظهر لك داخل تطبيق شات.
    </li>

    <li class="list-group-item text-start">
        <strong>🟢 لما يطلب الكود</strong><br>
        اضغط على الزر الأخضر "إظهار الكود" الموجود بنفس الرابط المرسل لك بالإيميل (اللي فيه الإيميل والباس).
    </li>

    <li class="list-group-item text-start">
        <strong>‼ الكود يظهر مرة وحدة فقط ولمدة ٣٠ ثانية!</strong><br>
        لا تضغط إظهار الكود إلا لما يطلبه منك برنامج شات.
    </li>

    <li class="list-group-item text-start">
        <strong>✋ لا تسوي نسخ ولصق</strong><br>
        الأفضل تكتب البيانات يدويًا علشان ما يصير خطأ بالتسجيل.
    </li>

    <li class="list-group-item text-start">
        <strong>✅ قبل تأكيد الدخول</strong><br>
        تأكد إنك كتبت الإيميل والباسورد بشكل صحيح 100%.
    </li>

    @if(!empty($member->account->user->phone))
    <li class="list-group-item text-start">
        <strong>📞 تحتاج مساعدة؟</strong><br>
        تواصل معنا على:
        <strong>{{$member->account->user->phone}}</strong><br>
        مواعيد الدعم موضحة في إنستغرام.
    </li>
    @endif
    @if(!empty($member->account->user->instagram))
    <li class="list-group-item text-start">
        <strong>حساب الانستغرام</strong><br>
        <a href="{{$member->account->user->instagram}}">{{$member->account->user->instagram}}</a>
    </li>
    @endif
                    </ul>
                </div>
 
        </div>

      <!-- مودال التنبيه -->
<div id="warning-modal" style="
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
">
  <div style="
      background: white;
      padding: 20px;
      border-radius: 8px;
      max-width: 400px;
      text-align: center;
  ">
     <h3 style="text-align: center; font-size: 1.8rem; font-weight: bold; color: #2c3e50; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
        ﷺ صلّ على النبي محمد
    </h3>
    <p style="text-align: center; color: #555; font-style: italic;">
        اللهم صلِّ وسلم وبارك عليه
    </p>
    <!--<p class="text-danger" style="font-weight: bold; font-size: 1.1em;">-->
    <!--  ⚠ تنبيه هام قبل طلب كود التحقق<br>-->
    <!--  يرجى عدم الضغط على زر “الحصول على الكود” إلا إذا طُلب منك ذلك من داخل تطبيق ChatGPT.-->
    <!--</p>-->
    <p class="text-danger" style="font-weight: bold; font-size: 1.1em;">
      🔒 ملاحظة مهمة:<br>
      سيظهر رمز التحقق لمدة 30 ثانية فقط، لذلك لا تطلب الكود إلا في الوقت الصحيح، لتجنب ضياعه أو تعطّل الدخول
    </p>
    <button id="modal-ok-btn" style="
        margin-top: 15px;
        padding: 10px 20px;
        background-color: #198754;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1em;
    ">موافق</button>
  </div>
</div>

<script>
  document.getElementById('modal-ok-btn').addEventListener('click', () => {
    document.getElementById('warning-modal').style.display = 'none';
  });
</script>


  <script>
    const refreshBtn = document.getElementById('refresh-otp');
    const otpCodeInput = document.getElementById('otp-code');
    const liveTimer = document.getElementById('live-timer');
    const otpTimerValue = document.getElementById('otp-timer-value');
    let otpCountdown;

    // حساب الوقت المتبقي في دورة 30 ثانية
    function getSecondsLeftInCycle() {
        const now = Math.floor(Date.now() / 1000);
        return 30 - (now % 30);
    }

    // تحديث عداد الوقت الحي كل ثانية
    setInterval(() => {
        const secondsLeft = getSecondsLeftInCycle();
        liveTimer.innerText = secondsLeft;
    }, 1000);

    // عداد تنازلي لمدة 30 ثانية عند جلب الكود
    function startOtpCountdown() {
        clearInterval(otpCountdown);
        let secondsLeft = 30;
        otpTimerValue.innerText = secondsLeft;

        otpCountdown = setInterval(() => {
            secondsLeft--;
            otpTimerValue.innerText = secondsLeft;
            if (secondsLeft <= 0) {
                clearInterval(otpCountdown);
                otpCodeInput.value = 'انتهت الصلاحية';
            }
        }, 1000);
    }

    // نسخ الكود إلى الحافظة
    function copyToClipboard(elementId) {
        const input = document.getElementById(elementId);
        input.select();
        input.setSelectionRange(0, 99999); // للجوال
        document.execCommand("copy");
        alert("تم نسخ الكود!");
    }

    // تحقق إذا كان يمكن الضغط الآن (آخر 5 ثوانٍ)
    function canRequestOtp() {
        return getSecondsLeftInCycle() <= 5;
    }

    // طلب الكود من السيرفر
    async function fetchOtp() {
        if (!canRequestOtp()) {
            alert("⏳ يرجى الانتظار حتى يقترب تغيير الكود (خلال آخر 5 ثواني).");
            return;
        }

        refreshBtn.disabled = true;
        refreshBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> جارٍ التحميل...';

        try {
            const response = await fetch(`{{ route('account.otp', $member->access_token) }}`);
            const data = await response.json();

            if (data.error) {
                alert(data.error);
                otpCodeInput.value = 'عذرًا، لقد تجاوزت الحد الأقصى لعدد الاستخدامات.';
            } else {
                otpCodeInput.value = data.otp ?? 'غير متاح';
                startOtpCountdown();
            }

        } catch (e) {
            alert("حدث خطأ أثناء الاتصال بالخادم.");
        }

        refreshBtn.disabled = false;
        refreshBtn.innerHTML = '<i class="fa fa-refresh"></i> الحصول على الكود';
    }

    refreshBtn.addEventListener('click', fetchOtp);
</script>


</x-guest-layout>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حذف الحساب - شكشك | Shakshak</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #f8c01d;
            --danger: #e74c3c;
            --danger-dark: #c0392b;
            --success: #2ecc71;
            --bg-1: #121212;
            --bg-2: #1c1c1c;
            --card: rgba(34, 34, 34, 0.92);
            --border: rgba(255, 255, 255, 0.1);
            --muted: #b3b3b3;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, var(--bg-1) 0%, var(--bg-2) 100%);
            color: #fff;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .card {
            background: var(--card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 22px;
            max-width: 520px;
            width: 100%;
            padding: 32px 28px;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.45);
        }
        .brand {
            display: inline-block;
            color: var(--primary);
            font-weight: 700;
            font-size: 1.05rem;
            margin-bottom: 10px;
            letter-spacing: 0.3px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 1.65rem;
            font-weight: 700;
        }
        .subtitle {
            margin: 0 0 20px;
            color: var(--muted);
            line-height: 1.7;
            font-size: 0.95rem;
        }
        .info-box {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 22px;
            font-size: 0.9rem;
            line-height: 1.75;
        }
        .info-box h2 {
            margin: 0 0 8px;
            font-size: 0.98rem;
            color: var(--primary);
        }
        .info-box ul {
            margin: 0 0 10px;
            padding-right: 18px;
            color: #ddd;
        }
        .info-box ul:last-child { margin-bottom: 0; }
        .alert {
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 18px;
            line-height: 1.6;
        }
        .alert-error {
            background: rgba(231, 76, 60, 0.14);
            border: 1px solid rgba(231, 76, 60, 0.45);
            color: #ffb3aa;
        }
        .alert-info {
            background: rgba(248, 192, 29, 0.12);
            border: 1px solid rgba(248, 192, 29, 0.4);
            color: #ffe38f;
        }
        .alert-success {
            background: rgba(46, 204, 113, 0.14);
            border: 1px solid rgba(46, 204, 113, 0.45);
            color: #a8f0c6;
            text-align: center;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.92rem;
            font-weight: 600;
        }
        input[type="text"],
        input[type="tel"],
        textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(0, 0, 0, 0.35);
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 0.98rem;
            margin-bottom: 16px;
            outline: none;
            transition: border-color 0.2s;
        }
        input:focus, textarea:focus {
            border-color: var(--primary);
        }
        .checkbox-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 6px 0 20px;
            font-size: 0.88rem;
            color: #ddd;
            cursor: pointer;
        }
        .checkbox-row input {
            margin-top: 4px;
            accent-color: var(--danger);
            width: 17px;
            height: 17px;
        }
        .btn {
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 13px 20px;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.15s;
        }
        .btn:active { transform: scale(0.98); }
        .btn-primary {
            background: var(--primary);
            color: #121212;
        }
        .btn-danger {
            background: var(--danger);
            color: #fff;
        }
        .btn-danger:hover { background: var(--danger-dark); }
        .btn-link {
            display: inline-block;
            margin-top: 14px;
            color: var(--muted);
            font-size: 0.9rem;
            text-decoration: underline;
        }
        .footer {
            margin-top: 22px;
            text-align: center;
            font-size: 0.82rem;
            color: var(--muted);
        }
        .footer a { color: var(--primary); text-decoration: none; }
    </style>
</head>
<body>
    <main class="card">
        <span class="brand">Shakshak | شكشك</span>

        @if(!empty($deleted))
            <div class="alert alert-success">
                <h1>تم حذف حسابك بنجاح</h1>
                <p style="margin: 8px 0 0;">تم إخفاء بياناتك الشخصية وإلغاء جميع جلسات الدخول والبطاقات المحفوظة والمواقع المفضلة. سيتم الاحتفاظ فقط بالسجلات المالية والتشغيلية المطلوبة قانونياً.</p>
            </div>
            <div style="text-align:center;">
                <a href="{{ url('/delete-account') }}" class="btn-link">العودة إلى الصفحة الرئيسية</a>
            </div>
        @else
            <h1>طلب حذف الحساب</h1>
            <p class="subtitle">
                يمكنك طلب حذف حسابك في تطبيق <strong>Shakshak</strong> مباشرة من هنا بعد التحقق من ملكية رقم الهاتف.
            </p>

            <div class="info-box">
                <h2>ماذا سيتم حذفه وإخفاؤه فوراً؟</h2>
                <ul>
                    <li>الاسم، البريد الإلكتروني، رقم الهاتف، الصورة الشخصية، ورمز الإحالة.</li>
                    <li>جميع جلسات تسجيل الدخول (Tokens) ورمز الإشعارات.</li>
                    <li>البطاقات البنكية المحفوظة والمواقع المفضلة ورموز التحقق (OTP).</li>
                </ul>
                <h2>ما الذي يُحتفظ به لأسباب قانونية ومحاسبية؟</h2>
                <ul>
                    <li>سجل الرحلات والشحنات، معاملات المحفظة، النقاط، التقييمات، وسجلات التدقيق (مرتبطة بمعرّف مجهول الهوية <code>Deleted User #ID</code> دون اسمك أو رقمك).</li>
                </ul>
            </div>

            @if(session('status'))
                <div class="alert alert-info">{{ session('status') }}</div>
            @endif

            @if(!empty($debugOtp) && config('app.debug'))
                <div class="alert alert-info">
                    [وضع التطوير فقط] رمز التحقق التجريبي: <strong>{{ $debugOtp }}</strong>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if($step === 'otp')
                <form method="POST" action="{{ route('account.delete.confirm') }}">
                    @csrf
                    <label for="phone_number">رقم الهاتف المسجل</label>
                    <input type="tel" id="phone_number" name="phone_number" value="{{ old('phone_number', $phone) }}" placeholder="+201xxxxxxxxx" required dir="ltr" style="text-align:right;">

                    <label for="otp">رمز التحقق (6 أرقام)</label>
                    <input type="text" id="otp" name="otp" inputmode="numeric" maxlength="6" placeholder="123456" required dir="ltr" style="text-align:center; letter-spacing: 6px; font-weight:700;">

                    <label for="reason">سبب حذف الحساب (اختياري)</label>
                    <textarea id="reason" name="reason" rows="2" maxlength="250" placeholder="يمكنك كتابة سبب حذف الحساب لمساعدتنا في تحسين الخدمة">{{ old('reason') }}</textarea>

                    <label class="checkbox-row">
                        <input type="checkbox" name="confirm_delete" value="1" required>
                        <span>أؤكد رغبتي في حذف حسابي نهائياً وإخفاء بياناتي الشخصية، وأفهم أنه لا يمكن التراجع عن هذه العملية.</span>
                    </label>

                    <button type="submit" class="btn btn-danger">تأكيد حذف الحساب نهائياً</button>
                </form>

                <div style="text-align:center;">
                    <a href="{{ route('account.delete.form') }}" class="btn-link">إعادة إرسال الرمز أو تغيير الرقم</a>
                </div>
            @else
                <form method="POST" action="{{ route('account.delete.send_otp') }}">
                    @csrf
                    <label for="phone_number">رقم الهاتف المسجل في التطبيق</label>
                    <input type="tel" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" placeholder="+201xxxxxxxxx" required dir="ltr" style="text-align:right;">

                    <button type="submit" class="btn btn-primary">إرسال رمز التحقق</button>
                </form>
            @endif
        @endif

        <div class="footer">
            يمكنك أيضاً حذف حسابك مباشرة من داخل التطبيق عبر: <strong>الإعدادات ← احذف حسابك</strong>.<br>
            للاطلاع على سياسة الاحتفاظ بالبيانات: <a href="{{ url('/page/privacy-policy') }}">سياسة الخصوصية</a>
        </div>
    </main>
</body>
</html>

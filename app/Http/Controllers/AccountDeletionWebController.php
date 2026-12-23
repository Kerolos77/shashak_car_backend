<?php

namespace App\Http\Controllers;

use App\Helpers\SmsHelper;
use App\Models\Otp;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AccountDeletionWebController extends Controller
{
    public function showForm(Request $request)
    {
        return view('account_deletion', [
            'step' => session('delete_step', 'phone'),
            'phone' => session('delete_phone', ''),
            'deleted' => session('account_deleted', false),
            'debugOtp' => session('delete_debug_otp'),
        ]);
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone_number' => ['required', 'string', 'min:8', 'max:20'],
        ], [
            'phone_number.required' => 'يرجى إدخال رقم الهاتف المسجل في التطبيق.',
            'phone_number.min' => 'رقم الهاتف غير صحيح.',
        ]);

        $rawPhone = trim($request->input('phone_number'));
        $user = $this->findActiveUserByPhone($rawPhone);

        // Generic response message prevents leaking whether a phone number is registered
        $genericSuccess = 'إذا كان رقم الهاتف مسجلاً لدينا، فقد تم إرسال رمز التحقق إليه.';

        if (!$user) {
            return redirect()->route('account.delete.form')
                ->with('delete_step', 'otp')
                ->with('delete_phone', $rawPhone)
                ->with('status', $genericSuccess);
        }

        $otpCode = (string) random_int(100000, 999999);

        Otp::create([
            'phone' => $user->phone_number,
            'otp' => $otpCode,
        ]);

        $debugOtp = null;
        try {
            $smsHelper = new SmsHelper();
            $message = "رمز تأكيد حذف حسابك في شكشك هو: {$otpCode}. لا تشارك هذا الرمز مع أي شخص.";
            $result = $smsHelper->sendCustomSms($user->phone_number, $message, 'account_deletion_otp');

            if (is_array($result) && in_array($result['status'] ?? null, ['disabled', 'error'], true)) {
                Log::warning("Account deletion SMS could not be sent for user {$user->id}", ['result' => $result]);
                if (config('app.debug')) {
                    $debugOtp = $otpCode;
                } else {
                    return redirect()->route('account.delete.form')
                        ->withErrors(['phone_number' => 'تعذر إرسال رمز التحقق حالياً عبر SMS. يرجى المحاولة لاحقاً أو حذف الحساب من داخل التطبيق.']);
                }
            }
        } catch (\Throwable $e) {
            Log::error("Account deletion SMS exception for user {$user->id}: " . $e->getMessage());
            if (config('app.debug')) {
                $debugOtp = $otpCode;
            } else {
                return redirect()->route('account.delete.form')
                    ->withErrors(['phone_number' => 'تعذر إرسال رمز التحقق حالياً. يرجى المحاولة لاحقاً أو حذف الحساب من داخل التطبيق.']);
            }
        }

        return redirect()->route('account.delete.form')
            ->with('delete_step', 'otp')
            ->with('delete_phone', $rawPhone)
            ->with('delete_debug_otp', $debugOtp)
            ->with('status', $genericSuccess);
    }

    public function confirmDeletion(Request $request, AccountDeletionService $accountDeletionService)
    {
        $request->validate([
            'phone_number' => ['required', 'string', 'min:8', 'max:20'],
            'otp' => ['required', 'digits:6'],
            'reason' => ['nullable', 'string', 'max:250'],
            'confirm_delete' => ['accepted'],
        ], [
            'phone_number.required' => 'يرجى إدخال رقم الهاتف.',
            'otp.required' => 'يرجى إدخال رمز التحقق.',
            'otp.digits' => 'رمز التحقق يجب أن يتكون من 6 أرقام.',
            'confirm_delete.accepted' => 'يرجى الموافقة على تأكيد حذف الحساب قبل المتابعة.',
        ]);

        $rawPhone = trim($request->input('phone_number'));
        $otpCode = trim($request->input('otp'));
        $reason = $request->input('reason');

        $digits = preg_replace('/[^0-9]/', '', $rawPhone);
        $lockKey = 'web_delete_otp_fails:' . ($digits ?: md5($rawPhone));
        $failedCount = Cache::get($lockKey, 0);

        if ($failedCount >= 5) {
            return redirect()->route('account.delete.form')
                ->with('delete_step', 'otp')
                ->with('delete_phone', $rawPhone)
                ->withErrors(['otp' => 'تم تجاوز الحد الأقصى للمحاولات. يرجى المحاولة بعد 10 دقائق.']);
        }

        $user = $this->findActiveUserByPhone($rawPhone);
        if (!$user) {
            Cache::put($lockKey, $failedCount + 1, now()->addMinutes(10));
            return redirect()->route('account.delete.form')
                ->with('delete_step', 'otp')
                ->with('delete_phone', $rawPhone)
                ->withErrors(['otp' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.']);
        }

        $lastDigits = strlen($digits) >= 9 ? substr($digits, -9) : $digits;

        $otp = Otp::where('otp', $otpCode)
            ->where(function ($query) use ($user, $rawPhone, $digits, $lastDigits) {
                $query->where('phone', $user->phone_number)
                    ->orWhere('phone', $rawPhone);
                if (!empty($digits)) {
                    $query->orWhere('phone', $digits)
                        ->orWhere('phone', '+' . $digits);
                }
                if (!empty($lastDigits)) {
                    $query->orWhere('phone', 'like', '%' . $lastDigits);
                }
            })
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$otp || $otp->verify == 1 || $otp->created_at->addMinutes(5)->isPast()) {
            Cache::put($lockKey, $failedCount + 1, now()->addMinutes(10));
            return redirect()->route('account.delete.form')
                ->with('delete_step', 'otp')
                ->with('delete_phone', $rawPhone)
                ->withErrors(['otp' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.']);
        }

        $blocker = $accountDeletionService->checkEligibility($user);
        if ($blocker !== null) {
            return redirect()->route('account.delete.form')
                ->with('delete_step', 'otp')
                ->with('delete_phone', $rawPhone)
                ->withErrors(['otp' => $blocker]);
        }

        try {
            $otp->verify = 1;
            $otp->save();

            $accountDeletionService->deleteAccount($user, 'web', is_string($reason) ? $reason : null);
            Cache::forget($lockKey);

            return redirect()->route('account.delete.form')
                ->with('account_deleted', true);
        } catch (\Throwable $e) {
            Log::error("Web account deletion failed for user {$user->id}: " . $e->getMessage());
            return redirect()->route('account.delete.form')
                ->with('delete_step', 'otp')
                ->with('delete_phone', $rawPhone)
                ->withErrors(['otp' => 'حدث خطأ أثناء حذف الحساب. يرجى المحاولة مرة أخرى.']);
        }
    }

    private function findActiveUserByPhone(string $phone): ?User
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        $lastDigits = strlen($digits) >= 9 ? substr($digits, -9) : $digits;

        return User::where(function ($query) use ($phone, $digits, $lastDigits) {
                $query->where('phone_number', $phone);
                if (!empty($digits)) {
                    $query->orWhere('phone_number', $digits)
                        ->orWhere('phone_number', '+' . $digits);
                }
                if (!empty($lastDigits)) {
                    $query->orWhere('phone_number', 'like', '%' . $lastDigits);
                }
            })
            ->first();
    }
}

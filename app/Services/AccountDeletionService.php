<?php

namespace App\Services;

use App\Models\AdminUserAuditLog;
use App\Models\Order;
use App\Models\Otp;
use App\Models\SavedCard;
use App\Models\User;
use App\Models\UserFavoriteLocation;
use App\Models\WithdrawRequest;
use App\Traits\ImageProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountDeletionService
{
    use ImageProcessing;

    /**
     * Check whether the user is eligible to delete their account right now.
     * Returns an Arabic/English error message string if blocked, or null if allowed.
     */
    public function checkEligibility(User $user): ?string
    {
        $activeStatuses = [
            Order::STATUS_USER_ACCEPT_OFFER,
            Order::STATUS_PAYMENT_PENDING,
            Order::STATUS_PAYMENT_PAID,
            Order::STATUS_PAYMENT_REQUIRED,
            Order::STATUS_ASSIGNED,
            Order::STATUS_DRIVER_ON_A_WAY,
            Order::STATUS_ARRIVED,
            Order::STATUS_ON_TRIP,
        ];

        $hasActiveOrder = Order::whereIn('status', $activeStatuses)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere('driver_id', $user->id);
            })
            ->exists();

        if ($hasActiveOrder) {
            return 'لا يمكن حذف الحساب أثناء وجود رحلة أو طلب شحن نشط. يرجى إنهاء أو إلغاء الطلب أولاً.';
        }

        $hasPendingWithdraw = WithdrawRequest::where('userID', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingWithdraw) {
            return 'لا يمكن حذف الحساب أثناء وجود طلب سحب رصيد قيد المراجعة. يرجى الانتظار حتى اكتمال الطلب.';
        }

        if ((float) ($user->wallet_amount ?? 0) < 0) {
            return 'لا يمكن حذف الحساب لوجود مديونية معلّقة في المحفظة. يرجى تسوية الرصيد أولاً.';
        }

        if ((float) ($user->pending_balance ?? 0) > 0) {
            return 'لا يمكن حذف الحساب لوجود رصيد معلّق قيد التسوية. يرجى الانتظار حتى إتمام التسوية.';
        }

        return null;
    }

    /**
     * Soft-delete and anonymize a user account while preserving all historical
     * business/financial records (orders, wallet transactions, points, reviews,
     * purchases, chats, support tickets, and audit logs).
     *
     * @param  User        $user
     * @param  string      $source  'app' | 'web'
     * @param  string|null $reason
     * @return void
     */
    public function deleteAccount(User $user, string $source = 'app', ?string $reason = null): void
    {
        $originalPhone = $user->phone_number;
        $originalProfilePic = $user->profile_pic;
        $userId = $user->id;

        DB::transaction(function () use ($user, $originalPhone, $source, $reason, $userId) {
            // 1. Revoke all active Sanctum API tokens immediately
            $user->tokens()->delete();

            // 2. Remove sensitive payment tokens (saved cards)
            SavedCard::where('user_id', $userId)->delete();

            // 3. Permanently remove saved favorite locations (home/work addresses)
            UserFavoriteLocation::where('user_id', $userId)->forceDelete();

            // 4. Delete OTP records associated with the user's phone number
            if (!empty($originalPhone)) {
                $digits = preg_replace('/[^0-9]/', '', (string) $originalPhone);
                $lastDigits = strlen($digits) >= 9 ? substr($digits, -9) : $digits;

                Otp::where(function ($query) use ($originalPhone, $digits, $lastDigits) {
                    $query->where('phone', $originalPhone);
                    if (!empty($digits)) {
                        $query->orWhere('phone', $digits)
                            ->orWhere('phone', '+' . $digits);
                    }
                    if (!empty($lastDigits)) {
                        $query->orWhere('phone', 'like', '%' . $lastDigits);
                    }
                })->delete();
            }

            // 5. Log account deletion without storing personal identifiers (PII)
            $cleanReason = $reason ? trim(mb_substr($reason, 0, 250)) : 'N/A';
            AdminUserAuditLog::create([
                'admin_id' => null,
                'user_id' => $userId,
                'action' => 'account_deleted',
                'notes' => "Account deleted via {$source}. Reason: {$cleanReason}",
            ]);

            // 6. Anonymize PII fields so the user can re-register with the same phone/email
            //    while keeping the users row & ID intact for all historical foreign keys.
            $user->forceFill([
                'name' => 'Deleted User #' . $userId,
                'email' => 'deleted_' . $userId . '@deleted.shakshak.net',
                'phone_number' => 'deleted_' . $userId,
                'password' => null,
                'profile_pic' => null,
                'fcm_token' => null,
                'latitude' => null,
                'longitude' => null,
                'referral_code' => null,
                'is_active' => 0,
                'is_online' => 0,
                'is_vip' => 0,
                'remember_token' => null,
            ])->save();

            // 7. Soft-delete the user record (sets deleted_at; no cascade delete fires)
            $user->delete();
        });

        // 8. Delete profile picture file from disk outside the DB transaction
        if (!empty($originalProfilePic)) {
            try {
                $this->deletefile($originalProfilePic, $userId, 'users');
            } catch (\Throwable $e) {
                Log::warning("Failed to delete profile picture for deleted user {$userId}: " . $e->getMessage());
            }
        }
    }
}

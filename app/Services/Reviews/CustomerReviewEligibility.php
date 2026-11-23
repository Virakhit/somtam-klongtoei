<?php

namespace App\Services\Reviews;

use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;

class CustomerReviewEligibility
{
    public function authorizeLink(User $member, int $orderId, ?VerifiedOrderOwnership $ownership): void
    {
        if ($ownership === null
            || ! $member->exists
            || $member->back_office_role !== null
            || $ownership->userId !== $member->getKey()
            || $ownership->orderId !== $orderId) {
            throw new AuthorizationException('ไม่สามารถยืนยันสิทธิ์ของคุณในออเดอร์นี้ได้');
        }
    }

    public function validateSubmission(User $member, OrderItem $item, ?VerifiedOrderOwnership $ownership, array $input): array
    {
        if (! $item->exists) {
            throw new AuthorizationException('ไม่สามารถยืนยันสิทธิ์ของคุณในออเดอร์นี้ได้');
        }

        $this->authorizeLink($member, (int) $item->getRawOriginal('order_id'), $ownership);

        return Validator::make($input, [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating.required' => 'กรุณาให้คะแนน',
            'rating.integer' => 'เลือกคะแนนเป็นจำนวนเต็มตั้งแต่ 1 ถึง 5',
            'rating.between' => 'เลือกคะแนนตั้งแต่ 1 ถึง 5',
            'comment.string' => 'ความคิดเห็นต้องเป็นข้อความ',
            'comment.max' => 'ความคิดเห็นต้องยาวไม่เกิน 2,000 ตัวอักษร',
        ])->validate();
    }
}

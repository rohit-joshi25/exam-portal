<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamRegistration extends Model
{
    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_ADMIN_PAID = 'admin_paid';

    protected $fillable = [
        'exam_id',
        'user_id',
        'payment_status',
        'exam_slot_id',
    ];
}

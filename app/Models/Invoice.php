<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_no',
        'student_id',
        'fee_package_id',
        'item_description',
        'amount',
        'subtotal_amount',
        'gst_rate',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'invoice_date',
        'due_date',
        'paid_date',
        'payment_method',
        'payment_mode',
        'transaction_reference',
        'razorpay_payment_link_id',
        'razorpay_payment_link_url',
        'razorpay_payment_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'paid_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function feePackage()
    {
        return $this->belongsTo(FeePackage::class);
    }
}


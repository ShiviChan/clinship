<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FailedOrder extends Model
{
    protected $table = 'failed_orders';

    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'cod_amount' => 'decimal:2',
        'package_weightkgs' => 'decimal:3',
        'package_length' => 'decimal:2',
        'package_width' => 'decimal:2',
        'package_height' => 'decimal:2',
        'declared_value' => 'decimal:2',
        'gst_total_tax' => 'decimal:2',
        'retry_count' => 'integer',
        'http_status_code' => 'integer',
        'last_retry_at' => 'datetime',
        'successfully_processed_at' => 'datetime',
    ];

    /**
     * Relationship to User model
     */
    public function user()
    {
        
        return $this->belongsTo('App\User', 'user_id');
    }

    /**
     * Relationship to successfully processed order
     */
    public function processedOrder()
    {
        return $this->belongsTo('App\Order', 'processed_order_id');
    }

    /**
     * Increment retry count
     */
    public function incrementRetry()
    {
        $this->retry_count = $this->retry_count + 1;
        $this->last_retry_at = now();
        $this->save();
    }

    /**
     * Mark as successfully processed
     */
    public function markAsProcessed($orderId)
    {
        $this->retry_status = 'failed'; // Keep as failed since it failed initially
        $this->successfully_processed_at = now();
        $this->processed_order_id = $orderId;
        $this->save();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $table = 'messages';

    protected $fillable = [
        'sender_id',
        'recipient_id',
        'subject',
        'message',
        'parent_id',
        'related_id',
        'related_type',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];


    /*
    |--------------------------------------------------------------------------
    | SENDER
    |--------------------------------------------------------------------------
    */

    public function sender()
    {
        return $this->belongsTo(
            User::class,
            'sender_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RECIPIENT
    |--------------------------------------------------------------------------
    */

    public function recipient()
    {
        return $this->belongsTo(
            User::class,
            'recipient_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PARENT MESSAGE
    |--------------------------------------------------------------------------
    */

    public function parent()
    {
        return $this->belongsTo(
            Message::class,
            'parent_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REPLIES
    |--------------------------------------------------------------------------
    */

    public function replies()
    {
        return $this->hasMany(
            Message::class,
            'parent_id'
        )->oldest();
    }


    /*
    |--------------------------------------------------------------------------
    | RELATED DATA
    |--------------------------------------------------------------------------
    |
    | Bisa berisi:
    | - SPJ
    | - Data lain di masa depan
    |
    */

    public function related()
    {
        return $this->morphTo();
    }


    /*
    |--------------------------------------------------------------------------
    | INBOX
    |--------------------------------------------------------------------------
    */

    public function scopeInbox($query, $userId)
    {
        return $query->where(
            'recipient_id',
            $userId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | OUTBOX
    |--------------------------------------------------------------------------
    */

    public function scopeOutbox($query, $userId)
    {
        return $query->where(
            'sender_id',
            $userId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UNREAD
    |--------------------------------------------------------------------------
    */

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
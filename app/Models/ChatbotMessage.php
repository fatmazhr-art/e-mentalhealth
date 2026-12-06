<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatbotMessage extends Model
{
    use HasFactory;

    protected $table = 'chatbot_messages'; // Sesuaikan dengan nama tabel di database db_curhatin

    protected $fillable = [
        'user_id',
        'sender',
        'message',
    ];
}
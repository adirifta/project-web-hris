<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'check_in',
        'check_out',
        'status',
        'late_minutes',
        'overtime_minutes',
        'notes'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getCheckInFormattedAttribute()
    {
        if (!$this->check_in) return null;
        return date('H:i', strtotime($this->check_in));
    }

    public function getCheckOutFormattedAttribute()
    {
        if (!$this->check_out) return null;
        return date('H:i', strtotime($this->check_out));
    }

    public function getDateFormattedAttribute()
    {
        if (!$this->date) return null;
        return $this->date->format('d M Y');
    }
}

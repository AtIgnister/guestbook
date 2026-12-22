<?php

namespace App\Models;

use App\Mail\PublishedPrivacyPolicyNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class PrivacyPolicy extends Model
{
    use HasUuids;
    use HasFactory;

    protected $fillable = [
        'content',
        'change_summary',
        'visible',
    ];

    protected $casts = [
        'visible' => 'boolean',
        'is_draft' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function publish()
    {
        if ($this->published_at) {
            return;
        }

        $this->is_draft = false;
        $this->published_at = now();
        $this->save();

        $users = User::all();
        foreach ($users as $user) {
            Mail::to($user->email)->send(new PublishedPrivacyPolicyNotification($this));
        }

        return $this;
    }

    public static function getDrafts()
    {
        return PrivacyPolicy::where('is_draft', true)->get();
    }

    public static function getPublished()
    {
        return PrivacyPolicy::where('is_draft', false)
            ->orderByDesc('published_at')
            ->get();
    }

    public static function publicList(): Builder
    {
        return PrivacyPolicy::where('visible', true)
            ->where('is_draft', false)
            ->orderByDesc('published_at');
    }

    public static function getCurrent()
    {
        return self::publicList()->first();
    }
}

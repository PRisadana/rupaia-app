<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Searchable;

class ShowcaseItem extends Model
{
    use Searchable;
    public const STATUSES = ['active', 'banned'];

    protected $fillable = [
        'seller_id',
        'content_id',
        'custom_path',
        'item_source',
        'description',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'showcase_id');
    }
}

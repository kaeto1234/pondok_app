<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PostCategory extends Model
{
    use SoftDeletes;

    protected $table = 'post_categories';
    protected $fillable = ['name', 'slug', 'description', 'icon'];

        public function posts()
    {
        return $this->hasMany(Post::class, 'post_category_id');
    }
}
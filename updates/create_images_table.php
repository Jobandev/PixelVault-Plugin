<?php namespace PixelVault\Publishing\Updates;

use Illuminate\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;
use Schema;

class CreateImagesTable extends Migration
{
    public function up()
    {
        Schema::create('pixelvault_publishing_images', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('owner_id')->nullable();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('filter', 24)->default('original');
            $table->string('status', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('owner_id', 'pixelvault_images_owner_fk')
                ->references('id')->on('backend_users')->nullOnDelete();
            $table->index(['owner_id', 'created_at'], 'pixelvault_images_owner_created_idx');
            $table->index(['status', 'published_at'], 'pixelvault_images_status_published_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('pixelvault_publishing_images');
    }
}


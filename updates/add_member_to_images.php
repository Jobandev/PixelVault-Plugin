<?php namespace PixelVault\Publishing\Updates;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use October\Rain\Database\Updates\Migration;

class AddMemberToImages extends Migration
{
    public function up()
    {
        Schema::table('pixelvault_publishing_images', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')->nullable();
            $table->foreign('member_id', 'pixelvault_images_member_fk')
                ->references('id')->on('pixelvault_publishing_members')->restrictOnDelete();
            $table->index(['member_id', 'status', 'published_at'], 'pixelvault_images_member_status_idx');
        });
    }

    public function down()
    {
        Schema::table('pixelvault_publishing_images', function (Blueprint $table) {
            $table->dropForeign('pixelvault_images_member_fk');
            $table->dropIndex('pixelvault_images_member_status_idx');
            $table->dropColumn('member_id');
        });
    }
}


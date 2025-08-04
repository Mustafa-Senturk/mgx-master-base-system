<?php

use Mgx\Slimdb\Migration\Migration;
use Mgx\Slimdb\TableBlueprint;

class Userlog extends Migration
{
    public function up()
    {
        $this->create('user_logs', function (TableBlueprint $table) {
            $table->bigInteger('id')->unsigned()->primary()->autoIncrement();
            $table->integer('user_id')->nullable();
            $table->string('level', 20);
            $table->string('category', 50);
            $table->text('message');
            $table->text('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('request_uri', 500)->nullable();
            $table->string('request_method', 10)->nullable();
            $table->string('session_id', 100)->nullable();            
            $table->option('ENGINE', 'InnoDB');
            $table->option('CHARSET', 'utf8mb4');
            $table->option('COLLATE', 'utf8mb4_unicode_ci');
            $table->index('user_id', 'idx_user_logs_user_id');
            $table->index('level', 'idx_user_logs_level');
            $table->index('category', 'idx_user_logs_category');
            $table->index('created_at', 'idx_user_logs_created_at');
            $table->index('ip_address', 'idx_user_logs_ip_address');
            $table->index(['level', 'category'], 'idx_user_logs_level_category');
            $table->index(['user_id', 'created_at'], 'idx_user_logs_user_created');
            $table->timestamps();
        });
    }

    public function down()
    {
        $this->drop('user_logs');
    }
}